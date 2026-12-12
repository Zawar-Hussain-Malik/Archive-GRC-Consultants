<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table): void {
            $table->string('legal_name')->nullable()->after('company');
            $table->string('company_size')->nullable()->after('industry');
            $table->string('address_line_1')->nullable()->after('location');
            $table->string('address_line_2')->nullable()->after('address_line_1');
            $table->string('city')->nullable()->after('address_line_2');
            $table->string('state_region')->nullable()->after('city');
            $table->string('postal_code')->nullable()->after('state_region');
            $table->string('country')->nullable()->after('postal_code');
            $table->string('account_tier')->default('standard')->index()->after('status');
            $table->text('relationship_summary')->nullable()->after('notes');
        });

        Schema::table('client_contacts', function (Blueprint $table): void {
            $table->string('department')->nullable()->after('title');
            $table->text('notes')->nullable()->after('is_primary');
        });

        Schema::table('engagements', function (Blueprint $table): void {
            $table->string('reference')->nullable()->unique()->after('id');
            $table->string('title')->nullable()->after('service');
            $table->text('scope')->nullable()->after('title');
            $table->string('consultant_owner')->nullable()->index()->after('status');
            $table->string('commercial_reference')->nullable()->after('consultant_owner');
            $table->text('next_action')->nullable()->after('notes');
            $table->timestamp('next_action_at')->nullable()->index()->after('next_action');
            $table->timestamp('target_date')->nullable()->index()->after('started_at');
        });
    }

    public function down(): void
    {
        Schema::table('engagements', function (Blueprint $table): void {
            $table->dropColumn([
                'reference', 'title', 'scope', 'consultant_owner', 'commercial_reference',
                'next_action', 'next_action_at', 'target_date',
            ]);
        });

        Schema::table('client_contacts', function (Blueprint $table): void {
            $table->dropColumn(['department', 'notes']);
        });

        Schema::table('clients', function (Blueprint $table): void {
            $table->dropColumn([
                'legal_name', 'company_size', 'address_line_1', 'address_line_2', 'city',
                'state_region', 'postal_code', 'country', 'account_tier', 'relationship_summary',
            ]);
        });
    }
};
