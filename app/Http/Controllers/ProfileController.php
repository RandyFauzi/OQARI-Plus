<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    public function updateSupervisorPin(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('void-orders'), 403);

        $validated = $request->validate([
            'supervisor_pin' => ['required', 'string', 'regex:/^\d{4,12}$/', 'confirmed'],
        ], [
            'supervisor_pin.regex' => 'PIN supervisor harus terdiri dari 4 sampai 12 angka.',
            'supervisor_pin.confirmed' => 'Konfirmasi PIN supervisor tidak cocok.',
        ]);

        $request->user()->setSupervisorPin($validated['supervisor_pin']);

        return Redirect::route('profile.edit')->with('status', 'supervisor-pin-updated');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
