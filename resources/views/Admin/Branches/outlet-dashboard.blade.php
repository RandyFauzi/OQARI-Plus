@extends('Admin.Users.layout')

@section('pageTitle', 'Dashboard Outlet')

@section('content')
<div class="mx-auto max-w-2xl space-y-4 text-sm">
    <header>
        <p class="text-gray-600">Dashboard Outlet</p>
        <h1 class="text-2xl font-bold text-gray-900">{{ $branch->name }}</h1>
    </header>

    <section class="rounded-xl border border-gray-200 bg-white p-4 sm:p-6">
        @if($crew)
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-semibold">{{ $crew->name }}</h2>
                    <p class="text-gray-600">{{ config('access.roles.'.$crew->role) }}</p>
                </div>
                <form method="POST" action="{{ route('admin.outlet.crew.logout') }}" data-clear-pos-cache>
                    @csrf
                    @method('DELETE')
                    <button class="rounded-lg border border-gray-300 px-4 py-2 font-semibold hover:bg-gray-50">Keluar Crew</button>
                </form>
            </div>
        @else
            <h2 class="text-base font-semibold">Masuk Crew</h2>
            <p class="mt-1 text-gray-600">Masukkan ID dan PIN pribadi untuk absen atau bertugas di outlet ini.</p>
            <form method="POST" action="{{ route('admin.outlet.crew.login') }}" class="mt-4 grid gap-3 sm:grid-cols-2">
                @csrf
                <label class="grid gap-1 font-medium">ID Crew
                    <input name="crew_id" inputmode="numeric" pattern="[0-9]+" required value="{{ old('crew_id') }}" autocomplete="off" class="rounded-lg border-gray-300">
                </label>
                <label class="grid gap-1 font-medium">PIN 6 digit
                    <input type="password" name="password" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required autocomplete="off" class="rounded-lg border-gray-300">
                </label>
                @foreach($errors->all() as $error)
                    <p role="alert" class="text-red-700 sm:col-span-2">{{ $error }}</p>
                @endforeach
                <button class="w-fit rounded-lg bg-orange-700 px-4 py-2 font-semibold text-white hover:bg-orange-800">Masuk Crew</button>
            </form>
        @endif
    </section>

    <nav aria-label="Operasional outlet" class="flex flex-wrap gap-2">
        @can('access-pos')
            <a href="{{ route('admin.pos.index') }}" class="rounded-lg bg-orange-700 px-4 py-2 font-semibold text-white hover:bg-orange-800">Buka POS</a>
        @endcan
        @can('record-attendance')
            <a href="{{ route('admin.attendance.index') }}" class="rounded-lg border border-gray-200 bg-white px-4 py-2 font-semibold hover:bg-gray-50">Absensi</a>
        @endcan
        @can('view-kitchen')
            <a href="{{ route('admin.kitchen.index') }}" class="rounded-lg border border-gray-200 bg-white px-4 py-2 font-semibold hover:bg-gray-50">Layar Dapur</a>
        @endcan
        <a href="{{ route('admin.register.index') }}" class="rounded-lg border border-gray-200 bg-white px-4 py-2 font-semibold hover:bg-gray-50">Hitung Uang Kas</a>
    </nav>
</div>
@endsection
