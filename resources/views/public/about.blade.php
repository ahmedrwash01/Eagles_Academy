@extends('public.layout')

@php
    $isRtl = app()->getLocale() === 'ar';
    $about = $sections->get('about_us');
    $vision = $sections->get('vision_mission');
@endphp

@section('title', ($isRtl ? 'عن الأكاديمية' : 'About Us') . ' · ' . ($isRtl ? 'أكاديمية النسور' : 'Eagles Academy'))

@section('content')

    {{-- Breadcrumb Hero --}}
    <section class="bg-[#111114] text-white py-14 lg:py-20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-3">
            <div class="text-xs text-white/60 flex items-center gap-2">
                <a href="{{ route('public.home') }}" class="hover:text-white">{{ $isRtl ? 'الرئيسية' : 'Home' }}</a>
                <span>/</span>
                <span class="text-[#FCA5A5]">{{ $isRtl ? 'عن الأكاديمية' : 'About Us' }}</span>
            </div>
            <h1 class="font-display font-extrabold text-3xl sm:text-5xl">
                {{ $about?->title ?: ($isRtl ? 'قصة أكاديمية النسور' : 'The Story of Eagles Academy') }}
            </h1>
            <p class="text-white/75 max-w-2xl leading-relaxed">
                {{ $about?->description ?: '' }}
            </p>
        </div>
    </section>

    {{-- Story + 3-Image Collage + Live Stats --}}
    <section class="py-16 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-center">
            <div class="lg:col-span-6 space-y-5">
                <span class="inline-block px-3 py-1 rounded-full bg-[#FEF2F2] text-[#C8102E] text-xs font-bold">
                    {{ $isRtl ? 'قصتنا' : 'Our Story' }}
                </span>
                <h2 class="font-display font-extrabold text-3xl text-[#111114]">
                    {{ $isRtl ? 'من حلم محلي في العبور إلى منظومة احترافية متكاملة' : 'From a Local Obour Dream to a Pro Youth System' }}
                </h2>
                <p class="text-[#4B5563] leading-relaxed">
                    {{ $about?->body ?: $about?->description }}
                </p>

                <div class="grid grid-cols-3 gap-2.5 sm:gap-4 pt-3">
                    <div class="rounded-2xl bg-white border border-[#E7E5E0] p-3 sm:p-4 text-center">
                        <div class="font-display font-extrabold text-xl sm:text-2xl text-[#C8102E]">+{{ $stats['players'] }}</div>
                        <div class="text-[11px] sm:text-xs text-[#6B7280] mt-1">{{ $isRtl ? 'لاعب نشط' : 'Players' }}</div>
                    </div>
                    <div class="rounded-2xl bg-white border border-[#E7E5E0] p-3 sm:p-4 text-center">
                        <div class="font-display font-extrabold text-xl sm:text-2xl text-[#111114]">{{ $stats['coaches'] }}</div>
                        <div class="text-[11px] sm:text-xs text-[#6B7280] mt-1">{{ $isRtl ? 'مدرب معتمد' : 'Coaches' }}</div>
                    </div>
                    <div class="rounded-2xl bg-white border border-[#E7E5E0] p-3 sm:p-4 text-center">
                        <div class="font-display font-extrabold text-xl sm:text-2xl text-[#D97706]">{{ $stats['achievements'] }}</div>
                        <div class="text-[11px] sm:text-xs text-[#6B7280] mt-1">{{ $isRtl ? 'بطولة' : 'Trophies' }}</div>
                    </div>
                </div>
            </div>

            <div class="lg:col-span-6 grid grid-cols-2 gap-4">
                <img src="{{ asset('img/3.jfif') }}" alt="{{ $isRtl ? 'التدريب' : 'Training' }}"
                     class="rounded-2xl h-64 w-full object-cover shadow-md col-span-2">
                <img src="{{ asset('img/1.jfif') }}" alt="{{ $isRtl ? 'البطولات' : 'Trophies' }}"
                     class="rounded-2xl h-44 w-full object-cover shadow-md">
                <img src="{{ asset('img/2.jfif') }}" alt="{{ $isRtl ? 'الملاعب' : 'Pitches' }}"
                     class="rounded-2xl h-44 w-full object-cover shadow-md">
            </div>
        </div>
    </section>

    {{-- Vision, Mission & 4 Values Dark Block --}}
    <section class="py-16 bg-[#111114] text-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-10">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="rounded-2xl bg-white/5 border border-white/10 p-7 space-y-2">
                    <div class="text-xs font-bold text-[#FCA5A5]">{{ $isRtl ? 'رؤيتنا' : 'Our Vision' }}</div>
                    <h3 class="font-display font-extrabold text-2xl">{{ $vision?->title ?: ($isRtl ? 'الريادة في تأهيل النشء' : 'Leading Youth Development') }}</h3>
                    <p class="text-sm text-white/75 leading-relaxed">{{ $vision?->description ?: '' }}</p>
                </div>
                <div class="rounded-2xl bg-white/5 border border-white/10 p-7 space-y-2">
                    <div class="text-xs font-bold text-[#FCA5A5]">{{ $isRtl ? 'رسالتنا' : 'Our Mission' }}</div>
                    <h3 class="font-display font-extrabold text-2xl">{{ $isRtl ? 'تطوير المهارة والشخصية' : 'Skill & Character Together' }}</h3>
                    <p class="text-sm text-white/75 leading-relaxed">{{ $vision?->body ?: '' }}</p>
                </div>
            </div>

            @if ($vision && $vision->items->isNotEmpty())
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                    @foreach ($vision->items as $val)
                        <div class="rounded-2xl bg-[#18181B] border border-white/10 p-5 space-y-2">
                            <div class="font-display font-bold text-lg text-[#FCA5A5]">{{ $val->title }}</div>
                            <p class="text-xs text-white/70 leading-relaxed">{{ $val->subtitle }}</p>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    {{-- Coaches --}}
    <section class="py-16 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <h2 class="font-display font-extrabold text-3xl text-[#111114] mb-8">
            {{ $isRtl ? 'الجهاز الفني المعتمد' : 'Our Certified Coaching Staff' }}
        </h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
            @foreach ($coaches as $coach)
                <div class="rounded-2xl bg-white border border-[#E7E5E0] p-6 space-y-2 shadow-sm">
                    <div class="w-11 h-11 rounded-xl bg-[#C8102E] text-white flex items-center justify-center font-display font-extrabold">
                        {{ mb_substr($coach->name, 0, 1) }}
                    </div>
                    <h3 class="font-display font-extrabold text-lg text-[#111114]">{{ $coach->name }}</h3>
                    <p class="text-xs text-[#C8102E] font-semibold">{{ $coach->title }}</p>
                    <p class="text-xs text-[#6B7280]">{{ $coach->teams_count }} {{ $isRtl ? 'فرق تدريبية' : 'assigned squads' }}</p>
                </div>
            @endforeach
        </div>
    </section>

    {{-- Photo Gallery --}}
    <section class="py-16 bg-white border-t border-[#E7E5E0]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <h2 class="font-display font-extrabold text-3xl text-[#111114] mb-8">
                {{ $isRtl ? 'لقطات من يومنا في الملعب' : 'Moments From Our Pitch' }}
            </h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                @foreach (['img/4.jfif', 'img/3.jfif', 'img/1.jfif', 'img/2.jfif'] as $photo)
                    <div class="rounded-2xl overflow-hidden h-56 border border-[#E7E5E0] shadow-sm">
                        <img src="{{ asset($photo) }}" alt="{{ $isRtl ? 'لقطة من الأكاديمية' : 'Academy Moment' }}"
                             class="w-full h-full object-cover hover:scale-105 transition duration-300">
                    </div>
                @endforeach
            </div>

            <div class="mt-12 rounded-3xl bg-[#C8102E] text-white p-8 sm:p-10 flex flex-col md:flex-row items-center justify-between gap-6">
                <div>
                    <h3 class="font-display font-extrabold text-2xl sm:text-3xl">
                        {{ $isRtl ? 'تعالى زورنا وشوف بنفسك' : 'Come Visit Us on the Pitch' }}
                    </h3>
                    <p class="text-sm text-white/85 mt-1">
                        {{ $isRtl ? 'احجز حصة تقييم مجانية للاعبك في فرع مدينة العبور.' : 'Book a free assessment session for your player in Obour City.' }}
                    </p>
                </div>
                <a href="{{ route('public.register') }}"
                   class="shrink-0 px-6 py-3.5 rounded-xl bg-[#111114] text-white font-bold text-sm hover:bg-black transition">
                    {{ $isRtl ? 'احجز حصة مجانية' : 'Book Free Trial' }}
                </a>
            </div>
        </div>
    </section>

@endsection
