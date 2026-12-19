<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <meta name="description" content="{{ $landing['subheadline'] ?? 'Burgerkat — kenalan dengan Garuda, Jawara, dan Kentangkat. Bungkus Aja Bang!' }}" />
    <title>{{ $shop->name ?? 'Burgerkat' }} — Bungkus Aja Bang</title>
    <x-shop-favicon :shop="$shop" />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@600&family=Plus+Jakarta+Sans:wght@400..800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        :root {
            --color-kat-red: #d90f0f;
            --color-kat-gold: #ffc909;
            --color-kat-ink: #201813;
            --color-kat-cream: #fff7e7;
            --font-kat-sans: 'Plus Jakarta Sans', Arial, sans-serif;
            --font-figma-action: 'Inter', 'Plus Jakarta Sans', Arial, sans-serif;
        }

        html {
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
            scroll-behavior: smooth;
        }

        body.burgerkat-body {
            font-family: var(--font-kat-sans);
            background-color: var(--color-kat-cream);
            color: var(--color-kat-ink);
        }

        .bg-kat-red { background-color: var(--color-kat-red); }
        .bg-kat-gold { background-color: var(--color-kat-gold); }
        .bg-kat-ink { background-color: var(--color-kat-ink); }
        .bg-kat-cream { background-color: var(--color-kat-cream); }
        .text-kat-red { color: var(--color-kat-red); }
        .text-kat-gold { color: var(--color-kat-gold); }
        .text-kat-ink { color: var(--color-kat-ink); }
        .text-kat-cream { color: var(--color-kat-cream); }
        .border-kat-ink { border-color: var(--color-kat-ink); }
        .border-kat-cream\/45 { border-color: rgba(255, 247, 231, 0.45); }
        .border-kat-cream\/70 { border-color: rgba(255, 247, 231, 0.70); }
        .border-kat-cream\/20 { border-color: rgba(255, 247, 231, 0.20); }
        .border-kat-ink\/20 { border-color: rgba(32, 24, 19, 0.20); }
        .border-kat-ink\/30 { border-color: rgba(32, 24, 19, 0.30); }
        .text-kat-cream\/45 { color: rgba(255, 247, 231, 0.45); }
        .font-display { font-family: var(--font-kat-sans); font-weight: 800; }
        .font-figma-action { font-family: var(--font-figma-action); font-weight: 600; }

        .kat-control-btn {
            display: grid;
            width: 2.75rem;
            height: 2.75rem;
            place-items: center;
            border-radius: 9999px;
            border: 1px solid rgba(255, 247, 231, 0.70);
            color: var(--color-kat-cream);
            transition: background-color 150ms ease, color 150ms ease;
            cursor: pointer;
        }
        .kat-control-btn:hover {
            background-color: var(--color-kat-cream);
            color: var(--color-kat-ink);
        }

        .kat-rings::before,
        .kat-rings::after {
            content: '';
            position: absolute;
            border-radius: 50%;
            border: 1px solid rgba(255, 247, 231, 0.20);
        }
        .kat-rings::before { inset: 8%; }
        .kat-rings::after { inset: 17%; }

        .kat-carousel-slide {
            transition: transform 1240ms cubic-bezier(.22, 1, .34, 1), opacity 440ms linear;
        }

        @keyframes arrive {
            from { opacity: 0; transform: translateY(16px); }
            to { opacity: 1; transform: translateY(0); }
        }
        @keyframes arrive-scale {
            from { opacity: 0; transform: translateY(12px) scale(0.95); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }
        @keyframes arrive-down {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        @keyframes stamp-in {
            0% { opacity: 0; transform: rotate(12deg) scale(0.6); }
            70% { opacity: 1; transform: rotate(12deg) scale(1.06); }
            100% { opacity: 1; transform: rotate(12deg) scale(1); }
        }
        @keyframes marquee {
            to { transform: translateX(-50%); }
        }
        @keyframes float-stamp {
            0%, 100% { transform: rotate(12deg) translateY(0); }
            50% { transform: rotate(12deg) translateY(-6px); }
        }

        .kat-enter {
            animation: arrive 560ms cubic-bezier(.22, 1, .34, 1) both;
            animation-delay: var(--kat-delay, 0ms);
            will-change: transform, opacity;
        }
        .kat-enter-scale {
            animation: arrive-scale 620ms cubic-bezier(.22, 1, .34, 1) both;
            animation-delay: var(--kat-delay, 0ms);
            will-change: transform, opacity;
        }
        .kat-enter-down {
            animation: arrive-down 480ms cubic-bezier(.22, 1, .34, 1) both;
            animation-delay: var(--kat-delay, 0ms);
            will-change: transform, opacity;
        }
        .kat-btn-tactile {
            transition: transform 180ms cubic-bezier(.22, 1, .34, 1), filter 180ms ease;
        }
        .kat-btn-tactile:hover {
            transform: translateY(-2px);
            filter: drop-shadow(0 6px 10px rgba(32, 24, 19, 0.14));
        }
        .kat-btn-tactile:active {
            transform: translateY(1px) scale(0.98);
        }

        .animate-stamp {
            animation:
                stamp-in 600ms cubic-bezier(.22, 1, .34, 1) 460ms both,
                float-stamp 5s ease-in-out 1060ms infinite;
        }
        .animate-marquee {
            animation: marquee 28s linear infinite;
        }
        .animate-marquee:hover {
            animation-play-state: paused;
        }

        dialog.kat-dialog[open] {
            animation: arrive-scale 260ms cubic-bezier(.22, 1, .34, 1) both;
        }
        dialog.kat-dialog::backdrop {
            background: rgba(0, 0, 0, 0.65);
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                animation-duration: 0.01ms !important;
                animation-iteration-count: 1 !important;
                scroll-behavior: auto !important;
                transition-duration: 0.01ms !important;
            }
        }
    </style>
</head>
<body class="burgerkat-body">
@php
    $assetBase = asset('assets/burgerkat');
    $patternUrl = $assetBase . '/76c4972e5f5b1219.png';
    $items = [
        [
            'name' => 'Garuda',
            'display' => 'GARUDA',
            'image' => '3aa1114e7bf9e844.png',
            'optimizedImage' => null,
            'frame' => [2048, 154, 452, 1685, 1141],
            'tags' => [['🐓', 'Sang Raja Ayam'], ['😋', 'Gurih Bikin Nagih']],
        ],
        [
            'name' => 'Jawara Sultan',
            'display' => 'SULTAN',
            'image' => 'fc82b3f5bbf8ef25.png',
            'optimizedImage' => null,
            'frame' => [2048, 185, 385, 1636, 1382],
            'tags' => [['🔥', 'Favorit Semua'], ['👑', 'Juara Bertahan']],
        ],
        [
            'name' => 'Jawara Keju',
            'display' => 'JAWARA KEJU',
            'image' => '2a308c3f90bea841.png',
            'optimizedImage' => null,
            'frame' => [2048, 73, 855, 1906, 1322],
            'tags' => [['🧀', 'Keju Lumer'], ['🤤', 'Bikin Meleleh']],
        ],
        [
            'name' => 'Kentangkat',
            'display' => 'KENTANGKAT',
            'image' => '4824600e1c163f38.png',
            'optimizedImage' => null,
            'frame' => [2048, 433, 113, 1218, 1815],
            'tags' => [['🍟', 'Kriuknya Juara'], ['💥', 'Porsi Mantap']],
        ],
        [
            'name' => 'Garuda Keju',
            'display' => 'GARUDA KEJU',
            'image' => 'a6af1fcf090c295c.png',
            'optimizedImage' => 'garuda-keju.webp',
            'frame' => [2048, 170, 367, 1764, 1329],
            'tags' => [['🐔', 'Ayamnya Juara'], ['🤤', 'Gurih & Creamy']],
        ],
    ];
    $marqueeWords = ['Bungkus Aja Bang!', 'Ayam Crispy', 'Keju Lumer', 'Burgerkat', 'Bungkus Aja Bang!', 'Ayam Crispy', 'Keju Lumer', 'Burgerkat'];
@endphp

<div id="atas" class="bg-kat-cream text-kat-ink min-h-screen flex flex-col">
    <a href="#utama" class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50 focus:bg-kat-gold focus:p-3">Lewati ke konten</a>

    {{-- HEADER --}}
    <header class="relative z-40 border-b border-kat-ink/20">
        <div class="mx-auto flex min-h-[77px] max-w-[1520px] items-center justify-between gap-2 px-4 py-1.5 sm:min-h-[79px] sm:px-10 lg:px-[5%]">
            <a href="#atas" aria-label="{{ $shop->name ?? 'Burgerkat' }} — ke atas" style="--kat-delay: 40ms;" class="kat-enter-down kat-btn-tactile flex h-[49px] w-[clamp(105px,36vw,148px)] shrink-0 items-center overflow-hidden sm:w-[178px]">
                <img src="{{ $assetBase }}/88ea4dfbfec8c514.png" alt="{{ $shop->name ?? 'Burgerkat' }} — Bungkus Aja Bang" class="relative left-[-6%] w-[86%] max-w-none shrink-0 sm:w-[124%]" />
            </a>
            <div class="flex min-w-0 justify-end">
                <button
                    type="button"
                    data-node-id="7:74"
                    aria-label="Saran & Keluhan"
                    aria-haspopup="dialog"
                    onclick="katOpenDialog('feedback')"
                    style="--kat-delay: 100ms;"
                    class="kat-enter-down kat-btn-tactile inline-grid min-h-11 max-w-full shrink-0 place-items-center cursor-pointer"
                >
                    <img src="{{ $assetBase }}/saran-keluhan.png" alt="Saran & Keluhan" width="197" height="66" decoding="sync" class="block h-auto max-w-full w-[112px] sm:w-[136px]" />
                </button>
            </div>
        </div>
    </header>

    {{-- MAIN HERO & MARQUEE --}}
    <main id="utama" class="flex-1">
        @if(session('feedback_success'))
            <div class="mx-auto max-w-[1520px] px-4 pt-4 sm:px-10 lg:px-[5%]">
                <div class="border-2 border-kat-ink bg-kat-gold px-4 py-3 text-sm font-bold text-kat-ink shadow-[3px_4px_0_#201813]" role="status">
                    {{ session('feedback_success') }}
                </div>
            </div>
        @endif

        <section id="menu" aria-labelledby="hero-title" class="mx-auto grid max-w-[1780px] scroll-mt-24 lg:min-h-[clamp(590px,45vw,755px)] lg:grid-cols-[.89fr_1.11fr]">
            {{-- LEFT COLUMN --}}
            <div class="relative isolate flex h-full min-w-0 flex-col items-start justify-center px-5 pt-10 pb-9 sm:px-10 lg:pr-3 lg:pl-[min(5.2vw,92px)]">
                <div aria-hidden="true" class="pointer-events-none absolute inset-0 -z-10 opacity-[.055] mix-blend-multiply" style="background-image: url('{{ $patternUrl }}'); background-size: 530px; background-position: center;"></div>

                <p style="--kat-delay: 80ms;" class="kat-enter mb-4 inline-flex items-center gap-2 text-sm font-bold tracking-[.13em] text-kat-red sm:mb-6">
                    <svg viewBox="0 0 32 32" fill="currentColor" class="w-4 h-4" aria-hidden="true"><path d="M16 0 18.8 10.2 27.3 4.7 21.8 13.2 32 16 21.8 18.8 27.3 27.3 18.8 21.8 16 32 13.2 21.8 4.7 27.3 10.2 18.8 0 16 10.2 13.2 4.7 4.7 13.2 10.2Z" /></svg>
                    BUNGKUS AJA BANG
                </p>

                <h1 id="hero-title" style="--kat-delay: 160ms;" class="kat-enter-scale w-[444px] max-w-full font-display text-[clamp(2rem,10vw,4rem)] leading-[.9] font-extrabold tracking-[-.065em]">100%<span class="text-kat-red">DAGING ASLI</span></h1>

                <p style="--kat-delay: 240ms;" class="kat-enter mt-5 max-w-[463px] text-base leading-relaxed sm:mt-7 sm:text-lg">
                    Ayam crispy, patty juicy, dan keju lumer. Kenalan sama para jawara {{ $shop->name ?? 'Burgerkat' }}.
                </p>

                <div data-node-id="7:61" style="--kat-delay: 320ms;" class="kat-enter relative inset-0 mt-6 flex w-[447px] max-w-full flex-row flex-nowrap items-center justify-start gap-x-[7px] sm:mt-8">
                    <button
                        type="button"
                        data-node-id="7:62"
                        aria-label="Pesan Sekarang"
                        aria-haspopup="dialog"
                        onclick="katOpenDialog('order')"
                        class="kat-btn-tactile inline-grid min-h-11 min-w-0 shrink place-items-center cursor-pointer"
                    >
                        <img src="{{ $assetBase }}/pesan-sekarang.png" alt="Pesan Sekarang" width="230" height="68" decoding="sync" class="block h-auto max-w-full w-[min(44vw,166px)] sm:w-[230px]" />
                    </button>

                    <button
                        type="button"
                        data-node-id="7:66"
                        aria-label="Hubungi Kami"
                        aria-haspopup="dialog"
                        onclick="katOpenDialog('contact')"
                        class="kat-btn-tactile inline-grid min-h-11 min-w-0 max-w-[120%] shrink place-items-center cursor-pointer"
                    >
                        <img src="{{ $assetBase }}/hubungi-kami.png" alt="Hubungi Kami" width="211" height="68" decoding="sync" class="block h-auto max-w-full w-[min(40.4vw,152px)] sm:w-[211px]" />
                    </button>
                </div>
            </div>

            {{-- RIGHT COLUMN: HERO CAROUSEL --}}
            <div
                id="kat-carousel"
                role="region"
                aria-roledescription="carousel"
                aria-label="Menu pilihan Burgerkat"
                style="--kat-delay: 120ms;"
                class="kat-enter-scale relative isolate flex min-h-[385px] flex-col overflow-hidden bg-kat-red text-kat-cream sm:min-h-[480px] lg:min-h-0"
            >
                <div aria-hidden="true" class="pointer-events-none absolute inset-0 opacity-10 mix-blend-multiply" style="background-image: url('{{ $patternUrl }}'); background-size: 630px; background-position: center;"></div>
                <div aria-hidden="true" class="kat-rings pointer-events-none absolute inset-[9%_10%_17%] rounded-[50%] border border-kat-cream/20"></div>
                <div aria-hidden="true" class="absolute top-4 left-5 flex items-center gap-2 text-xs font-bold tracking-[.16em] sm:top-6 sm:left-7">
                    <span class="w-2 h-2 rounded-full bg-kat-gold"></span> BURGERKAT ORIGINALS
                </div>

                <div class="relative flex-1" style="height: 100%;">
                    @foreach($items as $index => $item)
                        @php
                            [$sourceWidth, $left, $top, $width, $height] = $item['frame'];
                            $isFries = $item['name'] === 'Kentangkat';
                            $imgFile = $item['optimizedImage'] ?: $item['image'];
                            $offset = (($index - 0 + 7) % count($items)) - 2;
                        @endphp
                        <div
                            data-kat-slide="{{ $index }}"
                            aria-hidden="{{ $index !== 0 ? 'true' : 'false' }}"
                            class="kat-carousel-slide pointer-events-none absolute inset-0 grid place-items-center"
                            style="transform: translateX({{ $offset * 24 }}%) scale({{ $index === 0 ? 1 : 0.84 }}); opacity: {{ $index === 0 ? 1 : 0 }}; z-index: {{ $index === 0 ? 1 : 0 }};"
                        >
                            <p aria-hidden="true" class="absolute inset-x-2 top-[12%] text-center font-display text-[clamp(1.9rem,9vw,7rem)] leading-none tracking-[-.065em] whitespace-nowrap text-kat-cream/45 lg:text-[clamp(2rem,5.9vw,7rem)]">
                                {{ $item['display'] }}
                            </p>
                            <div class="absolute top-[61%] left-1/2 w-[69%] -translate-x-1/2 rotate-[-9deg] opacity-80">
                                <img src="{{ $assetBase }}/17df6dd68d5f8b7e.svg" alt="" class="w-full" />
                            </div>
                            <div style="--kat-delay: 260ms;" class="kat-enter-scale relative z-10 mt-[8%] w-[74%] max-w-[570px] sm:w-[72%]">
                                <div class="{{ $isFries ? 'mx-auto w-[59%] -rotate-90' : 'w-full' }}">
                                    <div class="relative" style="aspect-ratio: {{ $width }} / {{ $height }};">
                                        <img
                                            src="{{ $assetBase }}/{{ $imgFile }}"
                                            alt="{{ $item['name'] }}"
                                            draggable="false"
                                            onerror="this.onerror=null;this.src='{{ $assetBase }}/{{ $item['image'] }}';"
                                            class="pointer-events-none absolute max-w-none drop-shadow-[0_15px_16px_#35140450]"
                                            style="left: {{ (-$left / $width) * 100 }}%; top: {{ (-$top / $height) * 100 }}%; width: {{ ($sourceWidth / $width) * 100 }}%;"
                                        />
                                    </div>
                                </div>
                            </div>
                            <div class="pointer-events-none absolute inset-0 z-20">
                                @foreach($item['tags'] as $tIdx => [$emoji, $tagText])
                                    <span class="absolute bg-kat-ink px-2 py-1.5 text-xs font-bold whitespace-nowrap text-white uppercase sm:px-3 sm:text-sm {{ $tIdx === 0 ? 'top-[25%] left-[4%] rotate-4 sm:left-[2%]' : 'right-[3%] bottom-[22%] -rotate-6 sm:right-[4%]' }}">
                                        <span aria-hidden="true" class="mr-1">{{ $emoji }}</span>{{ $tagText }}
                                    </span>
                                @endforeach
                            </div>
                        </div>
                    @endforeach

                    {{-- STAMP --}}
                    <div aria-hidden="true" class="animate-stamp absolute top-[5%] right-[6%] z-30 grid aspect-square w-[min(23%,105px)] place-content-center rounded-full border-2 border-kat-ink bg-kat-gold p-1 text-center text-kat-ink shadow-[3px_4px_0_#201813]">
                        <svg viewBox="0 0 32 32" fill="currentColor" class="mx-auto mb-0.5 w-3 h-3 sm:w-4 sm:h-4" aria-hidden="true"><path d="M16 0 18.8 10.2 27.3 4.7 21.8 13.2 32 16 21.8 18.8 27.3 27.3 18.8 21.8 16 32 13.2 21.8 4.7 27.3 10.2 18.8 0 16 10.2 13.2 4.7 4.7 13.2 10.2Z" /></svg>
                        <span class="font-display text-xs leading-tight tracking-tight sm:text-sm">BUNGKUS<br />AJA BANG!</span>
                    </div>
                </div>

                {{-- CAROUSEL CONTROLS --}}
                <div style="--kat-delay: 360ms;" class="kat-enter relative z-30 mx-4 flex min-h-[76px] flex-wrap items-center justify-between gap-x-2 gap-y-1 border-t border-kat-cream/45 py-2 sm:mx-7">
                    <div id="kat-carousel-status" aria-live="off" class="flex items-baseline gap-2 sm:gap-3">
                        <span id="kat-slide-number" class="text-xs font-bold tabular-nums text-kat-gold">01 / 05</span>
                        <span id="kat-slide-name" class="font-display text-base tracking-tight uppercase sm:text-2xl">Garuda</span>
                    </div>
                    <div class="flex shrink-0 items-center gap-1.5 sm:gap-2">
                        <button type="button" id="kat-toggle-play" class="kat-control-btn" aria-label="Jeda putar otomatis">
                            <svg id="kat-icon-pause" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="w-5 h-5" aria-hidden="true"><path d="M9 5v14m6-14v14" /></svg>
                            <svg id="kat-icon-play" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="hidden w-5 h-5" aria-hidden="true"><path d="m9 5 11 7-11 7z" /></svg>
                        </button>
                        <button type="button" id="kat-prev-slide" class="kat-control-btn" aria-label="Menu sebelumnya">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="w-5 h-5" aria-hidden="true"><path d="M19 12H5m7-7-7 7 7 7" /></svg>
                        </button>
                        <button type="button" id="kat-next-slide" class="kat-control-btn" aria-label="Menu berikutnya">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="w-5 h-5" aria-hidden="true"><path d="M5 12h14m-7-7 7 7-7 7" /></svg>
                        </button>
                    </div>
                </div>
            </div>
        </section>

        {{-- GOLD MARQUEE STRIP --}}
        <div style="--kat-delay: 420ms;" class="kat-enter overflow-hidden border-y-2 border-kat-ink bg-kat-gold">
            <div class="flex w-max items-center py-3 animate-marquee">
                @for($g = 0; $g < 2; $g++)
                    <div @if($g === 1) aria-hidden="true" @endif class="flex shrink-0 items-center gap-5 pr-5 sm:gap-8 sm:pr-8">
                        @foreach($marqueeWords as $word)
                            <div class="flex items-center gap-5 whitespace-nowrap sm:gap-8">
                                <span class="font-display text-xl uppercase sm:text-[1.65rem]">{{ $word }}</span>
                                <svg viewBox="0 0 32 32" fill="currentColor" class="w-4 h-4 text-kat-red sm:w-5 sm:h-5" aria-hidden="true"><path d="M16 0 18.8 10.2 27.3 4.7 21.8 13.2 32 16 21.8 18.8 27.3 27.3 18.8 21.8 16 32 13.2 21.8 4.7 27.3 10.2 18.8 0 16 10.2 13.2 4.7 4.7 13.2 10.2Z" /></svg>
                            </div>
                        @endforeach
                    </div>
                @endfor
            </div>
        </div>
    </main>

    <footer class="bg-kat-cream px-5 py-4 text-xs sm:px-10 sm:text-sm lg:px-[5%]">
        <div class="mx-auto flex max-w-[1520px] items-center justify-between gap-4" style="color: rgba(32, 24, 19, 0.68);">
            <span>&copy; {{ date('Y') }} {{ $shop->name ?? 'Burgerkat' }} &middot; Powered by OQARI</span>
            <a href="{{ route('login') }}" class="inline-flex min-h-10 items-center rounded-md border border-kat-ink/20 px-3.5 py-1.5 font-semibold transition-colors hover:border-kat-ink hover:bg-kat-gold hover:text-kat-ink">Login Staf</a>
        </div>
    </footer>
</div>

{{-- DIALOG: PESAN SEKARANG --}}
<dialog id="kat-dialog-order" aria-labelledby="kat-dialog-order-title" class="kat-dialog fixed inset-0 m-auto max-h-[90dvh] w-[calc(100%-2rem)] max-w-[490px] overflow-auto border-2 border-kat-ink bg-kat-cream p-5 text-kat-ink shadow-[6px_7px_0_#d90f0f] sm:p-7">
    <div class="mb-4 flex items-start justify-between gap-3">
        <h2 id="kat-dialog-order-title" class="font-display text-2xl leading-tight tracking-tight sm:text-3xl">Pesan Sekarang</h2>
        <button type="button" aria-label="Tutup" onclick="document.getElementById('kat-dialog-order').close()" class="grid w-11 h-11 shrink-0 place-items-center rounded-full border border-kat-ink hover:bg-kat-gold cursor-pointer">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="w-5 h-5" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18" /></svg>
        </button>
    </div>

    @if($branches->isNotEmpty())
        <p class="mb-4 text-sm leading-relaxed">Pilih outlet terdekat untuk langsung melihat menu &amp; pesan online:</p>
        <div class="grid gap-2.5 mb-4">
            @foreach($branches as $branch)
                @php
                    $branchOrderUrl = $isCustomDomain
                        ? route('custom-domain.branch.menu', $branch->slug)
                        : route('shop.branch.menu', ['slug' => $shop->slug, 'branchSlug' => $branch->slug]);
                @endphp
                <a href="{{ $branchOrderUrl }}" class="flex items-center justify-between border-2 border-kat-ink bg-white px-4 py-3 text-sm font-bold text-kat-ink shadow-[3px_4px_0_#201813] transition hover:bg-kat-gold">
                    <span>{{ $branch->name }}</span>
                    <span class="text-xs font-extrabold uppercase text-kat-red">Buka Menu &rarr;</span>
                </a>
            @endforeach
        </div>
    @else
        <p class="mb-5 text-sm leading-relaxed">Langsung buka halaman menu resmi {{ $shop->name ?? 'Burgerkat' }} untuk pilih menu dan checkout.</p>
        <a href="{{ $menuUrl }}" class="inline-flex w-full items-center justify-center border-2 border-kat-ink bg-kat-red px-5 py-3.5 text-sm font-extrabold uppercase tracking-wide text-white shadow-[4px_5px_0_#201813] transition hover:bg-kat-ink">
            Buka Menu &amp; Pesan &rarr;
        </a>
    @endif
</dialog>

{{-- DIALOG: HUBUNGI KAMI --}}
<dialog id="kat-dialog-contact" aria-labelledby="kat-dialog-contact-title" class="kat-dialog fixed inset-0 m-auto max-h-[90dvh] w-[calc(100%-2rem)] max-w-[490px] overflow-auto border-2 border-kat-ink bg-kat-cream p-5 text-kat-ink shadow-[6px_7px_0_#d90f0f] sm:p-7">
    <div class="mb-4 flex items-start justify-between gap-3">
        <h2 id="kat-dialog-contact-title" class="font-display text-2xl leading-tight tracking-tight sm:text-3xl">Hubungi Kami</h2>
        <button type="button" aria-label="Tutup" onclick="document.getElementById('kat-dialog-contact').close()" class="grid w-11 h-11 shrink-0 place-items-center rounded-full border border-kat-ink hover:bg-kat-gold cursor-pointer">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="w-5 h-5" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18" /></svg>
        </button>
    </div>
    <p class="mb-5 text-sm leading-relaxed">Ada pertanyaan soal pesanan, promo, atau kemitraan? Langsung chat admin resmi {{ $shop->name ?? 'Burgerkat' }} via WhatsApp.</p>
    <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer" class="inline-flex w-full items-center justify-center border-2 border-kat-ink bg-kat-gold px-5 py-3.5 text-sm font-extrabold uppercase tracking-wide text-kat-ink shadow-[4px_5px_0_#201813] transition hover:bg-white">
        Chat WhatsApp Admin &rarr;
    </a>
</dialog>

{{-- DIALOG: SARAN & KELUHAN --}}
<dialog id="kat-dialog-feedback" aria-labelledby="kat-dialog-feedback-title" class="kat-dialog fixed inset-0 m-auto max-h-[90dvh] w-[calc(100%-2rem)] max-w-[490px] overflow-auto border-2 border-kat-ink bg-kat-cream p-5 text-kat-ink shadow-[6px_7px_0_#d90f0f] sm:p-7">
    <div class="mb-4 flex items-start justify-between gap-3">
        <h2 id="kat-dialog-feedback-title" class="font-display text-2xl leading-tight tracking-tight sm:text-3xl">Saran &amp; Keluhan</h2>
        <button type="button" aria-label="Tutup" onclick="document.getElementById('kat-dialog-feedback').close()" class="grid w-11 h-11 shrink-0 place-items-center rounded-full border border-kat-ink hover:bg-kat-gold cursor-pointer">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="w-5 h-5" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18" /></svg>
        </button>
    </div>
    <p class="mb-4 text-sm leading-relaxed">Masukanmu langsung masuk ke dashboard manajemen {{ $shop->name ?? 'Burgerkat' }}.</p>

    <form id="kat-feedback-form" method="POST" action="{{ $feedbackAction }}" class="space-y-3">
        @csrf
        <label class="grid gap-1 text-sm font-bold">
            Nama <span class="text-kat-red">*</span>
            <input type="text" name="sender_name" required maxlength="120" value="{{ old('sender_name') }}" class="min-h-11 border border-kat-ink bg-white px-3 font-normal" placeholder="Nama kamu…" />
        </label>

        <label class="grid gap-1 text-sm font-bold">
            No. WhatsApp (Opsional)
            <input type="text" name="sender_phone" maxlength="30" value="{{ old('sender_phone') }}" class="min-h-11 border border-kat-ink bg-white px-3 font-normal" placeholder="08xxxxxxxxxx" />
        </label>

        @if($branches->isNotEmpty())
            <label class="grid gap-1 text-sm font-bold">
                Outlet (Opsional)
                <select name="branch_id" class="min-h-11 border border-kat-ink bg-white px-2 font-normal">
                    <option value="">Umum / Semua Outlet</option>
                    @foreach($branches as $branch)
                        <option value="{{ $branch->id }}">{{ $branch->name }}</option>
                    @endforeach
                </select>
            </label>
        @endif

        <label class="grid gap-1 text-sm font-bold">
            Pesan <span class="text-kat-red">*</span>
            <textarea name="message" required maxlength="1500" rows="4" class="border border-kat-ink bg-white p-3 font-normal" placeholder="Tulis saran atau keluhanmu di sini…">{{ old('message') }}</textarea>
        </label>

        <p id="kat-feedback-status" role="status" class="min-h-5 text-sm font-bold"></p>

        <button type="submit" id="kat-feedback-submit" class="inline-flex w-full items-center justify-center border-2 border-kat-ink bg-kat-red px-5 py-3 text-sm font-extrabold uppercase tracking-wide text-white shadow-[4px_5px_0_#201813] transition hover:bg-kat-ink cursor-pointer">
            Kirim Masukan
        </button>
    </form>
</dialog>

<script>
    (function () {
        const slidesData = @js(array_map(fn ($item) => [
            'name' => $item['name'] === 'Jawara Sultan' ? 'Sultan' : $item['name'],
        ], $items));

        const total = slidesData.length;
        const slides = Array.from(document.querySelectorAll('[data-kat-slide]'));
        const slideNumberEl = document.getElementById('kat-slide-number');
        const slideNameEl = document.getElementById('kat-slide-name');
        const statusEl = document.getElementById('kat-carousel-status');
        const carouselEl = document.getElementById('kat-carousel');
        const toggleBtn = document.getElementById('kat-toggle-play');
        const pauseIcon = document.getElementById('kat-icon-pause');
        const playIcon = document.getElementById('kat-icon-play');

        let active = 0;
        let playing = !window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        let hovering = false;
        let focused = false;
        let visible = true;
        let timer = null;

        function renderCarousel() {
            slides.forEach((slide, i) => {
                const offset = ((i - active + 7) % total) - 2;
                const isActive = offset === 0;
                slide.style.transform = `translateX(${offset * 24}%) scale(${isActive ? 1 : 0.84})`;
                slide.style.opacity = isActive ? '1' : '0';
                slide.style.zIndex = isActive ? '1' : '0';
                slide.setAttribute('aria-hidden', isActive ? 'false' : 'true');
            });

            slideNumberEl.textContent = String(active + 1).padStart(2, '0') + ' / ' + String(total).padStart(2, '0');
            slideNameEl.textContent = slidesData[active].name;
            const running = playing && visible && !hovering && !focused;
            statusEl.setAttribute('aria-live', running ? 'off' : 'polite');
        }

        function scheduleNext() {
            if (timer) {
                window.clearTimeout(timer);
                timer = null;
            }
            const running = playing && visible && !hovering && !focused;
            if (!running) {
                return;
            }
            timer = window.setTimeout(() => {
                active = (active + 1) % total;
                renderCarousel();
                scheduleNext();
            }, 2640);
        }

        function step(dir) {
            active = (active + dir + total) % total;
            renderCarousel();
            scheduleNext();
        }

        function syncPlayButton() {
            if (playing) {
                pauseIcon.classList.remove('hidden');
                playIcon.classList.add('hidden');
                toggleBtn.setAttribute('aria-label', 'Jeda putar otomatis');
            } else {
                pauseIcon.classList.add('hidden');
                playIcon.classList.remove('hidden');
                toggleBtn.setAttribute('aria-label', 'Aktifkan putar otomatis');
            }
        }

        toggleBtn.addEventListener('click', () => {
            playing = !playing;
            syncPlayButton();
            renderCarousel();
            scheduleNext();
        });
        document.getElementById('kat-prev-slide').addEventListener('click', () => step(-1));
        document.getElementById('kat-next-slide').addEventListener('click', () => step(1));

        carouselEl.addEventListener('mouseenter', () => { hovering = true; scheduleNext(); });
        carouselEl.addEventListener('mouseleave', () => { hovering = false; scheduleNext(); });
        carouselEl.addEventListener('focusin', () => { focused = true; scheduleNext(); });
        carouselEl.addEventListener('focusout', (e) => {
            if (!carouselEl.contains(e.relatedTarget)) {
                focused = false;
                scheduleNext();
            }
        });

        if ('IntersectionObserver' in window) {
            const observer = new IntersectionObserver(([entry]) => {
                visible = entry.isIntersecting;
                scheduleNext();
            }, { threshold: 0.2 });
            observer.observe(carouselEl);
        }

        syncPlayButton();
        renderCarousel();
        scheduleNext();

        window.katOpenDialog = function (mode) {
            const el = document.getElementById('kat-dialog-' + mode);
            if (el && typeof el.showModal === 'function') {
                el.showModal();
            }
        };

        const feedbackForm = document.getElementById('kat-feedback-form');
        const feedbackStatus = document.getElementById('kat-feedback-status');
        const feedbackSubmit = document.getElementById('kat-feedback-submit');
        if (feedbackForm) {
            feedbackForm.addEventListener('submit', async (e) => {
                e.preventDefault();
                feedbackStatus.textContent = '';
                feedbackStatus.className = 'min-h-5 text-sm font-bold';
                feedbackSubmit.disabled = true;

                try {
                    const formData = new FormData(feedbackForm);
                    const res = await fetch(feedbackForm.action, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        },
                        body: formData,
                    });
                    const data = await res.json();
                    if (res.ok && data.success) {
                        feedbackStatus.textContent = data.message || 'Terima kasih! Masukan Anda terkirim.';
                        feedbackStatus.classList.add('text-emerald-700');
                        feedbackForm.reset();
                    } else {
                        feedbackStatus.textContent = data.message || 'Gagal mengirim masukan. Periksa kembali isian Anda.';
                        feedbackStatus.classList.add('text-kat-red');
                    }
                } catch {
                    feedbackStatus.textContent = 'Koneksi bermasalah. Silakan coba lagi.';
                    feedbackStatus.classList.add('text-kat-red');
                } finally {
                    feedbackSubmit.disabled = false;
                }
            });
        }
    })();
</script>
</body>
</html>
