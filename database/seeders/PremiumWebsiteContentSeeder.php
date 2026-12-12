<?php

namespace Database\Seeders;

use App\Models\Page;
use App\Support\PremiumWebsiteContent;
use Illuminate\Database\Seeder;

class PremiumWebsiteContentSeeder extends Seeder
{
    public function run(): void
    {
        Page::whereIn('slug', array_keys(PremiumWebsiteContent::sections()))
            ->get()
            ->each(fn (Page $page) => PremiumWebsiteContent::sync($page));
    }
}
