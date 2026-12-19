{{-- সিস্টেম সেটিংস (settings টেবিল)। নতুন সেটিং যোগ: Setting::DEFAULTS + SettingRequest + এই ফর্ম --}}
@extends('layouts.admin')
@section('title', __('সেটিংস'))
@section('content')
<form method="POST" action="{{ route('admin.settings.update') }}" class="space-y-4 max-w-3xl">
    @csrf @method('PUT')
    <div class="card grid sm:grid-cols-2 gap-3">
        <h3 class="sm:col-span-2 card-title flex items-center gap-2"><x-icon name="building-2" class="w-5 h-5 text-brand-500" /> {{ __('কোম্পানি') }}</h3>
        <div><label class="label">{{ __('কোম্পানির নাম') }}</label><input name="company_name" value="{{ old('company_name', $settings['company_name']) }}" class="input" required></div>
        <div><label class="label">{{ __('ফোন') }}</label><input name="company_phone" value="{{ old('company_phone', $settings['company_phone']) }}" class="input"></div>
        <div class="sm:col-span-2"><label class="label">{{ __('ঠিকানা') }}</label><input name="company_address" value="{{ old('company_address', $settings['company_address']) }}" class="input"></div>
        <div class="sm:col-span-2"><label class="label">{{ __('ভাউচারে কোম্পানি প্রতিনিধির নাম') }}</label><input name="company_representative" value="{{ old('company_representative', $settings['company_representative']) }}" class="input"></div>
    </div>

    <div class="card grid sm:grid-cols-2 gap-3">
        <h3 class="sm:col-span-2 card-title flex items-center gap-2"><x-icon name="credit-card" class="w-5 h-5 text-brand-500" /> {{ __('ক্রেডিট ও কিস্তি') }}</h3>
        <div><label class="label">{{ __('সার্ভিস চার্জের ধরন') }}</label>
            <select name="service_charge_type" class="input">
                <option value="percent" @selected($settings['service_charge_type'] === 'percent')>{{ __('শতকরা (%)') }}</option>
                <option value="fixed" @selected($settings['service_charge_type'] === 'fixed')>{{ __('ফিক্সড (৳)') }}</option></select></div>
        <div><label class="label">{{ __('সার্ভিস চার্জ %') }}</label><input type="number" step="0.01" name="service_charge_percent" value="{{ old('service_charge_percent', $settings['service_charge_percent']) }}" class="input"></div>
        <div><label class="label">{{ __('সার্ভিস চার্জ ফিক্সড (৳)') }}</label><input type="number" step="0.01" name="service_charge_fixed" value="{{ old('service_charge_fixed', $settings['service_charge_fixed']) }}" class="input"></div>
        <div><label class="label">{{ __('কিস্তি শুরু') }}</label>
            <select name="installment_start" class="input">
                <option value="after_delivery" @selected($settings['installment_start'] === 'after_delivery')>{{ __('ডেলিভারির পরের দিন') }}</option>
                <option value="on_confirm" @selected($settings['installment_start'] === 'on_confirm')>{{ __('অর্ডার কনফার্মের দিন') }}</option></select></div>
        <div><label class="label">{{ __('দৈনিক কিস্তি সর্বনিম্ন (৳)') }}</label><input type="number" name="min_daily_installment" value="{{ old('min_daily_installment', $settings['min_daily_installment']) }}" class="input"></div>
        <div><label class="label">{{ __('দৈনিক কিস্তি সর্বোচ্চ (৳)') }}</label><input type="number" name="max_daily_installment" value="{{ old('max_daily_installment', $settings['max_daily_installment']) }}" class="input"></div>
        <div><label class="label">{{ __('প্রিসেট অপশন (কমা দিয়ে)') }}</label><input name="daily_installment_presets" value="{{ old('daily_installment_presets', $settings['daily_installment_presets']) }}" class="input"></div>
        <div><label class="label">{{ __('কত দিন overdue হলে ক্রেডিট বন্ধ') }}</label><input type="number" name="overdue_block_days" value="{{ old('overdue_block_days', $settings['overdue_block_days']) }}" class="input"></div>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="late_fee_enabled" value="1" @checked($settings['late_fee_enabled'])> {{ __('লেট ফি চালু (Phase 1-এ ডিফল্ট বন্ধ)') }}</label>
        <div><label class="label">{{ __('লেট ফি (৳)') }}</label><input type="number" step="0.01" name="late_fee_amount" value="{{ old('late_fee_amount', $settings['late_fee_amount']) }}" class="input"></div>
    </div>

    <div class="card grid sm:grid-cols-2 gap-3">
        <h3 class="sm:col-span-2 card-title flex items-center gap-2"><x-icon name="user-plus" class="w-5 h-5 text-brand-500" /> {{ __('রেজিস্ট্রেশন') }}</h3>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="trade_license_required" value="1" @checked($settings['trade_license_required'])> {{ __('ট্রেড লাইসেন্স বাধ্যতামূলক') }}</label>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="allow_wallet_before_approval" value="1" @checked($settings['allow_wallet_before_approval'])> {{ __('approve এর আগে ওয়ালেট/ক্যাশে কেনা যাবে') }}</label>
    </div>

    {{-- v4.0: ক্রেডিট নিয়ম ও ফিল্ড যাচাই --}}
    <div class="card grid sm:grid-cols-2 gap-3">
        <h3 class="sm:col-span-2 card-title flex items-center gap-2"><x-icon name="shield-check" class="w-5 h-5 text-brand-500" /> {{ __('ক্রেডিট নিয়ম ও ফিল্ড যাচাই') }}</h3>
        <label class="flex items-start gap-2 text-sm"><input type="checkbox" name="credit_requires_field_verification" value="1" class="check mt-0.5" @checked($settings['credit_requires_field_verification'])> <span>{{ __('ফিল্ড অফিসারের যাচাই ও অ্যাডমিন অনুমোদন ছাড়া কেউ ক্রেডিটে কিনতে পারবে না') }}</span></label>
        <label class="flex items-start gap-2 text-sm"><input type="checkbox" name="credit_single_open_purchase" value="1" class="check mt-0.5" @checked($settings['credit_single_open_purchase'])> <span>{{ __('আগের ক্রেডিট কেনাকাটার সম্পূর্ণ বকেয়া শোধ না হলে নতুন ক্রেডিট কেনা বন্ধ (লিমিট বাকি থাকলেও)') }}</span></label>
        <label class="flex items-start gap-2 text-sm"><input type="checkbox" name="field_manager_review" value="1" class="check mt-0.5" @checked($settings['field_manager_review'])> <span>{{ __('অফিসারের রিপোর্ট আগে ফিল্ড ম্যানেজার দেখে অ্যাডমিনকে পাঠাবে') }}</span></label>
        <div class="flex flex-col gap-2">
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="field_require_gps" value="1" class="check" @checked($settings['field_require_gps'])> {{ __('ভিজিটে GPS লোকেশন বাধ্যতামূলক') }}</label>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="field_require_photo" value="1" class="check" @checked($settings['field_require_photo'])> {{ __('ভিজিটে দোকানের ছবি বাধ্যতামূলক') }}</label>
        </div>
        <div class="sm:col-span-2"><label class="label">{{ __('ক্রেডিট লিমিটের অপশন (কমা দিয়ে)') }}</label><input name="credit_limit_options" value="{{ old('credit_limit_options', $settings['credit_limit_options']) }}" class="input" placeholder="2000,5000,10000,20000">
            <div class="text-xs text-slate-500 mt-1">{{ __('ফিল্ড অফিসার এগুলো থেকে সুপারিশ করবে; অ্যাডমিন চূড়ান্ত অনুমোদনে যেকোনো পরিমাণ দিতে পারবেন।') }}</div></div>
    </div>

    {{-- v4.0: সার্ভিস চার্জ, ডেলিভারি চার্জ ও ডেলিভারি সময় --}}
    <div class="card grid sm:grid-cols-3 gap-3">
        <h3 class="sm:col-span-3 card-title flex items-center gap-2"><x-icon name="truck" class="w-5 h-5 text-brand-500" /> {{ __('ভাউচারের চার্জ ও ডেলিভারি') }}</h3>
        <div class="sm:col-span-3 text-xs font-bold uppercase tracking-wide text-slate-500">{{ __('ক্যাশ / মেইন ব্যালেন্স / অনলাইন কেনায় সার্ভিস চার্জ') }}</div>
        <div><label class="label">{{ __('ধরন') }}</label><select name="cash_service_charge_type" class="input">
            <option value="percent" @selected($settings['cash_service_charge_type'] === 'percent')>{{ __('শতাংশ (%)') }}</option>
            <option value="fixed" @selected($settings['cash_service_charge_type'] === 'fixed')>{{ __('ফিক্সড (৳)') }}</option></select></div>
        <div><label class="label">{{ __('সার্ভিস চার্জ %') }}</label><input type="number" step="0.01" min="0" max="100" name="cash_service_charge_percent" value="{{ old('cash_service_charge_percent', $settings['cash_service_charge_percent']) }}" class="input"></div>
        <div><label class="label">{{ __('সার্ভিস চার্জ ফিক্সড (৳)') }}</label><input type="number" step="0.01" min="0" name="cash_service_charge_fixed" value="{{ old('cash_service_charge_fixed', $settings['cash_service_charge_fixed']) }}" class="input"></div>
        <p class="sm:col-span-3 text-xs text-slate-500 -mt-1">{{ __('ক্রেডিট কেনার সার্ভিস চার্জ উপরের “ক্রেডিট ও কিস্তি” অংশে।') }}</p>
        <div class="sm:col-span-3 text-xs font-bold uppercase tracking-wide text-slate-500 pt-2">{{ __('ডেলিভারি চার্জ') }}</div>
        <div><label class="label">{{ __('ক্যাশ/মেইন ব্যালেন্স অর্ডারে (৳)') }}</label><input type="number" step="0.01" min="0" name="delivery_charge_cash" value="{{ old('delivery_charge_cash', $settings['delivery_charge_cash']) }}" class="input"></div>
        <div><label class="label">{{ __('ক্রেডিট অর্ডারে (৳)') }}</label><input type="number" step="0.01" min="0" name="delivery_charge_credit" value="{{ old('delivery_charge_credit', $settings['delivery_charge_credit']) }}" class="input"></div>
        <div><label class="label">{{ __('এত টাকার বেশি হলে ফ্রি (0 = কখনো না)') }}</label><input type="number" step="0.01" min="0" name="delivery_free_above" value="{{ old('delivery_free_above', $settings['delivery_free_above']) }}" class="input"></div>
        <div class="sm:col-span-3 text-xs font-bold uppercase tracking-wide text-slate-500 pt-2">{{ __('ডেলিভারি সময় (দিন)') }}</div>
        <div><label class="label">{{ __('ক্যাশ/মেইন ব্যালেন্সে কেনা') }}</label><input type="number" min="0" max="90" name="delivery_days_cash" value="{{ old('delivery_days_cash', $settings['delivery_days_cash']) }}" class="input"></div>
        <div><label class="label">{{ __('ক্রেডিটে কেনা') }}</label><input type="number" min="0" max="90" name="delivery_days_credit" value="{{ old('delivery_days_credit', $settings['delivery_days_credit']) }}" class="input"></div>
        <p class="text-xs text-slate-500 self-end">{{ __('প্রোডাক্ট এডিট পেজে প্রতিটি প্রোডাক্টের আলাদা সময়ও দেওয়া যায়।') }}</p>
    </div>

    {{-- v4.0: ক্যাশব্যাক --}}
    <div class="card grid sm:grid-cols-2 gap-3">
        <h3 class="sm:col-span-2 card-title flex items-center gap-2"><x-icon name="gift" class="w-5 h-5 text-brand-500" /> {{ __('ক্যাশব্যাক নিয়ম') }}</h3>
        <label class="flex items-start gap-2 text-sm"><input type="checkbox" name="cashback_credit_enabled" value="1" class="check mt-0.5" @checked($settings['cashback_credit_enabled'])> <span>{{ __('ক্রেডিট কেনায়ও ক্যাশব্যাক দেওয়া যাবে (সব কিস্তি শোধ হলে জমা হবে)') }}</span></label>
        <a href="{{ route('admin.cashback.index') }}" class="link-more self-center">{{ __('ক্যাশব্যাক অফার/ক্যাম্পেইন ম্যানেজ করুন') }} <x-icon name="arrow-right" class="w-4 h-4" /></a>
    </div>

    <div class="card space-y-2">
        <h3 class="card-title flex items-center gap-2"><x-icon name="scroll-text" class="w-5 h-5 text-brand-500" /> {{ __('ভাউচারের শর্তাবলী') }}</h3>
        <textarea name="voucher_terms" rows="6" class="input">{{ old('voucher_terms', $settings['voucher_terms']) }}</textarea>
        <p class="text-xs text-slate-500">{{ __('প্রতিটি শর্ত নতুন লাইনে। চূড়ান্ত টেক্সট আইনজীবীর পরামর্শে বসান।') }}</p>
    </div>
    <button class="btn-primary">{{ __('সেভ করুন') }}</button>
</form>
@endsection
