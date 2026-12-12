<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['site_settings' => ['content'], 'pages' => ['seo', 'sections']] as $table => $columns) {
            foreach (DB::table($table)->get() as $record) {
                $changes = [];
                foreach ($columns as $column) {
                    $updated = str_replace('Achieve GRC Consulting', 'Achieve GRC Consultants', $record->$column ?? '');
                    if ($table === 'site_settings') {
                        $content = json_decode($updated, true, 512, JSON_THROW_ON_ERROR);
                        if (data_get($content, 'brand.name') === 'Achieve GRC Consultants' && data_get($content, 'brand.suffix') === 'Consulting') {
                            data_set($content, 'brand.suffix', 'Consultants');
                        }
                        $updated = json_encode($content, JSON_THROW_ON_ERROR);
                    }
                    if ($updated !== ($record->$column ?? '')) {
                        $changes[$column] = $updated;
                    }
                }
                if ($changes) {
                    DB::table($table)->where('id', $record->id)->update($changes);
                }
            }
        }
    }

    public function down(): void
    {
        // Preserve corrected branding and administrator content on rollback.
    }
};
