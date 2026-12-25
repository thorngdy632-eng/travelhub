@props(['messages'])

@if ($messages)
    <ul {{ $attributes->merge(['class' => 'th-error']) }}>
        @foreach ((array) $messages as $message)
            <li>{{ $message }}</li>
        @endforeach
    </ul>
@endif
