@extends('public.layout')

@php
    $isRtl = app()->getLocale() === 'ar';
    $selectedProgram = request()->query('program', old('program'));
@endphp

@section('title', ($isRtl ? 'سجّل وتواصل' : 'Register & Contact') . ' · ' . ($isRtl ? 'أكاديمية النسور' : 'Eagles Academy'))

@section('content')

    {{-- Breadcrumb Hero --}}
    <section class="bg-[#111114] text-white py-14 lg:py-20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-3">
            <div class="text-xs text-white/60 flex items-center gap-2">
                <a href="{{ route('public.home') }}" class="hover:text-white">{{ $isRtl ? 'الرئيسية' : 'Home' }}</a>
                <span>/</span>
                <span class="text-[#FCA5A5]">{{ $isRtl ? 'سجّل وتواصل' : 'Register & Contact' }}</span>
            </div>
            <h1 class="font-display font-extrabold text-3xl sm:text-5xl">
                {{ $isRtl ? 'سجّل لاعبك أو تواصل معنا' : 'Register Your Player or Contact Us' }}
            </h1>
            <p class="text-white/75 max-w-2xl leading-relaxed">
                {{ $isRtl ? 'سجّل بيانات اللاعب لحجز حصة تقييم مجانية، وسيظهر طلبك فوراً لإدارة الأكاديمية للتواصل معك.' : 'Submit your player details for a free assessment trial — your request goes straight to our academy coordinators.' }}
            </p>
        </div>
    </section>

    <section class="py-16 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-10">

            {{-- Registration Form --}}
            <div class="lg:col-span-7 bg-white rounded-3xl border border-[#E7E5E0] p-6 sm:p-8 shadow-sm">
                <h2 class="font-display font-extrabold text-2xl text-[#111114] mb-2">
                    {{ $isRtl ? 'استمارة تسجيل لاعب جديد / حصة تجريبية' : 'New Player / Trial Registration Form' }}
                </h2>
                <p class="text-xs text-[#6B7280] mb-6">
                    {{ $isRtl ? 'الحقول المميزة بعلامة (*) مطلوبة.' : 'Fields marked with (*) are required.' }}
                </p>

                @if (session('public_registration_success'))
                    <div class="mb-6 rounded-2xl bg-[#ECFDF5] border border-[#16A34A] px-5 py-4 text-sm text-[#065F46] font-bold flex items-center gap-2">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        <span>{{ session('public_registration_success') }}</span>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="mb-6 rounded-2xl bg-[#FEF2F2] border border-[#EF4444] px-5 py-4 text-xs text-[#991B1B] space-y-1">
                        @foreach ($errors->all() as $error)
                            <div>• {{ $error }}</div>
                        @endforeach
                    </div>
                @endif

                <form method="POST" action="{{ route('public.register.store') }}" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    @csrf
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-[#374151] mb-1.5">{{ $isRtl ? 'اسم اللاعب بالكامل *' : 'Player Full Name *' }}</label>
                        <input type="text" name="player_name" value="{{ old('player_name') }}" required
                               class="w-full px-4 py-3 rounded-xl border border-[#E7E5E0] bg-[#F7F6F3] text-sm focus:outline-none focus:border-[#C8102E]">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#374151] mb-1.5">{{ $isRtl ? 'تاريخ الميلاد *' : 'Date of Birth *' }}</label>
                        <input type="date" name="birth_date" value="{{ old('birth_date') }}" required
                               class="w-full px-4 py-3 rounded-xl border border-[#E7E5E0] bg-[#F7F6F3] text-sm focus:outline-none focus:border-[#C8102E]">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#374151] mb-1.5">{{ $isRtl ? 'البرنامج المطلوب' : 'Preferred Program' }}</label>
                        <select name="program" class="w-full px-4 py-3 rounded-xl border border-[#E7E5E0] bg-[#F7F6F3] text-sm focus:outline-none focus:border-[#C8102E]">
                            <option value="">{{ $isRtl ? 'اختر البرنامج أو الفئة...' : 'Select a program...' }}</option>
                            @foreach ($teams as $team)
                                <option value="{{ $team->name }}" @selected($selectedProgram === $team->name)>{{ $team->name }}</option>
                            @endforeach
                            @foreach ($plans as $plan)
                                <option value="{{ $plan->name }}" @selected($selectedProgram === $plan->name)>{{ $plan->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#374151] mb-1.5">{{ $isRtl ? 'اسم ولي الأمر *' : 'Guardian Name *' }}</label>
                        <input type="text" name="guardian_name" value="{{ old('guardian_name') }}" required
                               class="w-full px-4 py-3 rounded-xl border border-[#E7E5E0] bg-[#F7F6F3] text-sm focus:outline-none focus:border-[#C8102E]">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#374151] mb-1.5">{{ $isRtl ? 'موبايل ولي الأمر *' : 'Guardian Mobile *' }}</label>
                        <input type="tel" name="guardian_phone" value="{{ old('guardian_phone') }}" required dir="ltr"
                               class="w-full px-4 py-3 rounded-xl border border-[#E7E5E0] bg-[#F7F6F3] text-sm focus:outline-none focus:border-[#C8102E]">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#374151] mb-1.5">{{ $isRtl ? 'أنسب وقت للتواصل' : 'Best Time to Call' }}</label>
                        <input type="text" name="preferred_time" value="{{ old('preferred_time') }}"
                               placeholder="{{ $isRtl ? 'مثال: بعد 5 مساءً' : 'e.g. After 5 PM' }}"
                               class="w-full px-4 py-3 rounded-xl border border-[#E7E5E0] bg-[#F7F6F3] text-sm focus:outline-none focus:border-[#C8102E]">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#374151] mb-1.5">{{ $isRtl ? 'عرفتنا منين؟' : 'How did you hear about us?' }}</label>
                        <input type="text" name="referral_source" value="{{ old('referral_source') }}"
                               placeholder="{{ $isRtl ? 'فيسبوك / صديق / جوجل' : 'Facebook / Friend / Google' }}"
                               class="w-full px-4 py-3 rounded-xl border border-[#E7E5E0] bg-[#F7F6F3] text-sm focus:outline-none focus:border-[#C8102E]">
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-[#374151] mb-1.5">{{ $isRtl ? 'ملاحظات إضافية' : 'Additional Notes' }}</label>
                        <textarea name="notes" rows="3"
                                  class="w-full px-4 py-3 rounded-xl border border-[#E7E5E0] bg-[#F7F6F3] text-sm focus:outline-none focus:border-[#C8102E]">{{ old('notes') }}</textarea>
                    </div>

                    <div class="sm:col-span-2 flex items-center gap-2.5">
                        <input type="checkbox" id="whatsapp_opt_in" name="whatsapp_opt_in" value="1" checked class="rounded border-[#D1D5DB] text-[#C8102E]">
                        <label for="whatsapp_opt_in" class="text-xs font-semibold text-[#374151]">
                            {{ $isRtl ? 'كلموني على واتساب على نفس الرقم' : 'Contact me on WhatsApp at the same number' }}
                        </label>
                    </div>

                    <div class="sm:col-span-2 pt-2">
                        <button type="submit"
                                class="w-full px-6 py-4 rounded-xl bg-[#C8102E] hover:bg-[#A60D24] text-white font-bold text-sm shadow-md transition cursor-pointer">
                            {{ $isRtl ? 'تأكيد وإرسال الطلب' : 'Submit Registration Request' }}
                        </button>
                    </div>
                </form>
            </div>

            {{-- Right Column: After You Send + Contact Details --}}
            <div class="lg:col-span-5 space-y-6">
                <div class="rounded-3xl bg-[#111114] text-white p-7 space-y-5">
                    <h3 class="font-display font-extrabold text-xl">{{ $isRtl ? 'ماذا يحدث بعد الإرسال؟' : 'What Happens Next?' }}</h3>
                    <ol class="space-y-4 text-sm">
                        <li class="flex items-start gap-3">
                            <span class="w-6 h-6 rounded-full bg-[#C8102E] text-white flex items-center justify-center text-xs font-bold shrink-0">1</span>
                            <span class="text-white/80">{{ $isRtl ? 'يصل طلبك فوراً لفريق إدارة الأكاديمية لتحديد المجموعة العمرية المناسبة.' : 'Your request reaches our coordinators immediately to match the right age squad.' }}</span>
                        </li>
                        <li class="flex items-start gap-3">
                            <span class="w-6 h-6 rounded-full bg-[#C8102E] text-white flex items-center justify-center text-xs font-bold shrink-0">2</span>
                            <span class="text-white/80">{{ $isRtl ? 'نتواصل معك هاتفياً أو عبر واتساب لتأكيد موعد حصة التجربة المجانية.' : 'We call or WhatsApp you to confirm your free trial session time.' }}</span>
                        </li>
                        <li class="flex items-start gap-3">
                            <span class="w-6 h-6 rounded-full bg-[#C8102E] text-white flex items-center justify-center text-xs font-bold shrink-0">3</span>
                            <span class="text-white/80">{{ $isRtl ? 'يحصل ولي الأمر على حساب التطبيق لمتابعة الحضور والتقييمات.' : 'Parents receive app access to track attendance and coach reports.' }}</span>
                        </li>
                    </ol>
                </div>

                <div class="rounded-3xl bg-white border border-[#E7E5E0] p-7 space-y-4">
                    <h3 class="font-display font-extrabold text-xl text-[#111114]">{{ $isRtl ? 'بيانات التواصل المباشر' : 'Direct Contact Details' }}</h3>
                    <div class="space-y-3 text-sm text-[#374151]">
                        @if ($contact['phone'])
                            <div><strong>{{ $isRtl ? 'الهاتف:' : 'Phone:' }}</strong> <a href="tel:{{ $contact['phone'] }}" class="text-[#C8102E] font-bold" dir="ltr">{{ $contact['phone'] }}</a></div>
                        @endif
                        @if ($contact['email'])
                            <div><strong>{{ $isRtl ? 'البريد:' : 'Email:' }}</strong> <a href="mailto:{{ $contact['email'] }}" class="text-[#111114] font-semibold">{{ $contact['email'] }}</a></div>
                        @endif
                        @if ($contact['address'])
                            <div><strong>{{ $isRtl ? 'العنوان:' : 'Address:' }}</strong> {{ $contact['address'] }}</div>
                        @endif
                        @if ($contact['working_hours'])
                            <div><strong>{{ $isRtl ? 'ساعات العمل:' : 'Working Hours:' }}</strong> {{ $contact['working_hours'] }}</div>
                        @endif
                    </div>

                    @if ($contact['whatsapp_digits'])
                        <a href="https://wa.me/{{ $contact['whatsapp_digits'] }}" target="_blank" rel="noopener"
                           class="block text-center px-5 py-3 rounded-xl bg-[#16A34A] hover:bg-[#15803D] text-white font-bold text-sm transition">
                            {{ $isRtl ? 'تواصل فوري عبر واتساب' : 'Instant Chat on WhatsApp' }}
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </section>

@endsection
