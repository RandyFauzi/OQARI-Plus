@props(['dashboard' => false])
@auth
@php
$member = auth()->user();
$cafe = $member?->shop;
$activeBranch = app(\App\Services\BranchContext::class)->branch();
$showOwnerDashboard = $member?->role === 'owner' && $cafe?->branches_enabled && !$activeBranch;
$outletCrew = $member->role === 'outlet' ? app(\App\Services\OutletCrewSession::class)->current($member) : null;
$dashboardRoute = $member->role === 'outlet' ? 'admin.outlet.dashboard' : ($showOwnerDashboard ? 'admin.owner.dashboard' : 'admin.dashboard');
$dashboardLabel = $member->role === 'outlet' ? 'Dashboard Outlet' : ($showOwnerDashboard ? 'Dashboard Owner' : 'Dashboard');
$dashboardActive = request()->routeIs($dashboardRoute, 'branch.'.$dashboardRoute);
$groups = [
    'Operasional' => [
        ['access-pos', 'Kasir', 'fa-cash-register', 'admin.pos.index', 'images/sparta/nav-kasir.svg'],
        ['view-orders', 'Pesanan Aktif', 'fa-receipt', 'admin.orders.index', 'images/sparta/nav-pesanan.svg'],
        ['record-attendance', 'Absensi', 'fa-user-clock', 'admin.attendance.index', 'images/sparta/nav-absensi.svg'],
        [null, 'Checklist Tugas', 'fa-list-check', 'admin.checklists.index', null],
        ['view-kitchen', 'Layar Dapur', 'fa-fire-burner', 'admin.kitchen.index', 'images/sparta/nav-dapur.svg'],
        ['manage-register', 'Hitung Uang Kas', 'fa-wallet', 'admin.register.index', 'images/sparta/nav-rekonsiliasi.svg'],
    ],
    'Menu & Stok' => array_values(array_filter([
        ['manage-menu', 'Kelola Menu', 'fa-burger', 'admin.menu.index', 'images/sparta/nav-menu.svg'],
        ['manage-menu', 'Kelola Add-ons', 'fa-layer-group', 'admin.addons.index', 'images/sparta/nav-addons.svg'],
        ($member?->role !== 'warehouse' && ($activeBranch || ! $cafe?->branches_enabled))
            ? ['manage-inventory', 'Bahan & Stok', 'fa-boxes-stacked', 'admin.inventory.index', 'images/sparta/nav-stok.svg']
            : null,
        ! $activeBranch ? ['access-warehouse', 'Stok Gudang Utama', 'fa-warehouse', 'admin.warehouse.index', null] : null,
        ! $activeBranch ? ['access-warehouse', 'Stok Outlet', 'fa-boxes-stacked', 'admin.warehouse.outlets', null] : null,
        ['view-purchases', 'Pembelian', 'fa-truck', 'admin.purchases.index', null],
        ['view-production', 'Central Kitchen', 'fa-kitchen-set', 'admin.production.index', null],
    ])),
    'Manajemen Tim' => [
        ['manage-users', 'Manajemen Staf', 'fa-user-shield', 'admin.users.index', 'images/sparta/nav-staf.svg'],
        ['manage-crew', 'Jadwal Shift', 'fa-calendar-days', 'admin.shifts.index', 'images/sparta/nav-shift.svg'],
        ['view-own-schedule', 'Jadwal Saya', 'fa-calendar', 'admin.my-schedule', 'images/sparta/nav-jadwal-saya.svg'],
    ],
    'Laporan' => array_values(array_filter([
        ['view-customers', 'Pelanggan', 'fa-address-book', $showOwnerDashboard ? 'admin.owner.customers.index' : 'admin.customers.index', null],
        ['manage-settings', 'Kritik & Saran', 'fa-comment-dots', 'admin.feedbacks.index', null],
        (! ($cafe?->branches_enabled && $activeBranch)) ? ['view-reports', 'Laporan Keuangan', 'fa-book', 'admin.reports.index', 'images/sparta/nav-laporan.svg'] : null,
        ['view-reports', 'Log Aktivitas', 'fa-clock-rotate-left', 'admin.activity-logs.index', 'images/sparta/nav-log.svg'],
    ])),
    'Pengaturan' => array_values(array_filter([
        ['manage-branch-tables', 'Meja & QR', 'fa-qrcode', 'admin.tables.index', 'images/sparta/nav-meja-qr.svg'],
        ['manage-settings', 'Toko Saya', 'fa-store', 'admin.settings.index', 'images/sparta/nav-toko.svg'],
        ['manage-settings', 'Integrasi WhatsApp', 'fab fa-whatsapp', 'admin.integrations.whatsapp', null],
        ($member?->role === 'owner' && config('custom_domains.enabled'))
            ? [null, 'Domain Kustom', 'fa-globe', 'admin.custom-domain.index', null]
            : null,
        ($member?->role === 'owner')
            ? [null, 'Import Data POS', 'fa-file-import', 'admin.owner.import.index', null]
            : null,
        ['manage-settings', 'Jam Operasional', 'fa-clock', 'admin.operating-hours.index', 'images/sparta/clock.svg'],
        ['manage-settings', 'Pengaturan Struk', 'fa-print', 'admin.receipt-settings.index', 'images/sparta/nav-struk.svg'],
        ['manage-hpp', 'Kalkulator HPP', 'fa-calculator', 'admin.hpp.index', 'images/sparta/nav-hpp.svg'],
        ['view-vouchers', 'Voucher Promo', 'fa-ticket-alt', 'admin.vouchers.index', 'images/sparta/nav-voucher.svg'],
    ])),
];
if ($cafe?->branches_enabled && $member->role === 'owner' && !$activeBranch) {
    $businessRoutes = [
        'admin.menu.index', 'admin.addons.index', 'admin.warehouse.index', 'admin.warehouse.outlets', 'admin.purchases.index', 'admin.production.index',
        'admin.users.index', 'admin.attendance.index', 'admin.checklists.index', 'admin.settings.index', 'admin.receipt-settings.index', 'admin.integrations.whatsapp', 'admin.custom-domain.index', 'admin.owner.import.index', 'admin.hpp.index', 'admin.vouchers.index', 'admin.owner.customers.index', 'admin.feedbacks.index', 'admin.reports.index', 'admin.activity-logs.index',
    ];
    $groups = array_map(fn (array $links) => array_filter($links, fn (array $link) => in_array($link[3], $businessRoutes, true)), $groups);
}
if ($member?->role === 'superadmin') {
    $groups = ['Administrasi Platform' => [
        [null, 'Dashboard', 'fa-chart-pie', 'superadmin.dashboard', null],
        [null, 'Manajemen Toko', 'fa-store', 'superadmin.shops.index', null],
        [null, 'Onboarding & Retensi', 'fa-seedling', 'superadmin.retention.index', null],
        [null, 'Domain Kustom', 'fa-globe', 'superadmin.custom-domains.index', null],
        [null, 'Integrasi WA & MCP', 'fa-plug', 'superadmin.integrations.index', null],
        [null, 'Manajemen Pengguna', 'fa-users', 'superadmin.users.index', null],
        [null, 'Audit Log Platform', 'fa-clock-rotate-left', 'superadmin.audit-logs.index', null],
        [null, 'Pengumuman & Sistem', 'fa-bullhorn', 'superadmin.system.index', null],
    ]];
}
@endphp
<div class="contents" data-cafe-navigation x-data="{{ $dashboard ? '{}' : '{ isMinimized: window.innerWidth < 1024, mobileNavOpen: false }' }}" @toggle-mobile-nav.window="mobileNavOpen = !mobileNavOpen" @keydown.escape.window="mobileNavOpen = false">
    <div class="cafe-nav-backdrop md:hidden" x-show="mobileNavOpen" x-cloak @click="mobileNavOpen = false" aria-hidden="true"></div>
    <aside id="app-sidebar" data-cafe-sidebar class="app-sidebar transition-[width] duration-200 bg-[#f8f9fa] border-r border-[#e9ebf0]" :class="{ 'is-collapsed': isMinimized && !mobileNavOpen, 'is-mobile-open': mobileNavOpen }" aria-label="Navigasi aplikasi">
        
        <!-- Sidebar Brand Header (Dynamic user/shop logo system maintained!) -->
        <div class="shrink-0 flex items-center px-4 border-b border-[#e9ebf0] transition-all" :class="isMinimized && !mobileNavOpen ? 'flex-col justify-center py-3 gap-2' : 'h-20 gap-3'">
            <a href="{{ route($member->homeRoute()) }}" class="shrink-0 flex items-center justify-center" aria-label="Beranda aplikasi">
                <img id="sidebar-logo" src="{{ $cafe?->logo_url ?: asset('logo-oqari.webp') }}" alt="Logo {{ $cafe?->name ?? 'OQARI' }}" class="w-10 h-10 rounded-lg object-contain">
            </a>
            <div x-show="!isMinimized || mobileNavOpen" class="min-w-0 flex-1">
                <p id="sidebar-shop-name" class="font-bold text-sm text-gray-900 truncate leading-tight">{{ $cafe?->name ?? 'OQARI' }}</p>
                <p class="text-[11px] text-gray-500 mt-0.5">{{ $activeBranch?->name ?? ($member->role === 'superadmin' ? 'Administrasi Platform' : ($member->role === 'warehouse' ? 'Gudang Pusat' : ($cafe?->branches_enabled ? 'Tingkat Bisnis' : 'Cafe Management'))) }}</p>
            </div>
            <button type="button" @click="isMinimized = !isMinimized" class="hidden md:flex p-1.5 rounded-lg text-gray-500 hover:text-gray-800 hover:bg-gray-200/70 border border-transparent hover:border-gray-200 transition-all items-center justify-center" :title="isMinimized ? 'Lebarkan Sidebar' : 'Kecilkan Sidebar'" aria-label="Ubah ukuran sidebar" x-show="!mobileNavOpen">
                <img src="{{ asset('images/sparta/panel-collapse.svg') }}" class="w-4 h-4 transition-transform duration-200" :class="isMinimized ? 'rotate-180' : ''" alt="">
            </button>
            <button type="button" @click="mobileNavOpen = false" class="md:hidden p-1.5 rounded-lg text-gray-400 hover:text-gray-600 hover:bg-gray-100 transition-colors" title="Tutup Menu" x-show="mobileNavOpen">
                <i class="fas fa-times text-sm"></i>
            </button>
        </div>

        <!-- Navigation Links -->
        <nav class="sidebar-scroll flex-1 min-h-0 overflow-y-auto px-3 py-3" aria-label="Menu utama" x-data="sidebarScroll('{{ $member->id }}')" @scroll.passive="savePosition()" @resize.window="$nextTick(() => revealActive())">
            @if($member->role === 'outlet')
                @if($outletCrew)
                    <form method="POST" action="{{ route('admin.outlet.crew.logout') }}" data-clear-pos-cache class="mb-2 rounded-lg border border-orange-200 bg-orange-50/70 p-2.5">
                        @csrf
                        @method('DELETE')
                        <p class="truncate text-xs font-bold text-gray-900" x-show="!isMinimized || mobileNavOpen">{{ $outletCrew->name }}</p>
                        <p class="truncate text-[10.5px] text-gray-600" x-show="!isMinimized || mobileNavOpen">{{ config('access.roles.'.$outletCrew->role, $outletCrew->role) }}</p>
                        <button type="submit" class="mt-1.5 inline-flex items-center gap-1.5 text-xs font-semibold text-red-700 hover:underline" title="Keluar Crew" aria-label="Keluar Crew">
                            <i class="fas fa-arrow-right-from-bracket" aria-hidden="true"></i>
                            <span x-show="!isMinimized || mobileNavOpen">Keluar Crew</span>
                        </button>
                    </form>
                @else
                    <a
                        href="{{ route('admin.outlet.dashboard', ['login' => 1]) }}"
                        @if(request()->routeIs('admin.outlet.dashboard'))
                            @click.prevent="$dispatch('open-crew-login'); mobileNavOpen = false"
                        @endif
                        class="mb-2 flex items-center gap-2 rounded-lg border border-[#f9731f] bg-[#fff6f0] px-3 py-2 text-xs font-bold text-[#c94d00] hover:bg-[#ffedd5] transition"
                        title="Masuk Akun Crew / Absen"
                    >
                        <i class="fas fa-user-check shrink-0" aria-hidden="true"></i>
                        <span x-show="!isMinimized || mobileNavOpen" class="truncate">Masuk Crew / Absen</span>
                    </a>
                @endif
            @endif
            @if($ownerOutletBranches->isNotEmpty())
                <div class="mb-3 border-b border-[#e9ebf0] pb-2">
                    @if($ownerOutletBranches->count() > 1)
                        <details class="group mb-1">
                            <summary class="sidebar-link cursor-pointer list-none border border-[#e9ebf0] bg-white focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-[#c2410c] [&::-webkit-details-marker]:hidden"
                                     title="Pindah outlet" aria-label="Pindah outlet, outlet aktif {{ $activeBranch->name }}"
                                     @click="if (isMinimized && !mobileNavOpen) isMinimized = false">
                                <i class="fas fa-store" aria-hidden="true"></i>
                                <span x-show="!isMinimized || mobileNavOpen" class="min-w-0 flex-1">
                                    <span class="block text-[11px] text-gray-600">Pindah outlet</span>
                                    <span class="block truncate font-semibold text-gray-900">{{ $activeBranch->name }}</span>
                                </span>
                                <span x-show="!isMinimized || mobileNavOpen" class="fas fa-chevron-down shrink-0 text-[10px] transition-transform group-open:rotate-180" aria-hidden="true"></span>
                            </summary>
                            <ul x-show="!isMinimized || mobileNavOpen" class="mt-1 rounded-lg border border-[#e9ebf0] bg-white p-1" aria-label="Outlet aktif bisnis">
                                @foreach($ownerOutletBranches as $outlet)
                                    <li>
                                        @if($outlet->id === $activeBranch->id)
                                            <span class="flex min-h-11 items-center rounded-lg bg-orange-50 px-3 text-sm font-semibold text-orange-800" aria-current="location">
                                                <span class="min-w-0 flex-1 break-words">{{ $outlet->name }}</span>
                                                <span class="ml-2 shrink-0 text-xs">Aktif</span>
                                            </span>
                                        @else
                                            <a href="{{ route('branch.admin.dashboard', ['operatingBranch' => $outlet->slug]) }}"
                                               class="flex min-h-11 items-center rounded-lg px-3 text-sm text-gray-700 hover:bg-gray-100 focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-[#c2410c]">
                                                <span class="min-w-0 break-words">{{ $outlet->name }}</span>
                                            </a>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        </details>
                    @endif
                    <a href="{{ route('admin.owner.dashboard') }}" class="sidebar-link focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-[#c2410c]"
                       title="Kembali ke Dashboard Owner" aria-label="Kembali ke Dashboard Owner">
                        <i class="fas fa-arrow-left" aria-hidden="true"></i>
                        <span x-show="!isMinimized || mobileNavOpen" class="truncate">Dashboard Owner</span>
                    </a>
                </div>
            @endif
            
            @if($member?->role !== 'superadmin' && $member?->role !== 'warehouse')
                <!-- Top Primary Dashboard Link (Sparta Style) -->
                <div class="mb-2">
                    <a href="{{ route($dashboardRoute) }}" class="sidebar-link group relative transition-all {{ $dashboardActive ? 'is-active' : '' }}" title="{{ $dashboardLabel }}" aria-label="{{ $dashboardLabel }}" @if($dashboardActive) aria-current="page" @endif>
                        @if($dashboardActive)<span class="absolute left-0 top-2 bottom-2 w-[3px] bg-[#ea580c] rounded-r"></span>@endif
                        <img src="{{ asset('images/sparta/nav-dashboard.svg') }}" class="nav-icon-dashboard w-[18px] h-[18px] shrink-0 transition-all" alt="">
                        <span x-show="!isMinimized || mobileNavOpen" class="truncate font-medium">{{ $dashboardLabel }}</span>
                    </a>
                </div>
            @endif

            @if($member->role === 'owner' || $activeBranch)
                <a href="{{ route('admin.branches.index') }}" class="sidebar-link mb-2 {{ request()->routeIs('admin.branches.*') ? 'is-active' : '' }}" title="Cabang" aria-label="Cabang" @if(request()->routeIs('admin.branches.*')) aria-current="page" @endif>
                    <i class="fas fa-store" aria-hidden="true"></i>
                    <span x-show="!isMinimized || mobileNavOpen">{{ $member->role === 'owner' ? 'Semua Cabang' : 'Cabang Saya' }}</span>
                </a>
            @endif

            @if(config('oqari_mcp.enabled') && app(\App\Services\McpAccess::class)->role($member))
                <a href="{{ route('admin.integrations.mcp') }}" class="sidebar-link mb-2 {{ request()->routeIs('admin.integrations.mcp*') ? 'is-active' : '' }}" title="Integrasi MCP" aria-label="Integrasi MCP" @if(request()->routeIs('admin.integrations.mcp*')) aria-current="page" @endif>
                    <i class="fas fa-plug" aria-hidden="true"></i>
                    <span x-show="!isMinimized || mobileNavOpen">Integrasi MCP</span>
                </a>
            @endif

            <!-- Group Links -->
            @foreach($groups as $heading => $links)
                @php $visibleLinks = array_filter($links, fn ($link) => $link[0] === null || $member->can($link[0])); @endphp
                @if(count($visibleLinks))
                    <p class="sidebar-heading" x-show="!isMinimized || mobileNavOpen">{{ $heading }}</p>
                    <div class="my-3 border-t border-gray-200" x-show="isMinimized && !mobileNavOpen" aria-hidden="true"></div>
                    @foreach($visibleLinks as [$ability, $label, $icon, $routeName, $svgIcon])
                        @php
                            $active = $routeName === 'admin.warehouse.index'
                                ? request()->routeIs('admin.warehouse.index', 'admin.warehouse.dispatch', 'admin.warehouse.transfers.*')
                                : request()->routeIs($routeName, str_replace('.index', '.*', $routeName), 'branch.'.$routeName, 'branch.'.str_replace('.index', '.*', $routeName));
                            $destination = route($routeName);
                            $ariaLabel = $label === 'Kasir' ? 'POS (Kasir)' : $label;
                        @endphp
                        <a href="{{ $destination }}" class="sidebar-link group relative transition-all {{ $active ? 'is-active' : '' }}" title="{{ $label }}" aria-label="{{ $ariaLabel }}" @if($active) aria-current="page" @endif>
                            @if($active)<span class="absolute left-0 top-2 bottom-2 w-[3px] bg-[#ea580c] rounded-r"></span>@endif
                            @if($svgIcon)
                                <img src="{{ asset($svgIcon) }}" class="nav-icon-mono w-[18px] h-[18px] shrink-0 opacity-80 group-hover:opacity-100 transition-all" alt="">
                            @else
                                <i class="{{ str_contains($icon, ' ') ? $icon : 'fas '.$icon }}" aria-hidden="true"></i>
                            @endif
                            <span x-show="!isMinimized || mobileNavOpen" class="truncate">{{ $label }}</span>
                        </a>
                    @endforeach
                @endif
            @endforeach
        </nav>

        <!-- Bottom User Profile Card (Sparta Figma Style) -->
        <div class="shrink-0 border-t border-[#e9ebf0] p-3 bg-transparent space-y-1">
            <a href="{{ route($member->role === 'outlet' ? 'admin.outlet.dashboard' : 'profile.edit') }}" aria-label="{{ $member->role === 'outlet' ? 'Dashboard Outlet' : 'Profil Saya' }}" class="flex items-center gap-2.5 px-2 py-2 rounded-xl hover:bg-gray-100/70 transition-colors group">
                <div class="w-8 h-8 rounded-full bg-[#dce8ec] text-[#111827] flex items-center justify-center font-bold text-xs shrink-0">
                    {{ strtoupper(substr($member->name ?? 'A', 0, 2)) }}
                </div>
                <div x-show="!isMinimized || mobileNavOpen" class="min-w-0 flex-1">
                    <p class="text-[12px] font-semibold text-[#111827] truncate leading-tight">{{ $member->name }}</p>
                    <p class="text-[10px] text-[#7f837e] truncate mt-0.5">{{ $member->role === 'owner' ? 'Owner Bisnis' : ($member->role === 'manager' ? 'Manajer Kafe' : ucfirst($member->role)) }}</p>
                </div>
                <div x-show="!isMinimized || mobileNavOpen" class="shrink-0 text-gray-400 group-hover:text-gray-600">
                    <img src="{{ asset('images/sparta/chevron-right.svg') }}" class="w-3 h-3" alt="">
                </div>
            </a>
            
            <form method="POST" action="{{ route('logout') }}" data-clear-pos-cache class="mt-0.5">
                @csrf
                <button type="submit" class="sidebar-link text-red-600 hover:text-red-700 hover:bg-red-50 text-xs py-1.5" title="{{ $member->role === 'outlet' ? 'Keluar Akun Outlet' : 'Keluar' }}" aria-label="{{ $member->role === 'outlet' ? 'Keluar Akun Outlet' : 'Keluar' }}">
                    <i class="fas fa-right-from-bracket text-sm" aria-hidden="true"></i>
                    <span x-show="!isMinimized || mobileNavOpen">{{ $member->role === 'outlet' ? 'Keluar Akun Outlet' : 'Keluar' }}</span>
                </button>
            </form>
        </div>
    </aside>
</div>

@endauth
