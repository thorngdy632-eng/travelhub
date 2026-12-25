@props(['value'])

<label {{ $attributes->merge(['class' => 'th-label']) }}>
    {{ $value ?? $slot }}
</label>
