@extends('public.layout')

@php
    $isRtl = app()->getLocale() === 'ar';
@endphp

@section('title', ($isRtl ? 'الأخبار والإنجازات' : 'News & Achievements') . ' · ' . ($isRtl ? 'أكاديمية النسور' : 'Eagles Academy'))

@section('content')

    {{-- Hero / Featured Latest News --}}
    <section class="bg-[#111114] text-white py-14 lg:py-20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <div class="text-xs text-white/60 flex items-center gap-2">
                <a href="{{ route('public.home') }}" class="hover:text-white">{{ $isRtl ? 'الرئيسية' : 'Home' }}</a>
                <span>/</span>
                <span class="text-[#FCA5A5]">{{ $isRtl ? 'الأخبار والإنجازات' : 'News & Achievements' }}</span>
            </div>

            @if ($featuredNews)
                @php
                    $featImg = $featuredNews->image_path && str_starts_with($featuredNews->image_path, 'img/')
                        ? asset($featuredNews->image_path)
                        : ($featuredNews->image_url ?: asset('img/1.jfif'));
                @endphp
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center bg-white/5 border border-white/10 rounded-3xl p-6 sm:p-8">
                    <div class="lg:col-span-6 space-y-4">
                        <span class="inline-block px-3 py-1 rounded-full bg-[#C8102E] text-white text-xs font-bold">
                            {{ $featuredNews->category->label() }}
                        </span>
                        <h1 class="font-display font-extrabold text-2xl sm:text-4xl leading-snug">
                            {{ $featuredNews->title }}
                        </h1>
                        <p class="text-sm text-white/75 leading-relaxed">
                            {{ $featuredNews->body }}
                        </p>
                        <div class="text-xs text-white/50">
                            {{ $featuredNews->published_at?->format('Y-m-d') }}
                        </div>
                    </div>
                    <div class="lg:col-span-6 rounded-2xl overflow-hidden h-64 sm:h-80">
                        <img src="{{ $featImg }}" alt="{{ $featuredNews->title }}" class="w-full h-full object-cover">
                    </div>
                </div>
            @else
                <h1 class="font-display font-extrabold text-3xl sm:text-5xl">
                    {{ $isRtl ? 'أخبار وإنجازات أكاديمية النسور' : 'Eagles Academy News & Achievements' }}
                </h1>
            @endif
        </div>
    </section>

    {{-- Category Filter Pills & News Grid --}}
    <section class="py-16 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('public.news') }}"
               class="px-4 py-2 rounded-full text-xs font-bold border transition {{ $selectedCategory === null ? 'bg-[#C8102E] text-white border-[#C8102E]' : 'bg-white text-[#374151] border-[#E7E5E0] hover:border-[#C8102E]' }}">
                {{ $isRtl ? 'الكل' : 'All' }}
            </a>
            @foreach ($categories as $cat)
                <a href="{{ route('public.news', ['category' => $cat->value]) }}"
                   class="px-4 py-2 rounded-full text-xs font-bold border transition {{ $selectedCategory === $cat->value ? 'bg-[#C8102E] text-white border-[#C8102E]' : 'bg-white text-[#374151] border-[#E7E5E0] hover:border-[#C8102E]' }}">
                    {{ $cat->label() }}
                </a>
            @endforeach
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @forelse ($newsPosts as $post)
                @php
                    $imgSrc = $post->image_path && str_starts_with($post->image_path, 'img/')
                        ? asset($post->image_path)
                        : ($post->image_url ?: asset('img/1.jfif'));
                @endphp
                <article class="rounded-2xl overflow-hidden bg-white border border-[#E7E5E0] shadow-sm flex flex-col">
                    <div class="h-48 overflow-hidden">
                        <img src="{{ $imgSrc }}" alt="{{ $post->title }}" class="w-full h-full object-cover">
                    </div>
                    <div class="p-5 flex-1 flex flex-col justify-between space-y-3">
                        <div class="space-y-2">
                            <div class="flex items-center justify-between text-xs text-[#6B7280]">
                                <span class="px-2.5 py-0.5 rounded-full bg-[#FEF2F2] text-[#C8102E] font-bold">
                                    {{ $post->category->label() }}
                                </span>
                                <span>{{ $post->published_at?->format('Y-m-d') }}</span>
                            </div>
                            <h2 class="font-display font-bold text-lg text-[#111114]">{{ $post->title }}</h2>
                            <p class="text-xs text-[#4B5563] leading-relaxed">{{ $post->body }}</p>
                        </div>
                    </div>
                </article>
            @empty
                <div class="col-span-full rounded-2xl bg-white border border-[#E7E5E0] p-10 text-center text-sm text-[#6B7280]">
                    {{ $isRtl ? 'لا توجد أخبار منشورة في هذا التصنيف حالياً.' : 'No published news in this category yet.' }}
                </div>
            @endforelse
        </div>
    </section>

    {{-- Dark Achievements List --}}
    <section class="py-16 bg-[#111114] text-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
                <div>
                    <span class="inline-block px-3 py-1 rounded-full bg-[#FEF3C7]/15 text-[#FCD34D] text-xs font-bold mb-2">
                        {{ $achievements->count() }} {{ $isRtl ? 'بطولات موثقة' : 'Recorded Honors' }}
                    </span>
                    <h2 class="font-display font-extrabold text-3xl">
                        {{ $sections->get('achievements')?->title ?: ($isRtl ? 'بطولات بيحققها لاعيبتنا' : 'Our Championships') }}
                    </h2>
                </div>
                <a href="{{ route('public.register') }}" class="px-5 py-2.5 rounded-xl bg-[#C8102E] text-white text-xs font-bold">
                    {{ $isRtl ? 'انضم لأبطال النسور' : 'Join the Champions' }}
                </a>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach ($achievements as $ach)
                    <div class="rounded-2xl bg-white/5 border border-white/10 p-5 flex items-center justify-between gap-4">
                        <div class="space-y-1">
                            <h3 class="font-display font-bold text-base">{{ $ach->title }}</h3>
                            @if ($ach->subtitle)
                                <p class="text-xs text-white/65">{{ $ach->subtitle }}</p>
                            @endif
                        </div>
                        <span class="shrink-0 inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-[#FEF3C7]/15 text-[#FCD34D] text-xs font-bold">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 21h8M12 17v4M7 4h10v5a5 5 0 01-10 0V4z"/></svg>
                            <span>{{ $ach->data['year'] ?? date('Y') }}</span>
                        </span>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

@endsection
