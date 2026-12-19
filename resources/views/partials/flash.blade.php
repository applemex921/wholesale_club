{{-- সফল/ভুল মেসেজ (session flash + ভ্যালিডেশন এরর)। সব লেআউটে একই। --}}
@if (session('success'))
    <div class="alert alert-success" x-data="{ show: true }" x-show="show" x-transition>
        <x-icon name="circle-check" class="w-5 h-5 mt-px" />
        <div class="flex-1">{{ session('success') }}</div>
        <button type="button" @click="show = false" class="opacity-60 hover:opacity-100"><x-icon name="x" class="w-4 h-4" /></button>
    </div>
@endif
@if (session('error'))
    <div class="alert alert-error" x-data="{ show: true }" x-show="show" x-transition>
        <x-icon name="circle-alert" class="w-5 h-5 mt-px" />
        <div class="flex-1">{{ session('error') }}</div>
        <button type="button" @click="show = false" class="opacity-60 hover:opacity-100"><x-icon name="x" class="w-4 h-4" /></button>
    </div>
@endif
@if (session('dev_otp'))
    {{-- শুধু সুপার অ্যাডমিন "টেস্টের সময় OTP স্ক্রিনে দেখাও" চালু রাখলে (SMS প্রোভাইডার না থাকলে) --}}
    <div class="alert alert-warn">
        <x-icon name="smartphone" class="w-5 h-5 mt-px" />
        <div class="flex-1">{{ __('টেস্ট মোড: আপনার OTP') }} <b class="font-mono text-base tracking-widest">{{ session('dev_otp') }}</b></div>
    </div>
@endif
@if (session('sms_warning'))
    <div class="alert alert-warn">
        <x-icon name="circle-alert" class="w-5 h-5 mt-px" />
        <div class="flex-1">{{ session('sms_warning') }}</div>
    </div>
@endif
@if ($errors->any() && empty($skipErrors))
    <div class="alert alert-error">
        <x-icon name="triangle-alert" class="w-5 h-5 mt-px" />
        <ul class="flex-1 space-y-0.5">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
    </div>
@endif
