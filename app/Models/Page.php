<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Page extends Model
{
    use SoftDeletes;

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

        if ($clean === '') {
            return 'home';
        }

        $segments = collect(explode('/', $clean))
            ->map(fn (string $segment) => Str::slug($segment))
            ->filter()
            ->values();

        return $segments->isEmpty() ? 'home' : $segments->implode('/');
    }

    public function publicPath(): string
    {
        return $this->slug === 'home' ? route('site.home') : url($this->slug);
    }
}
