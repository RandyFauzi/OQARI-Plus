<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreShopFeedbackRequest;
use App\Models\Branch;
use App\Models\Shop;
use App\Models\ShopFeedback;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class StorefrontLandingController extends Controller
{
    public function show(Request $request, ?string $slug = null): View|RedirectResponse
    {
        [$shop, $isCustomDomain] = $this->resolveShop($request, $slug);
        abort_if($shop->isSuspended(), 404);

        $landing = $shop->landingPageConfig();
        $menuUrl = $isCustomDomain ? route('custom-domain.menu') : route('shop.menu', $shop->slug);

        if (! $landing['enabled']) {
            return redirect($menuUrl);
        }

        $feedbackAction = $isCustomDomain
            ? route('custom-domain.feedback.store')
            : route('shop.feedback.store', $shop->slug);

        $whatsappUrl = $shop->landingWhatsappUrl();
        $branches = $shop->branches_enabled
            ? $shop->branches()->where('is_active', true)->orderByDesc('is_primary')->orderBy('name')->get(['id', 'name', 'slug'])
            : collect();

        $viewName = $this->resolveViewName($shop, $landing['template']);

        return view($viewName, compact(
            'shop',
            'landing',
            'menuUrl',
            'feedbackAction',
            'whatsappUrl',
            'branches',
            'isCustomDomain',
        ));
    }

    public function storeFeedback(StoreShopFeedbackRequest $request, ?string $slug = null): JsonResponse|RedirectResponse
    {
        [$shop, $isCustomDomain] = $this->resolveShop($request, $slug);
        abort_if($shop->isSuspended(), 404);

        $data = $request->validated();
        $branchId = null;
        if (! empty($data['branch_id'])) {
            $branchId = Branch::where('shop_id', $shop->id)
                ->where('is_active', true)
                ->whereKey((int) $data['branch_id'])
                ->value('id');
        }

        $feedback = ShopFeedback::create([
            'shop_id' => $shop->id,
            'branch_id' => $branchId,
            'sender_name' => trim((string) $data['sender_name']),
            'sender_phone' => filled($data['sender_phone'] ?? null) ? trim((string) $data['sender_phone']) : null,
            'message' => trim((string) $data['message']),
            'status' => ShopFeedback::STATUS_UNREAD,
            'ip_address' => $request->ip(),
        ]);

        $message = 'Terima kasih! Kritik & saran Anda telah kami terima.';
        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => $message, 'feedback_id' => $feedback->id], 201);
        }

        $redirectTo = $isCustomDomain ? route('landing') : route('shop.landing', $shop->slug);

        return redirect($redirectTo)->with('feedback_success', $message);
    }

    /**
     * @return array{0: Shop, 1: bool}
     */
    private function resolveShop(Request $request, ?string $slug = null): array
    {
        if ($customShop = $request->attributes->get('custom_domain_shop')) {
            return [$customShop, true];
        }

        $shop = Shop::where('slug', $slug)->firstOrFail();

        return [$shop, false];
    }

    private function resolveViewName(Shop $shop, string $template): string
    {
        $templateKey = Str::slug($template);
        $slugKey = Str::slug((string) $shop->slug);

        if ($templateKey !== '' && view()->exists("shop.landing.custom.{$templateKey}")) {
            return "shop.landing.custom.{$templateKey}";
        }

        if ($slugKey !== '' && view()->exists("shop.landing.custom.{$slugKey}")) {
            return "shop.landing.custom.{$slugKey}";
        }

        return 'shop.landing.default';
    }
}
