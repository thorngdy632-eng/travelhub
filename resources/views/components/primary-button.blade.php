<button {{ $attributes->merge(['type' => 'submit', 'class' => 'th-btn th-btn-primary th-btn-block th-btn-lg']) }}>
    {{ $slot }}
</button>
