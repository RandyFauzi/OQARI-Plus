<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $expired = $user && $request->hasSession() && (int) $request->session()->get('account_version', 0) !== (int) $user->account_version;
        $blockedOutletOrCrew = $user && $user->role === 'outlet' && ! $user->canUseMainLogin();
        if ($user && (! $user->isAccountActive() || $blockedOutletOrCrew || $expired)) {
            Auth::guard('web')->logout();
            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }
            abort(403, 'Akses akun berubah atau akun dinonaktifkan. Silakan masuk kembali.');
        }

        $customShop = $request->attributes->get('custom_domain_shop');
        if ($user && $customShop && $request->is('admin', 'admin/*', 'cabang', 'cabang/*') && (int) $user->shop_id !== (int) $customShop->id) {
            Auth::guard('web')->logout();
            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            if ($request->expectsJson()) {
                abort(403, 'Akun Anda tidak terdaftar pada toko domain ini.');
            }

            $loginPath = route('login', [], false);
            $appUrl = rtrim((string) config('app.url', ''), '/');
            $appHost = (string) parse_url($appUrl, PHP_URL_HOST);
            $systemHosts = array_map('strtolower', (array) config('custom_domains.system_hosts', []));
            $cnameTarget = (string) config('custom_domains.cname_target', 'oqariplus.appku.site');

            if ($appUrl !== '' && $appHost !== '' && in_array(strtolower($appHost), $systemHosts, true) && ! in_array(strtolower($appHost), ['localhost', '127.0.0.1'], true)) {
                $mainBaseUrl = $appUrl;
                $mainLoginHost = $appHost;
            } else {
                $mainBaseUrl = 'https://'.$cnameTarget;
                $mainLoginHost = $cnameTarget;
            }

            return response()->view('errors.custom-domain-mismatch', [
                'shopName' => $customShop->name,
                'currentHost' => $request->getHost(),
                'mainLoginHost' => $mainLoginHost,
                'mainLoginUrl' => $mainBaseUrl.$loginPath,
                'shopLoginUrl' => $request->getSchemeAndHttpHost().$loginPath,
                'storefrontUrl' => $request->getSchemeAndHttpHost().'/',
            ], 403);
        }

        return $next($request);
    }
}
