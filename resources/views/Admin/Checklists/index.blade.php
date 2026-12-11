<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Checklist Tugas — {{ $shop->name ?? 'OQARI' }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400;0,9..40,500;0,9..40,600;0,9..40,700;1,9..40,400&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        [x-cloak] { display: none !important; }
        .sparta-checklist { font-family: 'DM Sans', sans-serif; }
    </style>
    <x-theme-head :shop="$shop ?? null" />
</head>
<body class="sparta-checklist min-h-screen bg-white text-[#18181b] antialiased"
      x-data="checklistPage('{{ $activeTab }}')">
<div class="cafe-page-shell"><x-cafe-sidebar /><div class="cafe-page-content flex flex-col min-h-screen bg-white">
    <header class="h-[52px] bg-white border-b border-[#e6e5e0] px-4 lg:px-6 flex items-center justify-between shrink-0 sticky top-0 z-20">
        <div class="flex items-center gap-3">
            <button type="button" @click="$dispatch('toggle-mobile-nav')" aria-label="Buka menu navigasi"
                class="w-9 h-9 rounded-lg bg-[#f4f4f3] flex items-center justify-center text-[#18181b] hover:bg-[#eae8e3] transition-colors md:hidden">
                <i class="fas fa-bars text-base"></i>
            </button>
        </div>
        <x-topbar-datetime />
    </header>

    <main class="flex-1 w-full p-4 md:p-6 space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-[#18181b] tracking-tight leading-tight">Checklist Tugas</h1>
                <p class="text-xs text-[#71717a] mt-1">
                    @if($isOwner)
                        Buat daftar tugas operasional dan pantau laporan evidence foto harian dari setiap outlet.
                    @else
                        Kerjakan daftar tugas harian dan lampirkan foto evidence untuk laporan outlet.
                    @endif
                </p>
            </div>
            @if($isOwner)
                <button type="button" @click="activeTab = 'templates'"
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-[12px] bg-[#df5826] hover:bg-[#c84a1d] text-white text-xs font-bold shadow-2xs transition cursor-pointer">
                    <i class="fas fa-plus"></i>
                    <span>Buat Checklist Baru</span>
                </button>
            @elseif($user->role === 'outlet')
                <a href="{{ route('admin.outlet.dashboard') }}"
                   class="inline-flex items-center gap-2 px-4 py-2.5 rounded-[12px] border border-[#e6e5e0] bg-white text-xs font-semibold text-[#18181b] hover:bg-gray-50 transition">
                    <i class="fas fa-user-check text-[#df5826]"></i>
                    <span>{{ $activeCrew ? 'Crew: '.$activeCrew->name : 'Masuk Akun Crew' }}</span>
                </a>
            @endif
        </div>

        @if(session('success'))
            <div role="status" class="bg-[#ecfdf5] border border-[#a7f3d0] text-[#059669] px-4 py-3 rounded-[12px] text-xs font-semibold flex items-center gap-2.5">
                <i class="fas fa-check-circle text-sm"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if($errors->any())
            <div role="alert" class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-[12px] text-xs font-medium">
                <ul class="list-disc pl-5 space-y-0.5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if($isOwner)
            {{-- OWNER TABS --}}
            <div class="border-b border-[#e6e5e0] flex items-center gap-2">
                <button type="button" @click="activeTab = 'report'"
                        class="inline-flex items-center gap-2 px-4 py-2.5 text-xs font-semibold rounded-t-xl transition cursor-pointer border-b-2 -mb-[1px]"
                        :class="activeTab === 'report' ? 'border-[#df5826] bg-[#fff8f5] text-[#df5826]' : 'border-transparent text-[#71717a] hover:text-[#18181b]'">
                    <i class="fas fa-clipboard-check text-xs"></i>
                    <span>Laporan Harian &amp; Evidence</span>
                </button>
                <button type="button" @click="activeTab = 'templates'"
                        class="inline-flex items-center gap-2 px-4 py-2.5 text-xs font-semibold rounded-t-xl transition cursor-pointer border-b-2 -mb-[1px]"
                        :class="activeTab === 'templates' ? 'border-[#df5826] bg-[#fff8f5] text-[#df5826]' : 'border-transparent text-[#71717a] hover:text-[#18181b]'">
                    <i class="fas fa-list-check text-xs"></i>
                    <span>Kelola Checklist ({{ $templates->count() }})</span>
                </button>
            </div>

            {{-- TAB 1: OWNER DAILY REPORT & PER-ITEM HISTORY --}}
            <div x-show="activeTab === 'report'" class="space-y-5">
                @php
                    $todayDate = \Carbon\CarbonImmutable::now($tz)->toDateString();
                    $yesterdayDate = \Carbon\CarbonImmutable::now($tz)->subDay()->toDateString();
                    $parsedDate = \Carbon\CarbonImmutable::parse($date, $tz);
                    $prevDate = $parsedDate->subDay()->toDateString();
                    $nextDate = $parsedDate->addDay()->toDateString();
                @endphp
                <form method="GET" action="{{ route('admin.checklists.index') }}" class="bg-white border border-[#e6e5e0] rounded-2xl p-4 space-y-3.5 shadow-[0px_2px_4px_rgba(38,39,35,0.03)]">
                    <input type="hidden" name="tab" value="report">

                    {{-- Quick Date Pills & Date Stepper --}}
                    <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-[#f1f3f5]">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <a href="{{ route('admin.checklists.index', array_filter(['tab' => 'report', 'date' => $todayDate, 'branch_id' => $filterBranchId, 'status' => $statusFilter])) }}"
                               class="px-3 py-1.5 rounded-lg text-xs font-semibold border transition {{ $date === $todayDate ? 'bg-[#fff6f0] border-[#df5826] text-[#df5826]' : 'bg-white border-[#e6e5e0] text-[#53565a] hover:border-[#df5826]/50' }}">
                                Hari Ini
                            </a>
                            <a href="{{ route('admin.checklists.index', array_filter(['tab' => 'report', 'date' => $yesterdayDate, 'branch_id' => $filterBranchId, 'status' => $statusFilter])) }}"
                               class="px-3 py-1.5 rounded-lg text-xs font-semibold border transition {{ $date === $yesterdayDate ? 'bg-[#fff6f0] border-[#df5826] text-[#df5826]' : 'bg-white border-[#e6e5e0] text-[#53565a] hover:border-[#df5826]/50' }}">
                                Kemarin
                            </a>
                            <div class="inline-flex items-center rounded-lg border border-[#e6e5e0] bg-[#fafaf8] p-0.5 ml-1">
                                <a href="{{ route('admin.checklists.index', array_filter(['tab' => 'report', 'date' => $prevDate, 'branch_id' => $filterBranchId, 'status' => $statusFilter])) }}"
                                   class="w-7 h-7 flex items-center justify-center rounded-md text-xs text-[#53565a] hover:bg-white hover:text-[#df5826] transition" title="Hari sebelumnya">
                                    <i class="fas fa-chevron-left text-[10px]"></i>
                                </a>
                                <span class="px-2.5 text-xs font-bold text-[#18181b]">{{ $parsedDate->locale('id')->translatedFormat('D, d M Y') }}</span>
                                <a href="{{ route('admin.checklists.index', array_filter(['tab' => 'report', 'date' => $nextDate, 'branch_id' => $filterBranchId, 'status' => $statusFilter])) }}"
                                   class="w-7 h-7 flex items-center justify-center rounded-md text-xs text-[#53565a] hover:bg-white hover:text-[#df5826] transition" title="Hari berikutnya">
                                    <i class="fas fa-chevron-right text-[10px]"></i>
                                </a>
                            </div>
                        </div>

                        @if($filterBranchId && $allBranches->isNotEmpty())
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-[#fff6f0] border border-[#ffe0cb] px-2.5 py-1 text-[11px] font-semibold text-[#df5826]">
                                <i class="fas fa-store text-[10px]"></i>
                                {{ $allBranches->firstWhere('id', $filterBranchId)?->name ?? 'Cabang Terpilih' }}
                            </span>
                        @endif
                    </div>

                    <div class="flex flex-wrap items-end gap-3">
                        <div>
                            <label for="chk-date" class="block text-[11px] font-semibold text-[#71717a] mb-1">Pilih Tanggal</label>
                            <input id="chk-date" type="date" name="date" value="{{ $date }}" onchange="this.form.submit()" class="h-10 rounded-xl border-[#e6e5e0] text-xs focus:border-[#df5826] focus:ring-[#df5826]">
                        </div>
                        @if($allBranches->isNotEmpty())
                            <div>
                                <label for="chk-branch" class="block text-[11px] font-semibold text-[#71717a] mb-1">Outlet / Cabang</label>
                                <select id="chk-branch" name="branch_id" onchange="this.form.submit()" class="h-10 rounded-xl border-[#e6e5e0] text-xs bg-white focus:border-[#df5826] focus:ring-[#df5826]">
                                    <option value="">Semua Outlet</option>
                                    @foreach($allBranches as $b)
                                        <option value="{{ $b->id }}" @selected((int) $filterBranchId === (int) $b->id)>{{ $b->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endif
                        <div>
                            <label for="chk-status" class="block text-[11px] font-semibold text-[#71717a] mb-1">Status Item</label>
                            <select id="chk-status" name="status" onchange="this.form.submit()" class="h-10 rounded-xl border-[#e6e5e0] text-xs bg-white focus:border-[#df5826] focus:ring-[#df5826]">
                                <option value="all" @selected($statusFilter === 'all')>Semua</option>
                                <option value="done" @selected($statusFilter === 'done')>Sudah Dikerjakan</option>
                                <option value="pending" @selected($statusFilter === 'pending')>Belum Dikerjakan</option>
                            </select>
                        </div>
                        <button type="submit" class="h-10 px-4 rounded-xl bg-[#df5826] text-white text-xs font-bold hover:bg-[#c84a1d] shadow-2xs transition cursor-pointer">
                            Tampilkan
                        </button>
                    </div>
                </form>

                @if($templates->where('is_active', true)->isEmpty())
                    <div class="bg-white border border-[#e6e5e0] rounded-2xl p-10 text-center text-xs text-[#71717a]">
                        Belum ada template checklist aktif. Buat checklist pertama Anda di tab <strong>Kelola Checklist</strong>.
                    </div>
                @else
                    <div class="space-y-4">
                        @foreach($templates->where('is_active', true) as $tpl)
                            @php
                                $matchingRuns = $runs->where('checklist_template_id', $tpl->id);
                                $subsByItem = $matchingRuns->flatMap->submissions->groupBy('checklist_template_item_id');
                                $doneCount = $tpl->items->filter(fn ($it) => $subsByItem->has($it->id))->count();
                                $totalItems = $tpl->items->count();
                            @endphp
                            <section class="bg-white border border-[#e6e5e0] rounded-2xl overflow-hidden">
                                <div class="px-5 py-4 border-b border-[#f0f0ee] flex flex-wrap items-center justify-between gap-3 bg-[#fafaf9]">
                                    <div>
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <h2 class="text-sm font-bold text-[#18181b]">{{ $tpl->title }}</h2>
                                            <span class="px-2 py-0.5 rounded-md bg-white border border-[#e6e5e0] text-[10.5px] font-semibold text-[#52525b]">
                                                {{ $tpl->targetBranch?->name ?? 'Semua Outlet' }}
                                            </span>
                                            <span class="px-2 py-0.5 rounded-md bg-orange-50 border border-orange-200 text-[10.5px] font-semibold text-[#df5826]">
                                                {{ $tpl->frequency }}
                                            </span>
                                        </div>
                                        @if($tpl->description)
                                            <p class="text-xs text-[#71717a] mt-0.5">{{ $tpl->description }}</p>
                                        @endif
                                    </div>
                                    <span class="px-3 py-1 rounded-full text-xs font-bold {{ $doneCount === $totalItems && $totalItems > 0 ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-amber-50 text-amber-800 border border-amber-200' }}">
                                        {{ $doneCount }} / {{ $totalItems }} Selesai
                                    </span>
                                </div>

                                <div class="divide-y divide-[#f0f0ee]">
                                    @foreach($tpl->items as $item)
                                        @php
                                            $itemSubs = $subsByItem->get($item->id, collect());
                                            $isDone = $itemSubs->isNotEmpty();
                                        @endphp
                                        @if(($statusFilter === 'done' && !$isDone) || ($statusFilter === 'pending' && $isDone))
                                            @continue
                                        @endif
                                        <div class="p-4 sm:px-5 flex flex-col md:flex-row md:items-center justify-between gap-4">
                                            <div class="min-w-0 flex-1 space-y-1">
                                                <div class="flex items-center gap-2 flex-wrap">
                                                    <span class="inline-flex h-5 w-5 items-center justify-center rounded-full text-[10px] {{ $isDone ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-100 text-gray-500' }}">
                                                        <i class="fas {{ $isDone ? 'fa-check' : 'fa-clock' }}"></i>
                                                    </span>
                                                    <h3 class="text-xs font-bold text-[#18181b]">{{ $item->title }}</h3>
                                                    @if($item->require_photo)
                                                        <span class="px-1.5 py-0.5 rounded bg-gray-100 text-[10px] font-medium text-[#71717a]">Wajib Foto</span>
                                                    @endif
                                                </div>
                                                @if($item->instructions)
                                                    <p class="text-[11.5px] text-[#71717a] pl-7">{{ $item->instructions }}</p>
                                                @endif

                                                @if($isDone)
                                                    <div class="pl-7 pt-2 space-y-2">
                                                        @foreach($itemSubs as $sub)
                                                            <div class="flex flex-wrap items-center gap-3 rounded-xl border border-emerald-200 bg-emerald-50/40 p-2.5 text-xs">
                                                                @if($sub->evidenceUrl())
                                                                    <button type="button" @click="openLightbox(@js($sub->evidenceUrl()), @js($item->title))"
                                                                            class="h-12 w-12 rounded-lg overflow-hidden border border-[#e6e5e0] shrink-0 cursor-pointer hover:opacity-90">
                                                                        <img src="{{ $sub->evidenceUrl() }}" alt="Evidence {{ $item->title }}" class="h-full w-full object-cover">
                                                                    </button>
                                                                @endif
                                                                <div class="min-w-0 flex-1">
                                                                    <p class="font-semibold text-[#18181b]">
                                                                        {{ $sub->submitter?->name ?? 'Crew' }}
                                                                        @if($sub->run?->branch)
                                                                            <span class="text-[#71717a] font-normal">· {{ $sub->run->branch->name }}</span>
                                                                        @endif
                                                                    </p>
                                                                    <p class="text-[11px] text-[#71717a]">
                                                                        {{ $sub->submitted_at?->timezone($tz)->format('d M Y, H:i') }}
                                                                        @if($sub->notes)
                                                                            · "{{ $sub->notes }}"
                                                                        @endif
                                                                    </p>
                                                                </div>
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                @else
                                                    <p class="pl-7 text-[11px] font-medium text-amber-700">Belum dikerjakan pada tanggal ini.</p>
                                                @endif
                                            </div>

                                            <div class="shrink-0 pl-7 md:pl-0">
                                                <button type="button" @click="openItemHistory({{ $item->id }})"
                                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-[#e6e5e0] bg-white hover:bg-gray-50 text-xs font-semibold text-[#18181b] cursor-pointer">
                                                    <i class="fas fa-history text-[#df5826]"></i>
                                                    <span>Riwayat Item</span>
                                                </button>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </section>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- TAB 2: OWNER TEMPLATE MANAGER --}}
            <div x-show="activeTab === 'templates'" x-cloak class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                <form method="POST" :action="templateFormAction" class="lg:col-span-5 bg-white border border-[#e6e5e0] rounded-2xl p-5 space-y-4">
                    @csrf
                    <template x-if="editingTemplateId">
                        <input type="hidden" name="_method" value="PUT">
                    </template>
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-sm font-bold text-[#18181b]" x-text="editingTemplateId ? 'Edit Template Checklist' : 'Buat Template Checklist Baru'"></h2>
                        <button type="button" x-show="editingTemplateId" @click="resetTemplateForm()" class="text-xs font-semibold text-[#71717a] hover:text-[#18181b] cursor-pointer">
                            Batal Edit
                        </button>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-[#52525b] mb-1">Judul Checklist *</label>
                        <input type="text" name="title" x-model="draftTitle" required placeholder="Contoh: SOP Closing Outlet" class="w-full rounded-xl border-[#e6e5e0] text-xs">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-[#52525b] mb-1">Deskripsi (Opsional)</label>
                        <textarea name="description" x-model="draftDescription" rows="2" placeholder="Catatan singkat untuk crew..." class="w-full rounded-xl border-[#e6e5e0] text-xs"></textarea>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-[#52525b] mb-1">Frekuensi</label>
                            <select name="frequency" x-model="draftFrequency" class="w-full rounded-xl border-[#e6e5e0] text-xs bg-white">
                                <option value="DAILY">Harian (Reset Tiap Hari)</option>
                                <option value="WEEKLY">Mingguan</option>
                                <option value="ONCE">Sekali Pakai</option>
                            </select>
                        </div>
                        @if($allBranches->isNotEmpty())
                            <div>
                                <label class="block text-xs font-semibold text-[#52525b] mb-1">Target Outlet</label>
                                <select name="target_branch_id" x-model="draftBranchId" class="w-full rounded-xl border-[#e6e5e0] text-xs bg-white">
                                    <option value="">Semua Outlet</option>
                                    @foreach($allBranches as $b)
                                        <option value="{{ $b->id }}">{{ $b->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endif
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-[#52525b] mb-1">Target Role</label>
                        <div class="flex flex-wrap gap-2 text-xs">
                            <label class="inline-flex items-center gap-1.5 rounded-lg border border-[#e6e5e0] px-2.5 py-1.5 cursor-pointer">
                                <input type="checkbox" name="target_roles[]" value="all" x-model="draftRoles" class="rounded text-[#df5826]">
                                <span>Semua Role</span>
                            </label>
                            @foreach(['cashier' => 'Kasir', 'barista' => 'Barista', 'kitchen' => 'Dapur', 'warehouse' => 'Gudang', 'central_kitchen' => 'Central Kitchen'] as $rKey => $rLabel)
                                <label class="inline-flex items-center gap-1.5 rounded-lg border border-[#e6e5e0] px-2.5 py-1.5 cursor-pointer">
                                    <input type="checkbox" name="target_roles[]" value="{{ $rKey }}" x-model="draftRoles" class="rounded text-[#df5826]">
                                    <span>{{ $rLabel }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div class="border-t border-[#f0f0ee] pt-3 space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold text-[#18181b]">Daftar Item Tugas</span>
                            <button type="button" @click="addDraftItem()" class="text-xs font-semibold text-[#df5826] hover:underline cursor-pointer">+ Tambah Item</button>
                        </div>
                        <template x-for="(it, idx) in draftItems" :key="idx">
                            <div class="rounded-xl border border-[#e6e5e0] bg-[#fafaf9] p-3 space-y-2.5">
                                <input type="hidden" :name="'items[' + idx + '][id]'" :value="it.id || ''">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-[11px] font-bold text-[#71717a]" x-text="'Item #' + (idx + 1)"></span>
                                    <button type="button" x-show="draftItems.length > 1" @click="draftItems.splice(idx, 1)" class="text-[11px] text-red-600 hover:underline cursor-pointer">Hapus</button>
                                </div>
                                <input type="text" :name="'items[' + idx + '][title]'" x-model="it.title" required placeholder="Nama tugas (mis. Sesuaikan uang masuk & Petty Cash)" class="w-full rounded-lg border-[#e6e5e0] text-xs bg-white">
                                <input type="text" :name="'items[' + idx + '][instructions]'" x-model="it.instructions" placeholder="Instruksi singkat (opsional)" class="w-full rounded-lg border-[#e6e5e0] text-xs bg-white">
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 items-center">
                                    <div>
                                        <input type="hidden" :name="'items[' + idx + '][require_photo]'" :value="it.require_photo ? '1' : '0'">
                                        <button type="button" @click="it.require_photo = !it.require_photo"
                                                class="w-full py-1.5 px-2.5 rounded-lg border text-xs font-semibold flex items-center justify-center gap-1.5 transition cursor-pointer"
                                                :class="it.require_photo ? 'border-[#df5826] bg-[#fff6f0] text-[#df5826]' : 'border-[#e6e5e0] bg-white text-[#52525b]'">
                                            <i class="fas" :class="it.require_photo ? 'fa-camera' : 'fa-check-circle'"></i>
                                            <span x-text="it.require_photo ? 'Wajib Foto' : 'Tanpa Foto'"></span>
                                        </button>
                                    </div>
                                    <div>
                                        <select :name="'items[' + idx + '][action_route]'" x-model="it.action_route" class="w-full rounded-lg border-[#e6e5e0] text-xs bg-white py-1.5">
                                            <option value="">Tanpa Link Halaman</option>
                                            @foreach(\App\Models\ChecklistTemplateItem::actionOptions() as $aKey => $aOpt)
                                                <option value="{{ $aKey }}">Link: {{ $aOpt['label'] }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>

                    <button type="submit" class="w-full py-2.5 rounded-xl bg-[#df5826] hover:bg-[#c84a1d] text-white text-xs font-bold transition cursor-pointer"
                            x-text="editingTemplateId ? 'Simpan Perubahan Checklist' : 'Simpan Template Checklist'"></button>
                </form>

                <div class="lg:col-span-7 space-y-3">
                    @forelse($templates as $tpl)
                        <div class="bg-white border border-[#e6e5e0] rounded-2xl p-4 flex flex-wrap items-start justify-between gap-3">
                            <div class="space-y-1">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <h3 class="text-sm font-bold text-[#18181b]">{{ $tpl->title }}</h3>
                                    <span class="px-2 py-0.5 rounded-md text-[10px] font-bold {{ $tpl->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-gray-100 text-gray-500' }}">
                                        {{ $tpl->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                    <span class="px-2 py-0.5 rounded-md bg-gray-100 text-[10px] font-semibold text-[#52525b]">
                                        {{ $tpl->items->count() }} Item · {{ $tpl->targetBranch?->name ?? 'Semua Outlet' }}
                                    </span>
                                </div>
                                @if($tpl->description)
                                    <p class="text-xs text-[#71717a]">{{ $tpl->description }}</p>
                                @endif
                                <ul class="text-xs text-[#52525b] list-disc pl-4 pt-1 space-y-0.5">
                                    @foreach($tpl->items as $it)
                                        <li>
                                            {{ $it->title }}
                                            @if($it->require_photo)<span class="text-[10px] text-[#df5826]">(Wajib Foto)</span>@else<span class="text-[10px] text-emerald-700">(Tanpa Foto)</span>@endif
                                            @if($it->action_label)<span class="text-[10px] text-sky-700">· Link: {{ $it->action_label }}</span>@endif
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                            <div class="flex items-center gap-2">
                                <button type="button" @click='editTemplate(@json($tpl))' class="px-3 py-1.5 rounded-lg border border-[#e6e5e0] text-xs font-semibold hover:bg-gray-50 cursor-pointer">
                                    Edit
                                </button>
                                <form method="POST" action="{{ route('admin.checklists.templates.toggle', $tpl) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="px-3 py-1.5 rounded-lg border border-[#e6e5e0] text-xs font-semibold hover:bg-gray-50 cursor-pointer">
                                        {{ $tpl->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('admin.checklists.templates.destroy', $tpl) }}" onsubmit="return confirm('Hapus checklist ini beserta riwayatnya?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-3 py-1.5 rounded-lg border border-red-200 text-xs font-semibold text-red-600 hover:bg-red-50 cursor-pointer">
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <div class="bg-white border border-[#e6e5e0] rounded-2xl p-8 text-center text-xs text-[#71717a]">
                            Belum ada template checklist yang dibuat.
                        </div>
                    @endforelse
                </div>
            </div>
        @else
            {{-- OUTLET / CREW / STAFF TASK EXECUTION VIEW --}}
            @if($user->role === 'outlet' && !$activeCrew)
                <div class="rounded-2xl border border-amber-200 bg-amber-50 p-4 flex flex-wrap items-center justify-between gap-3 text-xs text-amber-900">
                    <div>
                        <p class="font-bold">Masuk sebagai Crew terlebih dahulu</p>
                        <p class="mt-0.5">Pilih akun Crew Anda sebelum mengerjakan checklist agar nama petugas &amp; foto evidence tercatat akurat.</p>
                    </div>
                    <a href="{{ route('admin.outlet.dashboard') }}" class="px-4 py-2 rounded-xl bg-[#df5826] text-white font-bold">
                        Masuk Crew
                    </a>
                </div>
            @endif

            @if($myTemplates->isEmpty())
                <div class="bg-white border border-[#e6e5e0] rounded-2xl p-10 text-center text-xs text-[#71717a]">
                    Belum ada checklist tugas aktif untuk outlet/role Anda hari ini.
                </div>
            @else
                <div class="space-y-5">
                    @foreach($myTemplates as $tpl)
                        @php
                            $run = $runsByTemplate->get($tpl->id);
                            $subsByItem = $run ? $run->submissions->keyBy('checklist_template_item_id') : collect();
                            $doneCount = $tpl->items->filter(fn ($it) => $subsByItem->has($it->id))->count();
                        @endphp
                        <section class="bg-white border border-[#e6e5e0] rounded-2xl overflow-hidden">
                            <div class="px-5 py-4 border-b border-[#f0f0ee] flex flex-wrap items-center justify-between gap-3 bg-[#fafaf9]">
                                <div>
                                    <h2 class="text-sm font-bold text-[#18181b]">{{ $tpl->title }}</h2>
                                    @if($tpl->description)
                                        <p class="text-xs text-[#71717a] mt-0.5">{{ $tpl->description }}</p>
                                    @endif
                                </div>
                                <span class="px-3 py-1 rounded-full text-xs font-bold {{ $doneCount === $tpl->items->count() ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-orange-50 text-[#df5826] border border-orange-200' }}">
                                    {{ $doneCount }} / {{ $tpl->items->count() }} Selesai
                                </span>
                            </div>

                            <div class="divide-y divide-[#f0f0ee]">
                                @foreach($tpl->items as $item)
                                    @php $sub = $subsByItem->get($item->id); @endphp
                                    <div class="p-4 sm:px-5 space-y-3" x-data="{ editing: {{ $sub ? 'false' : 'true' }} }">
                                        <div class="flex flex-wrap items-start justify-between gap-3">
                                            <div>
                                                <div class="flex items-center gap-2 flex-wrap">
                                                    <span class="inline-flex h-5 w-5 items-center justify-center rounded-full text-[10px] {{ $sub ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-100 text-gray-500' }}">
                                                        <i class="fas {{ $sub ? 'fa-check' : 'fa-circle' }}"></i>
                                                    </span>
                                                    <h3 class="text-sm font-bold text-[#18181b]">{{ $item->title }}</h3>
                                                    @if($item->require_photo)
                                                        <span class="px-2 py-0.5 rounded bg-orange-50 text-[#df5826] text-[10px] font-semibold">Wajib Foto</span>
                                                    @else
                                                        <span class="px-2 py-0.5 rounded bg-gray-100 text-[#52525b] text-[10px] font-semibold">Tanpa Foto</span>
                                                    @endif
                                                </div>
                                                @if($item->instructions)
                                                    <p class="text-xs text-[#71717a] pl-7 mt-0.5">{{ $item->instructions }}</p>
                                                @endif
                                            </div>
                                            <div class="flex items-center gap-2 flex-wrap">
                                                @if($item->actionUrl())
                                                    <a href="{{ $item->actionUrl() }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-[#df5826] bg-[#fff6f0] hover:bg-[#ffedd5] text-xs font-bold text-[#df5826] transition">
                                                        <span>Buka {{ $item->action_label }}</span>
                                                        <i class="fas fa-arrow-right text-[10px]"></i>
                                                    </a>
                                                @endif
                                                @if($sub)
                                                    <button type="button" @click="editing = !editing" class="text-xs font-semibold text-[#df5826] hover:underline cursor-pointer">
                                                        <span x-text="editing ? 'Batal' : 'Perbarui Evidence'"></span>
                                                    </button>
                                                @endif
                                            </div>
                                        </div>

                                        @if($sub)
                                            <div class="ml-7 flex flex-wrap items-center gap-3 rounded-xl border border-emerald-200 bg-emerald-50/40 p-3 text-xs">
                                                @if($sub->evidenceUrl())
                                                    <button type="button" @click="openLightbox(@js($sub->evidenceUrl()), @js($item->title))"
                                                            class="h-14 w-14 rounded-lg overflow-hidden border border-[#e6e5e0] shrink-0 cursor-pointer">
                                                        <img src="{{ $sub->evidenceUrl() }}" alt="Evidence" class="h-full w-full object-cover">
                                                    </button>
                                                @endif
                                                <div>
                                                    <p class="font-bold text-emerald-800">Selesai oleh {{ $sub->submitter?->name ?? 'Crew' }}</p>
                                                    <p class="text-[11px] text-[#71717a]">{{ $sub->submitted_at?->timezone($tz)->format('d M Y, H:i') }}</p>
                                                    @if($sub->notes)
                                                        <p class="text-xs text-[#18181b] mt-0.5">"{{ $sub->notes }}"</p>
                                                    @endif
                                                </div>
                                            </div>
                                        @endif

                                        @if($user->role !== 'outlet' || $activeCrew)
                                            <form x-show="editing" method="POST" action="{{ route('admin.checklists.items.submit', $item) }}" enctype="multipart/form-data"
                                                  class="ml-7 rounded-xl border border-[#e6e5e0] bg-[#fafaf9] p-3.5 grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                                                @csrf
                                                <div class="sm:col-span-5">
                                                    <label class="block text-[11px] font-semibold text-[#52525b] mb-1">
                                                        Foto Evidence {{ $item->require_photo && !$sub ? '*' : '(Opsional)' }}
                                                    </label>
                                                    <input type="file" name="photo" accept="image/*" capture="environment" {{ $item->require_photo && !$sub ? 'required' : '' }}
                                                           class="block w-full text-xs text-[#52525b] file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-white file:text-xs file:font-semibold file:text-[#18181b]">
                                                </div>
                                                <div class="sm:col-span-4">
                                                    <label class="block text-[11px] font-semibold text-[#52525b] mb-1">Catatan (Opsional)</label>
                                                    <input type="text" name="notes" value="{{ $sub?->notes }}" placeholder="Catatan pengerjaan..." class="w-full rounded-lg border-[#e6e5e0] text-xs bg-white">
                                                </div>
                                                <div class="sm:col-span-3">
                                                    <button type="submit" class="w-full py-2 px-3 rounded-lg bg-[#df5826] hover:bg-[#c84a1d] text-white text-xs font-bold transition cursor-pointer">
                                                        {{ $sub ? 'Simpan Perubahan' : 'Ceklis & Kirim' }}
                                                    </button>
                                                </div>
                                            </form>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </section>
                    @endforeach
                </div>
            @endif
        @endif
    </main>
</div></div>

{{-- PHOTO LIGHTBOX MODAL --}}
<div x-show="lightbox.open" x-cloak @keydown.escape.window="lightbox.open = false"
     class="fixed inset-0 z-50 flex items-center justify-center bg-black/75 p-4" @click.self="lightbox.open = false">
    <div class="relative max-w-2xl w-full bg-white rounded-2xl overflow-hidden shadow-2xl">
        <div class="px-4 py-3 border-b border-[#e6e5e0] flex items-center justify-between">
            <h3 class="text-sm font-bold text-[#18181b]" x-text="lightbox.title"></h3>
            <button type="button" @click="lightbox.open = false" class="p-1.5 text-gray-500 hover:text-black cursor-pointer">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="bg-black flex items-center justify-center max-h-[75vh]">
            <img :src="lightbox.url" alt="Evidence" class="max-h-[75vh] w-auto object-contain">
        </div>
    </div>
</div>

{{-- OWNER PER-ITEM HISTORY MODAL --}}
<div x-show="historyModal.open" x-cloak @keydown.escape.window="historyModal.open = false"
     class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4" @click.self="historyModal.open = false">
    <div class="bg-white rounded-2xl max-w-2xl w-full max-h-[85vh] flex flex-col overflow-hidden shadow-2xl">
        <div class="px-5 py-4 border-b border-[#e6e5e0] flex items-center justify-between">
            <div>
                <h3 class="text-sm font-bold text-[#18181b]" x-text="historyModal.item?.title || 'Riwayat Item'"></h3>
                <p class="text-xs text-[#71717a]" x-text="historyModal.item?.template_title || ''"></p>
            </div>
            <button type="button" @click="historyModal.open = false" class="p-1.5 text-gray-500 hover:text-black cursor-pointer">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="p-5 overflow-y-auto space-y-3 flex-1">
            <p x-show="historyModal.loading" class="text-xs text-[#71717a]">Memuat riwayat laporan item...</p>
            <p x-show="!historyModal.loading && historyModal.rows.length === 0" class="text-xs text-[#71717a]">Belum ada riwayat pengerjaan untuk item ini.</p>
            <template x-for="row in historyModal.rows" :key="row.id">
                <div class="rounded-xl border border-[#e6e5e0] p-3 flex items-center gap-3 text-xs">
                    <template x-if="row.evidence_url">
                        <button type="button" @click="openLightbox(row.evidence_url, historyModal.item?.title + ' (' + row.period_date + ')')"
                                class="h-14 w-14 rounded-lg overflow-hidden border border-[#e6e5e0] shrink-0 cursor-pointer">
                            <img :src="row.evidence_url" alt="Evidence" class="h-full w-full object-cover">
                        </button>
                    </template>
                    <div class="min-w-0 flex-1">
                        <p class="font-bold text-[#18181b]" x-text="row.period_date + ' · ' + row.branch_name"></p>
                        <p class="text-[#52525b]" x-text="row.crew_name + ' (' + row.crew_role + ') · ' + row.submitted_at"></p>
                        <p x-show="row.notes" class="text-[#71717a] mt-0.5" x-text="'Catatan: ' + row.notes"></p>
                    </div>
                </div>
            </template>
        </div>
    </div>
</div>

<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('checklistPage', (initialTab) => ({
        activeTab: initialTab || 'report',
        editingTemplateId: null,
        draftTitle: '',
        draftDescription: '',
        draftFrequency: 'DAILY',
        draftBranchId: '',
        draftRoles: ['all'],
        draftItems: [{ id: null, title: '', instructions: '', require_photo: true, action_route: '' }],
        lightbox: { open: false, url: '', title: '' },
        historyModal: { open: false, loading: false, item: null, rows: [] },
        get templateFormAction() {
            const base = this.editingTemplateId
                ? '/admin/checklists/templates/' + this.editingTemplateId
                : '/admin/checklists/templates';
            return window.oqariBranchUrl ? window.oqariBranchUrl(base) : base;
        },
        addDraftItem() {
            this.draftItems.push({ id: null, title: '', instructions: '', require_photo: true, action_route: '' });
        },
        editTemplate(tpl) {
            this.editingTemplateId = tpl.id;
            this.draftTitle = tpl.title || '';
            this.draftDescription = tpl.description || '';
            this.draftFrequency = tpl.frequency || 'DAILY';
            this.draftBranchId = tpl.target_branch_id ? String(tpl.target_branch_id) : '';
            this.draftRoles = Array.isArray(tpl.target_roles) && tpl.target_roles.length ? [...tpl.target_roles] : ['all'];
            this.draftItems = (tpl.items || []).map(it => ({
                id: it.id,
                title: it.title || '',
                instructions: it.instructions || '',
                require_photo: Boolean(it.require_photo),
                action_route: it.action_route || '',
            }));
            if (this.draftItems.length === 0) this.addDraftItem();
            this.activeTab = 'templates';
        },
        resetTemplateForm() {
            this.editingTemplateId = null;
            this.draftTitle = '';
            this.draftDescription = '';
            this.draftFrequency = 'DAILY';
            this.draftBranchId = '';
            this.draftRoles = ['all'];
            this.draftItems = [{ id: null, title: '', instructions: '', require_photo: true, action_route: '' }];
        },
        openLightbox(url, title) {
            this.lightbox = { open: true, url, title };
        },
        async openItemHistory(itemId) {
            this.historyModal = { open: true, loading: true, item: null, rows: [] };
            try {
                const url = window.oqariBranchUrl('/admin/checklists/items/' + itemId + '/history');
                const res = await fetch(url, { headers: { Accept: 'application/json' } });
                const data = await res.json();
                this.historyModal.item = data.item;
                this.historyModal.rows = data.history || [];
            } finally {
                this.historyModal.loading = false;
            }
        }
    }));
});
</script>
</body>
</html>
