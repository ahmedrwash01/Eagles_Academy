@extends('public.layout')

@php
    $isRtl = app()->getLocale() === 'ar';
@endphp

@section('title', $policySection->title . ' · ' . ($isRtl ? 'أكاديمية النسور' : 'Eagles Academy'))

@section('content')

    {{-- Header --}}
    <section class="bg-[#111114] text-white py-14 lg:py-20">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-3">
            <div class="text-xs text-white/60 flex items-center gap-2">
                <a href="{{ route('public.home') }}" class="hover:text-white">{{ $isRtl ? 'الرئيسية' : 'Home' }}</a>
                <span>/</span>
                <span class="text-[#FCA5A5]">{{ $policySection->title }}</span>
            </div>
            <h1 class="font-display font-extrabold text-3xl sm:text-5xl">
                {{ $policySection->title }}
            </h1>
            @if ($policySection->description)
                <p class="text-white/75 max-w-2xl leading-relaxed">
                    {{ $policySection->description }}
                </p>
            @endif
        </div>
    </section>

    {{-- Policy Content + Sidebar --}}
    <section class="py-16 max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">

            {{-- Sidebar Navigation --}}
            <aside class="lg:col-span-4 space-y-2">
                <div class="bg-white rounded-2xl border border-[#E7E5E0] p-4 space-y-1">
                    <div class="px-3 py-2 text-xs font-bold text-[#6B7280] uppercase">
                        {{ $isRtl ? 'اللوائح والسياسات' : 'Policies & Legal' }}
                    </div>
                    @foreach ($legalSections as $sec)
                        <a href="{{ route('public.policy', $sec->key) }}"
                           class="block px-3.5 py-2.5 rounded-xl text-sm font-semibold transition {{ $sec->key === $policySection->key ? 'bg-[#C8102E] text-white' : 'text-[#374151] hover:bg-[#F7F6F3]' }}">
                            {{ $sec->title }}
                        </a>
                    @endforeach
                </div>
            </aside>

            {{-- Main Document --}}
            <div class="lg:col-span-8 bg-white rounded-3xl border border-[#E7E5E0] p-6 sm:p-8 space-y-6 shadow-sm">
                @if ($policySection->body)
                    <div class="text-sm sm:text-base text-[#374151] leading-relaxed whitespace-pre-line">
                        {{ $policySection->body }}
                    </div>
                @endif

                @if ($policySection->items->isNotEmpty())
                    <div class="space-y-4 pt-2">
                        @foreach ($policySection->items as $idx => $item)
                            <div class="rounded-2xl bg-[#F7F6F3] border border-[#E7E5E0] p-5 space-y-1.5">
                                <div class="font-display font-bold text-base text-[#111114] flex items-center gap-2">
                                    <span class="w-6 h-6 rounded-full bg-[#C8102E] text-white text-xs flex items-center justify-center shrink-0">{{ $idx + 1 }}</span>
                                    <span>{{ $item->title }}</span>
                                </div>
                                @if ($item->subtitle)
                                    <p class="text-sm text-[#4B5563] leading-relaxed">{{ $item->subtitle }}</p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

        </div>
    </section>

@endsection
