<?php

use App\Support\PublicWebsiteContent;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        (new PublicWebsiteContent)->apply();
    }

    public function down(): void
    {
        // Content migrations are intentionally non-destructive.
    }
};
