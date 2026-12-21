@extends('layouts.bs')
@section('content')
<div class="row g-3">
    <aside class="col-md-4 {{ $peer ? 'd-none d-md-block' : '' }}">
        <form action="{{ route('chat.index') }}"><input name="q" value="{{ request('q') }}" class="form-control mb-2" placeholder="Search users"></form>
        <div class="list-group">
            @forelse ($contacts as $c)
                <a href="{{ route('chat.show', $c) }}" class="list-group-item list-group-item-action {{ $peer?->is($c) ? 'border-success border-2' : '' }}">
                    <strong>{{ $c->name }}</strong> <small data-status="{{ $c->id }}" class="text-muted">Offline</small>
                    <span data-badge="{{ $c->id }}" class="badge bg-success float-end">{{ $unread[$c->id] ?? '' }}</span>
                    <div class="small text-muted text-truncate">{{ $previews[$last[$c->id] ?? 0] ?? '' }}</div>
                </a>
            @empty
                <div class="list-group-item">Search for a name to start a chat.</div>
            @endforelse
        </div>
    </aside>
    @if ($peer)
    <section class="col-md-8">
        <a href="{{ route('chat.index') }}" class="d-md-none">Back to chats</a>
        <h1 class="h5">{{ $peer->name }} <small data-status="{{ $peer->id }}" class="text-muted">Offline</small></h1>
        <div id="box" class="bg-white border p-3 overflow-auto" style="height:60vh"></div>
        <div id="typing" class="small text-muted" style="height:1.5rem"></div>
        <form id="send" class="input-group">
            <input id="text" class="form-control" maxlength="2000" autocomplete="off" placeholder="Message" required>
            <button class="btn btn-success">Send</button>
        </form>
    </section>
    @endif
</div>
<script type="module">
const me = {{ auth()->id() }}, peer = {{ $peer?->id ?? 'null' }};
const token = document.querySelector('meta[name=csrf-token]').content;
const post = (url, body) => fetch(url, { method: 'POST', body: JSON.stringify(body ?? {}),
    headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': token } });
const box = document.getElementById('box');

function add(m) { // textContent keeps messages from running as HTML
    const mine = m.sender_id === me, row = document.createElement('div'), text = document.createElement('div'), meta = document.createElement('small');
    row.className = 'mb-2 ' + (mine ? 'text-end' : '');
    text.className = 'd-inline-block rounded p-2 text-break ' + (mine ? 'bg-primary text-white' : 'bg-light border');
    text.textContent = m.message;
    meta.className = 'd-block text-muted';
    meta.textContent = new Date(m.created_at).toLocaleString([], { dateStyle: 'short', timeStyle: 'short' });
    if (mine) {
        const tick = document.createElement('span');
        tick.dataset.tick = '';
        tick.textContent = m.is_read ? ' Read' : ' Sent';
        meta.append(tick);
    }
    row.append(text, meta);
    box.append(row);
    box.scrollTop = box.scrollHeight;
}
@json($messages).forEach(m => add(m));

const online = new Set();
const paint = () => document.querySelectorAll('[data-status]').forEach(el => {
    const on = online.has(+el.dataset.status);
    el.textContent = on ? 'Online' : 'Offline';
    el.className = on ? 'text-success' : 'text-muted';
});
Echo.join('online')
    .here(users => { users.forEach(u => online.add(u.id)); paint(); })
    .joining(u => { online.add(u.id); paint(); })
    .leaving(u => { online.delete(u.id); paint(); });

Echo.private(`user.${me}`)
    .listen('MessageSent', e => {
        if (e.message.sender_id === peer) { add(e.message); post(`/chat/${peer}/read`); return; }
        const badge = document.querySelector(`[data-badge="${e.message.sender_id}"]`);
        if (badge) badge.textContent = +badge.textContent + 1;
        else location.reload();
    })
    .listen('MessageRead', e => {
        if (e.readerId === peer) document.querySelectorAll('[data-tick]').forEach(t => t.textContent = ' Read');
    });

if (peer) {
    let timer;
    const room = Echo.private(`conversation.${Math.min(me, peer)}.${Math.max(me, peer)}`)
        .listenForWhisper('typing', () => {
            const el = document.getElementById('typing');
            el.textContent = 'Typing…';
            clearTimeout(timer);
            timer = setTimeout(() => el.textContent = '', 1500);
        });
    const input = document.getElementById('text');
    input.addEventListener('input', () => room.whisper('typing', {}));
    document.getElementById('send').addEventListener('submit', async e => {
        e.preventDefault();
        const message = input.value.trim();
        if (!message) return;
        input.value = '';
        const res = await post(`/chat/${peer}`, { message });
        if (res.ok) add(await res.json());
        else { input.value = message; alert('Message not sent. Try again.'); }
    });
}
</script>
@endsection
