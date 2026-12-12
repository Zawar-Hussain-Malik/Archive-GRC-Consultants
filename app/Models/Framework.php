<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

class Framework extends Model
{
    protected $fillable = [
        'slug',
        'title',
        'short_title',
        'meta',
        'description',
        'purpose',
        'category_label',
        'categories',
        'outputs',
        'order',
        'is_published',
    ];

    protected function casts(): array
    {
        return [
            'outputs' => 'array',
            'categories' => 'array',
            'is_published' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Framework $framework): void {
            if (empty($framework->slug)) {
                $framework->slug = Str::slug($framework->title);
            }
        });
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function publicPath(): string
    {
        return '/frameworks/'.$this->slug;
    }

    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class)
            ->withPivot('order')
            ->withTimestamps()
            ->orderByPivot('order');
    }

    public function presentation(): array
    {
        return [
            'id' => $this->slug,
            'slug' => $this->slug,
            'title' => $this->title,
            'short' => $this->short_title ?: $this->title,
            'meta' => $this->meta ?: 'Framework',
            'description' => $this->description ?? '',
            'body' => $this->description ?? '',
            'purpose' => $this->purpose ?: ($this->description ?? ''),
            'categoryLabel' => $this->category_label ?: ($this->meta ?? 'Framework'),
            'categories' => $this->categories ?? [],
            'outputs' => $this->outputs ?? [],
            'services' => $this->services->pluck('title')->all(),
            'relations' => $this->services->pluck('slug')->all(),
            'href' => $this->publicPath(),
        ];
    }
}
