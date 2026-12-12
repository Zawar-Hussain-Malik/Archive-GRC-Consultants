<?php

use App\Models\Page;
use App\Support\PremiumWebsiteContent;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        Page::whereIn('slug', array_keys(PremiumWebsiteContent::sections()))
            ->get()
            ->each(fn (Page $page) => PremiumWebsiteContent::sync($page));
    }

    public function down(): void
    {
        $premiumIds = collect(PremiumWebsiteContent::sections())->flatten(1)->pluck('id')->all();

        Page::whereIn('slug', array_keys(PremiumWebsiteContent::sections()))
            ->get()
            ->each(function (Page $page) use ($premiumIds): void {
                $page->update([
                    'sections' => collect($page->sections ?? [])
                        ->reject(fn (array $section) => in_array($section['id'] ?? null, $premiumIds, true))
                        ->values()
                        ->all(),
                ]);
            });
    }
};
