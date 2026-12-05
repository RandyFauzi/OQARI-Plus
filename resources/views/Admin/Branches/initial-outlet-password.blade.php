@extends('Admin.Users.layout')

@section('pageTitle', 'Kata Sandi Awal Outlet')

@section('content')
<section class="mx-auto max-w-2xl space-y-4 rounded-xl border border-gray-200 bg-white p-4 text-sm sm:p-6">
    <h1 class="text-2xl font-bold text-gray-900">{{ $account->name }}</h1>
    <p class="text-gray-600">Salin dan simpan kata sandi ini. Kata sandi tampil sekali.</p>
    <dl class="space-y-3 rounded-lg bg-gray-50 p-4">
        <div>
            <dt class="font-semibold text-gray-600">Email outlet</dt>
            <dd class="mt-1 break-all font-mono text-gray-900">{{ $account->email }}</dd>
        </div>
        <div>
            <dt class="font-semibold text-gray-600">Kata sandi awal</dt>
            <dd class="mt-1 break-all font-mono text-gray-900">{{ $password }}</dd>
        </div>
    </dl>
    <a href="{{ route('admin.branches.access') }}" class="inline-block rounded-lg bg-gray-900 px-4 py-2 font-semibold text-white">Kembali ke Akun Outlet</a>
</section>
@endsection
