<?php

namespace App\Http\Controllers\Admin;

use App\Actions\ActivityLogs\RecordActivityLog;
use App\Actions\Products\ExportMenuTemplateAction;
use App\Actions\Products\SaveBulkMenuAction;
use App\Http\Controllers\Controller;
use App\Models\BranchProduct;
use App\Models\Category;
use App\Models\ModifierGroup;
use App\Models\Product;
use App\Models\ProductRecipe;
use App\Services\BranchContext;
use App\Services\BranchMenuResolver;
use App\Services\InventoryService;
use App\Services\MediaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class MenuCatalogController extends Controller
{
    public function __construct(
        private RecordActivityLog $activityLog,
        private MediaService $media,
        private InventoryService $inventory,
        private BranchContext $branches,
        private BranchMenuResolver $branchMenu,
    ) {}

    public function deleteMenu(int $id): JsonResponse
    {
        $user = Auth::user();
        $menu = Product::where('shop_id', $user->shop_id)->where('id', $id)->first();
        if ($menu) {
            $menuName = $menu->name;
            $menu->delete();

            $this->activityLog->execute('delete_menu', 'Menghapus menu: '.$menuName, Product::class, $id);

            return response()->json(['success' => true]);
        }

        return response()->json(['success' => false, 'message' => 'Menu not found'], 404);
    }

    public function toggleMenuStatus(Request $request, int $menuId): JsonResponse
    {
        $menu = Product::where('shop_id', Auth::user()->shop_id)->findOrFail($menuId);

        if ($branch = $this->branches->branch()) {
            $override = BranchProduct::firstOrNew(['branch_id' => $branch->id, 'product_id' => $menu->id]);
            $currentSoldOut = $override->is_sold_out !== null ? (bool) $override->is_sold_out : (bool) $menu->is_sold_out;
            $override->is_sold_out = ! $currentSoldOut;
            $override->save();

            $this->activityLog->execute('branch_menu_status_toggled', 'Mengubah status stok menu "'.$menu->name.'" di cabang '.$branch->name.' menjadi '.($override->is_sold_out ? 'Habis' : 'Tersedia'), BranchProduct::class, $override->id);

            return response()->json(['success' => true, 'is_sold_out' => (bool) $override->is_sold_out, 'is_branch_mode' => true]);
        }

        $menu->is_sold_out = ! $menu->is_sold_out;
        $menu->save();

        $this->activityLog->execute('menu_status_toggled', 'Mengubah status ketersediaan menu "'.$menu->name.'" menjadi '.($menu->is_sold_out ? 'Habis (Sold Out)' : 'Tersedia'), Product::class, $menu->id);

        return response()->json(['success' => true, 'is_sold_out' => $menu->is_sold_out]);
    }

    public function toggleMenuDiscount(Request $request, int $menuId): JsonResponse
    {
        $menu = Product::where('shop_id', Auth::user()->shop_id)->findOrFail($menuId);

        if ($branch = $this->branches->branch()) {
            $override = BranchProduct::firstOrNew(['branch_id' => $branch->id, 'product_id' => $menu->id]);
            $currentActive = $override->is_discount_active_override !== null ? (bool) $override->is_discount_active_override : (bool) $menu->is_discount_active;
            $override->is_discount_active_override = ! $currentActive;
            $override->save();

            $resolved = $this->branchMenu->applyToProduct($menu, $branch, $override);

            return response()->json([
                'success' => true,
                'is_discount_active' => $resolved->is_discount_active,
                'effective_price' => $resolved->effective_price,
                'discount_percentage' => $resolved->discount_percentage,
                'has_active_discount' => $resolved->has_active_discount,
                'is_branch_mode' => true,
            ]);
        }

        $menu->is_discount_active = ! $menu->is_discount_active;
        $menu->save();

        $effectiveFormatted = 'Rp '.number_format((float) $menu->effective_price, 0, ',', '.');
        $this->activityLog->execute('menu_discount_toggled', 'Mengubah status harga promo diskon menu "'.$menu->name.'" menjadi '.($menu->is_discount_active ? 'Aktif ('.$effectiveFormatted.')' : 'Nonaktif'), Product::class, $menu->id);

        return response()->json([
            'success' => true,
            'is_discount_active' => $menu->is_discount_active,
            'effective_price' => $menu->effective_price,
            'discount_percentage' => $menu->discount_percentage,
            'has_active_discount' => $menu->has_active_discount,
        ]);
    }

    public function saveBranchProductOverride(Request $request, int $menuId): JsonResponse
    {
        $branch = $this->branches->branch();
        if (! $branch) {
            return response()->json(['success' => false, 'message' => 'Pengaturan menu cabang hanya tersedia dalam mode cabang.'], 422);
        }

        $product = Product::where('shop_id', Auth::user()->shop_id)->findOrFail($menuId);
        $data = $request->validate([
            'is_available' => ['nullable', 'boolean'],
            'is_sold_out' => ['nullable', 'boolean'],
            'price_override' => ['nullable', 'numeric', 'min:0', 'max:999999999.99'],
            'discount_price_override' => ['nullable', 'numeric', 'min:0', 'max:999999999.99'],
            'is_discount_active_override' => ['nullable', 'boolean'],
        ]);

        $isAvailable = array_key_exists('is_available', $data) && $data['is_available'] !== null
            ? (bool) $data['is_available']
            : true;
        $isSoldOut = $data['is_sold_out'] ?? null;
        $priceOverride = $data['price_override'] ?? null;
        $discountPriceOverride = $data['discount_price_override'] ?? null;
        $isDiscountActiveOverride = $data['is_discount_active_override'] ?? null;

        $effectiveBasePrice = (float) ($priceOverride ?? $product->price);
        if ($discountPriceOverride !== null && (float) $discountPriceOverride >= $effectiveBasePrice) {
            return response()->json([
                'success' => false,
                'message' => 'Harga diskon cabang harus lebih kecil dari harga jual cabang.',
            ], 422);
        }

        $isAllDefault = $isAvailable
            && $isSoldOut === null
            && $priceOverride === null
            && $discountPriceOverride === null
            && $isDiscountActiveOverride === null;

        if ($isAllDefault) {
            BranchProduct::where('branch_id', $branch->id)->where('product_id', $product->id)->delete();

            return response()->json([
                'success' => true,
                'product' => $this->branchMenu->applyToProduct($product, $branch),
            ]);
        }

        $override = BranchProduct::updateOrCreate(
            ['branch_id' => $branch->id, 'product_id' => $product->id],
            [
                'is_available' => $isAvailable,
                'is_sold_out' => $isSoldOut,
                'price_override' => $priceOverride,
                'discount_price_override' => $discountPriceOverride,
                'is_discount_active_override' => $isDiscountActiveOverride,
            ],
        );

        $this->activityLog->execute('branch_menu_overridden', 'Menyesuaikan menu "'.$product->name.'" untuk cabang '.$branch->name, BranchProduct::class, $override->id);

        return response()->json([
            'success' => true,
            'product' => $this->branchMenu->applyToProduct($product, $branch, $override),
        ]);
    }

    public function resetBranchProductOverride(int $menuId): JsonResponse
    {
        $branch = $this->branches->branch();
        if (! $branch) {
            return response()->json(['success' => false, 'message' => 'Reset hanya tersedia dalam mode cabang.'], 422);
        }

        $product = Product::where('shop_id', Auth::user()->shop_id)->findOrFail($menuId);
        BranchProduct::where('branch_id', $branch->id)->where('product_id', $product->id)->delete();

        return response()->json([
            'success' => true,
            'product' => $this->branchMenu->applyToProduct($product, $branch),
        ]);
    }

    public function saveMenu(Request $request): JsonResponse
    {
        $user = Auth::user();
        $shopId = $user->shop_id;
        if (! $shopId) {
            abort(403, 'Tindakan ditolak. Akun Anda tidak terikat dengan toko manapun.');
        }

        if ($request->has('recipes')) {
            $recipes = $request->input('recipes');
            if (is_string($recipes)) {
                $recipes = json_decode($recipes, true);
            }
            if (is_array($recipes)) {
                $filteredRecipes = array_values(array_filter(
                    $recipes,
                    fn ($item): bool => is_array($item) && ! empty($item['raw_material_id']),
                ));
                $request->merge(['recipes' => $filteredRecipes]);
            }
            if (! empty($request->input('recipes'))) {
                $request->validate([
                    'recipes' => ['array'],
                    'recipes.*.raw_material_id' => ['required', 'integer', 'distinct', Rule::exists('raw_materials', 'id')->where('shop_id', $shopId)->whereNull('deleted_at')],
                    'recipes.*.amount' => ['required', 'numeric', 'min:0.000001', 'max:999999.99'],
                ], [
                    'recipes.*.raw_material_id.required' => 'Bahan baku pada baris resep wajib dipilih.',
                    'recipes.*.raw_material_id.integer' => 'Bahan baku yang dipilih tidak valid.',
                    'recipes.*.raw_material_id.distinct' => 'Bahan baku tidak boleh dipilih ganda.',
                    'recipes.*.raw_material_id.exists' => 'Bahan baku tidak ditemukan di inventori toko.',
                    'recipes.*.amount.required' => 'Jumlah takaran bahan wajib diisi.',
                    'recipes.*.amount.min' => 'Jumlah takaran minimal 0.000001.',
                ]);
            }
        }
        if ($request->filled('id')) {
            Product::where('shop_id', $shopId)->findOrFail($request->input('id'));
        }

        $categoryId = null;
        $categoryName = null;

        if ($request->categoryId) {
            if (is_numeric($request->categoryId)) {
                $categoryId = (int) $request->categoryId;
                $cat = Category::where('shop_id', $shopId)->find($categoryId);
                if ($cat) {
                    $categoryName = $cat->name;
                }
            } else {
                $cat = Category::where('shop_id', $shopId)->where('name', $request->categoryId)->first();
                if ($cat) {
                    $categoryId = $cat->id;
                    $categoryName = $cat->name;
                } else {
                    $categoryName = $request->categoryId;
                }
            }
        }

        $data = [
            'name' => $request->name,
            'price' => $request->price,
            'category_id' => $categoryId,
            'category_name' => $categoryName,
            'description' => $request->desc,
        ];

        if ($request->has('discount_price')) {
            $discPrice = $request->input('discount_price');
            $data['discount_price'] = ($discPrice !== null && $discPrice !== '') ? (float) $discPrice : null;
        }

        if ($request->has('is_discount_active')) {
            $data['is_discount_active'] = filter_var($request->input('is_discount_active'), FILTER_VALIDATE_BOOLEAN);
        }

        if ($request->has('is_merchant_price_active')) {
            $data['is_merchant_price_active'] = filter_var($request->input('is_merchant_price_active'), FILTER_VALIDATE_BOOLEAN);
        }

        if ($request->has('merchant_prices')) {
            $data['merchant_prices'] = Product::sanitizeMerchantPrices($request->input('merchant_prices'));
        }

        if ($request->has('cogs')) {
            $data['cogs'] = $request->cogs;
        }

        $productId = $request->id ?: Str::uuid()->toString();

        if ($request->hasFile('image')) {
            $data['image_path'] = $this->media->storeProductImage($request->file('image'), $shopId, $productId);
        }

        $menu = Product::updateOrCreate(
            ['id' => $request->id, 'shop_id' => $shopId],
            $data,
        );

        if ($request->has('recipes')) {
            $recipes = is_string($request->recipes) ? json_decode($request->recipes, true) : $request->recipes;
            if (is_array($recipes)) {
                ProductRecipe::where('product_id', $menu->id)->delete();
                foreach ($recipes as $r) {
                    if (! empty($r['raw_material_id']) && ! empty($r['amount'])) {
                        ProductRecipe::create([
                            'product_id' => $menu->id,
                            'raw_material_id' => $r['raw_material_id'],
                            'amount' => $r['amount'],
                        ]);
                    }
                }
                $this->inventory->syncProductHpp($menu);
                $menu->refresh();
            }
        }

        if ($request->has('modifier_group_ids')) {
            $groupIds = $request->input('modifier_group_ids');
            if (is_string($groupIds)) {
                $groupIds = json_decode($groupIds, true);
            }
            if (is_array($groupIds)) {
                $validGroupIds = ModifierGroup::where('shop_id', $shopId)
                    ->whereIn('id', $groupIds)
                    ->pluck('id')
                    ->all();
                $menu->modifierGroups()->sync($validGroupIds);
            } else {
                $menu->modifierGroups()->detach();
            }
        }

        $menu->load(['category', 'recipes.rawMaterial', 'modifierGroups.modifiers']);

        $isNew = empty($request->id);
        $menuPriceFormatted = 'Rp '.number_format((float) $menu->price, 0, ',', '.');
        $promoInfo = $menu->is_discount_active && $menu->discount_price !== null
            ? ' (Promo: Rp '.number_format((float) $menu->discount_price, 0, ',', '.').')'
            : '';
        $desc = $isNew
            ? 'Menambahkan menu baru: '.$menu->name.' ['.$menuPriceFormatted.$promoInfo.']'
            : 'Memperbarui menu: '.$menu->name.' ['.$menuPriceFormatted.$promoInfo.']';
        $this->activityLog->execute($isNew ? 'menu_created' : 'menu_updated', $desc, Product::class, $menu->id);

        $duplicateExists = Product::where('shop_id', $shopId)
            ->where('name', $request->name)
            ->where('id', '!=', $menu->id)
            ->exists();

        return response()->json([
            'success' => true,
            'menu' => $menu,
            'has_duplicate_name' => $duplicateExists,
        ]);
    }

    public function saveCategory(Request $request): JsonResponse
    {
        $shopId = Auth::user()?->shop_id;
        if (! $shopId) {
            abort(403, 'Tindakan ditolak. Akun Anda tidak terikat dengan toko manapun.');
        }

        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'icon' => ['nullable', 'string', 'max:50'],
        ]);

        $trimmedName = trim($request->name);
        $icon = $request->filled('icon') ? trim($request->icon) : 'fa-utensils';

        $existing = Category::where('shop_id', $shopId)
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($trimmedName)])
            ->first();

        if ($existing) {
            if ($request->filled('icon')) {
                $existing->icon = $icon;
                $existing->save();
                $this->activityLog->execute('category_updated', 'Memperbarui icon kategori: '.$existing->name.' (Icon: '.$existing->icon.')', Category::class, $existing->id);
            }

            return response()->json([
                'success' => true,
                'category' => $existing,
                'already_exists' => true,
                'message' => 'Kategori sudah ada di toko Anda.',
            ]);
        }

        $baseSlug = Str::slug($trimmedName) ?: 'kategori';
        $slug = $baseSlug;
        $counter = 1;
        while (Category::where('shop_id', $shopId)->where('slug', $slug)->exists()) {
            $slug = $baseSlug.'-'.$counter;
            $counter++;
        }

        $category = Category::create([
            'shop_id' => $shopId,
            'name' => $trimmedName,
            'slug' => $slug,
            'icon' => $icon,
            'sort_order' => Category::where('shop_id', $shopId)->count() + 1,
            'is_active' => true,
        ]);

        $this->activityLog->execute('category_created', 'Membuat kategori menu baru: '.$category->name.' (Icon: '.$category->icon.')', Category::class, $category->id);

        return response()->json(['success' => true, 'category' => $category]);
    }

    public function updateCategory(Request $request, int $id): JsonResponse
    {
        $shopId = Auth::user()?->shop_id;
        if (! $shopId) {
            abort(403, 'Tindakan ditolak. Akun Anda tidak terikat dengan toko manapun.');
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'icon' => 'nullable|string|max:50',
        ]);

        $trimmed = trim($request->name);
        $category = Category::where('shop_id', $shopId)->findOrFail($id);

        $duplicate = Category::where('shop_id', $shopId)
            ->where('id', '!=', $category->id)
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($trimmed)])
            ->first();

        if ($duplicate) {
            return response()->json([
                'success' => false,
                'message' => 'Kategori dengan nama "'.$trimmed.'" sudah ada di toko Anda.',
            ], 422);
        }

        $oldName = $category->name;
        $category->name = $trimmed;
        if ($request->has('icon') && ! empty($request->icon)) {
            $category->icon = trim($request->icon);
        }
        $baseSlug = Str::slug($trimmed) ?: 'kategori';
        $slug = $baseSlug;
        $counter = 1;
        while (Category::where('shop_id', $shopId)->where('id', '!=', $category->id)->where('slug', $slug)->exists()) {
            $slug = $baseSlug.'-'.$counter;
            $counter++;
        }
        $category->slug = $slug;
        $category->save();

        Product::where('shop_id', $shopId)->where('category_id', $category->id)->update([
            'category_name' => $category->name,
        ]);

        $this->activityLog->execute('category_updated', 'Mengubah kategori "'.$oldName.'" menjadi "'.$category->name.'" (Icon: '.$category->icon.')', Category::class, $category->id);

        return response()->json([
            'success' => true,
            'category' => $category,
            'message' => 'Kategori berhasil diperbarui!',
        ]);
    }

    public function deleteCategory(int $id): JsonResponse
    {
        $shopId = Auth::user()?->shop_id;
        if (! $shopId) {
            abort(403, 'Tindakan ditolak. Akun Anda tidak terikat dengan toko manapun.');
        }

        $category = Category::where('shop_id', $shopId)->findOrFail($id);
        $categoryName = $category->name;

        $fallbackCat = Category::where('shop_id', $shopId)->where('id', '!=', $category->id)->orderBy('sort_order')->first();

        Product::where('shop_id', $shopId)
            ->where(function ($query) use ($category, $categoryName): void {
                $query->where('category_id', $category->id)
                    ->orWhere('category_name', $categoryName);
            })
            ->update([
                'category_id' => $fallbackCat ? $fallbackCat->id : null,
                'category_name' => $fallbackCat ? $fallbackCat->name : null,
            ]);

        $category->delete();

        $this->activityLog->execute('category_deleted', 'Menghapus kategori: '.$categoryName);

        return response()->json([
            'success' => true,
            'message' => 'Kategori berhasil dihapus!',
            'fallback_category_id' => $fallbackCat ? $fallbackCat->id : null,
            'fallback_category_name' => $fallbackCat ? $fallbackCat->name : null,
        ]);
    }

    public function downloadMenuExcelTemplate(ExportMenuTemplateAction $action): BinaryFileResponse
    {
        $shopId = (int) (Auth::user()?->shop_id ?? 0);
        $path = $action->execute($shopId, 'xlsx');

        return response()->download(
            $path,
            'template_menu_oqari.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        );
    }

    public function downloadMenuCsvTemplate(ExportMenuTemplateAction $action): BinaryFileResponse
    {
        $shopId = (int) (Auth::user()?->shop_id ?? 0);
        $path = $action->execute($shopId, 'csv');

        return response()->download(
            $path,
            'template_menu_oqari.csv',
            ['Content-Type' => 'text/csv; charset=UTF-8'],
        );
    }

    public function saveMenuBulk(Request $request, SaveBulkMenuAction $saveBulkMenuAction): JsonResponse
    {
        $shopId = Auth::user()?->shop_id;
        if (! $shopId) {
            abort(403, 'Tindakan ditolak. Akun Anda tidak terikat dengan toko manapun.');
        }

        foreach ($request->allFiles() as $key => $file) {
            if (Str::startsWith($key, 'images.')) {
                $request->validate([
                    $key => 'mimes:jpeg,png,jpg,webp|max:5120',
                ]);
            }
        }

        $items = $request->input('items', []);
        if (empty($items)) {
            return response()->json(['success' => false, 'message' => 'Tidak ada item menu yang dikirim.'], 422);
        }

        $result = $saveBulkMenuAction->execute($shopId, $items, $request->allFiles());
        $savedCount = count($result['saved']);

        if ($savedCount > 0) {
            $this->activityLog->execute('menu_bulk_saved', 'Menyimpan '.$savedCount.' item menu.');
        }

        return response()->json([
            'success' => true,
            'menus' => $result['saved'],
            'categories' => $result['categories'],
        ]);
    }
}
