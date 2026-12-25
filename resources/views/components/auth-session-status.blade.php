@props(['status'])

@if ($status)
    <div {{ $attributes->merge(['class' => 'th-alert th-alert-success']) }} role="status">
        <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
        <span>{{ $status }}</span>
    </div>
@endif
