<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Oqari Super Admin')</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <x-theme-head :shop="$shop ?? null" :platform="true" />
</head>
<body class="flex h-screen overflow-hidden bg-[#fbfaf8] font-['DM_Sans',sans-serif] text-[#111827] antialiased">
    <div class="oq-frieze fixed inset-x-0 top-0 z-[200] pointer-events-none" aria-hidden="true"></div>

    <!-- Sidebar -->
    <x-cafe-sidebar />

    <!-- Main Content -->
    <main class="flex-1 h-full overflow-y-auto overflow-x-hidden">
        <!-- Mobile Header -->
        <header class="sticky top-0 z-30 flex h-16 items-center justify-between border-b border-[#e9ebf0] bg-white px-4 md:hidden">
            <div class="flex items-center gap-2.5">
                <button
                    type="button"
                    @click="$dispatch('toggle-mobile-nav')"
                    aria-label="Buka menu navigasi"
                    class="flex h-9 w-9 cursor-pointer items-center justify-center rounded-[10px] border border-[#e9ebf0] bg-[#fbfaf8] text-[#53565a] transition hover:border-[#df5826] hover:text-[#df5826]"
                >
                    <i class="fas fa-bars text-sm" aria-hidden="true"></i>
                </button>
                <img src="{{ asset('logo-oqari.webp') }}" alt="Oqari Logo" class="h-8 w-8 rounded-lg object-contain">
                <div>
                    <div class="text-sm font-bold leading-tight text-[#111827]">OQARI</div>
                    <div class="text-[11px] text-[#7f837e]">Administrasi Platform</div>
                </div>
            </div>
            <form method="POST" action="{{ route('logout') }}" class="m-0">
                @csrf
                <button type="submit" class="inline-flex h-9 cursor-pointer items-center gap-1.5 rounded-[10px] border border-red-200 bg-red-50 px-3 text-xs font-semibold text-red-600 transition hover:bg-red-100">
                    <i class="fas fa-right-from-bracket text-[11px]" aria-hidden="true"></i>
                    <span>Keluar</span>
                </button>
            </form>
        </header>

        <div class="mx-auto max-w-7xl space-y-6 p-4 md:p-8">
            @if(session('success'))
                <div class="flex items-center gap-2.5 rounded-[14px] border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-semibold text-emerald-800">
                    <i class="fas fa-circle-check text-sm text-emerald-600" aria-hidden="true"></i>
                    <span>{{ session('success') }}</span>
                </div>
            @endif
            @if(session('error'))
                <div class="flex items-center gap-2.5 rounded-[14px] border border-red-200 bg-red-50 px-4 py-3 text-xs font-semibold text-red-700">
                    <i class="fas fa-circle-exclamation text-sm text-red-600" aria-hidden="true"></i>
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            @if($errors->any())
                <div class="flex flex-col gap-1 rounded-[14px] border border-red-200 bg-red-50 px-4 py-3 text-xs font-semibold text-red-700">
                    @foreach($errors->all() as $error)
                        <div class="flex items-center gap-2">
                            <i class="fas fa-circle-exclamation text-xs text-red-600" aria-hidden="true"></i>
                            <span>{{ $error }}</span>
                        </div>
                    @endforeach
                </div>
            @endif

            @yield('content')
        </div>
    </main>

    @stack('scripts')
</body>
</html>
