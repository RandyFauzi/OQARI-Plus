@php
    $activeAnnouncements = \Illuminate\Support\Facades\Schema::hasTable('platform_announcements')
        ? \App\Models\PlatformAnnouncement::active()->latest()->take(2)->get()
        : collect();
@endphp

@if($activeAnnouncements->isNotEmpty())
    <div class="space-y-2">
        @foreach($activeAnnouncements as $announcement)
            @php
                $bannerClasses = match ($announcement->type) {
                    'warning' => 'border-amber-200 bg-amber-50 text-amber-900',
                    'success' => 'border-emerald-200 bg-emerald-50 text-emerald-900',
                    default => 'border-[#ffe0cb] bg-[#fff6f0] text-[#111827]',
                };
                $iconClasses = match ($announcement->type) {
                    'warning' => 'fa-triangle-exclamation text-amber-600',
                    'success' => 'fa-circle-check text-emerald-600',
                    default => 'fa-bullhorn text-[#df5826]',
                };
            @endphp
            <div class="flex items-start gap-3 rounded-[14px] border px-4 py-3 text-xs {{ $bannerClasses }}" role="status">
                <i class="fas {{ $iconClasses }} mt-0.5 text-sm shrink-0" aria-hidden="true"></i>
                <div class="min-w-0 flex-1">
                    <p class="font-bold">{{ $announcement->title }}</p>
                    <p class="mt-0.5 opacity-90">{{ $announcement->message }}</p>
                </div>
            </div>
        @endforeach
    </div>
@endif
