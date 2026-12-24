<?php

namespace App\Services\Compliance\Metrics;

use App\Models\ClientModule;
use Illuminate\Support\Facades\DB;

class MetricSnapshot
{
    public function capture(ClientModule $module): array
    {
        $queries = [
            'objectives' => DB::table('performance_objectives')->where('client_id', $module->client_id)->where('client_module_id', $module->id),
            'measurements' => DB::table('objective_measurements')->where('client_id', $module->client_id)->where('client_module_id', $module->id)->where('status', 'approved')->whereExists(fn ($q) => $q->selectRaw('1')->from('objective_periods')->whereColumn('approved_measurement_id', 'objective_measurements.id')->where('client_module_id', $module->id)->where('client_id', $module->client_id)),
        ];
        $result = [];
        foreach ($queries as $key => $query) {
            $total = (clone $query)->count();
            $columns = $key === 'objectives' ? ['id', 'title', 'status', 'data', 'content_hash', 'approved_at'] : ['id', 'objective_id', 'period_id', 'number', 'data', 'status', 'outcome', 'content_hash', 'approved_at'];
            $references = (clone $query)->orderByDesc('id')->limit(100)->get($columns)->map(function ($row) {
                $row = (array) $row;
                $row['data'] = json_decode($row['data'], true, 512, JSON_THROW_ON_ERROR);

                return $row;
            })->all();
            $result[$key] = ['total' => $total, 'states' => (clone $query)->select('status')->selectRaw('COUNT(*) AS total')->groupBy('status')->pluck('total', 'status')->map(fn ($value) => (int) $value)->all(), 'references' => $references, 'truncated' => $total > 100];
        }

        return $result;
    }
}
