{{-- সাইডবারের নিচের সাপোর্ট কার্ড (ডিজাইনের মতো): দোকানদার → নতুন টিকেট, ম্যানেজার/অ্যাডমিন → টিকেট দেখুন ও রিপ্লাই দিন --}}
<div class="relative overflow-hidden rounded-2xl p-4 text-white bg-linear-to-br from-[#4f46e5] via-[#7c3aed] to-[#c026d3] shadow-[0_16px_30px_-14px_rgba(124,58,237,.8)]">
    <div class="absolute -right-8 -top-8 w-28 h-28 rounded-full bg-white/10"></div>
    <div class="absolute -left-6 -bottom-10 w-24 h-24 rounded-full bg-fuchsia-400/20 blur-xl"></div>
    <div class="relative">
        <span class="w-11 h-11 rounded-xl bg-white/15 grid place-items-center mb-2"><x-i3d name="headphone" class="w-8 h-8" /></span>
        <div class="font-extrabold">{{ $title }}</div>
        <div class="text-[11px] text-white/80 mt-0.5 leading-snug">{{ $text }}</div>
        <a href="{{ $href }}" class="mt-3 flex items-center justify-center gap-1 rounded-xl bg-white text-brand-700 hover:bg-brand-50 px-3 py-2 text-xs font-extrabold shadow">{{ $button }}</a>
    </div>
</div>
