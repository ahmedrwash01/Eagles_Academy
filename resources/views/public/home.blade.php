@extends('public.layout')

@php
    $isRtl = app()->getLocale() === 'ar';
    $header = $sections->get('header');
    $about = $sections->get('about_us');
    $monthlyPlan = $plans->firstWhere('duration_months', 1) ?? $plans->first();
    $featuredTeams = $teams->take(4);
    $featuredCoaches = $coaches->take(4);
    $featuredPitches = $pitches->take(3);
@endphp

@section('title', $isRtl ? 'أكاديمية النسور لكرة القدم · العبور' : 'Eagles Football Academy · Obour City')

@section('content')

    {{-- 1. HERO BANNER --}}
    <section class="relative bg-[#0B0B0E] text-white overflow-hidden min-h-[480px] sm:min-h-[540px] lg:min-h-[620px] flex items-center">
        <img src="{{ asset('img/4.jfif') }}" alt="{{ $isRtl ? 'أكاديمية النسور' : 'Eagles Academy' }}"
             class="absolute inset-0 w-full h-full object-cover object-center opacity-55">
        <div class="absolute inset-0 {{ $isRtl ? 'bg-gradient-to-l' : 'bg-gradient-to-r' }} from-[#0B0B0E] via-[#0B0B0E]/80 to-[#0B0B0E]/30"></div>
        <div class="absolute inset-0 bg-gradient-to-t from-[#0B0B0E] via-transparent to-[#0B0B0E]/40"></div>

        <div class="relative w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-12 pb-20 sm:pt-16 sm:pb-28 lg:pt-20 lg:pb-32">
            <div class="max-w-2xl space-y-5 sm:space-y-6">
                <div class="inline-flex items-center gap-2.5 px-4 py-1.5 rounded-full bg-[#C8102E]/25 border border-[#C8102E]/50 text-[#FCA5A5] text-xs font-bold backdrop-blur-sm">
                    <span class="w-2 h-2 rounded-full bg-[#EF4444] animate-pulse"></span>
                    <span>{{ $header?->body ?: ($isRtl ? 'منذ 2016 · مدينة العبور' : 'Since 2016 · Obour City') }}</span>
                </div>

                <h1 class="font-display font-extrabold text-3xl sm:text-5xl lg:text-6xl leading-[1.15] tracking-tight text-white">
                    {{ $header?->title ?: ($isRtl ? 'كن أنت النسر القادم' : 'Be The Next Eagle') }}
                </h1>

                <p class="text-base sm:text-lg text-white/85 leading-relaxed">
                    {{ $header?->description ?: ($isRtl ? 'ابدأ رحلة لاعبك من العبور للملاعب الكبيرة، مع تدريب احترافي ومتابعة رقمية شاملة لولي الأمر.' : 'Start your player’s journey from Obour City to the big pitch, with pro coaching and full parent app tracking.') }}
                </p>

                <div class="flex flex-wrap items-center gap-3.5 pt-2">
                    <a href="#quick-register"
                       class="inline-flex items-center gap-2 px-7 py-3.5 rounded-xl bg-[#C8102E] hover:bg-[#A60D24] text-white font-bold text-sm sm:text-base shadow-lg shadow-[#C8102E]/30 transition">
                        <span>{{ $isRtl ? 'سجّل لاعبك الآن' : 'Register Player Now' }}</span>
                        <span aria-hidden="true">{{ $isRtl ? '←' : '→' }}</span>
                    </a>
                    <a href="#app-showcase"
                       class="inline-flex items-center gap-2 px-6 py-3.5 rounded-xl bg-white/10 hover:bg-white/20 border border-white/25 text-white font-bold text-sm sm:text-base backdrop-blur-sm transition">
                        <span>{{ $isRtl ? 'حمّل التطبيق' : 'Download App' }}</span>
                    </a>
                </div>

                @if ($header && $header->items->isNotEmpty())
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 pt-4">
                        @foreach ($header->items->take(4) as $pill)
                            <div class="px-3.5 py-2.5 rounded-xl bg-white/10 border border-white/15 backdrop-blur-md">
                                <div class="text-xs font-bold text-white">{{ $pill->title }}</div>
                                @if ($pill->subtitle)
                                    <div class="text-[11px] text-white/75 mt-0.5">{{ $pill->subtitle }}</div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </section>

    {{-- 2. FLOATING 4-STAT BAR (100% LIVE DB) --}}
    <section class="relative z-10 -mt-10 sm:-mt-14 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="bg-[#E7E5E0] rounded-2xl sm:rounded-3xl overflow-hidden shadow-xl border border-[#E7E5E0] grid grid-cols-2 lg:grid-cols-4 gap-px">
            <div class="bg-white p-5 sm:p-7 text-center">
                <div class="font-display font-extrabold text-2xl sm:text-4xl text-[#C8102E]">+{{ $stats['players'] }}</div>
                <div class="text-xs sm:text-sm font-semibold text-[#4B5563] mt-1.5">{{ $isRtl ? 'لاعب نشط' : 'Active Players' }}</div>
            </div>
            <div class="bg-white p-5 sm:p-7 text-center">
                <div class="font-display font-extrabold text-2xl sm:text-4xl text-[#111114]">{{ $stats['coaches'] }}</div>
                <div class="text-xs sm:text-sm font-semibold text-[#4B5563] mt-1.5">{{ $isRtl ? 'مدرب معتمد' : 'Certified Coaches' }}</div>
            </div>
            <div class="bg-white p-5 sm:p-7 text-center">
                <div class="font-display font-extrabold text-2xl sm:text-4xl text-[#111114]">{{ $stats['teams'] }}</div>
                <div class="text-xs sm:text-sm font-semibold text-[#4B5563] mt-1.5">{{ $isRtl ? 'فرق وفئات سنية' : 'Age-Group Squads' }}</div>
            </div>
            <div class="bg-white p-5 sm:p-7 text-center">
                <div class="font-display font-extrabold text-2xl sm:text-4xl text-[#D97706]">{{ $stats['achievements'] }}</div>
                <div class="text-xs sm:text-sm font-semibold text-[#4B5563] mt-1.5">{{ $isRtl ? 'بطولة وإنجاز' : 'Trophies & Honors' }}</div>
            </div>
        </div>
    </section>

    {{-- 3. ABOUT SECTION --}}
    <section class="py-16 lg:py-24 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-14 items-center">
            <div class="lg:col-span-6 relative mb-6 lg:mb-0">
                <div class="rounded-3xl overflow-hidden shadow-xl border border-[#E7E5E0] aspect-[4/3] bg-[#111114]">
                    <img src="{{ asset('img/3.jfif') }}" alt="{{ $isRtl ? 'تدريبات أكاديمية النسور' : 'Eagles Academy Training' }}"
                         class="w-full h-full object-cover">
                </div>
                <div class="absolute -bottom-5 {{ $isRtl ? 'right-6' : 'left-6' }} bg-[#111114] text-white px-6 py-4 rounded-2xl shadow-xl border border-white/10">
                    <div class="font-display font-extrabold text-xl text-[#EF4444]">{{ $isRtl ? 'منذ 2016' : 'Since 2016' }}</div>
                    <div class="text-xs text-white/75 mt-0.5">{{ $isRtl ? 'تأهيل كروي وتربوي متكامل' : 'Complete Football Development' }}</div>
                </div>
            </div>

            <div class="lg:col-span-6 space-y-5">
                <span class="inline-block px-3.5 py-1 rounded-full bg-[#FEF2F2] text-[#C8102E] text-xs font-bold">
                    {{ $isRtl ? 'من نحن' : 'Who We Are' }}
                </span>
                <h2 class="font-display font-extrabold text-3xl sm:text-4xl text-[#111114] leading-snug">
                    {{ $about?->title ?: ($isRtl ? 'نبني لاعباً متكاملاً داخل وخارج الملعب' : 'Building Complete Players On & Off The Pitch') }}
                </h2>
                <p class="text-[#4B5563] leading-relaxed text-base">
                    {{ $about?->description ?: '' }}
                </p>

                @if ($about && $about->items->isNotEmpty())
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2">
                        @foreach ($about->items as $bullet)
                            <div class="flex items-start gap-2.5 p-3.5 rounded-xl bg-white border border-[#E7E5E0]">
                                <span class="mt-0.5 w-5 h-5 rounded-full bg-[#FEF2F2] text-[#C8102E] flex items-center justify-center shrink-0">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                </span>
                                <span class="text-xs sm:text-sm font-semibold text-[#1F2937] leading-snug">{{ $bullet->title }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif

                <div class="pt-3">
                    <a href="{{ route('public.about') }}"
                       class="inline-flex items-center gap-2 px-6 py-3 rounded-xl bg-[#111114] hover:bg-[#C8102E] text-white text-sm font-bold transition shadow-sm">
                        <span>{{ $isRtl ? 'اعرف أكثر عن قصتنا' : 'Read Our Full Story' }}</span>
                        <span aria-hidden="true">{{ $isRtl ? '←' : '→' }}</span>
                    </a>
                </div>
            </div>
        </div>
    </section>

    {{-- 4. TRAINING PROGRAMS & LIVE PRICES --}}
    <section class="py-16 lg:py-20 bg-white border-y border-[#E7E5E0]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-10">
                <div>
                    <span class="inline-block px-3.5 py-1 rounded-full bg-[#FEF2F2] text-[#C8102E] text-xs font-bold mb-2">
                        {{ $isRtl ? 'البرامج التدريبية' : 'Training Programs' }}
                    </span>
                    <h2 class="font-display font-extrabold text-3xl sm:text-4xl text-[#111114]">
                        {{ $isRtl ? 'برامج لكل مرحلة عمرية ومستوى' : 'Programs for Every Age & Level' }}
                    </h2>
                </div>
                <a href="{{ route('public.programs') }}"
                   class="inline-flex items-center gap-1.5 text-sm font-bold text-[#C8102E] hover:underline">
                    <span>{{ $isRtl ? 'عرض كل الفرق (' . $stats['teams'] . ') والأسعار' : 'View All Squads (' . $stats['teams'] . ') & Prices' }}</span>
                    <span aria-hidden="true">{{ $isRtl ? '←' : '→' }}</span>
                </a>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                @foreach ($featuredTeams as $team)
                    <div class="group rounded-2xl border border-[#E7E5E0] bg-[#F7F6F3] p-6 flex flex-col justify-between hover:border-[#C8102E] hover:bg-white hover:shadow-lg transition duration-200">
                        <div class="space-y-3.5">
                            <div class="flex items-center justify-between">
                                <span class="px-2.5 py-1 rounded-lg bg-[#111114] text-white text-xs font-bold">
                                    {{ $team->age_min }}–{{ $team->age_max }} {{ $isRtl ? 'سنة' : 'yrs' }}
                                </span>
                                <span class="text-xs text-[#6B7280] font-semibold">
                                    {{ $team->players_count }} {{ $isRtl ? 'لاعب' : 'players' }}
                                </span>
                            </div>
                            <h3 class="font-display font-extrabold text-xl text-[#111114] leading-snug">
                                {{ $team->name }}
                            </h3>
                            <div class="text-xs text-[#4B5563] space-y-1.5 pt-1">
                                @if ($team->coach)
                                    <div class="flex items-center gap-1.5">
                                        <span class="text-[#C8102E]">•</span>
                                        <span>{{ $isRtl ? 'المدرب:' : 'Coach:' }} <strong class="text-[#111114]">{{ $team->coach->name }}</strong></span>
                                    </div>
                                @endif
                                @if ($team->defaultPitch)
                                    <div class="flex items-center gap-1.5">
                                        <span class="text-[#C8102E]">•</span>
                                        <span>{{ $isRtl ? 'الملعب:' : 'Pitch:' }} <strong class="text-[#111114]">{{ $team->defaultPitch->name }}</strong></span>
                                    </div>
                                @endif
                            </div>
                        </div>

                        <div class="pt-5 mt-6 border-t border-[#E7E5E0] flex items-end justify-between">
                            @if ($monthlyPlan)
                                <div>
                                    <div class="text-[11px] text-[#6B7280] font-medium">{{ $isRtl ? 'الاشتراك الشهري' : 'Monthly' }}</div>
                                    <div class="font-display font-extrabold text-xl text-[#C8102E]">
                                        {{ number_format((float) $monthlyPlan->price) }} <span class="text-xs font-bold">{{ $isRtl ? 'ج.م' : 'EGP' }}</span>
                                    </div>
                                </div>
                            @endif
                            <a href="{{ route('public.register') }}?program={{ urlencode($team->name) }}"
                               class="px-4 py-2 rounded-xl bg-white border border-[#E7E5E0] group-hover:bg-[#C8102E] group-hover:text-white group-hover:border-[#C8102E] text-xs font-bold transition">
                                {{ $isRtl ? 'احجز تجربة' : 'Book Trial' }}
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Private & GK Highlights --}}
            <div class="mt-8 grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="rounded-2xl bg-[#111114] text-white p-6 sm:p-7 flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-md">
                    <div>
                        <div class="text-xs font-bold text-[#FCA5A5]">{{ $isRtl ? 'تدريب خاص (1-on-1)' : 'Private Training (1-on-1)' }}</div>
                        <h3 class="font-display font-extrabold text-xl mt-1">
                            {{ $isRtl ? 'حصص فردية لتطوير المهارة واللياقة' : 'Individual Skill & Fitness Sessions' }}
                        </h3>
                        <p class="text-xs text-white/75 mt-1.5">
                            @if ($privateInMin)
                                {{ $isRtl ? 'تبدأ داخل الملعب من' : 'In-pitch starting at' }} <strong class="text-white">{{ number_format((float) $privateInMin) }} {{ $isRtl ? 'ج.م' : 'EGP' }}</strong>
                            @endif
                            @if ($privateOutMin)
                                · {{ $isRtl ? 'وخارج الملعب من' : 'Outside from' }} <strong class="text-white">{{ number_format((float) $privateOutMin) }} {{ $isRtl ? 'ج.م' : 'EGP' }}</strong>
                            @endif
                        </p>
                    </div>
                    <a href="{{ route('public.programs') }}#private-training"
                       class="shrink-0 px-5 py-2.5 rounded-xl bg-[#C8102E] hover:bg-[#A60D24] text-white text-xs font-bold transition">
                        {{ $isRtl ? 'باقات التدريب الخاص' : 'Private Packages' }}
                    </a>
                </div>

                @php $gk = $sections->get('goalkeeper_school'); @endphp
                <div class="rounded-2xl bg-[#FEF2F2] border border-[#FECACA] p-6 sm:p-7 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <div class="text-xs font-bold text-[#C8102E]">{{ $isRtl ? 'تخصص حراس المرمى' : 'Goalkeepers Specialty' }}</div>
                        <h3 class="font-display font-extrabold text-xl text-[#111114] mt-1">
                            {{ $gk?->title ?: ($isRtl ? 'مدرسة حراس المرمى' : 'Goalkeeper School') }}
                        </h3>
                        <p class="text-xs text-[#4B5563] mt-1.5">{{ $gk?->body ?: '' }}</p>
                    </div>
                    <a href="{{ route('public.programs') }}"
                       class="shrink-0 px-5 py-2.5 rounded-xl bg-[#111114] hover:bg-[#27272A] text-white text-xs font-bold transition">
                        {{ $isRtl ? 'التفاصيل' : 'Details' }}
                    </a>
                </div>
            </div>
        </div>
    </section>

    {{-- 5. DARK APP SHOWCASE --}}
    <section id="app-showcase" class="py-16 lg:py-24 bg-[#0B0B0E] text-white relative overflow-hidden">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 items-center">
                <div class="lg:col-span-7 space-y-6">
                    <span class="inline-block px-3.5 py-1 rounded-full bg-[#C8102E]/20 border border-[#C8102E]/40 text-[#FCA5A5] text-xs font-bold">
                        {{ $isRtl ? 'تطبيق أكاديمية النسور' : 'Eagles Academy App' }}
                    </span>
                    <h2 class="font-display font-extrabold text-3xl sm:text-4xl leading-snug">
                        {{ $isRtl ? 'تابع ابنك لحظة بلحظة من موبايلك' : 'Track Your Player Live From Your Phone' }}
                    </h2>
                    <p class="text-white/75 leading-relaxed">
                        {{ $isRtl ? 'تطبيق متكامل لولي الأمر واللاعب يربطك مباشرة بجدول التمارين، تقارير المدربين، الحضور، والاشتراكات.' : 'A dedicated parent & player app connecting you directly to schedules, coach evaluations, attendance, and subscriptions.' }}
                    </p>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2">
                        @php
                            $appFeatures = $isRtl ? [
                                ['جدول التمارين والمباريات', 'مواعيد محدثة وإشعارات قبل كل تمرين.'],
                                ['متابعة الحضور الفوري', 'تنبيه فوري عند تسجيل حضور اللاعب بالملعب.'],
                                ['تقييمات المدربين الشهرية', 'تقرير فني وبدني وسلوكي مفصل.'],
                                ['إدارة الاشتراكات والدفع', 'رفع إيصال التحويل أو الدفع الإلكتروني بسهولة.'],
                                ['حجز التدريب الخاص', 'اختر الباقة والمدرب والملعب في ثوانٍ.'],
                                ['أخبار وبطولات الأكاديمية', 'صور وتغطية مستمرة لجميع الفرق.'],
                            ] : [
                                ['Training & Match Schedule', 'Live calendar with pre-session reminders.'],
                                ['Instant Attendance Alerts', 'Real-time check-in notifications from the pitch.'],
                                ['Monthly Coach Reports', 'Detailed technical, physical, and attitude scores.'],
                                ['Subscriptions & Receipts', 'Upload transfer receipts and track renewals easily.'],
                                ['Private Session Booking', 'Book 1-on-1 sessions with certified coaches.'],
                                ['Academy News & Events', 'Photos and updates from every squad.'],
                            ];
                        @endphp
                        @foreach ($appFeatures as [$fTitle, $fDesc])
                            <div class="p-4 rounded-2xl bg-white/5 border border-white/10 hover:border-[#C8102E]/50 transition">
                                <div class="font-display font-bold text-sm text-white">{{ $fTitle }}</div>
                                <div class="text-xs text-white/65 mt-1">{{ $fDesc }}</div>
                            </div>
                        @endforeach
                    </div>

                    <div class="flex flex-wrap gap-3 pt-2">
                        <a href="{{ $appLinks['app_store'] }}"
                           class="px-6 py-3 rounded-xl bg-white text-[#111114] font-bold text-sm hover:bg-white/90 transition">
                            App Store
                        </a>
                        <a href="{{ $appLinks['google_play'] }}"
                           class="px-6 py-3 rounded-xl bg-[#C8102E] hover:bg-[#A60D24] text-white font-bold text-sm transition">
                            Google Play
                        </a>
                    </div>
                </div>

                {{-- Phone Mockup Preview --}}
                <div class="lg:col-span-5 flex justify-center">
                    <div class="w-full max-w-[320px] rounded-[2.75rem] border-[8px] border-[#27272A] bg-[#141418] p-5 shadow-2xl space-y-4">
                        <div class="w-20 h-1.5 bg-white/20 rounded-full mx-auto"></div>
                        <div class="flex items-center justify-between pt-2">
                            <div>
                                <div class="text-[11px] text-white/60">{{ $isRtl ? 'مرحباً بولي الأمر' : 'Welcome Parent' }}</div>
                                <div class="font-display font-bold text-base">{{ $isRtl ? 'أكاديمية النسور' : 'Eagles Academy' }}</div>
                            </div>
                            <span class="w-9 h-9 rounded-full bg-[#C8102E] flex items-center justify-center font-bold text-sm">E</span>
                        </div>
                        <div class="rounded-2xl bg-gradient-to-br from-[#C8102E] to-[#7F1D1D] p-4 space-y-1 shadow-lg">
                            <div class="text-xs text-white/80">{{ $isRtl ? 'اللاعبون المسجلون' : 'Active Academy Squad' }}</div>
                            <div class="font-display font-extrabold text-2xl">+{{ $stats['players'] }} {{ $isRtl ? 'نسر' : 'Eagles' }}</div>
                            <div class="text-[11px] text-white/85">{{ $isRtl ? 'متابعة حضور وتقييمات لحظية' : 'Live attendance & ratings' }}</div>
                        </div>
                        <div class="grid grid-cols-2 gap-2.5 text-center">
                            <div class="rounded-xl bg-white/5 p-3.5 border border-white/10">
                                <div class="font-display font-bold text-lg text-[#FCA5A5]">{{ $stats['teams'] }}</div>
                                <div class="text-[11px] text-white/70">{{ $isRtl ? 'فرق تدريبية' : 'Squads' }}</div>
                            </div>
                            <div class="rounded-xl bg-white/5 p-3.5 border border-white/10">
                                <div class="font-display font-bold text-lg text-[#FCD34D]">{{ $stats['pitches'] }}</div>
                                <div class="text-[11px] text-white/70">{{ $isRtl ? 'ملاعب مضاءة' : 'Pitches' }}</div>
                            </div>
                        </div>
                        <div class="rounded-xl bg-white/5 border border-white/10 p-3 text-xs text-white/75 flex items-center justify-between">
                            <span>{{ $isRtl ? 'الجهاز الفني المعتمد' : 'Certified Staff' }}</span>
                            <span class="font-bold text-white">{{ $stats['coaches'] }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- 6. ACHIEVEMENTS STRIP --}}
    @if ($achievements->isNotEmpty())
        <section class="py-16 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-8">
                <div>
                    <span class="inline-block px-3.5 py-1 rounded-full bg-[#FEF3C7] text-[#B45309] text-xs font-bold mb-2">
                        {{ $isRtl ? 'سجل الشرف' : 'Hall of Honor' }}
                    </span>
                    <h2 class="font-display font-extrabold text-3xl text-[#111114]">
                        {{ $sections->get('achievements')?->title ?: ($isRtl ? 'بطولات بيحققها لاعيبتنا' : 'Academy Achievements') }}
                    </h2>
                </div>
                <a href="{{ route('public.news') }}" class="text-sm font-bold text-[#C8102E] hover:underline">
                    {{ $isRtl ? 'كل البطولات والأخبار' : 'All Trophies & News' }} {{ $isRtl ? '←' : '→' }}
                </a>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                @foreach ($achievements->take(4) as $ach)
                    <div class="bg-white rounded-2xl border border-[#E7E5E0] p-5 space-y-2.5 shadow-sm hover:border-[#F59E0B] transition">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-[#FEF3C7] text-[#B45309] text-xs font-bold">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 21h8M12 17v4M7 4h10v5a5 5 0 01-10 0V4zM5 4h2v3a3 3 0 01-3-3V4h1zm12 0h2v0a3 3 0 01-3 3V4h1z"/></svg>
                            <span>{{ $ach->data['year'] ?? date('Y') }}</span>
                        </span>
                        <h3 class="font-display font-bold text-base text-[#111114] leading-snug">{{ $ach->title }}</h3>
                        @if ($ach->subtitle)
                            <p class="text-xs text-[#6B7280]">{{ $ach->subtitle }}</p>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- 7. COACHES & PITCHES --}}
    <section class="py-16 bg-white border-y border-[#E7E5E0]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-16">
            {{-- Coaches --}}
            <div>
                <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-8">
                    <div>
                        <span class="inline-block px-3.5 py-1 rounded-full bg-[#FEF2F2] text-[#C8102E] text-xs font-bold mb-2">
                            {{ $isRtl ? 'الجهاز الفني' : 'Coaching Staff' }}
                        </span>
                        <h2 class="font-display font-extrabold text-3xl text-[#111114]">
                            {{ $isRtl ? 'مدربون معتمدون يقودون التطوير' : 'Certified Coaches Leading Development' }}
                        </h2>
                    </div>
                    <a href="{{ route('public.about') }}" class="text-sm font-bold text-[#C8102E] hover:underline">
                        {{ $isRtl ? 'كل المدربين (' . $stats['coaches'] . ')' : 'All Coaches (' . $stats['coaches'] . ')' }} {{ $isRtl ? '←' : '→' }}
                    </a>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                    @foreach ($featuredCoaches as $coach)
                        <div class="rounded-2xl border border-[#E7E5E0] bg-[#F7F6F3] p-6 space-y-3 hover:border-[#C8102E] transition">
                            <div class="w-12 h-12 rounded-xl bg-[#111114] text-white flex items-center justify-center font-display font-extrabold text-lg">
                                {{ mb_substr($coach->name, 0, 1) }}
                            </div>
                            <div>
                                <h3 class="font-display font-extrabold text-lg text-[#111114]">{{ $coach->name }}</h3>
                                <p class="text-xs text-[#C8102E] font-semibold mt-0.5">{{ $coach->title }}</p>
                            </div>
                            <div class="pt-2 flex flex-wrap gap-2 text-[11px] font-semibold text-[#4B5563]">
                                <span class="px-2.5 py-1 rounded-md bg-white border border-[#E7E5E0]">
                                    {{ $coach->teams_count }} {{ $isRtl ? 'فرق' : 'squads' }}
                                </span>
                                @if ($coach->trains_goalkeepers)
                                    <span class="px-2.5 py-1 rounded-md bg-[#FEF2F2] text-[#C8102E]">
                                        {{ $isRtl ? 'مدرب حراس' : 'GK Specialist' }}
                                    </span>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Pitches --}}
            <div>
                <div class="mb-8">
                    <span class="inline-block px-3.5 py-1 rounded-full bg-[#ECFDF5] text-[#047857] text-xs font-bold mb-2">
                        {{ $isRtl ? 'الملاعب والمنشآت' : 'Pitches & Facilities' }}
                    </span>
                    <h2 class="font-display font-extrabold text-3xl text-[#111114]">
                        {{ $isRtl ? 'ملاعب نجيل صناعي مضاءة ليلاً' : 'Floodlit Artificial Turf Pitches' }}
                    </h2>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    @foreach ($featuredPitches as $pitch)
                        <div class="group rounded-2xl overflow-hidden border border-[#E7E5E0] bg-white shadow-sm hover:shadow-md transition">
                            <div class="h-48 overflow-hidden bg-[#111114]">
                                <img src="{{ asset('img/2.jfif') }}" alt="{{ $pitch->name }}"
                                     class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                            </div>
                            <div class="p-5 space-y-2">
                                <div class="flex items-center justify-between gap-2">
                                    <h3 class="font-display font-extrabold text-lg text-[#111114]">{{ $pitch->name }}</h3>
                                    <span class="px-2.5 py-0.5 rounded-lg bg-[#111114] text-white text-xs font-bold shrink-0">{{ $pitch->size->label() }}</span>
                                </div>
                                <div class="flex flex-wrap gap-2 text-xs text-[#4B5563]">
                                    <span>{{ __($pitch->surface->labelKey()) }}</span>
                                    @if ($pitch->has_lighting)
                                        <span>· {{ $isRtl ? 'إضاءة ليلية' : 'Night Floodlights' }}</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    {{-- 8. LATEST NEWS --}}
    @if ($latestNews->isNotEmpty())
        <section class="py-16 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-8">
                <div>
                    <span class="inline-block px-3.5 py-1 rounded-full bg-[#FEF2F2] text-[#C8102E] text-xs font-bold mb-2">
                        {{ $isRtl ? 'الأخبار والتغطية' : 'Latest News' }}
                    </span>
                    <h2 class="font-display font-extrabold text-3xl text-[#111114]">
                        {{ $isRtl ? 'أحدث أخبار الأكاديمية' : 'Latest Academy Updates' }}
                    </h2>
                </div>
                <a href="{{ route('public.news') }}" class="text-sm font-bold text-[#C8102E] hover:underline">
                    {{ $isRtl ? 'عرض جميع الأخبار' : 'View All News' }} {{ $isRtl ? '←' : '→' }}
                </a>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                @foreach ($latestNews as $post)
                    @php
                        $imgSrc = $post->image_path && str_starts_with($post->image_path, 'img/')
                            ? asset($post->image_path)
                            : ($post->image_url ?: asset('img/1.jfif'));
                    @endphp
                    <article class="group rounded-2xl overflow-hidden bg-white border border-[#E7E5E0] shadow-sm hover:shadow-md transition flex flex-col">
                        <div class="h-48 overflow-hidden bg-[#111114]">
                            <img src="{{ $imgSrc }}" alt="{{ $post->title }}"
                                 class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                        </div>
                        <div class="p-5 flex-1 flex flex-col justify-between space-y-3">
                            <div class="space-y-2">
                                <div class="flex items-center justify-between text-xs text-[#6B7280]">
                                    <span class="px-2.5 py-0.5 rounded-full bg-[#FEF2F2] text-[#C8102E] font-bold">
                                        {{ $post->category->label() }}
                                    </span>
                                    <span>{{ $post->published_at?->format('Y-m-d') }}</span>
                                </div>
                                <h3 class="font-display font-bold text-lg text-[#111114] leading-snug">{{ $post->title }}</h3>
                                <p class="text-xs text-[#4B5563] line-clamp-3 leading-relaxed">{{ $post->body }}</p>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    {{-- 9. SPONSORS & FAQ --}}
    @if ($sponsors->isNotEmpty() || $faqItems->isNotEmpty())
        <section class="py-16 bg-white border-t border-[#E7E5E0]">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-16">
                @if ($sponsors->isNotEmpty())
                    <div>
                        <h3 class="text-center font-display font-bold text-sm uppercase tracking-wider text-[#6B7280] mb-6">
                            {{ $sections->get('sponsors')?->title ?: ($isRtl ? 'الشركاء والرعاة' : 'Partners & Sponsors') }}
                        </h3>
                        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4 max-w-4xl mx-auto">
                            @foreach ($sponsors as $sp)
                                <div class="rounded-2xl border border-[#E7E5E0] bg-[#F7F6F3] px-5 py-5 text-center">
                                    <div class="font-display font-bold text-sm text-[#111114]">{{ $sp->title }}</div>
                                    @if ($sp->subtitle)
                                        <div class="text-[11px] text-[#6B7280] mt-1">{{ $sp->subtitle }}</div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if ($faqItems->isNotEmpty())
                    <div class="max-w-3xl mx-auto" x-data="{ openFaq: 0 }">
                        <div class="text-center mb-8">
                            <h2 class="font-display font-extrabold text-3xl text-[#111114]">
                                {{ $sections->get('faq')?->title ?: ($isRtl ? 'الأسئلة الشائعة' : 'Frequently Asked Questions') }}
                            </h2>
                        </div>
                        <div class="space-y-3">
                            @foreach ($faqItems as $idx => $faq)
                                <div class="rounded-2xl border border-[#E7E5E0] bg-[#F7F6F3] overflow-hidden">
                                    <button type="button" @click="openFaq = openFaq === {{ $idx }} ? -1 : {{ $idx }}"
                                            class="w-full px-5 py-4 flex items-center justify-between text-start font-display font-bold text-sm sm:text-base text-[#111114] cursor-pointer">
                                        <span>{{ $faq->title }}</span>
                                        <span class="text-[#C8102E] font-bold text-lg" x-text="openFaq === {{ $idx }} ? '−' : '+'">+</span>
                                    </button>
                                    <div x-show="openFaq === {{ $idx }}" x-transition class="px-5 pb-4 text-sm text-[#4B5563] leading-relaxed">
                                        {{ $faq->subtitle }}
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </section>
    @endif

    {{-- 10. QUICK REGISTRATION CTA --}}
    <section id="quick-register" class="py-16 lg:py-20 bg-[#C8102E] text-white">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="bg-[#111114] rounded-3xl p-5 sm:p-8 lg:p-10 shadow-2xl border border-white/10">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                    <div class="lg:col-span-5 space-y-3">
                        <span class="inline-block px-3 py-1 rounded-full bg-[#C8102E]/20 text-[#FCA5A5] text-xs font-bold">
                            {{ $isRtl ? 'حصة تجربة مجانية' : 'Free Trial Session' }}
                        </span>
                        <h2 class="font-display font-extrabold text-3xl">
                            {{ $isRtl ? 'سجّل لاعبك دلوقتي' : 'Register Your Player Now' }}
                        </h2>
                        <p class="text-sm text-white/75 leading-relaxed">
                            {{ $isRtl ? 'املأ البيانات الأساسية وسيتواصل معك مسؤول الأكاديمية لتحديد موعد التقييم المجاني في فرع العبور.' : 'Fill in the basic details and our coordinator will contact you to schedule a free assessment session.' }}
                        </p>
                    </div>

                    <div class="lg:col-span-7">
                        @if (session('public_registration_success'))
                            <div class="mb-4 rounded-xl bg-[#16A34A]/20 border border-[#16A34A] px-4 py-3 text-sm text-white font-semibold">
                                {{ session('public_registration_success') }}
                            </div>
                        @endif

                        @if ($errors->any())
                            <div class="mb-4 rounded-xl bg-[#EF4444]/20 border border-[#EF4444] px-4 py-3 text-xs text-white space-y-1">
                                @foreach ($errors->all() as $error)
                                    <div>• {{ $error }}</div>
                                @endforeach
                            </div>
                        @endif

                        <form method="POST" action="{{ route('public.register.store') }}" class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            @csrf
                            <input type="text" name="player_name" value="{{ old('player_name') }}" required
                                   placeholder="{{ $isRtl ? 'اسم اللاعب بالكامل *' : 'Player Full Name *' }}"
                                   class="px-4 py-3 rounded-xl bg-white/10 border border-white/15 text-white placeholder-white/50 text-sm focus:outline-none focus:border-[#C8102E]">

                            <input type="number" name="age" value="{{ old('age') }}" min="4" max="25" required
                                   placeholder="{{ $isRtl ? 'عمر اللاعب (سنوات) *' : 'Player Age (years) *' }}"
                                   class="px-4 py-3 rounded-xl bg-white/10 border border-white/15 text-white placeholder-white/50 text-sm focus:outline-none focus:border-[#C8102E]">

                            <input type="text" name="guardian_name" value="{{ old('guardian_name') }}" required
                                   placeholder="{{ $isRtl ? 'اسم ولي الأمر *' : 'Guardian Name *' }}"
                                   class="px-4 py-3 rounded-xl bg-white/10 border border-white/15 text-white placeholder-white/50 text-sm focus:outline-none focus:border-[#C8102E]">

                            <input type="tel" name="guardian_phone" value="{{ old('guardian_phone') }}" required
                                   placeholder="{{ $isRtl ? 'رقم الموبايل / واتساب *' : 'Mobile / WhatsApp *' }}"
                                   class="px-4 py-3 rounded-xl bg-white/10 border border-white/15 text-white placeholder-white/50 text-sm focus:outline-none focus:border-[#C8102E]">

                            <div class="sm:col-span-2 flex flex-col sm:flex-row gap-3 pt-1">
                                <button type="submit"
                                        class="flex-1 px-6 py-3.5 rounded-xl bg-[#C8102E] hover:bg-[#A60D24] text-white font-bold text-sm transition cursor-pointer">
                                    {{ $isRtl ? 'إرسال طلب التسجيل' : 'Submit Registration' }}
                                </button>
                                <a href="{{ route('public.register') }}"
                                   class="px-5 py-3.5 rounded-xl bg-white/10 hover:bg-white/20 text-white font-bold text-sm text-center transition">
                                    {{ $isRtl ? 'نموذج التسجيل الكامل' : 'Full Form' }}
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- 11. CONTACT & LOCATION --}}
    <section class="py-16 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
            <div class="lg:col-span-6 space-y-4">
                <span class="inline-block px-3.5 py-1 rounded-full bg-[#FEF2F2] text-[#C8102E] text-xs font-bold">
                    {{ $isRtl ? 'موقعنا' : 'Location' }}
                </span>
                <h2 class="font-display font-extrabold text-3xl text-[#111114]">
                    {{ $sections->get('contact_numbers')?->title ?: ($isRtl ? 'زورنا في مدينة العبور' : 'Visit Us in Obour City') }}
                </h2>
                <div class="space-y-3 text-sm text-[#374151]">
                    @if ($contact['address'])
                        <div><strong class="text-[#111114]">{{ $isRtl ? 'العنوان:' : 'Address:' }}</strong> {{ $contact['address'] }}</div>
                    @endif
                    @if ($contact['phone'])
                        <div><strong class="text-[#111114]">{{ $isRtl ? 'الهاتف:' : 'Phone:' }}</strong> <span dir="ltr">{{ $contact['phone'] }}</span></div>
                    @endif
                    @if ($contact['working_hours'])
                        <div><strong class="text-[#111114]">{{ $isRtl ? 'ساعات العمل:' : 'Hours:' }}</strong> {{ $contact['working_hours'] }}</div>
                    @endif
                </div>
            </div>
            <div class="lg:col-span-6">
                <div class="rounded-3xl overflow-hidden border border-[#E7E5E0] bg-white shadow-md h-64 relative">
                    <img src="{{ asset('img/2.jfif') }}" alt="{{ $isRtl ? 'ملاعب العبور' : 'Obour Pitches' }}" class="w-full h-full object-cover">
                    <div class="absolute inset-0 bg-gradient-to-t from-[#111114]/85 via-transparent to-transparent flex items-end p-6">
                        <div class="text-white">
                            <div class="font-display font-extrabold text-lg">{{ $primaryBranch?->name ?? ($isRtl ? 'فرع مدينة العبور' : 'Obour City Branch') }}</div>
                            <div class="text-xs text-white/80">{{ $contact['address'] }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

@endsection
