<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

class Service extends Model
{
    protected $fillable = [
        'slug',
        'title',
        'short_title',
        'sentence',
        'meta',
        'description',
        'outputs',
        'order',
        'is_published',
    ];

    protected function casts(): array
    {
        return [
            'outputs' => 'array',
            'is_published' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Service $service): void {
            if (empty($service->slug)) {
                $service->slug = Str::slug($service->title);
            }
        });
    }

    public function frameworks(): BelongsToMany
    {
        return $this->belongsToMany(Framework::class)
            ->withPivot('order')
            ->withTimestamps()
            ->orderByPivot('order');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function publicPath(): string
    {
        return '/services/'.$this->slug;
    }

    public function presentation(): array
    {
        return [
            'id' => $this->slug,
            'slug' => $this->slug,
            'title' => $this->title,
            'short' => $this->short_title ?: $this->title,
            'sentence' => $this->sentence ?: $this->title,
            'meta' => $this->meta ?: 'Consulting service',
            'description' => $this->description ?? '',
            'body' => $this->description ?? '',
            'outputs' => $this->outputs ?? [],
            'href' => $this->publicPath(),
        ];
    }
}
