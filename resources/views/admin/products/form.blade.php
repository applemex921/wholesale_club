{{--
| প্রোডাক্ট তৈরি/এডিট ফর্ম (কন্ট্রোলার: Admin/ProductController)
| • দাম + ছাড় % → দোকানদার ছাড়ের পরের দামে কেনে (পাশে লাইভ হিসাব)
| • যত খুশি ছবি: একসাথে কয়েকটা বাছাই করুন; ছবি টেনে ক্রম বদলান; প্রথম ছবি = মূল ছবি
| ছবি আপলোডের জন্য enctype="multipart/form-data" জরুরি।
--}}
@extends('layouts.admin')
@section('title', $product->exists ? __('প্রোডাক্ট এডিট') : __('নতুন প্রোডাক্ট'))
@section('content')
<form method="POST" enctype="multipart/form-data" action="{{ $product->exists ? route('admin.products.update', $product) : route('admin.products.store') }}"
      class="grid lg:grid-cols-[1fr_360px] gap-5 items-start"
      x-data="{ price: {{ (float) old('price', $product->price ?? 0) }}, disc: {{ (float) old('discount_percent', $product->discount_percent ?? 0) }}, cost: {{ (float) old('cost_price', $product->cost_price ?? 0) ?: "''" }},
                aud: {{ Js::from(old('audience', $product->audience ?: 'all')) }}, cprice: {{ (float) old('customer_price', $product->customer_price ?? 0) ?: "''" }}, sprice: {{ (float) old('shop_price', $product->shop_price ?? 0) ?: "''" }},
                off(v) { return Math.round((v > 0 ? v : this.price) * (100 - Math.min(this.disc || 0, 100))) / 100 },
                get base() { return this.aud === 'customer' ? (this.cprice > 0 ? this.cprice : this.price) : (this.sprice > 0 ? this.sprice : this.price) },
                get sale() { return this.off(this.aud === 'customer' ? this.cprice : this.sprice) },
                get ssale() { return this.off(this.sprice) },
                get csale() { return this.off(this.cprice) },
                fmt(v) { return Number(v || 0).toLocaleString('en-US', {minimumFractionDigits: 2}) } }">
    @csrf @if ($product->exists) @method('PUT') @endif
    <div class="space-y-5">
        <div class="card grid sm:grid-cols-2 gap-4">
            <div class="sm:col-span-2 card-title">{{ __('প্রোডাক্টের তথ্য') }}</div>
            <div class="sm:col-span-2"><label class="label">{{ __('নাম *') }}</label><input name="name" value="{{ old('name', $product->name) }}" class="input" required></div>
            <div><label class="label">SKU *</label><input name="sku" value="{{ old('sku', $product->sku) }}" class="input" required></div>
            <div><label class="label">{{ __('ক্যাটাগরি *') }}</label>
                <select name="category_id" class="input" required><option value="">{{ __('— বাছাই করুন —') }}</option>
                    @foreach ($categories as $c)<option value="{{ $c->id }}" @selected(old('category_id', $product->category_id) == $c->id)>{{ $c->name }}</option>@endforeach</select></div>
            <div><label class="label">{{ __('ইউনিট *') }}</label><input name="unit" value="{{ old('unit', $product->unit) }}" class="input" placeholder="pcs / kg / box / carton" required></div>
            <div><label class="label">{{ __('স্ট্যাটাস') }}</label>
                <select name="status" class="input">
                    <option value="active" @selected(old('status', $product->status) === 'active')>{{ __('সক্রিয়') }}</option>
                    <option value="inactive" @selected(old('status', $product->status) === 'inactive')>{{ __('নিষ্ক্রিয়') }}</option>
                </select></div>
            <div><label class="label">{{ __('সর্বনিম্ন অর্ডার (MOQ)') }}</label><input type="number" name="min_order_qty" min="1" value="{{ old('min_order_qty', $product->min_order_qty ?: 1) }}" class="input"></div>
            <div><label class="label">{{ __('প্যাক সাইজ (এর গুণিতকে অর্ডার)') }}</label><input type="number" name="qty_step" min="1" value="{{ old('qty_step', $product->qty_step ?: 1) }}" class="input"></div>
            <div class="sm:col-span-2"><label class="label">{{ __('বিবরণ') }}</label><textarea name="description" rows="4" class="input">{{ old('description', $product->description) }}</textarea></div>
        </div>

        {{-- ===== ছবি (যত খুশি) ===== --}}
        <div class="card" x-data="productImages()">
            <div class="flex items-center justify-between gap-3">
                <div><div class="card-title">{{ __('ছবি') }}</div><div class="card-sub">{{ __('যত খুশি ছবি দিন। প্রথম ছবিটা মূল ছবি; টেনে এনে ক্রম বদলান। দোকানদার কার্ডে মাউস/আঙুল নিলে ছবিগুলো স্লাইড হবে।') }}</div></div>
            </div>
            <div class="mt-4 grid grid-cols-3 sm:grid-cols-5 gap-3" x-ref="list">
                @foreach ($product->exists ? $product->images : [] as $img)
                    <div class="relative group rounded-xl overflow-hidden ring-1 ring-slate-200 dark:ring-white/10 aspect-square bg-slate-50 cursor-move" draggable="true"
                         @dragstart="drag = $el" @dragover.prevent @drop.prevent="drop($el)">
                        <input type="hidden" name="image_order[]" value="{{ $img->id }}">
                        <img src="{{ $img->url() }}" alt="" class="w-full h-full object-cover" loading="lazy">
                        <span class="absolute left-1.5 top-1.5 badge bg-black/60 text-white text-[10px]! px-1.5! py-0.5!" x-show="$el.parentElement.firstElementChild === $el">{{ __('মূল') }}</span>
                        <label class="absolute right-1.5 top-1.5 flex items-center gap-1 rounded-lg bg-white/90 dark:bg-slate-900/90 px-1.5 py-1 text-[11px] font-semibold text-rose-600 cursor-pointer">
                            <input type="checkbox" name="remove_images[]" value="{{ $img->id }}" class="check w-3.5! h-3.5!"> {{ __('মুছুন') }}
                        </label>
                    </div>
                @endforeach
                <template x-for="(u, k) in previews" :key="k">
                    <div class="relative rounded-xl overflow-hidden ring-2 ring-brand-400 aspect-square"><img :src="u" class="w-full h-full object-cover" alt=""><span class="absolute left-1.5 bottom-1.5 badge bg-brand-600 text-white text-[10px]!">{{ __('নতুন') }}</span></div>
                </template>
                <label class="aspect-square rounded-xl border-2 border-dashed border-slate-300 dark:border-white/15 grid place-items-center text-center text-xs text-slate-500 cursor-pointer hover:border-brand-400 hover:text-brand-600">
                    <span><x-icon name="upload" class="w-6 h-6 mx-auto mb-1" />{{ __('ছবি যোগ করুন') }}</span>
                    <input type="file" name="images[]" accept="image/jpeg,image/png,image/webp" multiple class="sr-only" @change="pick($event)">
                </label>
            </div>
            <div class="mt-2 text-xs text-slate-500">{{ __('jpg/png/webp, যত বড়ই হোক — ব্রাউজারেই ছোট করে পাঠায়। একবারে ২০টা, পরে আরও যোগ করা যায়।') }}</div>
            @error('images')<div class="err">{{ $message }}</div>@enderror @error('images.*')<div class="err">{{ $message }}</div>@enderror

            {{-- v6.1 ছবির মাপ (W × H): খালি রাখলে সাইটের সাধারণ সেটিং (অ্যাডমিন → ছবি দেখানোর নিয়ম) --}}
            <div class="mt-4 rounded-xl bg-slate-50 dark:bg-white/[.03] p-3 space-y-3"
                 x-data="{ w: {{ Js::from(old('img_w', $product->img_w)) }}, h: {{ Js::from(old('img_h', $product->img_h)) }}, fit: {{ Js::from(old('img_fit', $product->img_fit ?: 'cover')) }} }">
                <div class="flex items-center gap-2 text-sm font-semibold"><x-icon name="crop" class="w-4 h-4 text-brand-600" /> {{ __('ছবির সাইজ (প্রস্থ × উচ্চতা)') }}</div>
                <div class="flex flex-wrap gap-1.5">
                    @foreach ([[800, 800, '১:১'], [800, 1000, '৪:৫'], [1000, 750, '৪:৩'], [1280, 720, '১৬:৯'], [600, 900, '২:৩']] as [$pw, $ph, $pl])
                        <button type="button" class="btn btn-sm" :class="w == {{ $pw }} && h == {{ $ph }} && 'border-brand-500! bg-brand-50! text-brand-700!'" @click="w = {{ $pw }}; h = {{ $ph }}">{{ $pw }}×{{ $ph }} <span class="text-slate-400">({{ $pl }})</span></button>
                    @endforeach
                    <button type="button" class="btn btn-sm" @click="w = ''; h = ''">{{ __('সাধারণ সেটিং') }}</button>
                </div>
                <div class="flex flex-wrap items-end gap-2">
                    <div><label class="label">{{ __('প্রস্থ (W) px') }}</label><input type="number" name="img_w" x-model="w" min="100" max="3000" class="input w-28" placeholder="800"></div>
                    <span class="pb-2.5 font-bold text-slate-400">×</span>
                    <div><label class="label">{{ __('উচ্চতা (H) px') }}</label><input type="number" name="img_h" x-model="h" min="100" max="3000" class="input w-28" placeholder="800"></div>
                    <div class="w-14 rounded-md border-2 border-dashed border-brand-400 bg-white dark:bg-slate-900 mb-1" x-show="w && h" :style="`aspect-ratio: ${w} / ${h}; max-height: 4.5rem`" title="{{ __('দেখতে এমন হবে') }}"></div>
                </div>
                <div class="flex flex-wrap gap-4 text-sm" x-show="w && h">
                    <label class="flex items-center gap-1.5"><input type="radio" name="img_fit" value="cover" x-model="fit" class="check"> {{ __('কেটে ঠিক এই মাপে') }}</label>
                    <label class="flex items-center gap-1.5"><input type="radio" name="img_fit" value="contain" x-model="fit" class="check"> {{ __('পুরো ছবি রেখে (চারপাশে সাদা)') }}</label>
                </div>
                @if ($product->exists && $product->images->count())
                    <label class="flex items-center gap-1.5 text-sm" x-show="w && h"><input type="checkbox" name="img_resize_old" value="1" class="check"> {{ __('আগের ছবিগুলোও এই মাপে বদলান') }}</label>
                @endif
                <div class="text-xs text-slate-500">{{ __('খালি রাখলে সব প্রোডাক্টের মতো সাধারণ সেটিং চলবে। মাপ দিলে নতুন আপলোড করা ছবি এই মাপে সেভ হবে, আর দোকানদার/কাস্টমার কার্ডে এই আকারে দেখাবে।') }}</div>
                @error('img_w')<div class="err">{{ $message }}</div>@enderror @error('img_h')<div class="err">{{ $message }}</div>@enderror
            </div>
        </div>
    </div>

    {{-- ===== দাম ও ছাড় ===== --}}
    <div class="space-y-5 lg:sticky lg:top-24">
        <div class="card space-y-4">
            <div class="card-title">{{ __('দাম ও ছাড়') }}</div>
            <div><label class="label">{{ __('দাম — সবার জন্য (৳) *') }}</label><input type="number" step="0.01" min="0" name="price" x-model.number="price" class="input" required>
                <div class="mt-1 text-xs text-slate-500">{{ __('দোকানদার বা সাধারণ কাস্টমারের আলাদা দাম না দিলে সবাই এই দামে কিনবে।') }}</div></div>
            <div><label class="label">{{ __('ছাড় (%)') }}</label>
                <div class="relative"><input type="number" step="0.01" min="0" max="90" name="discount_percent" x-model.number="disc" class="input pr-10!"><span class="absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-400 font-bold">%</span></div>
                <div class="mt-2 flex flex-wrap gap-1.5">@foreach ([0, 5, 10, 15, 20, 25] as $d)<button type="button" class="badge bg-slate-100 text-slate-600 hover:bg-brand-50 hover:text-brand-700 dark:bg-white/5 dark:text-slate-300" @click="disc = {{ $d }}">{{ $d }}%</button>@endforeach</div>
                @error('discount_percent')<div class="err">{{ $message }}</div>@enderror</div>
            <div><label class="label">{{ __('আগের দাম (ঐচ্ছিক, কেটে দেখাবে)') }}</label><input type="number" step="0.01" min="0" name="compare_price" value="{{ old('compare_price', $product->compare_price) }}" class="input"></div>
            {{-- v6.0: কাকে দেখাবে + সাধারণ কাস্টমারের আলাদা দাম --}}
            <div><label class="label">{{ __('কার জন্য প্রোডাক্ট') }}</label>
                <div class="grid grid-cols-3 gap-1.5">
                    @foreach (\App\Models\Product::audienceLabels() as $k => $lbl)
                        <label class="cursor-pointer"><input type="radio" name="audience" value="{{ $k }}" x-model="aud" class="peer sr-only">
                            <span class="block text-center rounded-xl border-2 border-slate-200 dark:border-white/10 px-2 py-2 text-xs font-semibold peer-checked:border-brand-500 peer-checked:bg-brand-50 peer-checked:text-brand-700 dark:peer-checked:bg-brand-500/15 dark:peer-checked:text-brand-200">{{ $k === 'all' ? __('সবাই') : $lbl }}</span></label>
                    @endforeach
                </div>
                @error('audience')<div class="err">{{ $message }}</div>@enderror</div>
            {{-- v6.1: তিন দাম — সবার / দোকানদারের / সাধারণ কাস্টমারের --}}
            <div class="grid grid-cols-2 gap-2">
                <div x-show="aud !== 'customer'"><label class="label">{{ __('দোকানদারের দাম (৳)') }}</label>
                    <input type="number" step="0.01" min="0" name="shop_price" x-model.number="sprice" class="input" placeholder="{{ __('ফাঁকা = সবার দাম') }}">
                    @error('shop_price')<div class="err">{{ $message }}</div>@enderror</div>
                <div x-show="aud !== 'shop'"><label class="label">{{ __('সাধারণ কাস্টমারের দাম (৳)') }}</label>
                    <input type="number" step="0.01" min="0" name="customer_price" x-model.number="cprice" class="input" placeholder="{{ __('ফাঁকা = সবার দাম') }}">
                    @error('customer_price')<div class="err">{{ $message }}</div>@enderror</div>
            </div>
            <div class="text-xs text-slate-500">{{ __('ছাড় % তিন দামের উপরই খাটবে। ফাঁকা রাখলে "সবার দাম"।') }}</div>
            <div class="rounded-2xl p-4 bg-linear-to-br from-brand-600 to-violet-600 text-white space-y-2">
                <div class="text-xs text-white/75">{{ __('কে কত দামে কিনবে') }} <span x-show="disc > 0" class="badge bg-white text-rose-600 ml-1" x-text="'-' + disc + '%'"></span></div>
                <div class="flex items-baseline justify-between gap-2" x-show="aud !== 'customer'">
                    <span class="text-sm text-white/85">{{ __('দোকানদার') }}</span>
                    <span><b class="text-xl font-extrabold">৳<span x-text="fmt(ssale)"></span></b> <s class="text-xs text-white/60" x-show="disc > 0">৳<span x-text="fmt(sprice > 0 ? sprice : price)"></span></s></span>
                </div>
                <div class="flex items-baseline justify-between gap-2" x-show="aud !== 'shop'">
                    <span class="text-sm text-white/85">{{ __('সাধারণ কাস্টমার') }}</span>
                    <span><b class="text-xl font-extrabold">৳<span x-text="fmt(csale)"></span></b> <s class="text-xs text-white/60" x-show="disc > 0">৳<span x-text="fmt(cprice > 0 ? cprice : price)"></span></s></span>
                </div>
            </div>
        </div>
        {{-- কেনা দাম ও প্রথম স্টক (v4.1): নতুন প্রোডাক্টে স্টক দিলে সাথে সাথে স্টক ইন + ক্রয় হিসাবে ওঠে --}}
        <div class="card space-y-3">
            <div class="card-title flex items-center gap-2"><x-icon name="package" class="w-5 h-5 text-violet-500" /> {{ __('কেনা দাম ও স্টক') }}</div>
            <div><label class="label">{{ __('কেনা দাম (প্রতি ইউনিট ৳)') }}</label><input type="number" step="0.01" min="0" name="cost_price" value="{{ old('cost_price', $product->cost_price) }}" class="input" x-model.number="cost">
                <div class="text-xs mt-1" x-show="cost > 0 && sale > 0">{{ __('প্রতি ইউনিটে লাভ') }}: <b :class="sale - cost >= 0 ? 'text-emerald-600' : 'text-rose-600'" x-text="'৳' + (sale - cost).toFixed(2)"></b></div></div>
            @unless ($product->exists)
                <div class="grid grid-cols-2 gap-2">
                    <div><label class="label">{{ __('প্রথম স্টক (পরিমাণ)') }}</label><input type="number" min="1" name="initial_qty" value="{{ old('initial_qty') }}" class="input"></div>
                    <div><label class="label">{{ __('কোন শপে') }}</label><select name="initial_shop_id" class="input">@foreach ($shops ?? [] as $sh)<option value="{{ $sh->id }}">{{ $sh->name }}</option>@endforeach</select></div>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div><label class="label">{{ __('সাপ্লায়ার') }}</label><input name="supplier" value="{{ old('supplier') }}" class="input" maxlength="150"></div>
                    <div><label class="label">{{ __('চালান / মেমো নং') }}</label><input name="invoice_no" value="{{ old('invoice_no') }}" class="input" maxlength="80"></div>
                </div>
                @if (count($shops ?? []) > 1)
                    <label class="flex items-start gap-2 text-sm font-semibold"><input type="checkbox" name="stock_all_shops" value="1" class="check mt-0.5" @checked(old('stock_all_shops', true))>
                        <span>{{ __('সব শপে এই পরিমাণ স্টক দিন') }} <span class="block text-xs font-normal text-slate-500">{{ __('"সারা বাংলাদেশ" প্রোডাক্ট সব এলাকার দোকানদার/কাস্টমার দেখবে ও কিনতে পারবে।') }}</span></span></label>
                @endif
                <p class="text-xs text-slate-500">{{ __('পরিমাণ দিলে প্রোডাক্টটা সাথে সাথে শপের স্টকে যোগ হবে এবং ক্রয় হিসাবে উঠবে। পরে আরও কিনলে "ক্রয় হিসাব" পেজ থেকে যোগ করুন।') }}</p>
            @else
                <div><label class="label">{{ __('সব শপে স্টক যোগ করুন (পরিমাণ)') }}</label><input type="number" min="1" name="add_qty_all" value="{{ old('add_qty_all') }}" class="input" placeholder="{{ __('ফাঁকা = কিছু যোগ হবে না') }}">
                    <p class="text-xs text-slate-500 mt-1">{{ __('এখানে পরিমাণ দিলে আপনার সব শপে (:n টা) এই পরিমাণ স্টক যোগ হবে।', ['n' => count($shops ?? [])]) }}</p></div>
            @endunless
        </div>
        {{-- v5.0: কোন সাপ্লায়ার মাল দেয় (অর্ডার হলে তার কাছে সাপ্লাই অর্ডার যায়) + কোন এলাকায় বিক্রি হবে --}}
        <div class="card space-y-3">
            <div class="card-title flex items-center gap-2"><x-icon name="store" class="w-5 h-5 text-emerald-500" /> {{ __('সাপ্লায়ার ও এলাকা') }}</div>
            <div><label class="label">{{ __('কোন সাপ্লায়ার এই প্রোডাক্ট দেয়') }}</label>
                <select name="supplier_id" class="input"><option value="">{{ __('কোনো সাপ্লায়ার নেই (নিজের স্টক)') }}</option>
                    @foreach ($suppliers ?? [] as $sp)<option value="{{ $sp->id }}" @selected((int) old('supplier_id', $product->supplier_id) === $sp->id)>{{ $sp->business_name }}</option>@endforeach</select></div>
            <div><label class="label">{{ __('সাপ্লায়ারকে প্রতি ইউনিটে কত দিতে হবে (৳)') }}</label><input type="number" step="0.01" min="0" name="supplier_price" value="{{ old('supplier_price', $product->supplier_price) }}" class="input" placeholder="{{ __('ফাঁকা = কেনা দাম') }}">
                <p class="text-xs text-slate-500 mt-1">{{ __('অর্ডার ডেলিভারি হলে এই হিসাবে সাপ্লায়ারের অ্যাকাউন্টে টাকা "ট্রান্সফার পেন্ডিং" দেখাবে।') }}</p></div>
            @include('partials.area-picker', ['model' => $product, 'lockDistrict' => $lockDistrict ?? null])
            <p class="text-xs text-slate-500">{{ __('দোকানদার শুধু নিজের জেলার প্রোডাক্ট + "সারা বাংলাদেশ" প্রোডাক্ট দেখে।') }}</p>
        </div>
        <div class="card space-y-3">
            <div class="card-title flex items-center gap-2"><x-icon name="truck" class="w-5 h-5 text-brand-500" /> {{ __('ডেলিভারি সময়') }}</div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="label">{{ __('ক্যাশ/মেইন ব্যালেন্সে (দিন)') }}</label><input type="number" min="0" max="90" name="delivery_days_cash" value="{{ old('delivery_days_cash', $product->delivery_days_cash) }}" class="input" placeholder="{{ \App\Models\Setting::get('delivery_days_cash') }}"></div>
                <div><label class="label">{{ __('ক্রেডিটে (দিন)') }}</label><input type="number" min="0" max="90" name="delivery_days_credit" value="{{ old('delivery_days_credit', $product->delivery_days_credit) }}" class="input" placeholder="{{ \App\Models\Setting::get('delivery_days_credit') }}"></div>
            </div>
            <p class="text-xs text-slate-500">{{ __('ফাঁকা রাখলে সেটিংসের সাধারণ সময় খাটবে। এক অর্ডারে কয়েকটা প্রোডাক্ট থাকলে যেটার সময় বেশি সেটাই ধরা হয়।') }}</p>
        </div>
        <div class="flex gap-2"><button class="btn-primary flex-1">{{ __('সেভ') }}</button><a href="{{ route('admin.products.index') }}" class="btn">{{ __('বাতিল') }}</a></div>
    </div>
</form>
@endsection
