@php
    $isRtl = app()->getLocale() === 'ar';
    $sections = $sections ?? collect();
    $contact = $contact ?? [];
    $waDigits = $contact['whatsapp_digits'] ?? '';
    $phone = $contact['phone'] ?? '';
    $email = $contact['email'] ?? '';
    $address = $contact['address'] ?? '';
    $hours = $contact['working_hours'] ?? '';
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', $isRtl ? 'أكاديمية النسور لكرة القدم · العبور' : 'Eagles Football Academy · Obour City')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        html, body {
            font-family: var(--font-sans);
            background-color: #F7F6F3;
            color: #111114;
        }
        h1, h2, h3, h4, .font-display, .font-heading {
            font-family: var(--font-heading);
        }
    </style>
</head>
<body class="min-h-screen flex flex-col bg-[#F7F6F3] text-[#111114] antialiased overflow-x-hidden">

    {{-- Top Navigation --}}
    <header x-data="{ mobileOpen: false }" class="sticky top-0 z-40 bg-white/95 backdrop-blur border-b border-[#E7E5E0]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 sm:h-20 flex items-center justify-between gap-2 sm:gap-4">
            {{-- Brand --}}
            <a href="{{ route('public.home') }}" class="flex items-center gap-2.5 sm:gap-3 min-w-0 group">
                <span class="w-9 h-9 sm:w-11 sm:h-11 rounded-xl bg-[#C8102E] text-white flex items-center justify-center shrink-0 shadow-sm group-hover:bg-[#A60D24] transition">
                    <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 2L4 7v6c0 5.25 3.4 9.74 8 11 4.6-1.26 8-5.75 8-11V7l-8-5z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.5 12.5L12 10l2.5 2.5M12 10v6"/>
                    </svg>
                </span>
                <div class="leading-tight truncate">
                    <div class="font-display font-extrabold text-base sm:text-lg text-[#111114] truncate">
                        {{ $isRtl ? 'أكاديمية النسور' : 'Eagles Academy' }}
                    </div>
                    <div class="text-[11px] sm:text-xs text-[#6B7280] font-medium truncate">
                        {{ $isRtl ? 'كرة القدم · مدينة العبور' : 'Football · Obour City' }}
                    </div>
                </div>
            </a>

            {{-- Desktop Nav --}}
            <nav class="hidden lg:flex items-center gap-1 text-sm font-semibold">
                @php
                    $navItems = [
                        ['route' => 'public.home', 'label' => $isRtl ? 'الرئيسية' : 'Home'],
                        ['route' => 'public.about', 'label' => $isRtl ? 'عن الأكاديمية' : 'About'],
                        ['route' => 'public.programs', 'label' => $isRtl ? 'البرامج والأسعار' : 'Programs & Prices'],
                        ['route' => 'public.news', 'label' => $isRtl ? 'الأخبار والإنجازات' : 'News & Achievements'],
                        ['route' => 'public.register', 'label' => $isRtl ? 'سجّل وتواصل' : 'Register & Contact'],
                    ];
                @endphp
                @foreach ($navItems as $item)
                    @php $active = request()->routeIs($item['route']); @endphp
                    <a href="{{ route($item['route']) }}"
                       class="px-3.5 py-2 rounded-lg transition {{ $active ? 'text-[#C8102E] bg-[#FEF2F2]' : 'text-[#374151] hover:text-[#111114] hover:bg-[#F3F2EE]' }}">
                        {{ $item['label'] }}
                    </a>
                @endforeach
            </nav>

            {{-- Actions --}}
            <div class="flex items-center gap-2.5">
                <form method="POST" action="{{ route('shared.locale.switch') }}">
                    @csrf
                    <input type="hidden" name="locale" value="{{ $isRtl ? 'en' : 'ar' }}">
                    <button type="submit"
                            class="px-3 py-2 rounded-lg border border-[#E7E5E0] bg-white hover:bg-[#F3F2EE] text-xs font-bold text-[#111114] transition cursor-pointer">
                        {{ $isRtl ? 'English' : 'العربية' }}
                    </button>
                </form>

                <a href="{{ route('public.register') }}"
                   class="hidden sm:inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#C8102E] hover:bg-[#A60D24] text-white text-sm font-bold shadow-sm transition">
                    <span>{{ $isRtl ? 'سجّل لاعبك' : 'Register Player' }}</span>
                </a>

                <button type="button" @click="mobileOpen = !mobileOpen"
                        class="lg:hidden p-2 rounded-lg border border-[#E7E5E0] text-[#111114]"
                        aria-label="Menu">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>
            </div>
        </div>

        {{-- Mobile Nav --}}
        <div x-show="mobileOpen" x-transition style="display: none;" class="lg:hidden border-t border-[#E7E5E0] bg-white px-4 py-3 space-y-1 shadow-lg">
            @foreach ($navItems as $item)
                <a href="{{ route($item['route']) }}"
                   class="block px-3 py-2.5 rounded-lg text-sm font-semibold {{ request()->routeIs($item['route']) ? 'text-[#C8102E] bg-[#FEF2F2]' : 'text-[#374151]' }}">
                    {{ $item['label'] }}
                </a>
            @endforeach
            <a href="{{ route('public.register') }}"
               class="block text-center mt-2 px-4 py-2.5 rounded-xl bg-[#C8102E] text-white text-sm font-bold">
                {{ $isRtl ? 'سجّل لاعبك الآن' : 'Register Player Now' }}
            </a>
        </div>
    </header>

    {{-- Main Content --}}
    <main class="flex-1">
        @yield('content')
    </main>

    {{-- Dark Footer --}}
    <footer class="bg-[#111114] text-white pt-14 pb-8 border-t border-white/10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-10 pb-12 border-b border-white/10">
                {{-- Col 1: Brand --}}
                <div class="space-y-4">
                    <div class="flex items-center gap-3">
                        <span class="w-10 h-10 rounded-xl bg-[#C8102E] text-white flex items-center justify-center font-display font-extrabold">
                            E
                        </span>
                        <div>
                            <div class="font-display font-extrabold text-lg">
                                {{ $isRtl ? 'أكاديمية النسور' : 'Eagles Academy' }}
                            </div>
                            <div class="text-xs text-white/60">
                                {{ $isRtl ? 'كرة القدم · مدينة العبور' : 'Football · Obour City' }}
                            </div>
                        </div>
                    </div>
                    <p class="text-sm text-white/70 leading-relaxed">
                        {{ $sections->get('header')?->description ?: ($isRtl ? 'أكاديمية متخصصة في تأهيل وتطوير لاعبي كرة القدم في مدينة العبور بأسلوب احترافي ومتابعة رقمية شاملة.' : 'A specialized football academy in Obour City developing young talent with certified coaches and full parent app tracking.') }}
                    </p>
                </div>

                {{-- Col 2: Quick Links --}}
                <div>
                    <h4 class="font-display font-bold text-base mb-4">{{ $isRtl ? 'روابط سريعة' : 'Quick Links' }}</h4>
                    <ul class="space-y-2.5 text-sm text-white/70">
                        <li><a href="{{ route('public.home') }}" class="hover:text-white transition">{{ $isRtl ? 'الرئيسية' : 'Home' }}</a></li>
                        <li><a href="{{ route('public.about') }}" class="hover:text-white transition">{{ $isRtl ? 'عن الأكاديمية' : 'About Us' }}</a></li>
                        <li><a href="{{ route('public.programs') }}" class="hover:text-white transition">{{ $isRtl ? 'البرامج والأسعار' : 'Programs & Prices' }}</a></li>
                        <li><a href="{{ route('public.news') }}" class="hover:text-white transition">{{ $isRtl ? 'الأخبار والإنجازات' : 'News & Achievements' }}</a></li>
                        <li><a href="{{ route('public.register') }}" class="hover:text-white transition">{{ $isRtl ? 'سجّل وتواصل' : 'Register & Contact' }}</a></li>
                    </ul>
                </div>

                {{-- Col 3: Branches & Hours --}}
                <div>
                    <h4 class="font-display font-bold text-base mb-4">{{ $isRtl ? 'الفروع وساعات العمل' : 'Branches & Hours' }}</h4>
                    <ul class="space-y-2.5 text-sm text-white/70">
                        @forelse ($branches ?? [] as $branch)
                            <li class="flex items-center gap-2">
                                <span class="w-1.5 h-1.5 rounded-full bg-[#C8102E]"></span>
                                <span>{{ $branch->name }}</span>
                            </li>
                        @empty
                        @endforelse
                        @if ($address)
                            <li class="text-white/60 leading-relaxed">{{ $address }}</li>
                        @endif
                        @if ($hours)
                            <li class="text-white/80 font-medium">{{ $hours }}</li>
                        @endif
                    </ul>
                </div>

                {{-- Col 4: Contact --}}
                <div>
                    <h4 class="font-display font-bold text-base mb-4">{{ $isRtl ? 'تواصل معنا' : 'Contact Us' }}</h4>
                    <ul class="space-y-2.5 text-sm text-white/70">
                        @if ($phone)
                            <li>
                                <a href="tel:{{ $phone }}" class="hover:text-white transition" dir="ltr">{{ $phone }}</a>
                            </li>
                        @endif
                        @if ($email)
                            <li>
                                <a href="mailto:{{ $email }}" class="hover:text-white transition">{{ $email }}</a>
                            </li>
                        @endif
                        @if ($waDigits)
                            <li>
                                <a href="https://wa.me/{{ $waDigits }}" target="_blank" rel="noopener"
                                   class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg bg-[#16A34A] hover:bg-[#15803D] text-white text-xs font-bold transition mt-1">
                                    {{ $isRtl ? 'تواصل عبر واتساب' : 'Chat on WhatsApp' }}
                                </a>
                            </li>
                        @endif
                    </ul>
                </div>
            </div>

            <div class="pt-6 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-white/50">
                <div>
                    © {{ date('Y') }} {{ $isRtl ? 'أكاديمية النسور لكرة القدم. جميع الحقوق محفوظة.' : 'Eagles Football Academy. All rights reserved.' }}
                </div>
                <div class="flex flex-wrap items-center justify-center gap-4">
                    @foreach ($legalSections ?? [] as $legal)
                        <a href="{{ route('public.policy', $legal->key) }}" class="hover:text-white transition">
                            {{ $legal->title }}
                        </a>
                    @endforeach
                    <span class="text-white/20">|</span>
                    <a href="{{ route('auth.login') }}" class="hover:text-white transition">
                        {{ $isRtl ? 'بوابة الإدارة' : 'Admin Portal' }}
                    </a>
                </div>
            </div>
        </div>
    </footer>

    {{-- Floating WhatsApp Button --}}
    @if ($waDigits)
        <a href="https://wa.me/{{ $waDigits }}" target="_blank" rel="noopener"
           class="fixed bottom-16 {{ $isRtl ? 'left-4 sm:left-5' : 'right-4 sm:right-5' }} z-40 inline-flex items-center gap-2 px-3.5 py-2.5 sm:px-4 sm:py-3 rounded-full bg-[#16A34A] hover:bg-[#15803D] text-white text-xs sm:text-sm font-bold shadow-lg transition">
            <span>{{ $isRtl ? 'واتساب' : 'WhatsApp' }}</span>
        </a>
    @endif

</body>
</html>
