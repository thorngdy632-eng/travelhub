@php
    $locales = ['en' => 'English', 'km' => 'Khmer', 'zh' => 'Chinese', 'fr' => 'French'];
    $currentLocale = app()->getLocale();
    $langBase = request()->getBaseUrl().request()->getPathInfo();
@endphp
<details class="language-switcher">
    <summary class="glass-pill" aria-label="{{ __('Language') }}">
        <i class="bi bi-globe2" aria-hidden="true"></i>
        <span>{{ __($locales[$currentLocale] ?? 'English') }}</span>
        <i class="bi bi-chevron-down" aria-hidden="true"></i>
    </summary>
    <div class="th-lang-menu">
        @foreach ($locales as $code => $name)
            <a href="{{ $langBase.'?'.http_build_query(array_merge(request()->query(), ['lang' => $code])) }}" hreflang="{{ $code }}" lang="{{ $code }}"
               class="th-lang-item {{ $currentLocale === $code ? 'is-active' : '' }}">
                <span>{{ __($name) }}</span>
                @if ($currentLocale === $code)
                    <i class="bi bi-check2" aria-hidden="true"></i>
                @endif
            </a>
        @endforeach
    </div>
</details>
