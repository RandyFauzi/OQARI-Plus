<?php

namespace App\Http\Controllers\Admin\Auth;

use App\Http\Controllers\Controller;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisterAdminController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('Admin.Auth.register_admin');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $user = DB::transaction(function () use ($request): User {
            $baseSlug = Str::slug($request->name) ?: 'toko';
            $slug = $baseSlug;
            $counter = 1;
            while (Shop::where('slug', $slug)->exists()) {
                $slug = $baseSlug.'-'.$counter;
                $counter++;
            }

            $shop = Shop::create([
                'name' => trim($request->name).' Shop',
                'slug' => $slug,
                'primary_color' => config('theme.primary', '#1e5a7a'),
                'onboarding_status' => 'pending',
                'onboarding_step' => 'welcome',
                'status' => 'onboarding',
            ]);

            return User::create([
                'shop_id' => $shop->id,
                'name' => $request->name,
                'role' => 'owner',
                'email' => $request->email,
                'password' => Hash::make($request->password),
            ]);
        });

        event(new Registered($user));

        Auth::login($user);

        return redirect(route('admin.onboarding', absolute: false));
    }
}
