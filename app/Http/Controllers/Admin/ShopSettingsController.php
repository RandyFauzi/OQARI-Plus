<?php

namespace App\Http\Controllers\Admin;

use App\Actions\ActivityLogs\RecordActivityLog;
use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Printer;
use App\Models\Product;
use App\Models\Shop;
use App\Models\Table;
use App\Services\BranchContext;
use App\Services\BranchStorefrontResolver;
use App\Services\MediaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ShopSettingsController extends Controller
{
    public function __construct(
        private RecordActivityLog $activityLog,
        private MediaService $media,
        private BranchContext $branches,
        private BranchStorefrontResolver $storefront,
    ) {}

    public function saveSettings(Request $request): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'primary_color' => 'nullable|string|max:20',
            'logo' => 'nullable|mimes:jpeg,png,jpg,webp|max:2048',
            'theme_style' => 'nullable|string|in:grid,list,compact,cards,sticker,bistro',
            'ordering_mode' => 'nullable|string|in:qr_menu,pickup_only',
            'sales_modes' => 'nullable',
            'is_open' => 'nullable|boolean',
            'allow_negative_stock' => 'nullable|boolean',
            'slogan' => 'nullable|string|max:255',
            'font_family' => 'nullable|string|max:50',
            'title_font_family' => 'nullable|string|max:50',
            'receipt_header' => 'nullable|string|max:500',
            'receipt_footer' => 'nullable|string|max:500',
            'receipt_settings' => 'nullable',
            'printer_settings' => 'nullable',
            'discount_settings' => 'nullable',
            'printers' => 'nullable',
            'instagram_link' => 'nullable|string|max:255',
            'tiktok_link' => 'nullable|string|max:255',
            'social_settings' => 'nullable',
            'landing_page_settings' => 'nullable',
            'whatsapp_number' => 'nullable|string|max:50',
            'maps_link' => 'nullable|string|max:500',
            'operating_hours' => 'nullable|string',
            'is_banner_active' => 'nullable|boolean',
            'banner_0' => 'nullable|mimes:jpeg,png,jpg,webp|max:5120',
            'banner_1' => 'nullable|mimes:jpeg,png,jpg,webp|max:5120',
            'banner_2' => 'nullable|mimes:jpeg,png,jpg,webp|max:5120',
            'banner_3' => 'nullable|mimes:jpeg,png,jpg,webp|max:5120',
            'banner_4' => 'nullable|mimes:jpeg,png,jpg,webp|max:5120',
            'background_type' => 'nullable|string|in:solid,pattern,image',
            'background_pattern' => 'nullable|string|max:50',
            'background_color' => 'nullable|string|max:20',
            'background_overlay_opacity' => 'nullable|integer|min:0|max:100',
            'background_image' => 'nullable|mimes:jpeg,png,jpg,webp|max:5120',
            'remove_background_image' => 'nullable|boolean',
            'best_seller_ids' => 'nullable',
        ]);

        $shopId = Auth::user()?->shop_id;
        if (! $shopId) {
            abort(403, 'Tindakan ditolak. Akun Anda tidak terikat dengan toko manapun.');
        }

        $shop = Shop::findOrFail($shopId);

        if ($branch = $this->branches->branch()) {
            $updatedBranch = $this->storefront->updateFromRequest($shop, $branch, $request);
            $this->activityLog->execute('branch_settings_updated', 'Memperbarui pengaturan cabang: '.$updatedBranch->name, Branch::class, $updatedBranch->id);

            return response()->json([
                'success' => true,
                'shop' => $this->storefront->apply($shop, $updatedBranch),
                'is_branch_mode' => true,
                'branch_overridden_keys' => $this->storefront->overriddenKeys($updatedBranch),
            ]);
        }

        $shop->name = trim((string) $request->name);

        if ($request->has('theme_style')) {
            $shop->theme_style = $request->theme_style;
        }
        if ($request->has('ordering_mode')) {
            $shop->ordering_mode = $request->ordering_mode;
        }
        if ($request->has('is_open')) {
            $shop->is_open = $request->boolean('is_open');
        }
        if ($request->has('allow_negative_stock')) {
            if (Schema::hasColumn('shops', 'allow_negative_stock')) {
                $shop->allow_negative_stock = $request->boolean('allow_negative_stock');
            } elseif ($request->boolean('allow_negative_stock')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Kolom database allow_negative_stock belum dimigrasi. Jalankan php artisan migrate di server terlebih dahulu.',
                ], 422);
            }
        }
        if ($request->has('slogan')) {
            $shop->slogan = $request->slogan;
        }
        if ($request->has('font_family')) {
            $shop->font_family = $request->font_family;
        }
        if ($request->has('title_font_family')) {
            $shop->title_font_family = $request->title_font_family;
        }
        if ($request->has('receipt_header')) {
            $shop->receipt_header = $request->receipt_header;
        }
        if ($request->has('receipt_footer')) {
            $shop->receipt_footer = $request->receipt_footer;
        }
        if ($request->has('receipt_settings')) {
            $rawReceipt = $request->input('receipt_settings');
            $shop->receipt_settings = is_array($rawReceipt) ? $rawReceipt : json_decode($rawReceipt, true);
        }
        if ($request->has('printer_settings')) {
            $rawPrinter = $request->input('printer_settings');
            $shop->printer_settings = is_array($rawPrinter) ? $rawPrinter : json_decode($rawPrinter, true);
        }
        if ($request->has('discount_settings')) {
            $rawDiscount = $request->input('discount_settings');
            $shop->discount_settings = is_array($rawDiscount) ? $rawDiscount : json_decode($rawDiscount, true);
        }
        if ($request->has('printers')) {
            $rawPrinters = $request->input('printers');
            $printersArray = is_array($rawPrinters) ? $rawPrinters : json_decode($rawPrinters, true);
            if (is_array($printersArray)) {
                $currentPrinterSettings = is_array($shop->printer_settings) ? $shop->printer_settings : [];
                $currentPrinterSettings['printers'] = $printersArray;
                $shop->printer_settings = $currentPrinterSettings;
                if (Schema::hasTable('printers')) {
                    Printer::where('shop_id', $shopId)->delete();
                    foreach ($printersArray as $p) {
                        if (! empty($p['name'])) {
                            Printer::create([
                                'shop_id' => $shopId,
                                'name' => $p['name'],
                                'location' => $p['location'] ?? 'cashier',
                                'connection_type' => $p['connection_type'] ?? 'browser',
                                'ip_address' => $p['ip_address'] ?? null,
                                'port' => (int) ($p['port'] ?? 9100),
                                'paper_width' => $p['paper_width'] ?? '58mm',
                                'category_ids' => ! empty($p['category_ids']) ? array_map('intval', (array) $p['category_ids']) : null,
                                'is_active' => isset($p['is_active']) ? (bool) $p['is_active'] : true,
                                'auto_print' => isset($p['auto_print']) ? (bool) $p['auto_print'] : false,
                            ]);
                        }
                    }
                }
            }
        }
        if ($request->has('instagram_link')) {
            $shop->instagram_link = $request->instagram_link;
        }
        if ($request->has('tiktok_link')) {
            $shop->tiktok_link = $request->tiktok_link;
        }
        if ($request->has('social_settings')) {
            $social = $request->input('social_settings');
            $shop->social_settings = is_array($social) ? $social : json_decode($social, true);
        }
        if ($request->has('landing_page_settings') && Schema::hasColumn('shops', 'landing_page_settings')) {
            $rawLanding = $request->input('landing_page_settings');
            $decodedLanding = is_array($rawLanding) ? $rawLanding : json_decode((string) $rawLanding, true);
            if (is_array($decodedLanding)) {
                $shop->landing_page_settings = [
                    'enabled' => array_key_exists('enabled', $decodedLanding) ? (bool) $decodedLanding['enabled'] : true,
                    'admin_whatsapp' => trim((string) ($decodedLanding['admin_whatsapp'] ?? '')) ?: '085252035523',
                    'headline' => mb_substr(trim((string) ($decodedLanding['headline'] ?? '')), 0, 120),
                    'subheadline' => mb_substr(trim((string) ($decodedLanding['subheadline'] ?? '')), 0, 500),
                    'template' => Str::slug((string) ($decodedLanding['template'] ?? '')),
                ];
            }
        }
        if ($request->has('whatsapp_number')) {
            $shop->whatsapp_number = $request->whatsapp_number;
        }
        if ($request->has('maps_link')) {
            $shop->maps_link = $request->maps_link;
        }
        if ($request->has('is_banner_active')) {
            $shop->is_banner_active = $request->boolean('is_banner_active');
        }
        if ($request->has('background_type')) {
            $shop->background_type = $request->background_type;
        }
        if ($request->has('background_pattern')) {
            $shop->background_pattern = $request->background_pattern;
        }
        if ($request->has('background_color')) {
            $shop->background_color = $request->background_color;
        }
        if ($request->has('background_overlay_opacity')) {
            $shop->background_overlay_opacity = (int) $request->background_overlay_opacity;
        }
        if ($request->has('operating_hours')) {
            $val = $request->operating_hours;
            $shop->operating_hours = is_array($val) ? $val : json_decode($val, true);
        }
        if ($request->has('sales_modes')) {
            $rawModes = $request->input('sales_modes');
            $decoded = is_array($rawModes) ? $rawModes : json_decode((string) $rawModes, true);
            if (is_array($decoded)) {
                $sanitized = array_values(array_intersect(['DINE_IN', 'TAKEAWAY', 'DELIVERY'], array_map('strval', $decoded)));
                if ($sanitized === []) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Pilih minimal satu layanan penjualan (Dine In, Takeaway, atau Delivery).',
                    ], 422);
                }
                $shop->sales_modes = $sanitized;
            }
        }
        if ($request->filled('primary_color')) {
            $shop->primary_color = $request->primary_color;
        }

        if ($request->hasFile('logo')) {
            if ($shop->logo_path) {
                Storage::disk('public')->delete($shop->logo_path);
            }
            $shop->logo_path = $this->media->storeShopBranding($request->file('logo'), $shopId, 'logo');
        }

        if ($request->boolean('remove_background_image')) {
            if ($shop->background_image_path) {
                Storage::disk('public')->delete($shop->background_image_path);
            }
            $shop->background_image_path = null;
            if ($shop->background_type === 'image') {
                $shop->background_type = 'pattern';
            }
        } elseif ($request->hasFile('background_image')) {
            if ($shop->background_image_path) {
                Storage::disk('public')->delete($shop->background_image_path);
            }
            $shop->background_image_path = $this->media->storeShopBranding($request->file('background_image'), $shopId, 'background');
            $shop->background_type = 'image';
        }

        $banners = [];
        $existingBanners = $shop->banner_paths ?? [];

        for ($i = 0; $i < 5; $i++) {
            if ($request->hasFile("banner_{$i}")) {
                $banners[] = $this->media->storeShopBranding($request->file("banner_{$i}"), $shopId, "banner_{$i}");
            } elseif ($request->filled("existing_banner_{$i}")) {
                $cleanPath = $this->normalizeMediaPath($request->input("existing_banner_{$i}"));
                if ($cleanPath) {
                    $banners[] = $cleanPath;
                }
            }
        }

        foreach ($existingBanners as $oldBanner) {
            $cleanOld = $this->normalizeMediaPath($oldBanner);
            if ($cleanOld && ! in_array($cleanOld, $banners, true)) {
                Storage::disk('public')->delete($cleanOld);
            }
        }

        $shop->banner_paths = $banners;

        if ($request->has('best_seller_ids')) {
            $rawBestSellers = $request->input('best_seller_ids');
            $bestSellerIds = is_array($rawBestSellers) ? $rawBestSellers : json_decode($rawBestSellers, true);
            if (is_array($bestSellerIds)) {
                $cleanIds = array_map('intval', array_filter($bestSellerIds));
                Product::where('shop_id', $shopId)->update(['is_best_seller' => false]);
                if ($cleanIds !== []) {
                    Product::where('shop_id', $shopId)->whereIn('id', $cleanIds)->update(['is_best_seller' => true]);
                }
            }
        }

        $shop->save();

        $this->activityLog->execute('settings_updated', 'Memperbarui pengaturan profil toko: '.$shop->name, Shop::class, $shop->id);

        return response()->json(['success' => true, 'shop' => $shop->fresh()]);
    }

    public function saveOperatingHours(Request $request): JsonResponse
    {
        $request->validate([
            'operating_hours' => 'required',
        ]);

        $shopId = Auth::user()?->shop_id;
        if (! $shopId) {
            return response()->json(['success' => false, 'message' => 'Toko tidak ditemukan'], 403);
        }

        $shop = Shop::findOrFail($shopId);
        $val = $request->input('operating_hours');
        $hours = is_array($val) ? $val : json_decode($val, true);

        if ($branch = $this->branches->branch()) {
            $updatedBranch = $this->storefront->updateOperatingHours($shop, $branch, is_array($hours) ? $hours : []);
            $this->activityLog->execute('branch_operating_hours_updated', 'Memperbarui jadwal operasional cabang: '.$updatedBranch->name, Branch::class, $updatedBranch->id);

            return response()->json([
                'success' => true,
                'message' => 'Jadwal operasional cabang berhasil disimpan!',
                'operating_hours' => $this->storefront->apply($shop, $updatedBranch)->operating_hours,
                'is_branch_mode' => true,
            ]);
        }

        $shop->operating_hours = $hours;
        $shop->save();

        $this->activityLog->execute('operating_hours_updated', 'Memperbarui jadwal jam operasional kafe', Shop::class, $shop->id);

        return response()->json([
            'success' => true,
            'message' => 'Jadwal operasional berhasil disimpan!',
            'operating_hours' => $shop->operating_hours,
        ]);
    }

    public function resetBranchSettings(Request $request): JsonResponse
    {
        $branch = $this->branches->branch();
        if (! $branch) {
            return response()->json(['success' => false, 'message' => 'Reset hanya tersedia dalam mode cabang.'], 422);
        }

        $shop = Shop::findOrFail($request->user()->shop_id);
        $resetBranch = $this->storefront->reset($branch);
        $this->activityLog->execute('branch_settings_reset', 'Mereset pengaturan cabang ke default bisnis: '.$resetBranch->name, Branch::class, $resetBranch->id);

        return response()->json([
            'success' => true,
            'message' => 'Pengaturan cabang dikembalikan mengikuti default bisnis.',
            'shop' => $this->storefront->apply($shop, $resetBranch),
            'branch_overridden_keys' => [],
        ]);
    }

    public function saveTable(Request $request): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
        ]);

        $table = new Table;
        $table->shop_id = Auth::user()->shop_id;
        $table->name = $request->name;
        $table->public_token = strtolower(Str::random(8));
        $table->save();

        $this->activityLog->execute('table_created', 'Menambahkan meja baru: '.$table->name, Table::class, $table->id);

        return response()->json(['success' => true, 'table' => $table]);
    }

    public function updateTableQR(Request $request): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
        ]);

        $table = Table::where('shop_id', Auth::user()->shop_id)->where('name', $request->name)->first();

        if ($table) {
            $table->public_token = strtolower(Str::random(8));
            $table->save();

            $this->activityLog->execute('table_qr_updated', 'Memperbarui QR code meja: '.$table->name, Table::class, $table->id);

            return response()->json(['success' => true, 'table' => $table]);
        }

        return response()->json(['success' => false, 'message' => 'Table not found'], 404);
    }

    protected function normalizeMediaPath(?string $input): ?string
    {
        if (! $input) {
            return null;
        }

        $input = trim($input);
        if ($input === '' || $input === 'null' || $input === 'undefined') {
            return null;
        }

        $path = parse_url($input, PHP_URL_PATH) ?? $input;
        $path = ltrim($path, '/');

        if (Str::startsWith($path, 'uploads/')) {
            $path = substr($path, strlen('uploads/'));
        } elseif (Str::startsWith($path, 'storage/')) {
            $path = substr($path, strlen('storage/'));
        }

        return ltrim($path, '/');
    }
}
