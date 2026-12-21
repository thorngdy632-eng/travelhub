@php
    $favorites = \App\Models\Place::whereHas('fans', fn ($q) => $q->where('users.id', auth()->id()))->limit(5)->get();
    $recent = \App\Models\Message::with('sender', 'receiver')->where(fn ($q) => $q->where('sender_id', auth()->id())->orWhere('receiver_id', auth()->id()))->latest('id')->limit(5)->get();
@endphp
<div style="display:grid;gap:1rem;grid-template-columns:repeat(auto-fit,minmax(16rem,1fr));max-width:80rem;margin:0 auto 1rem;padding:0 1rem;color:#123">
    <div style="grid-column:1/-1"><strong>Welcome, {{ auth()->user()->name }}</strong>. {{ app()->isLocale('km') ? \App\Support\Khmer::date(now()) : now()->translatedFormat('d F Y') }}</div>
    <div style="background:#fff;padding:1rem"><strong>Favorite destinations</strong>
        @forelse ($favorites as $p) <div>{{ $p->name }}, {{ $p->province }}</div> @empty <div><a href="{{ route('places.index') }}">Find places to save</a></div> @endforelse
    </div>
    <div style="background:#fff;padding:1rem"><strong>Recent chat</strong>
        @forelse ($recent as $m)
            @php($other = $m->sender_id === auth()->id() ? $m->receiver : $m->sender)
            <div><a href="{{ route('chat.show', $other) }}">{{ $other->name }}</a>: {{ \Illuminate\Support\Str::limit($m->message, 40) }}</div>
        @empty <div><a href="{{ route('chat.index') }}">Start a chat</a></div> @endforelse
    </div>
</div>
