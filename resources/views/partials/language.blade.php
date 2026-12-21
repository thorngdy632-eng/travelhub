@php
    $locales = ['en' => 'English', 'km' => 'Khmer', 'zh' => 'Chinese', 'fr' => 'French'];
    $currentLocale = app()->getLocale();
@endphp
<details class="language-switcher" style="position:relative">
    <summary style="cursor:pointer;list-style:none;display:inline-flex;align-items:center;gap:6px;padding:6px 10px;color:inherit;font-weight:600;white-space:nowrap;border-radius:6px" aria-label="{{ __('Language') }}">
        <svg width="18" height="18" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true"><path d="M4.545 6.714 4.11 8H3l1.862-5h1.284L8 8H6.833l-.435-1.286zm1.634-.736L5.5 3.956h-.049l-.645 2.022z"/><path d="M0 2a2 2 0 0 1 2-2h7a2 2 0 0 1 2 2v3h3a2 2 0 0 1 2 2v7a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2v-3H2a2 2 0 0 1-2-2zm2-1a1 1 0 0 0-1 1v7a1 1 0 0 0 1 1h7a1 1 0 0 0 1-1V2a1 1 0 0 0-1-1zm7.138 9.995q.289.451.63.846c-.748.575-1.673 1.001-2.768 1.292.178.217.451.635.555.867 1.125-.359 2.08-.844 2.886-1.494.777.665 1.739 1.165 2.93 1.472.133-.254.414-.673.629-.89-1.125-.253-2.057-.694-2.82-1.284.681-.747 1.222-1.651 1.621-2.757H14V8h-3v1.047h.765c-.318.844-.74 1.546-1.272 2.13a6 6 0 0 1-.415-.492 12 12 0 0 1-.294-.39z"/></svg>
        <span>{{ __($locales[$currentLocale] ?? 'English') }}</span>
        <svg width="11" height="11" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true"><path d="M7.247 11.14 2.451 5.658C1.885 5.013 2.345 4 3.204 4h9.592a1 1 0 0 1 .753 1.659l-4.796 5.48a1 1 0 0 1-1.506 0z"/></svg>
    </summary>
    <div style="position:absolute;right:0;top:100%;margin-top:6px;z-index:1050;background:#fff;border:1px solid #d5dbe3;border-radius:8px;min-width:10rem;box-shadow:0 8px 20px rgba(11,79,138,.15);padding:4px">
        @foreach ($locales as $code => $name)
            <a href="{{ route('language.switch', $code) }}" hreflang="{{ $code }}" lang="{{ $code }}"
               style="display:block;padding:6px 12px;border-radius:6px;text-decoration:none;color:#0b4f8a;font-weight:{{ $currentLocale === $code ? 700 : 400 }};background:{{ $currentLocale === $code ? '#e8f3ef' : 'transparent' }}">
                {{ __($name) }}
            </a>
        @endforeach
    </div>
</details>
