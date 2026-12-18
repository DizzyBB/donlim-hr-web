<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class AdminChatMessage extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'room_id',
        'user_id',
        'reply_to_id',
        'forwarded_from_id',
        'body',
        'attachment_path',
        'attachment_name',
        'attachment_mime',
        'ref_type',
        'ref_id',
        'ref_label',
        'is_pinned',
        'pinned_by',
    ];

    protected $casts = [
        'is_pinned' => 'boolean',
    ];

    protected $appends = [
        'attachment_url',
    ];

    public function room(): BelongsTo
    {
        return $this->belongsTo(AdminChatRoom::class, 'room_id');
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function replyTo(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reply_to_id');
    }

    public function reactions(): HasMany
    {
        return $this->hasMany(AdminChatMessageReaction::class, 'message_id');
    }

    public function stars(): HasMany
    {
        return $this->hasMany(AdminChatMessageStar::class, 'message_id');
    }

    public function getAttachmentUrlAttribute(): ?string
    {
        return $this->attachment_path ? "/admin/chat-api/messages/{$this->id}/attachment" : null;
    }

    public function referenceUrl(): ?string
    {
        if (! $this->ref_type || ! $this->ref_id) {
            return null;
        }

        return match ($this->ref_type) {
            'lamaran' => url("/admin/lamarans/{$this->ref_id}/edit"),
            'offering' => url("/admin/offerings/{$this->ref_id}/edit"),
            'kebutuhan' => url("/admin/kebutuhan-rekrutmen/{$this->ref_id}/edit"),
            'interview' => url("/admin/interviews/{$this->ref_id}/edit"),
            default => null,
        };
    }
}
