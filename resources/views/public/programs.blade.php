@extends('public.layout')

@php
    $isRtl = app()->getLocale() === 'ar';
    $gk = $sections->get('goalkeeper_school');
    $sessionCounts = $privateIn->keys()->merge($privateOut->keys())->unique()->sort()->values();
@endphp

@section('title', ($isRtl ? 'البرامج والأسعار' : 'Programs & Prices') . ' · ' . ($isRtl ? 'أكاديمية النسور' : 'Eagles Academy'))

@section('content')

    {{-- Breadcrumb Hero --}}
    <section class="bg-[#111114] text-white py-14 lg:py-20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-3">
            <div class="text-xs text-white/60 flex items-center gap-2">
                <a href="{{ route('public.home') }}" class="hover:text-white">{{ $isRtl ? 'الرئيسية' : 'Home' }}</a>
                <span>/</span>
                <span class="text-[#FCA5A5]">{{ $isRtl ? 'البرامج والأسعار' : 'Programs & Prices' }}</span>
            </div>
            <h1 class="font-display font-extrabold text-3xl sm:text-5xl">
                {{ $isRtl ? 'البرامج التدريبية وباقات الاشتراك' : 'Training Programs & Pricing' }}
            </h1>
            <p class="text-white/75 max-w-2xl leading-relaxed">
                {{ $isRtl ? 'أسعار واضحة وخطط مرنة لجميع الفئات السنية، مع خصومات تلقائية للأشقاء ومتابعة شاملة عبر التطبيق.' : 'Transparent pricing across all age groups, with automatic sibling discounts and full app tracking.' }}
            </p>
        </div>
    </section>

    {{-- Subscription Plans --}}
    <section class="py-16 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-12">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach ($plans as $plan)
                <div class="rounded-3xl bg-white border {{ $plan->duration_months >= 3 ? 'border-[#C8102E] ring-2 ring-[#C8102E]/15' : 'border-[#E7E5E0]' }} p-8 flex flex-col justify-between shadow-sm">
                    <div class="space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="px-3 py-1 rounded-full bg-[#FEF2F2] text-[#C8102E] text-xs font-bold">
                                {{ $plan->duration_months }} {{ $plan->duration_months === 1 ? ($isRtl ? 'شهر' : 'Month') : ($isRtl ? 'شهور' : 'Months') }}
                            </span>
                            @if ($plan->duration_months >= 3)
                                <span class="text-xs font-bold text-[#16A34A]">{{ $isRtl ? 'الأكثر توفيراً' : 'Best Value' }}</span>
                            @endif
                        </div>
                        <h2 class="font-display font-extrabold text-2xl text-[#111114]">{{ $plan->name }}</h2>
                        <div class="font-display font-extrabold text-4xl text-[#C8102E] pt-2">
                            {{ number_format((float) $plan->price) }} <span class="text-base text-[#4B5563]">{{ $isRtl ? 'ج.م' : 'EGP' }}</span>
                        </div>
                    </div>
                    <a href="{{ route('public.register') }}?program={{ urlencode($plan->name) }}"
                       class="mt-6 block text-center px-5 py-3 rounded-xl bg-[#111114] hover:bg-[#C8102E] text-white text-sm font-bold transition">
                        {{ $isRtl ? 'اشترك الآن' : 'Subscribe Now' }}
                    </a>
                </div>
            @endforeach
        </div>

        {{-- Goalkeeper School --}}
        <div class="rounded-3xl bg-[#111114] text-white p-8 flex flex-col md:flex-row items-start md:items-center justify-between gap-6">
            <div class="space-y-2 max-w-2xl">
                <span class="inline-block px-3 py-1 rounded-full bg-[#C8102E]/20 text-[#FCA5A5] text-xs font-bold">
                    {{ $isRtl ? 'برنامج متخصص' : 'Specialized Track' }}
                </span>
                <h3 class="font-display font-extrabold text-2xl">{{ $gk?->title ?: ($isRtl ? 'مدرسة حراس المرمى' : 'Goalkeeper School') }}</h3>
                <p class="text-sm text-white/75 leading-relaxed">{{ $gk?->description ?: '' }}</p>
            </div>
            <a href="{{ route('public.register') }}?program={{ urlencode($gk?->title ?? 'Goalkeepers') }}"
               class="shrink-0 px-6 py-3 rounded-xl bg-[#C8102E] hover:bg-[#A60D24] text-white font-bold text-sm transition">
                {{ $isRtl ? 'سجّل كحارس مرمى' : 'Join GK School' }}
            </a>
        </div>
    </section>

    {{-- Private Training Packages (100% Real DB) --}}
    <section id="private-training" class="py-16 bg-white border-y border-[#E7E5E0]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <h2 class="font-display font-extrabold text-3xl text-[#111114] mb-6">
                {{ $isRtl ? 'باقات التدريب الخاص (Private 1-on-1)' : 'Private Training Packages (1-on-1)' }}
            </h2>
            <div class="overflow-x-auto rounded-2xl border border-[#E7E5E0]">
                <table class="w-full min-w-[520px] text-xs sm:text-sm text-start">
                    <thead class="bg-[#111114] text-white">
                        <tr>
                            <th class="px-4 py-3.5 sm:px-6 sm:py-4 font-display font-bold">{{ $isRtl ? 'عدد الحصص' : 'Sessions' }}</th>
                            <th class="px-4 py-3.5 sm:px-6 sm:py-4 font-display font-bold">{{ $isRtl ? 'داخل ملاعب الأكاديمية' : 'Inside Academy Pitch' }}</th>
                            <th class="px-4 py-3.5 sm:px-6 sm:py-4 font-display font-bold">{{ $isRtl ? 'خارج الأكاديمية' : 'Outside Academy' }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E7E5E0] bg-white">
                        @foreach ($sessionCounts as $count)
                            @php
                                $inPkg = $privateIn->get($count);
                                $outPkg = $privateOut->get($count);
                            @endphp
                            <tr>
                                <td class="px-4 py-3.5 sm:px-6 sm:py-4 font-bold text-[#111114]">
                                    {{ $count }} {{ $count === 1 ? ($isRtl ? 'حصة' : 'Session') : ($isRtl ? 'حصص' : 'Sessions') }}
                                </td>
                                <td class="px-4 py-3.5 sm:px-6 sm:py-4 font-bold text-[#C8102E]">
                                    {{ $inPkg ? number_format((float) $inPkg->price) . ' ' . ($isRtl ? 'ج.م' : 'EGP') : '—' }}
                                </td>
                                <td class="px-4 py-3.5 sm:px-6 sm:py-4 font-bold text-[#111114]">
                                    {{ $outPkg ? number_format((float) $outPkg->price) . ' ' . ($isRtl ? 'ج.م' : 'EGP') : '—' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    {{-- Weekly Training Schedule (100% Real DB) --}}
    <section class="py-16 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-12">
        <div>
            <h2 class="font-display font-extrabold text-3xl text-[#111114] mb-6">
                {{ $isRtl ? 'جدول التدريبات الأسبوعي للفرق' : 'Weekly Squad Training Schedule' }}
            </h2>
            <div class="overflow-x-auto rounded-2xl border border-[#E7E5E0] bg-white">
                <table class="w-full min-w-[600px] text-xs sm:text-sm text-start">
                    <thead class="bg-[#F7F6F3] text-[#111114] border-b border-[#E7E5E0]">
                        <tr>
                            <th class="px-4 py-3.5 sm:px-6 sm:py-4 font-display font-bold">{{ $isRtl ? 'الفريق / الفئة' : 'Squad / Age Group' }}</th>
                            <th class="px-4 py-3.5 sm:px-6 sm:py-4 font-display font-bold">{{ $isRtl ? 'أيام التدريب' : 'Training Days' }}</th>
                            <th class="px-4 py-3.5 sm:px-6 sm:py-4 font-display font-bold">{{ $isRtl ? 'التوقيت' : 'Time' }}</th>
                            <th class="px-4 py-3.5 sm:px-6 sm:py-4 font-display font-bold">{{ $isRtl ? 'الملعب' : 'Pitch' }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E7E5E0]">
                        @foreach ($scheduleRows as $row)
                            <tr>
                                <td class="px-4 py-3.5 sm:px-6 sm:py-4 font-bold text-[#111114]">
                                    {{ $row['team']->name }}
                                    <span class="text-xs text-[#6B7280] font-normal">({{ $row['team']->age_min }}–{{ $row['team']->age_max }} {{ $isRtl ? 'سنة' : 'yrs' }})</span>
                                </td>
                                <td class="px-4 py-3.5 sm:px-6 sm:py-4 text-[#374151]">
                                    {{ ($isRtl ? $row['days_ar'] : $row['days_en']) ?: ($isRtl ? 'يُحدد مع المدرب' : 'Scheduled with coach') }}
                                </td>
                                <td class="px-4 py-3.5 sm:px-6 sm:py-4 font-semibold text-[#C8102E]" dir="ltr">
                                    {{ $row['time'] ?: '—' }}
                                </td>
                                <td class="px-4 py-3.5 sm:px-6 sm:py-4 text-[#374151]">
                                    {{ $row['pitch'] ?: '—' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Payment Methods --}}
        <div>
            <h2 class="font-display font-extrabold text-2xl text-[#111114] mb-6">
                {{ $isRtl ? 'طرق الدفع المعتمدة' : 'Accepted Payment Methods' }}
            </h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                @foreach ($paymentAccounts as $acc)
                    <div class="rounded-2xl bg-white border border-[#E7E5E0] p-5 space-y-1.5">
                        <div class="font-display font-bold text-base text-[#111114]">{{ $acc->provider_label }}</div>
                        <div class="text-xs font-bold text-[#C8102E]" dir="ltr">{{ $acc->account_identifier }}</div>
                        <p class="text-xs text-[#6B7280]">{{ $isRtl ? $acc->instructions_ar : $acc->instructions_en }}</p>
                    </div>
                @endforeach
                @if ($acceptCash)
                    <div class="rounded-2xl bg-white border border-[#E7E5E0] p-5 space-y-1.5">
                        <div class="font-display font-bold text-base text-[#111114]">{{ $isRtl ? 'الدفع النقدي بالأكاديمية' : 'Cash at Academy' }}</div>
                        <div class="text-xs font-bold text-[#16A34A]">{{ $isRtl ? 'متاح بمقر الفرع' : 'Available at Reception' }}</div>
                        <p class="text-xs text-[#6B7280]">{{ $isRtl ? 'إيصال فوري مسجل على حساب اللاعب.' : 'Instant receipt recorded on player profile.' }}</p>
                    </div>
                @endif
            </div>

            @if ($siblingDiscountEnabled)
                <div class="mt-6 rounded-2xl bg-[#ECFDF5] border border-[#A7F3D0] p-4 text-sm text-[#065F46] font-semibold flex items-center gap-2">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                    <span>{{ $isRtl ? 'خصم الأشقاء مفعل تلقائياً عند تسجيل أكثر من لاعب من نفس الأسرة.' : 'Automatic sibling discount applies when enrolling multiple players from the same family.' }}</span>
                </div>
            @endif
        </div>
    </section>

@endsection
