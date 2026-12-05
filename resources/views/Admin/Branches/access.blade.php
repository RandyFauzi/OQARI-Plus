@extends('Admin.Users.layout')

@section('pageTitle', 'Akun Outlet & PIN Crew')

@section('content')
<div class="mx-auto max-w-4xl space-y-5 text-sm">
    <header>
        <a href="{{ route('admin.branches.index') }}" class="font-medium text-orange-700 hover:underline">← Semua Cabang</a>
        <h1 class="mt-2 text-2xl font-bold text-gray-900">Akun Outlet & PIN Crew</h1>
        <p class="mt-1 text-gray-600">Gunakan email akun outlet di perangkat bersama. Crew masuk dengan ID dan PIN dari dashboard outlet.</p>
    </header>

    @if(session('success'))
        <p role="status" class="rounded-xl bg-emerald-50 p-3 text-emerald-800">{{ session('success') }}</p>
    @endif

    <section class="rounded-xl border border-gray-200 bg-white p-4 sm:p-6">
        <h2 class="text-base font-semibold">Pengaturan login bisnis</h2>
        @if($shop->outlet_login_enabled)
            <p class="mt-2 text-emerald-800">Login Outlet dan Crew aktif.</p>
        @else
            <p class="mt-2 text-gray-600">Siapkan semua akun outlet aktif dan minimal satu PIN Kasir. Setelah diaktifkan, akun Crew masuk melalui dashboard outlet.</p>
            <form method="POST" action="{{ route('admin.branches.access.enable') }}" class="mt-3">
                @csrf
                <button class="rounded-lg bg-orange-700 px-4 py-2 font-semibold text-white hover:bg-orange-800">Aktifkan login Outlet dan Crew</button>
            </form>
            @error('activation') <p role="alert" class="mt-2 text-red-700">{{ $message }}</p> @enderror
        @endif
    </section>

    <section class="rounded-xl border border-gray-200 bg-white p-4 sm:p-6">
        <h2 class="text-base font-semibold">PIN Crew</h2>
        <form method="POST" action="{{ route('admin.branches.access.pin') }}" class="mt-3 grid gap-3 sm:grid-cols-3">
            @csrf
            @method('PUT')
            <label class="grid gap-1 font-medium">
                Crew
                <select required name="crew_id" class="rounded-lg border-gray-300">
                    <option value="">Pilih Crew</option>
                    @foreach($crew as $member)
                        <option value="{{ $member->id }}" @selected((string) old('crew_id') === (string) $member->id)>{{ $member->name }} · ID {{ $member->id }}{{ $member->crew_pin_hash ? ' · PIN siap' : '' }}</option>
                    @endforeach
                </select>
            </label>
            <label class="grid gap-1 font-medium">PIN baru
                <input type="password" name="password" required inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="new-password" class="rounded-lg border-gray-300">
            </label>
            <label class="grid gap-1 font-medium">Ulangi PIN
                <input type="password" name="password_confirmation" required inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="new-password" class="rounded-lg border-gray-300">
            </label>
            @foreach($errors->crewPin->all() as $error)
                <p role="alert" class="text-red-700 sm:col-span-3">{{ $error }}</p>
            @endforeach
            <button class="w-fit rounded-lg bg-gray-900 px-4 py-2 font-semibold text-white">Simpan PIN</button>
        </form>
    </section>

    <section class="space-y-3">
        <h2 class="text-base font-semibold">Akun outlet aktif</h2>
        @forelse($branches as $branch)
            @php($account = $accounts->get($branch->id))
            <div class="space-y-3 rounded-xl border border-gray-200 bg-white p-4 sm:p-6">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h3 class="font-semibold">{{ $branch->name }}</h3>
                    @if($account?->outlet_password_pending)
                        <form method="POST" action="{{ route('admin.branches.access.initial-password', $branch) }}">
                            @csrf
                            <button type="submit" class="rounded-lg bg-orange-700 px-4 py-2 font-semibold text-white hover:bg-orange-800">Buat Kata Sandi Awal</button>
                        </form>
                    @endif
                </div>
                <form method="POST" action="{{ route('admin.branches.access.account', $branch) }}" class="space-y-3">
                    @csrf
                    @method('PUT')
                    <div class="grid gap-3 sm:grid-cols-3">
                        <label class="grid gap-1 font-medium">Email outlet
                            <input type="email" name="email" required maxlength="255" value="{{ $errors->getBag('outlet'.$branch->id)->any() ? old('email') : $account?->email }}" autocomplete="off" class="rounded-lg border-gray-300">
                        </label>
                        <label class="grid gap-1 font-medium">{{ $account ? 'Ganti kata sandi (opsional)' : 'Kata sandi (minimal 12 karakter)' }}
                            <input type="password" name="password" @required(!$account) minlength="12" maxlength="72" autocomplete="new-password" class="rounded-lg border-gray-300">
                        </label>
                        <label class="grid gap-1 font-medium">Ulangi kata sandi
                            <input type="password" name="password_confirmation" @required(!$account) minlength="12" maxlength="72" autocomplete="new-password" class="rounded-lg border-gray-300">
                        </label>
                    </div>
                    @foreach($errors->getBag('outlet'.$branch->id)->all() as $error)
                        <p role="alert" class="text-red-700">{{ $error }}</p>
                    @endforeach
                    <button class="rounded-lg bg-gray-900 px-4 py-2 font-semibold text-white">{{ $account ? 'Perbarui akun' : 'Buat akun outlet' }}</button>
                </form>
            </div>
        @empty
            <p class="text-gray-600">Belum ada outlet aktif.</p>
        @endforelse
    </section>
</div>
@endsection
