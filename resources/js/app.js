/*
| সাইটের জাভাস্ক্রিপ্ট। Alpine.js দিয়ে ছোট ইন্টারঅ্যাকশন (মোবাইল মেনু, মোডাল, ড্রপডাউন),
| signature_pad দিয়ে স্ক্রিনে সিগনেচার, ব্রাউজারের ক্যামেরা দিয়ে ছবি তোলা।
| `npm run build` চালালে public/build এ কম্পাইল হয়।
*/
import './bootstrap';
import Alpine from 'alpinejs';
import SignaturePad from 'signature_pad';

window.Alpine = Alpine;

/**
 * লাইট / ডার্ক মোড। <html class="dark"> যোগ/বাদ দেয় আর localStorage এ মনে রাখে।
 * পেজ লোডের আগেই থিম বসানোর ছোট স্ক্রিপ্টটা আছে resources/views/partials/head.blade.php তে।
 */
window.toggleTheme = function () {
    const dark = document.documentElement.classList.toggle('dark');
    try { localStorage.setItem('theme', dark ? 'dark' : 'light'); } catch (e) { /* প্রাইভেট মোড */ }
};
window.setTheme = function (mode) {
    document.documentElement.classList.toggle('dark', mode === 'dark');
    try { localStorage.setItem('theme', mode); } catch (e) { /* প্রাইভেট মোড */ }
};

/**
 * বিভাগ → জেলা → উপজেলা (→ শপ) dependent dropdown (AJAX)।
 * ব্যবহার: <div x-data="locationPicker({division: 1, district: 2, upazila: 3, withShops: true, shop: 5})">
 * withShops: true দিলে উপজেলা বাছার পর ওই এলাকার শপের লিস্টও আনে (রেজিস্ট্রেশন ফর্ম)।
 */
Alpine.data('locationPicker', (initial = {}) => ({
    division: initial.division || '',
    district: initial.district || '',
    upazila: initial.upazila || '',
    shop: initial.shop || '',
    withShops: initial.withShops || false,
    districts: [],
    upazilas: [],
    shops: [],
    shopsLoaded: false,
    async init() {
        if (this.division) await this.loadDistricts(false);
        if (this.district) await this.loadUpazilas(false);
        if (this.upazila && this.withShops) await this.loadShops(false);
    },
    async loadDistricts(reset = true) {
        if (reset) { this.district = ''; this.upazila = ''; this.upazilas = []; this.shops = []; this.shop = ''; this.shopsLoaded = false; }
        this.districts = this.division ? await (await fetch(`/locations/districts/${this.division}`)).json() : [];
    },
    async loadUpazilas(reset = true) {
        if (reset) { this.upazila = ''; this.shops = []; this.shop = ''; this.shopsLoaded = false; }
        this.upazilas = this.district ? await (await fetch(`/locations/upazilas/${this.district}`)).json() : [];
    },
    async loadShops(reset = true) {
        if (!this.withShops) return;
        if (reset) { this.shop = ''; }
        this.shops = this.upazila ? await (await fetch(`/locations/shops/${this.upazila}`)).json() : [];
        this.shopsLoaded = !!this.upazila;
        if (!this.shop && this.shops.length) this.shop = this.shops[0].id; // প্রথমটা (ডিফল্ট শপ) আগে থেকে বাছাই
    },
}));

/**
 * ক্যামেরা দিয়ে ছবি তোলা (ক্রেডিট চেকআউট)। ছবি base64 হয়ে hidden input (x-ref="input") এ যায়।
 * ক্যামেরা শুধু HTTPS বা localhost এ চলে; না চললে পাশের "ফাইল থেকে ছবি" অপশন ব্যবহার করা যায়।
 */
Alpine.data('cameraCapture', () => ({
    stream: null,
    photo: '',
    error: '',
    async start() {
        this.error = '';
        try {
            this.stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user' }, audio: false });
            this.$refs.video.srcObject = this.stream;
            await this.$refs.video.play();
        } catch (e) {
            this.error = 'ক্যামেরা চালু করা যায়নি। ব্রাউজারে ক্যামেরার অনুমতি দিন, অথবা নিচ থেকে ছবি ফাইল দিন।';
        }
    },
    snap() {
        const video = this.$refs.video;
        const canvas = document.createElement('canvas');
        const scale = Math.min(1, 800 / (video.videoWidth || 800));
        canvas.width = (video.videoWidth || 640) * scale;
        canvas.height = (video.videoHeight || 480) * scale;
        canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);
        this.photo = canvas.toDataURL('image/jpeg', 0.85);
        this.$refs.input.value = this.photo;
        this.stop();
    },
    retake() {
        this.photo = '';
        this.$refs.input.value = '';
        this.start();
    },
    stop() {
        if (this.stream) this.stream.getTracks().forEach((t) => t.stop());
        this.stream = null;
    },
    destroy() { this.stop(); },
}));

/**
 * স্ক্রিনে সিগনেচার (signature_pad)। সাইন শেষ হলে PNG base64 hidden input (x-ref="input") এ যায়।
 */
Alpine.data('signatureBox', () => ({
    pad: null,
    signed: false,
    init() {
        const canvas = this.$refs.canvas;
        let lastWidth = 0;
        const resize = () => {
            if (!canvas.offsetWidth || canvas.offsetWidth === lastWidth) return;
            lastWidth = canvas.offsetWidth;
            const ratio = Math.max(window.devicePixelRatio || 1, 1);
            canvas.width = canvas.offsetWidth * ratio;
            canvas.height = canvas.offsetHeight * ratio;
            canvas.getContext('2d').scale(ratio, ratio);
            this.pad.clear();
            this.signed = false;
            this.$refs.input.value = '';
        };
        this.pad = new SignaturePad(canvas, { backgroundColor: 'rgb(255,255,255)' });
        this.pad.addEventListener('endStroke', () => {
            this.signed = !this.pad.isEmpty();
            this.$refs.input.value = this.signed ? this.pad.toDataURL('image/png') : '';
        });
        // ক্যানভাস লুকানো অবস্থা থেকে দেখা গেলে বা স্ক্রিনের সাইজ বদলালে ক্যানভাসের সাইজ ঠিক করা
        new ResizeObserver(resize).observe(canvas);
    },
    clear() {
        this.pad.clear();
        this.signed = false;
        this.$refs.input.value = '';
    },
}));

/**
 * চেকআউট পেজ (resources/views/shopkeeper/checkout.blade.php):
 *   - পরিমাণ +/- (MOQ ও প্যাক সাইজ মেনে, স্টকের বেশি নয়), লাইন মুছে ফেলা
 *   - কুপন Apply (সার্ভারে যাচাই: /checkout/coupon), পরিমাণ বদলালে কুপন আবার যাচাই
 *   - পেমেন্ট মেথড, ক্রেডিট হলে সার্ভিস চার্জ + কিস্তির প্রিভিউ
 * আসল হিসাব সার্ভারে হয় (OrderService); এখানে শুধু দেখানো।
 */
Alpine.data('checkoutPage', (o) => ({
    lines: o.lines,
    type: o.type || '',
    gateway: o.gateway || '',
    method: o.method || '',
    daily: o.daily || '',
    tenor: o.tenor || '',  // v5.0: লোনের মেয়াদ (দিন)
    code: o.coupon || '',
    coupon: null,          // {code, discount}
    couponMsg: '',
    couponErr: false,
    busy: false,
    submitting: false,
    init() {
        if (this.code) this.applyCoupon();
        this.$watch('lines', () => { if (this.coupon) this.applyCoupon(true); });
    },
    inc(l) { const n = l.qty + l.step; if (n <= l.stock) l.qty = n; },
    dec(l) { const n = l.qty - l.step; l.qty = n >= l.moq ? n : l.qty; },
    fix(l) {
        let q = parseInt(l.qty) || l.moq;
        q = Math.max(l.moq, Math.min(q, l.stock));
        if (l.step > 1) q = l.moq + Math.round((q - l.moq) / l.step) * l.step;
        l.qty = Math.min(q, l.stock);
    },
    remove(l) { if (this.lines.length > 1) l.qty = 0; },
    get active() { return this.lines.filter((l) => l.qty > 0); },
    get count() { return this.active.reduce((a, l) => a + l.qty, 0); },
    get subtotal() { return this.active.reduce((a, l) => a + l.price * l.qty, 0); },
    get saving() { return this.active.reduce((a, l) => a + (l.compare && l.compare > l.price ? (l.compare - l.price) * l.qty : 0), 0); },
    get discount() { return this.coupon ? Math.min(this.coupon.discount, this.subtotal) : 0; },
    get net() { return Math.max(0, this.subtotal - this.discount); },
    get isCredit() { return this.type === 'credit'; },
    // v4: ক্যাশ/মেইন ব্যালেন্স/অনলাইন কেনায় প্রতি ভাউচারে সার্ভিস চার্জ (ক্রেডিটের চার্জ কিস্তিতে)
    get cashCharge() {
        if (!this.type || this.isCredit) return 0;
        return o.cashChargeType === 'fixed' ? Number(o.cashChargeFixed || 0) : Math.round(this.net * Number(o.cashChargePercent || 0)) / 100;
    },
    get delivery() {
        if (o.freeAbove > 0 && this.net >= o.freeAbove) return 0;
        return Number(this.isCredit ? o.deliveryCredit : o.deliveryCash) || 0;
    },
    get days() { return this.isCredit ? o.daysCredit : o.daysCash; },
    get dateLabel() { return this.isCredit ? o.dateCredit : o.dateCash; },
    // আনুমানিক ক্যাশব্যাক (কুপন ছাড়া হিসাব; আসলটা অর্ডারের সময় সার্ভারে)
    get cashback() { const c = o.cashback || {}; return this.type ? (c[this.type] || 0) : (c.wallet || 0); },
    get total() { return Math.round((this.net + this.cashCharge + this.delivery) * 100) / 100; },
    get down() { return this.type === 'credit' && o.downPercent > 0 ? Math.ceil(this.total * o.downPercent / 100) : 0; },
    get creditAmount() { return this.total - this.down; },
    // v5.0: মেয়াদভিত্তিক লোন (১০/২০/৩০ দিন, প্রতিটির আলাদা %) — সার্ভারের InstallmentService::tenorQuote এর মতো
    get tenorObj() { return o.tenorMode ? (o.tenors || []).find((t) => String(t.days) === String(this.tenor)) || null : null; },
    tenorCharge(t) { return Math.ceil(this.creditAmount * t.percent / 100); },
    tenorDaily(t) { return Math.max(1, Math.ceil((this.creditAmount + this.tenorCharge(t)) / t.days)); },
    tenorReward(t) { return Math.floor(this.creditAmount * t.reward) / 100; },
    get charge() {
        if (this.type !== 'credit') return 0;
        if (o.tenorMode) return this.tenorObj ? this.tenorCharge(this.tenorObj) : 0;
        return o.chargeType === 'fixed' ? o.chargeFixed : Math.ceil(this.creditAmount * o.chargePercent / 100);
    },
    get payable() { return this.creditAmount + this.charge; },
    get dailyEff() { if (o.tenorMode) return this.tenorObj ? this.tenorDaily(this.tenorObj) : 0; return parseFloat(this.daily) || 0; },
    get installments() { const d = this.dailyEff; return d > 0 ? Math.ceil(this.payable / d) : 0; },
    get last() { const d = this.dailyEff; if (!d) return 0; return Math.round((this.payable - d * (this.installments - 1)) * 100) / 100; },
    // v5.0: সর্বনিম্ন অর্ডার (ছাড়ের পরের দাম)
    get minOrder() { return Number((this.isCredit ? o.minCredit : o.minCash) || 0); },
    get belowMin() { return this.type && this.minOrder > 0 && this.net < this.minOrder; },
    money(v) { return '৳' + Number(v || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); },
    items() { const m = {}; this.lines.forEach((l) => { m[l.id] = l.qty; }); return m; },
    async applyCoupon(silent = false) {
        if (!this.code.trim()) { this.coupon = null; this.couponMsg = ''; return; }
        this.busy = true;
        try {
            const r = await fetch(o.couponUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
                body: JSON.stringify({ code: this.code, items: this.items() }),
            });
            const j = await r.json();
            this.couponErr = !j.ok;
            this.couponMsg = j.message || '';
            this.coupon = j.ok ? { code: j.code, discount: j.discount } : null;
            if (j.ok) this.code = j.code;
        } catch (e) {
            if (!silent) { this.couponErr = true; this.couponMsg = o.netError; }
        }
        this.busy = false;
    },
    removeCoupon() { this.coupon = null; this.code = ''; this.couponMsg = ''; },
    get canSubmit() {
        if (!this.type || !this.count || this.submitting) return false;
        if (this.type === 'manual' && !this.method) return false;
        if (this.belowMin) return false;
        if (this.isCredit && o.tenorMode && !this.tenorObj) return false;
        return true;
    },
}));

/**
 * ছোট হেল্পার: ফাইল বাছাই করলে নাম ও ছবির প্রিভিউ দেখানো (পেমেন্ট প্রুফ, ব্যানার, লোগো)।
 */
/**
 * v6.0: ওয়েব অ্যাপ কিট টুকরো করে আপলোড (admin সেটআপ → অ্যাপ ডাউনলোড)
 * ১ MB করে পাঠায় (XAMPP এর ডিফল্ট ২ MB আপলোড সীমার নিচে), প্রতিটা টুকরো ৩ বার পর্যন্ত আবার চেষ্টা করে।
 */
Alpine.data('kitUpload', (o) => ({
    name: '', pct: 0, busy: false, error: '', done: '', status: '',
    async pick(e) {
        const f = e.target.files[0];
        if (!f) return;
        this.error = ''; this.done = '';
        if (!/\.zip$/i.test(f.name)) { this.error = o.tooBig; return; }
        this.name = f.name + ' (' + (f.size / 1048576).toFixed(1) + ' MB)';
        const size = 1024 * 1024;
        const total = Math.max(1, Math.ceil(f.size / size));
        const id = Array.from(crypto.getRandomValues(new Uint8Array(12)), (b) => b.toString(16).padStart(2, '0')).join('');
        const token = document.querySelector('meta[name=csrf-token]')?.content || '';
        this.busy = true; this.pct = 0;
        try {
            for (let i = 0; i < total; i++) {
                const fd = new FormData();
                fd.append('upload_id', id); fd.append('index', i); fd.append('total', total); fd.append('name', f.name);
                fd.append('chunk', f.slice(i * size, (i + 1) * size), 'chunk.bin');
                let res = null, json = null;
                for (let t = 0; t < 3; t++) {
                    try {
                        res = await fetch(o.url, { method: 'POST', body: fd, headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json' }, credentials: 'same-origin' });
                        json = await res.json().catch(() => null);
                        if (res.ok || res.status === 422) break;
                    } catch (err) { /* নেট সমস্যা → আবার */ }
                    await new Promise((r) => setTimeout(r, 1500));
                }
                if (!res || !res.ok || !json || !json.ok) {
                    throw new Error((json && (json.message || (json.errors && Object.values(json.errors)[0][0]))) || o.fail);
                }
                this.pct = Math.min(100, Math.round(((i + 1) / total) * 100));
                this.status = (i + 1 < total) ? ((i + 1) + ' / ' + total + ' MB') : '…';
                if (json.done) {
                    this.done = json.message;
                    setTimeout(() => window.location.reload(), 900);
                }
            }
        } catch (err) {
            this.error = err.message || o.fail;
            this.pct = 0;
        } finally {
            this.busy = false;
            if (this.$refs.file) this.$refs.file.value = '';
        }
    },
}));

Alpine.data('filePreview', () => ({
    name: '',
    url: '',
    pick(e) {
        const f = e.target.files[0];
        this.name = f ? f.name + ' (' + (f.size / 1048576).toFixed(2) + ' MB)' : '';
        this.url = f && f.type.startsWith('image/') ? URL.createObjectURL(f) : '';
    },
}));

/**
 * ব্যানার স্লাইডার (ড্যাশবোর্ডের উপরে)। interval = সুপার অ্যাডমিনের সেটিং (সেকেন্ড)।
 * মাউস রাখলে থামে, মোবাইলে সোয়াইপ করা যায়।
 */
Alpine.data('bannerSlider', (count, interval) => ({
    i: 0,
    n: count,
    t: null,
    sx: null,
    go(k) { clearInterval(this.t); this.i = k; },
    init() { this.play(); document.addEventListener('visibilitychange', () => (document.hidden ? this.stop() : this.play())); },
    play() { this.stop(); if (this.n > 1) this.t = setInterval(() => this.next(), Math.max(2, interval) * 1000); },
    stop() { clearInterval(this.t); },
    next() { this.i = (this.i + 1) % this.n; },
    prev() { this.i = (this.i - 1 + this.n) % this.n; },
    go(k) { this.i = k; this.play(); },
    ts(e) { this.sx = e.touches[0].clientX; },
    te(e) { if (this.sx === null) return; const d = e.changedTouches[0].clientX - this.sx; if (Math.abs(d) > 40) { d < 0 ? this.next() : this.prev(); this.play(); } this.sx = null; },
}));

/**
 * "অ্যাপ নিন" বাটন: PWA ইনস্টল (Android Chrome এ "Install app" প্রম্পট)।
 */
window.__pwaPrompt = window.__pwaPrompt || null; // head.blade.php আগেই ধরে রাখে
window.addEventListener('beforeinstallprompt', (e) => { e.preventDefault(); window.__pwaPrompt = e; window.dispatchEvent(new Event('pwa-ready')); });
Alpine.data('getApp', (cfg = {}) => ({
    open: false,
    help: false,
    done: false,
    waiting: false,
    installed: false,
    canInstall: !!window.__pwaPrompt,
    // ইনস্টল করা অ্যাপের ভেতরে বাটন দেখানোর দরকার নেই
    standalone: window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true,
    device: /android/i.test(navigator.userAgent) ? 'android' : (/iphone|ipad|ipod/i.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1) ? 'ios' : 'desktop'),
    init() {
        window.addEventListener('pwa-ready', () => { this.canInstall = true; });
        window.addEventListener('appinstalled', () => { this.done = true; this.help = false; this.waiting = false; });
        if (new URLSearchParams(location.search).get('install') === '1') this.open = true;
    },
    reset() { this.help = this.done = this.waiting = this.installed = false; },
    // ব্রাউজারের Install বক্স। সুযোগটা এখনো না এলে (প্রথমবার সাইট খুললে কয়েক সেকেন্ড লাগে) ৪ সেকেন্ড পর্যন্ত অপেক্ষা
    async installWeb() {
        this.reset();
        if (!window.__pwaPrompt && this.device !== 'ios') {
            this.waiting = true;
            await new Promise((ok) => {
                const t = setTimeout(ok, 4000);
                window.addEventListener('pwa-ready', () => { clearTimeout(t); ok(); }, { once: true });
            });
            this.waiting = false;
        }
        const p = window.__pwaPrompt;
        if (p) {
            try {
                await p.prompt();
                const r = await p.userChoice;
                window.__pwaPrompt = null; this.canInstall = false;
                if (r && r.outcome === 'accepted') { this.done = true; try { localStorage.setItem('wc-app-installed', '1'); } catch (e) {} }
                return;
            } catch (e) { /* ব্রাউজার না দিলে নিচের ধাপগুলো */ }
        }
        let was = false;
        try { was = localStorage.getItem('wc-app-installed') === '1'; } catch (e) {}
        if (was && this.device === 'desktop') { this.installed = true; return; }
        this.help = true; // ব্রাউজার নিজে ইনস্টল দিচ্ছে না → এই ডিভাইসের ধাপগুলো
    },
}));
// আগে ইনস্টল করা অ্যাপ আনইনস্টল করলে ব্রাউজার আবার সুযোগ দেয় → "ইনস্টল করা আছে" চিহ্ন মুছে ফেলা
window.addEventListener('pwa-ready', () => { try { localStorage.removeItem('wc-app-installed'); } catch (e) {} });
window.addEventListener('appinstalled', () => { try { localStorage.setItem('wc-app-installed', '1'); } catch (e) {} });
// service worker সাথে সাথেই রেজিস্টার (load এর অপেক্ষা না করে) — যত আগে হবে তত আগে ব্রাউজার Install সুযোগ দেয়
if ('serviceWorker' in navigator && document.querySelector('link[rel=manifest]')) {
    navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(() => {});
}


/**
 * অ্যাডমিন প্রোডাক্ট ফর্ম: নতুন ছবির প্রিভিউ + পুরনো ছবি টেনে ক্রম বদল।
 */
Alpine.data('productImages', () => ({
    previews: [],
    drag: null,
    pick(e) {
        this.previews.forEach((u) => URL.revokeObjectURL(u));
        this.previews = [...e.target.files].slice(0, 10).map((f) => URL.createObjectURL(f));
    },
    drop(target) {
        if (!this.drag || this.drag === target) return;
        const list = target.parentElement;
        const items = [...list.children];
        items.indexOf(this.drag) < items.indexOf(target) ? target.after(this.drag) : target.before(this.drag);
        this.drag = null;
    },
}));

/**
 * দোকানদারের প্রোডাক্ট কার্ড: ডেস্কটপে মাউস নিলে ছবি একটার পর একটা স্লাইড হয়
 * (মাউস যেদিকে সরে সেই ছবি), মোবাইলে আঙুল দিয়ে সোয়াইপ।
 */
Alpine.data('productGallery', (count) => ({
    i: 0,
    n: count,
    t: null,
    sx: null,
    enter() { if (this.n > 1) { this.t = setInterval(() => (this.i = (this.i + 1) % this.n), 1100); } },
    leave() { clearInterval(this.t); this.i = 0; },
    move(e) {
        if (this.n < 2) return;
        clearInterval(this.t);
        const r = e.currentTarget.getBoundingClientRect();
        this.i = Math.min(this.n - 1, Math.max(0, Math.floor(((e.clientX - r.left) / r.width) * this.n)));
    },
    ts(e) { this.sx = e.touches[0].clientX; },
    te(e) {
        if (this.sx === null || this.n < 2) return;
        const d = e.changedTouches[0].clientX - this.sx;
        if (Math.abs(d) > 30) this.i = (this.i + (d < 0 ? 1 : this.n - 1)) % this.n;
        else if (Math.abs(d) < 8) this.i = (this.i + 1) % this.n;
        this.sx = null;
    },
}));

/**
 * v5.0 এলাকা বাছাই (ব্যানার, অফার, কুপন, নোটিশ, প্রোডাক্ট): সারা বাংলাদেশ অথবা নির্দিষ্ট জেলা/থানা/শপ।
 * ডাটা আসে partials/area-picker.blade.php থেকে (একবারেই সব জেলা/থানা/শপ, তাই AJAX লাগে না)।
 */
Alpine.data('areaPicker', (o) => ({
    scope: o.scope || 'all',
    districts: o.districts, upazilas: o.upazilas, shops: o.shops,
    selD: (o.selD || []).map(Number), selU: (o.selU || []).map(Number), selS: (o.selS || []).map(Number),
    qD: '', qU: '', qS: '',
    get divisions() {
        const g = {};
        this.districts.filter((d) => !this.qD || d.n.toLowerCase().includes(this.qD.toLowerCase()))
            .forEach((d) => { (g[d.v] = g[d.v] || []).push(d); });
        return Object.entries(g);
    },
    get upaList() {
        const q = this.qU.toLowerCase();
        return this.upazilas.filter((u) => (q ? u.n.toLowerCase().includes(q) : this.selD.includes(u.d)) || this.selU.includes(u.id)).slice(0, 300);
    },
    get shopList() {
        const q = this.qS.toLowerCase();
        return this.shops.filter((s) => (!q || s.n.toLowerCase().includes(q)) && (q || !this.selD.length || this.selD.includes(s.d) || this.selS.includes(s.id)));
    },
    toggle(list, id) { const i = this[list].indexOf(id); i >= 0 ? this[list].splice(i, 1) : this[list].push(id); },
    allDistricts() { this.selD = this.districts.map((d) => d.id); },
    division(rows, on) { rows.forEach((d) => { const i = this.selD.indexOf(d.id); if (on && i < 0) this.selD.push(d.id); if (!on && i >= 0) this.selD.splice(i, 1); }); },
    name(list, id) { return (this[list].find((x) => x.id === id) || {}).n || id; },
}));

Alpine.start();

/**
 * সাইডবারের স্ক্রল ধরে রাখা: নিচের কোনো মেনুতে ক্লিক করলে নতুন পেজেও সাইডবার ঠিক সেই জায়গায় থাকবে
 * (উপরে লাফিয়ে যাবে না)। প্রথমবার বা অন্য ট্যাবে খুললে চালু মেনুটা দেখা যায় এমনভাবে স্ক্রল হয়।
 */
(() => {
    const el = document.querySelector('[data-keep-scroll="sidebar"]');
    if (!el) return;
    const key = 'wc-sidebar-scroll';
    const saved = sessionStorage.getItem(key);
    // একাধিক মেনু active হতে পারে (যেমন "পেমেন্ট" ও "গেটওয়ে রিপোর্ট") — এই পেজের ঠিক লিংকটাই নেওয়া হয়
    const actives = [...el.querySelectorAll('.nav-link.active')];
    const here = location.origin + location.pathname;
    const active = actives.find((a) => a.href === here) || actives[actives.length - 1];
    // ছবি/আইকন লোড হতে হতে মেনুর উচ্চতা বাড়ে — তাই প্রথম দেড় সেকেন্ড উচ্চতা বদলালেই আবার আগের জায়গায় বসানো হয়,
    // আর এই সময়ে নিজে থেকে হওয়া স্ক্রল সেভ করা হয় না (নইলে ভুল/ছোট মান সেভ হয়ে উপরে লাফাতো)।
    let restoring = true;
    const restore = () => {
        if (!restoring) return;
        if (saved !== null) el.scrollTop = parseInt(saved, 10) || 0;
        if (active) {
            const a = active.getBoundingClientRect(), b = el.getBoundingClientRect();
            if (a.top < b.top || a.bottom > b.bottom) el.scrollTop += a.top - b.top - b.height / 2 + a.height / 2;
        }
    };
    restore();
    requestAnimationFrame(restore);
    window.addEventListener('load', restore);
    el.querySelectorAll('img').forEach((img) => img.complete || img.addEventListener('load', restore, { once: true }));
    let ro = null;
    if ('ResizeObserver' in window) { ro = new ResizeObserver(restore); [...el.children].forEach((c) => ro.observe(c)); }
    const stopRestoring = () => { restoring = false; ro && ro.disconnect(); };
    setTimeout(stopRestoring, 1500);
    // ইউজার নিজে স্ক্রল/টাচ করলে সাথে সাথে তার স্ক্রলটাই রাখা হয়
    ['wheel', 'touchstart', 'keydown', 'mousedown'].forEach((ev) => el.addEventListener(ev, stopRestoring, { passive: true, once: true }));
    const save = () => { if (!restoring) sessionStorage.setItem(key, String(el.scrollTop)); };
    el.addEventListener('scroll', save, { passive: true });
    el.addEventListener('click', (e) => { if (e.target.closest('a')) { restoring = false; save(); } });
    window.addEventListener('pagehide', () => { if (!restoring) save(); });
})();
