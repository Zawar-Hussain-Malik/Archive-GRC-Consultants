<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('evidence_items', function (Blueprint $t): void {
            $t->unsignedInteger('hold_version')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('evidence_items', function (Blueprint $t): void {
            $t->dropColumn('hold_version');
        });
    }
};
