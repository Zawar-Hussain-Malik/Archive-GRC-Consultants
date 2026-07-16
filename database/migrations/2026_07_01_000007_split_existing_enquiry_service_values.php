<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const FRAMEWORK_VALUES = [
        'ISO 9001',
        'ISO 14001',
        'ISO 45001',
        'NDIS Practice Standards',
        'Aged Care Quality Standards',
    ];

    private const SERVICE_VALUES = [
        'Gap Assessment',
        'Risk Documentation',
        'Implementation Support',
        'Internal Audit',
        'Certification Audit Support',
        'Ongoing Maintenance',
    ];

    public function up(): void
    {
        Schema::create('enquiry_service_split_backups', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('enquiry_id')->index();
            $table->string('original_framework')->nullable();
            $table->string('original_service')->nullable();
            $table->string('classification');
            $table->timestamp('created_at');
        });

        $counts = [
            'moved_frameworks' => 0,
            'kept_services' => 0,
            'ambiguous' => 0,
            'skipped_blank' => 0,
        ];

        DB::table('enquiries')
            ->select(['id', 'framework', 'service'])
            ->orderBy('id')
            ->get()
            ->each(function (object $enquiry) use (&$counts): void {
                $classification = $this->classification($enquiry);

                DB::table('enquiry_service_split_backups')->insert([
                    'enquiry_id' => $enquiry->id,
                    'original_framework' => $enquiry->framework,
                    'original_service' => $enquiry->service,
                    'classification' => $classification,
                    'created_at' => now(),
                ]);

                if ($classification === 'framework') {
                    DB::table('enquiries')
                        ->where('id', $enquiry->id)
                        ->update([
                            'framework' => $enquiry->service,
                            'service' => null,
                        ]);

                    $counts['moved_frameworks']++;

                    return;
                }

                if ($classification === 'service') {
                    $counts['kept_services']++;

                    return;
                }

                if ($classification === 'blank') {
                    $counts['skipped_blank']++;

                    return;
                }

                $counts['ambiguous']++;
            });

        $this->writeMigrationReport($counts);
    }

    public function down(): void
    {
        if (! Schema::hasTable('enquiry_service_split_backups')) {
            return;
        }

        DB::table('enquiry_service_split_backups')
            ->orderBy('id')
            ->get()
            ->each(function (object $backup): void {
                DB::table('enquiries')
                    ->where('id', $backup->enquiry_id)
                    ->update([
                        'framework' => $backup->original_framework,
                        'service' => $backup->original_service,
                    ]);
            });

        Schema::dropIfExists('enquiry_service_split_backups');
    }

    private function classification(object $enquiry): string
    {
        $service = $enquiry->service;

        if ($service === null || $service === '') {
            return 'blank';
        }

        if (in_array($service, self::FRAMEWORK_VALUES, true)) {
            if ($enquiry->framework === null || $enquiry->framework === '' || $enquiry->framework === $service) {
                return 'framework';
            }

            return 'ambiguous_framework_conflict';
        }

        if (in_array($service, self::SERVICE_VALUES, true)) {
            return 'service';
        }

        return 'ambiguous_unknown_value';
    }

    private function writeMigrationReport(array $counts): void
    {
        if (! app()->runningInConsole() || app()->environment('testing')) {
            return;
        }

        echo 'Enquiry service split migration:'.PHP_EOL;
        echo 'Moved framework values: '.$counts['moved_frameworks'].PHP_EOL;
        echo 'Kept service values: '.$counts['kept_services'].PHP_EOL;
        echo 'Skipped blank values: '.$counts['skipped_blank'].PHP_EOL;
        echo 'Ambiguous rows left unchanged: '.$counts['ambiguous'].PHP_EOL;
    }
};
