<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Page extends Model
{
    protected $fillable = [
        'title',
        'slug',
        'template',
        'status',
        'seo',
        'sections',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'seo' => 'array',
            'sections' => 'array',
            'published_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Page $page): void {
            $page->slug = static::normalizeSlug($page->slug ?: $page->title);

            if ($page->status === 'published' && $page->published_at === null) {
                $page->published_at = now();
            }
        });
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published');
    }

    public static function normalizeSlug(string $slug): string
    {
        $clean = trim($slug);
        $clean = $clean === '/' ? 'home' : trim($clean, '/');

        return Str::slug($clean ?: 'home');
    }

    public function publicPath(): string
    {
        return $this->slug === 'home' ? route('site.home') : route('site.page', $this->slug);
    }
}
