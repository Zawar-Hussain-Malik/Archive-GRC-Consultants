<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::getConnection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE pages MODIFY template ENUM('standard', 'landing', 'article', 'case-study') DEFAULT 'standard'");
        }
    }

    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() === 'mysql') {
            DB::table('pages')
                ->where('template', 'case-study')
                ->update(['template' => 'article']);

            DB::statement("ALTER TABLE pages MODIFY template ENUM('standard', 'landing', 'article') DEFAULT 'standard'");
        }
    }
};
