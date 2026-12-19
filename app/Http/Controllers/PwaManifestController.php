<?php

namespace App\Http\Controllers;

use App\Models\Shop;
use App\Services\BranchContext;
use App\Services\BranchStorefrontResolver;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

class PwaManifestController extends Controller
{
    public function __invoke(Request $request, BranchContext $branches, BranchStorefrontResolver $storefront): Response
    {
        /** @var Shop|null $shop */
        $shop = $request->attributes->get('custom_domain_shop') ?? $request->user()?->shop;
        $branch = $shop ? $branches->branch() : null;
        if ($shop && ! $branch && $request->filled('branch')) {
            $branch = $shop->branches()->where('slug', (string) $request->query('branch'))->where('is_active', true)->first();
        }
        $effectiveShop = ($shop && $branch) ? $storefront->apply($shop, $branch) : $shop;

        $appName = $effectiveShop?->name
            ? $effectiveShop->name.' — POS Kasir'
            : 'OQARI POS Kasir';
        $shortName = $effectiveShop?->name
            ? Str::limit($effectiveShop->name, 12, '')
            : 'OQARI POS';

        $themeColor = $effectiveShop?->primary_color ?: '#df5826';
        $iconUrl = $effectiveShop?->logo_url ?: asset('logo-oqari.webp');
        $iconType = $this->guessImageMimeType($iconUrl);

        $startUrl = $branch
            ? route('branch.admin.pos.index', ['operatingBranch' => $branch->slug], false)
            : '/admin/pos';

        $payload = [
            'name' => $appName,
            'short_name' => $shortName,
            'description' => 'Sistem Kasir POS & Operasional '.$appName,
            'start_url' => $startUrl,
            'scope' => '/',
            'display' => 'standalone',
            'background_color' => '#ffffff',
            'theme_color' => $themeColor,
            'icons' => [
                [
                    'src' => $iconUrl,
                    'sizes' => '192x192',
                    'type' => $iconType,
                    'purpose' => 'any',
                ],
                [
                    'src' => $iconUrl,
                    'sizes' => '512x512',
                    'type' => $iconType,
                    'purpose' => 'any',
                ],
            ],
        ];

        return response(
            json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
            200,
            [
                'Content-Type' => 'application/manifest+json; charset=utf-8',
                'Cache-Control' => 'private, no-store, max-age=0',
            ],
        );
    }

    private function guessImageMimeType(string $url): string
    {
        $path = strtolower((string) parse_url($url, PHP_URL_PATH));

        return match (true) {
            str_ends_with($path, '.png') => 'image/png',
            str_ends_with($path, '.jpg'), str_ends_with($path, '.jpeg') => 'image/jpeg',
            str_ends_with($path, '.svg') => 'image/svg+xml',
            default => 'image/webp',
        };
    }
}
