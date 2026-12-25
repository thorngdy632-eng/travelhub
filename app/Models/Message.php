<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class Message extends Model
{
    const UPDATED_AT = null;

    protected $fillable = [
        'sender_id',
        'receiver_id',
        'message',
        'type',
        'attachment_path',
        'attachment_name',
        'attachment_mime',
        'attachment_size',
    ];

    protected $casts = [
        'is_read' => 'boolean',
        'attachment_size' => 'integer',
    ];

    protected $appends = ['attachment_url', 'preview'];

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'receiver_id');
    }

    public function getAttachmentUrlAttribute(): ?string
    {
        return $this->attachment_path ? Storage::disk('public')->url($this->attachment_path) : null;
    }

    public function getPreviewAttribute(): string
    {
        if ($this->type === 'text') {
            return (string) $this->message;
        }

        if (trim((string) $this->message) !== '') {
            return (string) $this->message;
        }

        return match ($this->type) {
            'image' => __('Photo'),
            'video' => __('Video'),
            'audio' => __('Voice message'),
            default => (string) $this->message,
        };
    }
}
