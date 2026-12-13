<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('task_schedules', function (Blueprint $t): void {
            $t->text('generation_error')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('task_schedules', function (Blueprint $t): void {
            $t->dropColumn('generation_error');
        });
    }
};
