<?php

namespace App\Models;

use App\Models\Concerns\AuditsChanges;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class NewsPost extends Model
{
    use AuditsChanges, SoftDeletes;

    protected $fillable = [
        'title',
        'slug',
        'category',
        'excerpt',
        'content',
        'cover_image',
        'author_id',
        'is_published',
        'published_at',
    ];

    protected $casts = [
        'is_published' => 'boolean',
        'published_at' => 'datetime',
    ];

    protected $appends = [
        'cover_image_url',
    ];

    protected static function booted(): void
    {
        static::creating(function (NewsPost $post): void {
            if (blank($post->slug)) {
                $base = Str::slug($post->title ?: 'berita');
                $slug = $base;
                $n = 1;
                while (self::withTrashed()->where('slug', $slug)->exists()) {
                    $slug = "{$base}-{$n}";
                    $n++;
                }
                $post->slug = $slug;
            }
            if (blank($post->author_id) && auth()->check()) {
                $post->author_id = auth()->id();
            }
            if ($post->is_published && blank($post->published_at)) {
                $post->published_at = now();
            }
        });
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function getCoverImageUrlAttribute(): ?string
    {
        return $this->cover_image ? Storage::disk('public')->url($this->cover_image) : null;
    }
}
