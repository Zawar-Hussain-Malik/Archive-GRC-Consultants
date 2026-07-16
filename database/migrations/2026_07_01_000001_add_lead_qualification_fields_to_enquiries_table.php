<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('enquiries', function (Blueprint $table) {
            $table->string('company_size')->nullable()->index();
            $table->string('current_compliance_state')->nullable()->index();
            $table->string('need_driver')->nullable()->index();
        });

        DB::table('enquiries')
            ->where('service', 'NDIS Registration')
            ->update(['service' => 'NDIS Practice Standards']);

        DB::table('enquiries')
            ->where('service', 'Aged Care Compliance')
            ->update(['service' => 'Aged Care Quality Standards']);
    }

    public function down(): void
    {
        Schema::table('enquiries', function (Blueprint $table) {
            $table->dropColumn([
                'company_size',
                'current_compliance_state',
                'need_driver',
            ]);
        });
    }
};
