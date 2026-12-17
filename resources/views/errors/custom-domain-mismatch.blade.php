<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Akses Domain Terbatas — {{ $shopName }}</title>
    <link rel="icon" type="image/webp" href="{{ asset('logo-oqari.webp') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-[#faf9f7] text-[#111827] font-['DM_Sans',sans-serif] antialiased flex flex-col items-center justify-center p-4 sm:p-6">
    <div class="w-full max-w-lg">
        {{-- Brand Header --}}
        <div class="mb-6 flex items-center justify-center gap-3">
            <img src="{{ asset('logo-oqari.webp') }}" alt="OQARI Plus" class="h-10 w-10 object-contain">
            <div class="text-left">
                <span class="block text-lg font-bold tracking-tight text-[#111827] leading-none">OQARI Plus</span>
                <span class="block text-[11px] font-medium text-[#7f837e] mt-0.5">Platform POS &amp; Operasional F&amp;B</span>
            </div>
        </div>

        {{-- Main Card --}}
        <main class="rounded-[24px] border border-[#e9ebf0] bg-white p-6 sm:p-8 shadow-[0_20px_50px_-15px_rgba(17,24,39,0.08)]">
            <div class="flex flex-col items-center text-center">
                <div class="mb-4 inline-flex items-center gap-2 rounded-full border border-[#ffd8c2] bg-[#fff6f0] px-3 py-1 text-[11px] font-bold text-[#c94d00]">
                    <span class="h-1.5 w-1.5 rounded-full bg-[#df5826]"></span>
                    <span>Akses Domain Khusus · 403</span>
                </div>

                <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-[#111827]">
                    Website ini milik <span class="text-[#df5826]">{{ $shopName }}</span>
                </h1>

                <p class="mt-2.5 text-[13.5px] leading-relaxed text-[#53565a]">
                    Akun yang Anda gunakan tidak terdaftar pada toko <strong>{{ $shopName }}</strong>.
                    Untuk menjaga keamanan data setiap bisnis, akun dari toko lain tidak dapat mengakses panel admin melalui domain ini.
                </p>
            </div>

            {{-- Info Box --}}
            <div class="mt-5 rounded-2xl border border-[#eef0f3] bg-[#fafbfc] p-4 space-y-2 text-xs">
                <div class="flex items-center justify-between gap-3">
                    <span class="text-[#7f837e]">Domain saat ini</span>
                    <span class="font-semibold text-[#111827] truncate">{{ $currentHost }}</span>
                </div>
                <div class="flex items-center justify-between gap-3">
                    <span class="text-[#7f837e]">Panel resmi OQARI Plus</span>
                    <span class="font-semibold text-[#df5826] truncate">{{ $mainLoginHost }}</span>
                </div>
            </div>

            {{-- Actions --}}
            <div class="mt-6 space-y-2.5">
                <a href="{{ $mainLoginUrl }}"
                   class="flex h-11 w-full items-center justify-center gap-2 rounded-xl bg-[#df5826] px-5 text-[13px] font-bold text-white shadow-xs transition hover:bg-[#c94d00]">
                    <span>Masuk ke Panel OQARI Plus</span>
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                    </svg>
                </a>

                <a href="{{ $shopLoginUrl }}"
                   class="flex h-11 w-full items-center justify-center gap-2 rounded-xl border border-[#e9ebf0] bg-white px-5 text-[13px] font-semibold text-[#111827] transition hover:bg-gray-50">
                    <span>Login dengan Akun {{ $shopName }}</span>
                </a>
            </div>

            <div class="mt-5 border-t border-[#f1f3f5] pt-4 text-center">
                <a href="{{ $storefrontUrl }}" class="text-xs font-medium text-[#7f837e] hover:text-[#df5826] transition">
                    &larr; Kembali ke halaman menu {{ $shopName }}
                </a>
            </div>
        </main>

        <p class="mt-5 text-center text-[11px] text-[#9ca3af]">
            &copy; {{ date('Y') }} OQARI Plus. Sesi Anda telah dikeluarkan otomatis demi keamanan.
        </p>
    </div>
</body>
</html>
