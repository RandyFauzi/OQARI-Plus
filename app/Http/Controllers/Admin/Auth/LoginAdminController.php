<?php

namespace App\Http\Controllers\Admin\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\OutletCrewSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LoginAdminController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('Admin.Auth.login_admin');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        $destination = route($request->user()->homeRoute(), absolute: false);

        if ($request->user()->role === 'outlet') {
            $request->session()->forget('url.intended');

            return redirect($destination);
        }

        if ($request->user()->role === 'owner' && $request->user()->shop?->branches_enabled) {
            $intended = (string) $request->session()->get('url.intended', '');
            if ($intended !== '' && (str_contains($intended, '/cabang/') || str_contains($intended, '/admin/outlet'))) {
                $request->session()->forget('url.intended');
            }
        }

        return redirect()->intended($destination);
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        if ($request->user()?->role === 'outlet') {
            app(OutletCrewSession::class)->end($request->user());
        }
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
