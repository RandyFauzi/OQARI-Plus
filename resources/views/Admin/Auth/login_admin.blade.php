@extends('Admin.Layouts.admin-auth-master')

@section('title', 'Login')

@section('content')
    <div class="flex min-h-screen relative bg-ivory">
        
        <!-- Illustration Background -->
        <!-- Extends past 50% so it shows underneath the rounded corner of the right panel -->
        <div class="hidden lg:block absolute top-0 left-0 w-[55%] h-full">
            <video autoplay loop muted playsinline class="absolute inset-0 w-full h-full object-cover">
                <source src="{{ asset('Assests/Login page/Login Page Illsutration (motion).webm') }}" type="video/webm">
            </video><div class="absolute inset-0 bg-brand-950/50 pointer-events-none" aria-hidden="true"></div>
        </div>

        <!-- Right Side (Form) -->
        <div class="w-full lg:w-1/2 ml-auto flex items-center justify-center p-6 sm:p-12 md:p-20 bg-white lg:rounded-l-[3rem] lg:shadow-[-20px_0_40px_rgba(0,0,0,0.04)] z-10 relative">
            <div class="w-full max-w-md">
                
                <x-hellenic-emblem class="h-12 w-12 mb-5" />
                <!-- Header -->
                <div class="mb-8">
                    <h2 class="text-3xl font-bold text-gray-900 mb-2">Welcome Back! 👋</h2>
                    <p class="text-gray-500 text-sm">Sign in to continue to your account</p>
                </div>

                <x-auth-session-status class="mb-4" :status="session('status')" />

                <!-- Form -->
                <form method="POST" action="{{ route('login') }}" class="space-y-5">
                    <p class="text-sm text-gray-600">Gunakan email akun Anda. Jika bisnis sudah mengaktifkan akun Outlet, Crew masuk dengan PIN melalui Dashboard Outlet.</p>
                    @csrf

                    <!-- Email -->
                    <div>
                        <label for="email" class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                                <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
                            </div>
                            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" 
                                class="w-full pl-11 pr-4 py-3 rounded-xl border border-gray-200 focus:border-gold-600 focus:ring-2 focus:ring-gold-600/20 transition-colors placeholder-gray-400 text-gray-900"
                                placeholder="Enter your email">
                        </div>
                        <x-input-error :messages="$errors->get('email')" class="mt-2 text-sm text-red-600" />
                    </div>

                    <!-- Password -->
                    <div x-data="{ showPassword: false }">
                        <div class="flex justify-between items-center mb-1">
                            <label for="password" class="block text-sm font-medium text-gray-700">Password</label>
                            <a href="{{ route('password.request') }}" class="text-sm font-medium text-gold-600 hover:text-gold-700">
                                Forgot password?
                            </a>
                        </div>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                                <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                            </div>
                            <input id="password" :type="showPassword ? 'text' : 'password'" type="password" name="password" required autocomplete="current-password"
                                class="w-full pl-11 pr-11 py-3 rounded-xl border border-gray-200 focus:border-gold-600 focus:ring-2 focus:ring-gold-600/20 transition-colors placeholder-gray-400 text-gray-900"
                                placeholder="Enter your password">
                            <button type="button" @click="showPassword = !showPassword" aria-label="Lihat kata sandi"
                                class="absolute inset-y-0 right-0 pr-4 flex items-center text-gray-400 hover:text-gray-600 focus:outline-none">
                                <svg x-show="!showPassword" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                                <svg x-show="showPassword" x-cloak class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"></path></svg>
                            </button>
                        </div>
                        <x-input-error :messages="$errors->get('password')" class="mt-2 text-sm text-red-600" />
                    </div>

                    <!-- Remember Me -->
                    <div class="flex items-center">
                        <input id="remember_me" type="checkbox" name="remember" class="w-4 h-4 text-gold-600 bg-gray-100 border-gray-300 rounded focus:ring-gold-600">
                        <label for="remember_me" class="ml-2 text-sm font-medium text-gray-600">Remember me</label>
                    </div>

                    <!-- Login Button -->
                    <div class="pt-2">
                        <button type="submit" class="w-full flex items-center justify-center px-5 py-3.5 text-white font-medium bg-gold-600 rounded-xl hover:bg-gold-700 transition-colors shadow-lg shadow-[#34714c]/30">
                            Log In 
                            <svg class="w-4 h-4 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
                        </button>
                    </div>
                </form>

                <!-- Footer Link -->
                <div class="mt-8 text-center">
                    <p class="text-sm text-gray-600">
                        Don't have an account? 
                        <a href="{{ route('register') }}" class="font-medium text-gold-600 hover:text-gold-700">Sign up</a>
                    </p>
                </div>
            </div>
        </div>
    </div>
@endsection
