<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', $isRtl ? 'أكاديمية النسور لكرة القدم | العبور' : 'Eagles Football Academy | Obour')</title>
    <meta name="description" content="{{ $isRtl ? 'أكاديمية النسور لتدريب كرة القدم بمدينة العبور — برامج للبراعم والناشئين والشباب وتدريب حراس المرمى.' : 'Eagles Football Academy in Obour City — structured football programs for cubs, juniors, youth, and goalkeepers.' }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body { font-family: 'IBM Plex Sans Arabic', system-ui, -apple-system, sans-serif; background-color: #F7F6F3; color: #18181B; }
        h1, h2, h3, h4, .font-display { font-family: 'Cairo', 'IBM Plex Sans Arabic', system-ui, sans-serif; }
    </style>
</head>
<body class="antialiased bg-[#F7F6F3] text-zinc-900 overflow-x-hidden">
    {{-- Sticky Public Navbar --}}
    <header x-data="{ open: false }" class="sticky top-0 z-50 bg-white/95 backdrop-blur border-b border-zinc-200/80">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
            {{-- Brand --}}
            <a href="{{ route('public.home') }}" class="flex items-center gap-3 shrink-0">
                <div class="w-10 h-10 rounded-xl bg-[#C8102E] text-white flex items-center justify-center font-display font-extrabold text-lg shadow-sm">
                    🦅
                </div>
                <div class="leading-tight">
                    <div class="font-display font-extrabold text-sm sm:text-base text-zinc-900">
                        {{ $isRtl ? 'أكاديمية النسور' : 'Eagles Academy' }}
                    </div>
                    <div class="text-[11px] text-zinc-500 font-medium">
                        {{ $isRtl ? 'كرة القدم · العبور' : 'Football · Obour City' }}
                    </div>
                </div>
            </a>

            {{-- Desktop Nav --}}
            <nav class="hidden lg:flex items-center gap-1 text-sm font-semibold">
                <a href="{{ route('public.home') }}"
                   class="px-3 py-2 rounded-lg transition {{ request()->routeIs('public.home') ? 'text-[#C8102E] bg-red-50' : 'text-zinc-700 hover:text-[#C8102E] hover:bg-zinc-100' }}">
                    {{ $isRtl ? 'الرئيسية' : 'Home' }}
                </a>
                <a href="{{ route('public.about') }}"
                   class="px-3 py-2 rounded-lg transition {{ request()->routeIs('public.about') ? 'text-[#C8102E] bg-red-50' : 'text-zinc-700 hover:text-[#C8102E] hover:bg-zinc-100' }}">
                    {{ $isRtl ? 'عن الأكاديمية' : 'About' }}
                </a>
                <a href="{{ route('public.programs') }}"
                   class="px-3 py-2 rounded-lg transition {{ request()->routeIs('public.programs') ? 'text-[#C8102E] bg-red-50' : 'text-zinc-700 hover:text-[#C8102E] hover:bg-zinc-100' }}">
                    {{ $isRtl ? 'البرامج والأسعار' : 'Programs & Prices' }}
                </a>
                <a href="{{ route('public.news') }}"
                   class="px-3 py-2 rounded-lg transition {{ request()->routeIs('public.news') ? 'text-[#C8102E] bg-red-50' : 'text-zinc-700 hover:text-[#C8102E] hover:bg-zinc-100' }}">
                    {{ $isRtl ? 'الأخبار والإنجازات' : 'News & Honours' }}
                </a>
                <a href="{{ route('public.register') }}"
                   class="px-3 py-2 rounded-lg transition {{ request()->routeIs('public.register') ? 'text-[#C8102E] bg-red-50' : 'text-zinc-700 hover:text-[#C8102E] hover:bg-zinc-100' }}">
                    {{ $isRtl ? 'سجّل وتواصل' : 'Register & Contact' }}
                </a>
            </nav>

            {{-- Actions --}}
            <div class="flex items-center gap-2.5">
                <form method="POST" action="{{ route('shared.locale.switch') }}">
                    @csrf
                    <input type="hidden" name="locale" value="{{ $isRtl ? 'en' : 'ar' }}">
                    <button type="submit"
                            class="px-3 py-1.5 rounded-lg border border-zinc-200 text-xs font-semibold text-zinc-700 hover:border-zinc-300 hover:bg-zinc-50 transition cursor-pointer">
                        {{ $isRtl ? 'English' : 'العربية' }}
                    </button>
                </form>

                <a href="{{ route('public.register') }}"
                   class="hidden sm:inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#C8102E] hover:bg-[#A60D26] text-white text-xs sm:text-sm font-bold shadow-sm transition">
                    {{ $isRtl ? 'سجّل لاعبك' : 'Register Player' }}
                </a>

                <button type="button" @click="open = !open"
                        class="lg:hidden p-2 rounded-lg border border-zinc-200 text-zinc-700 hover:bg-zinc-100"
                        aria-label="Menu">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>
            </div>
        </div>

        {{-- Mobile Nav Drawer --}}
        <div x-show="open" x-transition class="lg:hidden border-t border-zinc-200 bg-white px-4 py-3 space-y-1">
            <a href="{{ route('public.home') }}" class="block px-3 py-2 rounded-lg text-sm font-semibold {{ request()->routeIs('public.home') ? 'bg-red-50 text-[#C8102E]' : 'text-zinc-700' }}">{{ $isRtl ? 'الرئيسية' : 'Home' }}</a>
            <a href="{{ route('public.about') }}" class="block px-3 py-2 rounded-lg text-sm font-semibold {{ request()->routeIs('public.about') ? 'bg-red-50 text-[#C8102E]' : 'text-zinc-700' }}">{{ $isRtl ? 'عن الأكاديمية' : 'About' }}</a>
            <a href="{{ route('public.programs') }}" class="block px-3 py-2 rounded-lg text-sm font-semibold {{ request()->routeIs('public.programs') ? 'bg-red-50 text-[#C8102E]' : 'text-zinc-700' }}">{{ $isRtl ? 'البرامج والأسعار' : 'Programs & Prices' }}</a>
            <a href="{{ route('public.news') }}" class="block px-3 py-2 rounded-lg text-sm font-semibold {{ request()->routeIs('public.news') ? 'bg-red-50 text-[#C8102E]' : 'text-zinc-700' }}">{{ $isRtl ? 'الأخبار والإنجازات' : 'News & Honours' }}</a>
            <a href="{{ route('public.register') }}" class="block px-3 py-2 rounded-lg text-sm font-semibold bg-[#C8102E] text-white text-center mt-2">{{ $isRtl ? 'سجّل لاعبك الآن' : 'Register Your Player' }}</a>
        </div>
    </header>

    {{-- Global Registration Success Banner --}}
    @if (session('public_registration_success'))
        <div class="bg-emerald-600 text-white py-3 px-4 text-center text-sm font-semibold shadow-sm">
            {{ session('public_registration_success') }}
        </div>
    @endif

    <main>
        @yield('content')
    </main>

    {{-- Dark Footer --}}
    <footer class="bg-[#111111] text-zinc-300 pt-14 pb-8 mt-16 border-t border-zinc-800">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-10 pb-10 border-b border-zinc-800">
                {{-- Col 1: Brand --}}
                <div class="space-y-4">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-[#C8102E] text-white flex items-center justify-center font-display font-extrabold text-lg">🦅</div>
                        <div>
                            <div class="font-display font-extrabold text-white text-base">{{ $isRtl ? 'أكاديمية النسور' : 'Eagles Academy' }}</div>
                            <div class="text-xs text-zinc-400">{{ $isRtl ? 'مدينة العبور · كرة القدم' : 'Obour City · Football' }}</div>
                        </div>
                    </div>
                    <p class="text-xs leading-relaxed text-zinc-400">
                        {{ $sections->get('about_us')?->description ?: ($isRtl ? 'أكاديمية متخصصة في اكتشاف وتطوير مواهب كرة القدم في بيئة احترافية وآمنة.' : 'A specialized football academy developing young talent in a safe, professional environment.') }}
                    </p>
                    <div class="flex items-center gap-2 pt-1">
                        @foreach ($contact['socials'] as $social)
                            <a href="{{ $social->data['url'] ?? '#' }}" target="_blank" rel="noopener"
                               class="px-2.5 py-1.5 rounded-lg bg-zinc-800 hover:bg-[#C8102E] text-xs font-semibold text-zinc-200 transition">
                                {{ $social->title }}
                            </a>
                        @endforeach
                    </div>
                </div>

                {{-- Col 2: Quick Links --}}
                <div>
                    <h4 class="font-display font-bold text-white text-sm mb-4">{{ $isRtl ? 'روابط سريعة' : 'Quick Links' }}</h4>
                    <ul class="space-y-2.5 text-xs">
                        <li><a href="{{ route('public.home') }}" class="hover:text-white transition">{{ $isRtl ? 'الرئيسية' : 'Home' }}</a></li>
                        <li><a href="{{ route('public.about') }}" class="hover:text-white transition">{{ $isRtl ? 'عن الأكاديمية' : 'About Academy' }}</a></li>
                        <li><a href="{{ route('public.programs') }}" class="hover:text-white transition">{{ $isRtl ? 'البرامج والأسعار' : 'Programs & Prices' }}</a></li>
                        <li><a href="{{ route('public.news') }}" class="hover:text-white transition">{{ $isRtl ? 'الأخبار والإنجازات' : 'News & Achievements' }}</a></li>
                        <li><a href="{{ route('public.register') }}" class="hover:text-white transition">{{ $isRtl ? 'سجّل وتواصل' : 'Register & Contact' }}</a></li>
                    </ul>
                </div>

                {{-- Col 3: Programs --}}
                <div>
                    <h4 class="font-display font-bold text-white text-sm mb-4">{{ $isRtl ? 'البرامج التدريبية' : 'Training Programs' }}</h4>
                    <ul class="space-y-2.5 text-xs text-zinc-400">
                        @forelse ($sections->get('training_programs')?->items ?? collect() as $prog)
                            <li>
                                <a href="{{ route('public.programs') }}" class="hover:text-white transition">
                                    {{ $prog->title }}
                                </a>
                            </li>
                        @empty
                            <li><a href="{{ route('public.programs') }}" class="hover:text-white transition">{{ $isRtl ? 'البراعم والناشئين' : 'Cubs & Juniors' }}</a></li>
                        @endforelse
                    </ul>
                </div>

                {{-- Col 4: Contact --}}
                <div class="space-y-3 text-xs">
                    <h4 class="font-display font-bold text-white text-sm mb-4">{{ $isRtl ? 'تواصل معنا' : 'Contact Us' }}</h4>
                    <div class="text-zinc-300 font-semibold" dir="ltr">{{ $contact['phone'] }}</div>
                    <div class="text-zinc-400">{{ $contact['email'] }}</div>
                    <div class="text-zinc-400 leading-relaxed">{{ $contact['address'] }}</div>
                    <div class="text-zinc-500 pt-1">{{ $isRtl ? $contact['hours_ar'] : $contact['hours_en'] }}</div>
                </div>
            </div>

            <div class="pt-6 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-zinc-500">
                <div>© {{ date('Y') }} {{ $isRtl ? 'أكاديمية النسور لكرة القدم — جميع الحقوق محفوظة' : 'Eagles Football Academy — All Rights Reserved' }}</div>
                <div class="flex flex-wrap items-center gap-4">
                    <a href="{{ route('public.about') }}#policies" class="hover:text-zinc-300">{{ $isRtl ? 'سياسة الخصوصية' : 'Privacy Policy' }}</a>
                    <a href="{{ route('public.about') }}#policies" class="hover:text-zinc-300">{{ $isRtl ? 'الشروط والأحكام' : 'Terms & Conditions' }}</a>
                    <a href="{{ route('public.about') }}#policies" class="hover:text-zinc-300">{{ $isRtl ? 'سياسة الاسترداد' : 'Refund Policy' }}</a>
                </div>
            </div>
        </div>
    </footer>

    {{-- Floating WhatsApp Button --}}
    <a href="https://wa.me/{{ $contact['whatsapp'] }}" target="_blank" rel="noopener"
       class="fixed bottom-5 {{ $isRtl ? 'left-5' : 'right-5' }} z-40 inline-flex items-center gap-2 px-4 py-3 rounded-full bg-[#25D366] hover:bg-[#1EBE5D] text-white font-bold text-xs shadow-xl transition">
        <span>💬</span>
        <span>{{ $isRtl ? 'واتساب الأكاديمية' : 'WhatsApp' }}</span>
    </a>
</body>
</html>
