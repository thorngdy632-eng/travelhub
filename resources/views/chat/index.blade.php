@extends('layouts.bs')
@section('content')
<div class="glass-card th-chat-shell {{ $peer ? 'has-peer' : 'no-peer' }}" data-peer="{{ $peer?->id }}">
    <aside class="th-chat-sidebar">
        <div class="th-chat-sidebar-head">
            <h1 class="th-chat-title"><i class="bi bi-chat-dots" aria-hidden="true"></i>{{ __('Chat') }}</h1>
            <form class="th-chat-search" action="{{ route('chat.index') }}">
                <div class="th-input-icon">
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <input name="q" value="{{ request('q') }}" class="glass-input th-input" placeholder="{{ __('Search users') }}" aria-label="{{ __('Search users') }}">
                </div>
            </form>
        </div>
        <div class="th-contact-list">
            @forelse ($contacts as $c)
                <a href="{{ route('chat.show', $c) }}" class="th-contact {{ $peer?->is($c) ? 'is-active' : '' }}">
                    @if ($c->avatar)
                        <img class="th-contact-avatar th-contact-avatar-img" src="{{ asset('storage/'.$c->avatar) }}" alt="{{ __('Profile photo') }}">
                    @else
                        <span class="th-contact-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($c->name, 0, 1)) }}</span>
                    @endif
                    <span class="th-contact-main">
                        <span class="th-contact-top">
                            <span class="th-contact-name">{{ $c->name }}</span>
                            <span data-badge="{{ $c->id }}" class="glass-pill th-badge">{{ $unread[$c->id] ?? '' }}</span>
                        </span>
                        <span class="th-contact-preview">{{ $previews[$last[$c->id] ?? 0] ?? $c->roleLabel() }}</span>
                    </span>
                    <span class="th-contact-meta">
                        <small data-status="{{ $c->id }}" class="th-status">{{ __('Offline') }}</small>
                    </span>
                </a>
            @empty
                <div class="th-empty">
                    <i class="bi bi-chat-square-dots" aria-hidden="true"></i>
                    <p>{{ __('No users found.') }}</p>
                </div>
            @endforelse
        </div>
    </aside>

    @if ($peer)
        <section class="th-chat-panel">
            <div class="th-chat-head">
                <a href="{{ route('chat.index') }}" class="th-back-link d-md-none">
                    <i class="bi bi-arrow-left" aria-hidden="true"></i>{{ __('Back to chats') }}
                </a>
                @if ($peer->avatar)
                    <img class="th-contact-avatar th-contact-avatar-img" src="{{ asset('storage/'.$peer->avatar) }}" alt="{{ __('Profile photo') }}">
                @else
                    <span class="th-contact-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($peer->name, 0, 1)) }}</span>
                @endif
                <div class="th-chat-head-text">
                    <h1>
                        {{ $peer->name }}
                        <span class="glass-pill th-badge th-badge-neutral">{{ $peer->roleLabel() }}</span>
                        <small data-status="{{ $peer->id }}" class="th-status">{{ __('Offline') }}</small>
                    </h1>
                </div>
            </div>
            <div id="box" class="th-message-box"></div>
            <div id="typing" class="th-typing"></div>
            <form id="send" class="th-composer" enctype="multipart/form-data">
                <div class="th-composer-actions">
                    <button type="button" id="pick-image" class="th-composer-btn" title="{{ __('Send image') }}" aria-label="{{ __('Send image') }}">
                        <i class="bi bi-image" aria-hidden="true"></i>
                    </button>
                    <button type="button" id="pick-video" class="th-composer-btn" title="{{ __('Send video') }}" aria-label="{{ __('Send video') }}">
                        <i class="bi bi-camera-video" aria-hidden="true"></i>
                    </button>
                    <button type="button" id="record-voice" class="th-composer-btn" title="{{ __('Record voice message') }}" aria-label="{{ __('Record voice message') }}">
                        <i class="bi bi-mic" aria-hidden="true"></i>
                    </button>
                    <input id="attachment-input" type="file" hidden>
                </div>
                <input id="text" class="glass-input th-input" maxlength="2000" autocomplete="off" placeholder="{{ __('Message') }}" aria-label="{{ __('Message') }}">
                <button type="submit" class="glass-btn-primary th-btn th-btn-primary">
                    <i class="bi bi-send" aria-hidden="true"></i>{{ __('Send') }}
                </button>
            </form>
            <div id="chat-status" class="th-chat-status" role="status" aria-live="polite"></div>
        </section>
    @else
        <section class="th-chat-panel">
            <div class="th-chat-empty">
                <span class="th-chat-empty-icon" aria-hidden="true"><i class="bi bi-chat-dots"></i></span>
                <h2>{{ __('Start a chat') }}</h2>
                <p>{{ __('Search for a name to start a chat.') }}</p>
            </div>
        </section>
    @endif
</div>

@if ($peer)
    <div id="forward-modal" class="th-modal" hidden>
        <div class="th-modal-backdrop" data-close-forward></div>
        <div class="th-modal-panel" role="dialog" aria-modal="true" aria-labelledby="forward-modal-title">
            <div class="th-modal-head">
                <h2 id="forward-modal-title">{{ __('Forward message') }}</h2>
                <button type="button" class="th-icon-btn" data-close-forward aria-label="{{ __('Close') }}">
                    <i class="bi bi-x-lg" aria-hidden="true"></i>
                </button>
            </div>
            <p class="th-help">{{ __('Choose from your contacts to forward this message to.') }}</p>
            <input id="forward-search" class="glass-input th-input" placeholder="{{ __('Search contacts') }}" aria-label="{{ __('Search contacts') }}" autocomplete="off">
            <div id="forward-list" class="th-forward-list"></div>
            <p id="forward-status" class="th-help" role="status" aria-live="polite"></p>
        </div>
    </div>
@endif

<script type="module">
const me = {{ auth()->id() }}, peer = {{ $peer?->id ?? 'null' }};
const isAdmin = @json(auth()->user()->isAdmin());
const token = document.querySelector('meta[name=csrf-token]').content;
const text = {
    online: @json(__('Online')),
    offline: @json(__('Offline')),
    read: @json(__('Read')),
    sent: @json(__('Sent')),
    typing: @json(__('Typing...')),
    sendFailed: @json(__('Message not sent. Try again.')),
    photo: @json(__('Photo')),
    video: @json(__('Video')),
    voiceMessage: @json(__('Voice message')),
    uploading: @json(__('Uploading attachment...')),
    uploadFailed: @json(__('Attachment could not be sent. Try again.')),
    tooLarge: @json(__('Attachment is too large. Maximum 20 MB.')),
    recording: @json(__('Recording voice message... Tap stop to send.')),
    voiceUnavailable: @json(__('Voice recording is unavailable. Allow microphone access and try again.')),
    recordVoice: @json(__('Record voice message')),
    stopRecording: @json(__('Stop recording')),
    startChat: @json(__('Start a chat')),
    edit: @json(__('Edit')),
    delete: @json(__('Delete')),
    save: @json(__('Save')),
    cancel: @json(__('Cancel')),
    confirmDelete: @json(__('Delete this message?')),
    editFailed: @json(__('Message could not be edited. Try again.')),
    deleteFailed: @json(__('Message could not be deleted. Try again.')),
    forward: @json(__('Forward')),
    forwarding: @json(__('Forwarding...')),
    forwarded: @json(__('Forwarded to :name')),
    forwardFailed: @json(__('Message could not be forwarded. Try again.')),
    noUsers: @json(__('No contacts available yet.')),
    loadingUsers: @json(__('Loading users...')),
    loadUsersFailed: @json(__('Could not load users. Try again.')),
};
const post = (url, body) => fetch(url, { method: 'POST', body: JSON.stringify(body ?? {}),
    headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': token } });
const box = document.getElementById('box');
const statusEl = document.getElementById('chat-status');
const setStatus = (value) => { if (statusEl) statusEl.textContent = value || ''; };
const messageStore = new Map();
let latestMessageId = 0;
const activePreview = document.querySelector('.th-contact.is-active .th-contact-preview');
const previewOf = (m) => m.preview || (m.type === 'image' ? text.photo : m.type === 'video' ? text.video : m.type === 'audio' ? text.voiceMessage : (m.message || ''));

function refreshActivePreview() {
    if (!activePreview) return;
    const rows = box.querySelectorAll('.th-msg');
    const last = rows[rows.length - 1];
    const msg = last ? messageStore.get(Number(last.dataset.messageId)) : null;
    activePreview.textContent = msg ? previewOf(msg) : text.startChat;
}

function makeIcon(className) {
    const icon = document.createElement('i');
    icon.className = 'bi ' + className;
    icon.setAttribute('aria-hidden', 'true');
    return icon;
}

function makeActionButton(label, iconClass, handler, danger = false) {
    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'th-msg-action' + (danger ? ' is-danger' : '');
    button.title = label;
    button.setAttribute('aria-label', label);
    button.append(makeIcon(iconClass));
    button.addEventListener('click', handler);
    return button;
}

function add(m) { // DOM APIs keep messages from running as HTML
    if (messageStore.has(m.id) && box.querySelector(`.th-msg[data-message-id="${m.id}"]`)) return;
    messageStore.set(m.id, m);
    if (Number(m.id) > latestMessageId) latestMessageId = Number(m.id);
    const mine = m.sender_id === me, row = document.createElement('div'), body = document.createElement('div'), meta = document.createElement('small');
    const type = m.type || 'text';
    row.className = 'th-msg' + (mine ? ' is-mine' : '');
    row.dataset.messageId = m.id;
    body.className = 'th-bubble';

    if (type !== 'text' && m.attachment_url) {
        body.classList.add('th-bubble-media');
        let media;
        if (type === 'image') {
            media = document.createElement('a');
            media.href = m.attachment_url;
            media.target = '_blank';
            media.rel = 'noopener noreferrer';
            const img = document.createElement('img');
            img.className = 'th-chat-media th-chat-image';
            img.src = m.attachment_url;
            img.alt = m.attachment_name || text.photo;
            img.loading = 'lazy';
            media.append(img);
        } else if (type === 'video') {
            media = document.createElement('video');
            media.className = 'th-chat-media th-chat-video';
            media.controls = true;
            media.preload = 'metadata';
            media.playsInline = true;
            media.src = m.attachment_url;
        } else {
            media = document.createElement('audio');
            media.className = 'th-chat-media th-chat-audio';
            media.controls = true;
            media.preload = 'metadata';
            media.src = m.attachment_url;
        }
        body.append(media);
        if (m.message && m.message.trim() !== '') {
            const caption = document.createElement('div');
            caption.className = 'th-chat-caption';
            caption.textContent = m.message;
            body.append(caption);
        }
    } else {
        body.textContent = m.message ?? '';
    }

    const time = document.createElement('span');
    time.textContent = new Date(m.created_at).toLocaleString([], { dateStyle: 'short', timeStyle: 'short' });
    meta.className = 'th-msg-meta';
    meta.append(time);
    if (mine) {
        const tick = document.createElement('span');
        tick.dataset.tick = '';
        tick.textContent = ' ' + (m.is_read ? text.read : text.sent);
        meta.append(tick);
    }

    const actions = document.createElement('span');
    actions.className = 'th-msg-actions';
    actions.append(makeActionButton(text.forward, 'bi-forward', () => openForward(m)));
    if ((mine || isAdmin) && type === 'text') {
        actions.append(makeActionButton(text.edit, 'bi-pencil', () => startEdit(m, row)));
    }
    if (mine || isAdmin) {
        actions.append(makeActionButton(text.delete, 'bi-trash', () => deleteMessage(m, row), true));
    }
    meta.append(actions);

    row.append(body, meta);
    box.append(row);
    refreshActivePreview();
    box.scrollTop = box.scrollHeight;
}

function updateMessage(updated) {
    messageStore.set(updated.id, updated);
    const row = box.querySelector(`.th-msg[data-message-id="${updated.id}"]`);
    if (row) {
        const bubble = row.querySelector('.th-bubble');
        if (bubble) {
            bubble.classList.remove('is-editing');
            bubble.textContent = updated.message ?? '';
        }
    }
    refreshActivePreview();
}

function removeMessage(id) {
    messageStore.delete(id);
    box.querySelector(`.th-msg[data-message-id="${id}"]`)?.remove();
    refreshActivePreview();
}

function startEdit(m, row) {
    const bubble = row.querySelector('.th-bubble');
    if (!bubble || bubble.classList.contains('is-editing')) return;

    const originalNodes = Array.from(bubble.childNodes);
    const form = document.createElement('form');
    form.className = 'th-msg-edit';
    const input = document.createElement('input');
    input.className = 'th-input';
    input.maxLength = 2000;
    input.value = m.message ?? '';
    input.required = true;
    input.setAttribute('aria-label', text.edit);
    const save = document.createElement('button');
    save.type = 'submit';
    save.className = 'th-btn th-btn-sm th-btn-primary';
    save.textContent = text.save;
    const cancel = document.createElement('button');
    cancel.type = 'button';
    cancel.className = 'th-btn th-btn-sm th-btn-outline';
    cancel.textContent = text.cancel;
    form.append(input, save, cancel);

    const restore = () => {
        bubble.classList.remove('is-editing');
        bubble.replaceChildren(...originalNodes);
    };

    cancel.addEventListener('click', restore);
    form.addEventListener('submit', async event => {
        event.preventDefault();
        const value = input.value.trim();
        if (!value) return;
        save.disabled = true;
        try {
            const res = await fetch(`/chat/messages/${m.id}`, {
                method: 'PATCH',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': token },
                body: JSON.stringify({ message: value }),
            });
            if (!res.ok) throw new Error('edit failed');
            const updated = await res.json();
            restore();
            setStatus('');
            updateMessage(updated);
        } catch (err) {
            save.disabled = false;
            setStatus(text.editFailed);
        }
    });

    bubble.textContent = '';
    bubble.classList.add('is-editing');
    bubble.append(form);
    input.focus();
    input.setSelectionRange(input.value.length, input.value.length);
}

async function deleteMessage(m, row) {
    if (!window.confirm(text.confirmDelete)) return;
    setStatus('');
    try {
        const res = await fetch(`/chat/messages/${m.id}`, {
            method: 'DELETE',
            headers: { Accept: 'application/json', 'X-CSRF-TOKEN': token },
        });
        if (!res.ok && res.status !== 404) throw new Error('delete failed');
        removeMessage(m.id);
    } catch (err) {
        setStatus(text.deleteFailed);
    }
}

const forwardModal = document.getElementById('forward-modal');
const forwardSearch = document.getElementById('forward-search');
const forwardList = document.getElementById('forward-list');
const forwardStatus = document.getElementById('forward-status');
let forwardUsers = [];
let forwardingMessage = null;
let forwarding = false;

function renderForwardUsers(query = '') {
    if (!forwardList) return;
    const term = query.trim().toLowerCase();
    const list = forwardUsers.filter(user => user.id !== peer && (
        !term || user.name.toLowerCase().includes(term) || user.role.toLowerCase().includes(term)
    ));
    forwardList.replaceChildren();
    if (!list.length) {
        const empty = document.createElement('p');
        empty.className = 'th-help';
        empty.textContent = text.noUsers;
        forwardList.append(empty);
        return;
    }
    list.forEach(user => {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'th-forward-user';
        const avatar = document.createElement('span');
        avatar.className = 'th-forward-avatar';
        avatar.textContent = (user.name || '?').trim().charAt(0).toUpperCase();
        const info = document.createElement('span');
        info.className = 'th-forward-info';
        const name = document.createElement('strong');
        name.textContent = user.name;
        const role = document.createElement('small');
        role.textContent = user.role;
        info.append(name, role);
        button.append(avatar, info);
        button.addEventListener('click', () => forwardTo(user));
        forwardList.append(button);
    });
}

async function openForward(m) {
    if (!forwardModal) return;
    forwardingMessage = m;
    forwardUsers = [];
    if (forwardStatus) forwardStatus.textContent = text.loadingUsers;
    if (forwardList) forwardList.replaceChildren();
    if (forwardSearch) {
        forwardSearch.value = '';
        forwardSearch.disabled = true;
    }
    forwardModal.hidden = false;
    try {
        const res = await fetch('/chat/users', { headers: { Accept: 'application/json' } });
        if (!res.ok) throw new Error('users failed');
        const data = await res.json();
        forwardUsers = data.users || [];
        if (forwardModal.hidden) return;
        if (forwardStatus) forwardStatus.textContent = '';
        if (forwardSearch) {
            forwardSearch.disabled = false;
            forwardSearch.focus();
        }
        renderForwardUsers('');
    } catch (err) {
        if (forwardStatus) forwardStatus.textContent = text.loadUsersFailed;
    }
}

function closeForward() {
    if (!forwardModal) return;
    forwardModal.hidden = true;
    forwardingMessage = null;
    if (forwardStatus) forwardStatus.textContent = '';
    if (forwardSearch) forwardSearch.value = '';
}

async function forwardTo(user) {
    if (!forwardingMessage || forwarding) return;
    forwarding = true;
    if (forwardStatus) forwardStatus.textContent = text.forwarding;
    try {
        const res = await fetch(`/chat/messages/${forwardingMessage.id}/forward`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': token },
            body: JSON.stringify({ receiver_id: user.id }),
        });
        if (!res.ok) throw new Error('forward failed');
        await res.json();
        closeForward();
        setStatus(text.forwarded.replace(':name', user.name));
    } catch (err) {
        if (forwardStatus) forwardStatus.textContent = text.forwardFailed;
    } finally {
        forwarding = false;
    }
}

if (forwardModal) {
    forwardSearch?.addEventListener('input', () => renderForwardUsers(forwardSearch.value));
    forwardModal.addEventListener('click', event => {
        if (event.target.closest('[data-close-forward]')) closeForward();
    });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && !forwardModal.hidden) closeForward();
    });
}

@json($messages).forEach(m => add(m));

const online = new Set();
let room = null;
let timer;
const paint = () => document.querySelectorAll('[data-status]').forEach(el => {
    const on = online.has(+el.dataset.status);
    el.textContent = on ? text.online : text.offline;
    el.className = on ? 'text-success' : 'text-muted';
});

if (window.Echo) {
    window.Echo.join('online')
        .here(users => { users.forEach(u => online.add(u.id)); paint(); })
        .joining(u => { online.add(u.id); paint(); })
        .leaving(u => { online.delete(u.id); paint(); });

    window.Echo.private(`user.${me}`)
        .listen('MessageSent', e => {
            if (e.message.sender_id === peer) {
                add(e.message);
                post(`/chat/${peer}/read`).then(() => window.travelHubNotifications?.refresh?.());
                return;
            }
            const badge = document.querySelector(`[data-badge="${e.message.sender_id}"]`);
            if (badge) badge.textContent = +badge.textContent + 1;
            else location.reload();
        })
        .listen('MessageRead', e => {
            if (e.readerId === peer) document.querySelectorAll('[data-tick]').forEach(t => t.textContent = ' ' + text.read);
        })
        .listen('MessageUpdated', e => updateMessage(e.message))
        .listen('MessageDeleted', e => removeMessage(e.messageId));

    if (peer) {
        room = window.Echo.private(`conversation.${Math.min(me, peer)}.${Math.max(me, peer)}`)
            .listenForWhisper('typing', () => {
                const el = document.getElementById('typing');
                el.textContent = text.typing;
                clearTimeout(timer);
                timer = setTimeout(() => el.textContent = '', 1500);
            });
    }
}

// Polling fallback: works even if Reverb/WebSocket is not running on the server.
if (peer) {
    const pollMessages = async () => {
        if (document.visibilityState !== 'visible') return;
        try {
            const res = await fetch(`/chat/${peer}/messages?after=${latestMessageId}`, {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
            });
            if (!res.ok) return;
            const incoming = await res.json();
            if (!Array.isArray(incoming) || !incoming.length) return;
            let newIncoming = false;
            incoming.forEach(m => {
                if (m.sender_id === peer && !messageStore.has(m.id)) newIncoming = true;
                add(m);
            });
            if (newIncoming) {
                post(`/chat/${peer}/read`).then(() => window.travelHubNotifications?.refresh?.());
            }
        } catch (err) {}
    };
    window.setInterval(pollMessages, 3000);
    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible') {
            pollMessages();
            window.travelHubNotifications?.refresh?.();
        }
    });
    pollMessages();
}

if (peer) {
    const input = document.getElementById('text');
    const attachmentInput = document.getElementById('attachment-input');
    const voiceBtn = document.getElementById('record-voice');
    let recorder = null;
    let mediaStream = null;
    let chunks = [];
    let recording = false;
    let startingRecording = false;

    const uploadFile = async (file, kind) => {
        const form = new FormData();
        form.append('type', kind);
        form.append('attachment', file, file.name || (kind === 'audio' ? 'voice.webm' : file.name));
        setStatus(text.uploading);
        try {
            const res = await fetch(`/chat/${peer}`, {
                method: 'POST',
                body: form,
                headers: { Accept: 'application/json', 'X-CSRF-TOKEN': token },
            });
            if (!res.ok) {
                const data = await res.json().catch(() => null);
                const firstError = data?.errors ? Object.values(data.errors)[0]?.[0] : null;
                throw new Error(firstError || text.uploadFailed);
            }
            setStatus('');
            add(await res.json());
            return true;
        } catch (err) {
            setStatus(err.message || text.uploadFailed);
            return false;
        }
    };

    const pickFile = (kind, accept) => {
        if (!attachmentInput) return;
        attachmentInput.accept = accept;
        attachmentInput.dataset.kind = kind;
        attachmentInput.value = '';
        attachmentInput.click();
    };

    document.getElementById('pick-image')?.addEventListener('click', () => pickFile('image', 'image/jpeg,image/png,image/gif,image/webp'));
    document.getElementById('pick-video')?.addEventListener('click', () => pickFile('video', 'video/mp4,video/webm,video/quicktime,video/x-m4v,video/ogg'));
    attachmentInput?.addEventListener('change', async () => {
        const file = attachmentInput.files?.[0];
        const kind = attachmentInput.dataset.kind || 'image';
        if (!file) return;
        if (file.size > 20 * 1024 * 1024) {
            setStatus(text.tooLarge);
            attachmentInput.value = '';
            return;
        }
        await uploadFile(file, kind);
        attachmentInput.value = '';
    });

    const startRecording = async () => {
        if (startingRecording || recording) return;
        if (!navigator.mediaDevices?.getUserMedia || !window.MediaRecorder) {
            pickFile('audio', 'audio/webm,audio/ogg,audio/mpeg,audio/wav,audio/mp4,audio/aac');
            return;
        }
        startingRecording = true;
        try {
            mediaStream = await navigator.mediaDevices.getUserMedia({ audio: true });
            const preferred = ['audio/webm;codecs=opus', 'audio/webm', 'audio/mp4', 'audio/ogg'];
            const mime = preferred.find(type => window.MediaRecorder.isTypeSupported?.(type));
            recorder = mime ? new MediaRecorder(mediaStream, { mimeType: mime }) : new MediaRecorder(mediaStream);
            chunks = [];
            recorder.addEventListener('dataavailable', event => {
                if (event.data && event.data.size) chunks.push(event.data);
            });
            recorder.addEventListener('stop', async () => {
                recording = false;
                voiceBtn?.classList.remove('is-recording');
                voiceBtn?.setAttribute('aria-label', text.recordVoice);
                if (voiceBtn) voiceBtn.title = text.recordVoice;
                mediaStream?.getTracks().forEach(track => track.stop());
                mediaStream = null;
                const blob = new Blob(chunks, { type: recorder?.mimeType || chunks[0]?.type || 'audio/webm' });
                chunks = [];
                if (!blob.size) {
                    setStatus(text.voiceUnavailable);
                    return;
                }
                const extension = blob.type.includes('mp4') ? 'm4a' : blob.type.includes('ogg') ? 'ogg' : 'webm';
                const file = new File([blob], `voice-${Date.now()}.${extension}`, { type: blob.type });
                await uploadFile(file, 'audio');
            });
            recorder.start();
            recording = true;
            voiceBtn?.classList.add('is-recording');
            voiceBtn?.setAttribute('aria-label', text.stopRecording);
            if (voiceBtn) voiceBtn.title = text.stopRecording;
            setStatus(text.recording);
        } catch (err) {
            mediaStream?.getTracks().forEach(track => track.stop());
            mediaStream = null;
            setStatus(text.voiceUnavailable);
        } finally {
            startingRecording = false;
        }
    };

    voiceBtn?.addEventListener('click', () => {
        if (recording && recorder && recorder.state !== 'inactive') {
            recorder.stop();
        } else {
            startRecording();
        }
    });

    input.addEventListener('input', () => {
        if (room) room.whisper('typing', {});
    });
    document.getElementById('send').addEventListener('submit', async e => {
        e.preventDefault();
        const message = input.value.trim();
        if (!message) return;
        input.value = '';
        try {
            const res = await post(`/chat/${peer}`, { message });
            if (!res.ok) throw new Error('send failed');
            add(await res.json());
        } catch (err) {
            input.value = message;
            alert(text.sendFailed);
        }
    });
}
</script>
@endsection
