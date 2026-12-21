@php
    $favorites = \App\Models\Place::whereHas('fans', fn ($q) => $q->where('users.id', auth()->id()))->limit(5)->get();
    $recent = \App\Models\Message::with('sender', 'receiver')->where(fn ($q) => $q->where('sender_id', auth()->id())->orWhere('receiver_id', auth()->id()))->latest('id')->limit(5)->get();
@endphp
<div style="display:grid;gap:1rem;grid-template-columns:repeat(auto-fit,minmax(16rem,1fr));max-width:80rem;margin:0 auto 1rem;padding:0 1rem;color:#123">
    <div style="background:#fff;padding:1rem;border-top:4px solid #0b4f8a"><strong>{{ __('Favorite destinations') }}</strong>
        @forelse ($favorites as $p) <div>{{ $p->name }}, {{ $p->province }}</div> @empty <div><a href="{{ route('places.index') }}">{{ __('Find places to save') }}</a></div> @endforelse
    </div>
    <div style="background:#fff;padding:1rem;border-top:4px solid #17936b"><strong>{{ __('Recent chat') }}</strong>
        @forelse ($recent as $m)
            @php($other = $m->sender_id === auth()->id() ? $m->receiver : $m->sender)
            <div><a href="{{ route('chat.show', $other) }}">{{ $other->name }}</a>: {{ \Illuminate\Support\Str::limit($m->message, 40) }}</div>
        @empty <div><a href="{{ route('chat.index') }}">{{ __('Start a chat') }}</a></div> @endforelse
    </div>
</div>
