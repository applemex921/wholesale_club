{{-- লাইট/ডার্ক মোড বাটন। ক্লিক করলে resources/js/app.js এর toggleTheme() চলে (localStorage এ মনে রাখে)। --}}
<button type="button" class="btn-icon" onclick="window.toggleTheme()" title="{{ __('ডার্ক / লাইট মোড') }}">
    <x-icon name="moon" class="w-[18px] h-[18px] dark:hidden" />
    <x-icon name="sun" class="w-[18px] h-[18px] hidden dark:block" />
</button>
