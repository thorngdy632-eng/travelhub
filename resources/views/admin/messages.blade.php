@extends('layouts.travel')
@section('content')
@php
    $typeLabels = [
        'text' => __('Message'),
        'image' => __('Photo'),
        'video' => __('Video'),
        'audio' => __('Voice message'),
    ];
@endphp
<div class="th-page-head">
    <div>
        <span class="th-eyebrow"><i class="bi bi-shield-lock" aria-hidden="true"></i>{{ __('Admin control center') }}</span>
        <h1 class="th-page-title">{{ __('Message moderation') }}</h1>
        <p class="th-page-sub">{{ __('Review and remove messages across all conversations.') }}</p>
    </div>
    <a class="th-btn th-btn-sm th-btn-outline" href="{{ route('admin.dashboard') }}">
        <i class="bi bi-arrow-left" aria-hidden="true"></i>{{ __('Back') }}
    </a>
</div>

<form class="glass-card th-card th-filter-card" method="GET" action="{{ route('admin.messages') }}">
    <div class="row g-2 align-items-end">
        <div class="col-12 col-md-6">
            <label class="th-label" for="admin-message-search">{{ __('Search messages') }}</label>
            <div class="th-input-icon">
                <i class="bi bi-search" aria-hidden="true"></i>
                <input id="admin-message-search" name="q" value="{{ $search }}" class="glass-input th-input" placeholder="{{ __('Search messages') }}" aria-label="{{ __('Search messages') }}">
            </div>
        </div>
        <div class="col-12 col-md-3">
            <label class="th-label" for="admin-message-type">{{ __('Type') }}</label>
            <select id="admin-message-type" name="type" class="glass-input th-input" aria-label="{{ __('Type') }}">
                <option value="">{{ __('All types') }}</option>
                @foreach ($typeLabels as $value => $label)
                    <option value="{{ $value }}" @selected($type === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-12 col-md-3">
            <button type="submit" class="glass-btn-primary th-btn th-btn-primary th-btn-block">
                <i class="bi bi-funnel" aria-hidden="true"></i>{{ __('Show') }}
            </button>
        </div>
    </div>
</form>

<div class="glass-card th-card th-users-card">
    <div class="th-table-wrap">
        <table class="table th-table align-middle">
            <thead>
                <tr>
                    <th>{{ __('Sender') }}</th>
                    <th>{{ __('Receiver') }}</th>
                    <th>{{ __('Type') }}</th>
                    <th>{{ __('Message') }}</th>
                    <th>{{ __('Sent') }}</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($messages as $message)
                    <tr>
                        <td>
                            <strong>{{ $message->sender?->name ?? __('Deleted user') }}</strong>
                            @if ($message->sender)
                                <small class="d-block text-muted">{{ $message->sender->roleLabel() }}</small>
                            @endif
                        </td>
                        <td>
                            <strong>{{ $message->receiver?->name ?? __('Deleted user') }}</strong>
                            @if ($message->receiver)
                                <small class="d-block text-muted">{{ $message->receiver->roleLabel() }}</small>
                            @endif
                        </td>
                        <td>
                            <span class="glass-pill th-badge th-badge-neutral">{{ $typeLabels[$message->type ?? 'text'] ?? ucfirst((string) $message->type) }}</span>
                        </td>
                        <td>
                            <span class="th-message-preview">{{ $message->preview }}</span>
                            @if ($message->attachment_name)
                                <small class="d-block text-muted">{{ $message->attachment_name }}</small>
                            @endif
                        </td>
                        <td>{{ $message->created_at->diffForHumans() }}</td>
                        <td class="text-end text-nowrap">
                            <form method="POST" action="{{ route('chat.messages.destroy', $message) }}" data-confirm="{{ __('Delete this message?') }}" onsubmit="return confirm(this.dataset.confirm)">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="th-btn th-btn-sm th-btn-danger">
                                    <i class="bi bi-trash" aria-hidden="true"></i>{{ __('Delete') }}
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6">
                            <div class="th-empty">
                                <i class="bi bi-chat-square-dots" aria-hidden="true"></i>
                                <p>{{ __('No messages found.') }}</p>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $messages->links('pagination::bootstrap-5') }}</div>
@endsection
