{{--
| ভাষা টগল (বাং / EN)। ভারত বাছাই করা থাকলে (হিন্দি) হি / EN দেখায়।
| লিংক → routes/web.php: locale.switch → app/Http/Controllers/LocaleController.php
--}}
@php
    $cur = app()->getLocale();
    $pair = ($cur === 'hi' || session('locale') === 'hi' || optional(\App\Models\Country::find(session('country_id')))->locale === 'hi')
        ? ['hi' => 'हि', 'en' => 'EN'] : ['bn' => 'বাং', 'en' => 'EN'];
@endphp
<div class="seg {{ $class ?? '' }}">
    @foreach ($pair as $code => $label)
        <a href="{{ route('locale.switch', $code) }}" class="{{ $cur === $code ? 'on' : '' }}">{{ $label }}</a>
    @endforeach
</div>
