<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class AdminChatRoom extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'type',
        'description',
        'created_by',
    ];

    protected static function booted(): void
    {
        static::creating(function (AdminChatRoom $room): void {
            if ($room->type === 'channel' && blank($room->slug) && filled($room->name)) {
                $base = Str::slug($room->name);
                $slug = $base;
                $i = 1;
                while (self::where('slug', $slug)->exists()) {
                    $slug = "{$base}-{$i}";
                    $i++;
                }
                $room->slug = $slug;
            }
        });
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function participants(): HasMany
    {
        return $this->hasMany(AdminChatParticipant::class, 'room_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(AdminChatMessage::class, 'room_id');
    }
}
