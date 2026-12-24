<?php

namespace App\Services\Compliance\Suppliers;

use App\Models\ClientModule;
use Illuminate\Support\Facades\DB;

class SupplierSnapshot
{
    public function capture(ClientModule $module): array
    {
        $suppliers = DB::table('supplier_records')->join('supplier_revisions', 'supplier_records.approved_revision_id', '=', 'supplier_revisions.id')->where('supplier_records.client_id', $module->client_id)->where('supplier_records.client_module_id', $module->id);
        $reviews = DB::table('supplier_review_submissions')->where('client_id', $module->client_id)->where('client_module_id', $module->id)->where('status', 'approved')->whereExists(fn ($q) => $q->selectRaw('1')->from('supplier_review_periods')->join('supplier_records', 'supplier_records.id', '=', 'supplier_review_periods.supplier_id')->whereColumn('supplier_review_periods.approved_submission_id', 'supplier_review_submissions.id')->whereColumn('supplier_records.approved_revision_id', 'supplier_review_submissions.revision_id')->where('supplier_records.client_module_id', $module->id));
        $supplierTotal = (clone $suppliers)->count();
        $reviewTotal = (clone $reviews)->count();
        $supplierRows = (clone $suppliers)->orderByDesc('supplier_records.id')->limit(100)->get(['supplier_records.id', 'supplier_records.lifecycle', 'supplier_records.approved_revision_id', 'supplier_revisions.data', 'supplier_revisions.content_hash'])->map(fn ($row) => [...(array) $row, 'data' => json_decode($row->data, true, 512, JSON_THROW_ON_ERROR)])->all();
        $reviewRows = (clone $reviews)->orderByDesc('id')->limit(100)->get(['id', 'supplier_id', 'period_id', 'revision_id', 'number', 'data', 'decision', 'decision_basis', 'approved_by_name', 'approved_at', 'content_hash', 'decision_hash'])->map(fn ($row) => [...(array) $row, 'data' => json_decode($row->data, true, 512, JSON_THROW_ON_ERROR)])->all();

        return ['suppliers' => ['total' => $supplierTotal, 'references' => $supplierRows, 'truncated' => $supplierTotal > 100], 'supplier_reviews' => ['total' => $reviewTotal, 'references' => $reviewRows, 'truncated' => $reviewTotal > 100]];
    }
}
