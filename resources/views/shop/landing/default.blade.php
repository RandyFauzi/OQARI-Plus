<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $landing['headline'] }} — {{ $shop->name }}</title>
    <x-shop-favicon :shop="$shop" />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400;0,9..40,500;0,9..40,600;0,9..40,700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        [x-cloak] { display: none !important; }
        body { font-family: 'DM Sans', sans-serif; }
    </style>
</head>
@php
    $brandColor = $shop->primary_color ?: '#df5826';
    $hasFeedbackErrors = $errors->hasAny(['sender_name', 'sender_phone', 'message']);
@endphp
<body class="min-h-screen bg-[#f8f7f4] text-[#111827] antialiased"
      x-data="{ showFeedbackForm: @js($hasFeedbackErrors || session('feedback_success') !== null) }">

    <main class="mx-auto flex min-h-screen w-full max-w-xl flex-col justify-between px-4 py-8 sm:px-6 sm:py-12">
        <div class="space-y-6">
            {{-- Brand Card --}}
            <section class="overflow-hidden rounded-[24px] border border-[#e6e5e0] bg-white p-6 text-center shadow-[0_12px_36px_rgba(17,24,39,0.06)] sm:p-8">
                <div class="mx-auto mb-4 flex h-20 w-20 items-center justify-center overflow-hidden rounded-2xl border border-[#e6e5e0] bg-[#faf9f6] shadow-xs">
                    @if($shop->logo_url)
                        <img src="{{ $shop->logo_url }}" alt="{{ $shop->name }}" class="h-full w-full object-cover">
                    @else
                        <span class="text-2xl font-bold" style="color: {{ $brandColor }}">
                            {{ strtoupper(substr($shop->name, 0, 2)) }}
                        </span>
                    @endif
                </div>

                <h1 class="text-2xl font-bold tracking-tight text-[#111827] sm:text-3xl">
                    {{ $landing['headline'] }}
                </h1>
                <p class="mx-auto mt-2 max-w-md text-sm leading-relaxed text-[#53565a]">
                    {{ $landing['subheadline'] }}
                </p>

                @if(session('feedback_success'))
                    <div role="status" class="mt-5 flex items-center justify-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-semibold text-emerald-800">
                        <i class="fas fa-circle-check"></i>
                        <span>{{ session('feedback_success') }}</span>
                    </div>
                @endif

                {{-- 3 Main Action Buttons --}}
                <div class="mt-6 grid gap-3">
                    <a href="{{ $menuUrl }}"
                       class="flex h-12 w-full items-center justify-center gap-2.5 rounded-xl px-5 text-sm font-bold text-white shadow-sm transition hover:opacity-95 active:scale-[0.99]"
                       style="background-color: {{ $brandColor }};">
                        <i class="fas fa-utensils text-sm" aria-hidden="true"></i>
                        <span>{{ $landing['order_button_label'] }}</span>
                    </a>

                    <button type="button"
                            @click="showFeedbackForm = !showFeedbackForm; if (showFeedbackForm) $nextTick(() => document.getElementById('feedback-section')?.scrollIntoView({ behavior: 'smooth', block: 'nearest' }))"
                            class="flex h-12 w-full cursor-pointer items-center justify-center gap-2.5 rounded-xl border border-[#e6e5e0] bg-white px-5 text-sm font-bold text-[#111827] transition hover:border-[#d0cec7] hover:bg-[#faf9f6]">
                        <i class="fas fa-comment-dots text-sm" style="color: {{ $brandColor }}" aria-hidden="true"></i>
                        <span>{{ $landing['feedback_button_label'] }}</span>
                    </button>

                    <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer"
                       class="flex h-12 w-full items-center justify-center gap-2.5 rounded-xl border border-emerald-200 bg-emerald-50 px-5 text-sm font-bold text-emerald-800 transition hover:bg-emerald-100">
                        <i class="fab fa-whatsapp text-base text-emerald-600" aria-hidden="true"></i>
                        <span>{{ $landing['contact_button_label'] }}</span>
                    </a>
                </div>
            </section>

            {{-- Kritik & Saran Form --}}
            <section id="feedback-section" x-show="showFeedbackForm" x-cloak
                     class="rounded-[24px] border border-[#e6e5e0] bg-white p-6 shadow-[0_8px_24px_rgba(17,24,39,0.04)] sm:p-7">
                <div class="mb-4 flex items-center justify-between">
                    <div>
                        <h2 class="text-base font-bold text-[#111827]">Kirim Kritik &amp; Saran</h2>
                        <p class="text-xs text-[#7f837e]">Masukan Anda langsung diterima oleh tim {{ $shop->name }}.</p>
                    </div>
                    <button type="button" @click="showFeedbackForm = false" aria-label="Tutup form"
                            class="flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg text-[#7f837e] hover:bg-gray-100 hover:text-[#111827]">
                        <i class="fas fa-times text-xs"></i>
                    </button>
                </div>

                @if($hasFeedbackErrors)
                    <div role="alert" class="mb-4 rounded-xl border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs text-red-700">
                        <ul class="list-disc pl-4 space-y-0.5">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ $feedbackAction }}" class="space-y-4">
                    @csrf

                    <div>
                        <label for="feedback-sender-name" class="mb-1 block text-xs font-semibold text-[#111827]">
                            Nama Anda <span class="text-red-500">*</span>
                        </label>
                        <input id="feedback-sender-name" type="text" name="sender_name" value="{{ old('sender_name') }}" required maxlength="120"
                               placeholder="Contoh: Andi"
                               class="h-10 w-full rounded-xl border border-[#d8dce2] bg-[#faf9f6] px-3.5 text-sm text-[#111827] outline-none transition focus:border-[#df5826] focus:bg-white">
                    </div>

                    <div>
                        <label for="feedback-sender-phone" class="mb-1 block text-xs font-semibold text-[#111827]">
                            No. WhatsApp / HP <span class="font-normal text-[#7f837e]">(opsional)</span>
                        </label>
                        <input id="feedback-sender-phone" type="text" name="sender_phone" value="{{ old('sender_phone') }}" maxlength="30"
                               placeholder="Contoh: 08123456789"
                               class="h-10 w-full rounded-xl border border-[#d8dce2] bg-[#faf9f6] px-3.5 text-sm text-[#111827] outline-none transition focus:border-[#df5826] focus:bg-white">
                    </div>

                    @if($branches->isNotEmpty())
                        <div>
                            <label for="feedback-branch-id" class="mb-1 block text-xs font-semibold text-[#111827]">
                                Outlet <span class="font-normal text-[#7f837e]">(opsional)</span>
                            </label>
                            <select id="feedback-branch-id" name="branch_id"
                                    class="h-10 w-full rounded-xl border border-[#d8dce2] bg-[#faf9f6] px-3 text-sm text-[#111827] outline-none transition focus:border-[#df5826] focus:bg-white">
                                <option value="">Semua / Umum</option>
                                @foreach($branches as $branch)
                                    <option value="{{ $branch->id }}" @selected((string) old('branch_id') === (string) $branch->id)>{{ $branch->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <div>
                        <label for="feedback-message" class="mb-1 block text-xs font-semibold text-[#111827]">
                            Kritik &amp; Saran <span class="text-red-500">*</span>
                        </label>
                        <textarea id="feedback-message" name="message" rows="4" required maxlength="2000"
                                  placeholder="Tuliskan pengalaman, kritik, atau saran Anda di sini..."
                                  class="w-full rounded-xl border border-[#d8dce2] bg-[#faf9f6] p-3.5 text-sm text-[#111827] outline-none transition focus:border-[#df5826] focus:bg-white">{{ old('message') }}</textarea>
                    </div>

                    <button type="submit"
                            class="flex h-11 w-full cursor-pointer items-center justify-center gap-2 rounded-xl px-5 text-sm font-bold text-white shadow-sm transition hover:opacity-95"
                            style="background-color: {{ $brandColor }};">
                        <i class="fas fa-paper-plane text-xs" aria-hidden="true"></i>
                        <span>Kirim Kritik &amp; Saran</span>
                    </button>
                </form>
            </section>
        </div>

        <footer class="mt-8 flex items-center justify-between text-[11px] text-[#7f837e]">
            <span>&copy; {{ date('Y') }} {{ $shop->name }}</span>
            <a href="{{ route('login') }}" class="font-medium hover:text-[#111827] hover:underline">Login Staf</a>
        </footer>
    </main>
</body>
</html>
