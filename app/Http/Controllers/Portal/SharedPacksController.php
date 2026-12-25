<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\AuditPackShare;
use App\Services\Compliance\Packs\PackAccess;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class SharedPacksController extends Controller
{
    public function __construct(private PackAccess $access) {}

    public function index(Request $request)
    {
        $actor = $request->user('client');
        abort_unless($actor->role === 'auditor', 404);
        $shares = $this->access->eligibleShares($actor)->latest('id')->paginate(20, ['id', 'pack_id', 'revision_id', 'client_id', 'client_module_id', 'recipient_id', 'expires_at']);
        $visible = [];
        foreach ($shares as $share) {
            try {
                $checked = $this->access->read($actor, $share, false);
                $configuration = $checked->revision->data['configuration'];
                $visible[] = ['id' => $checked->id, 'number' => $checked->revision->number, 'title' => $configuration['title'], 'period_start' => $configuration['period_start'], 'period_end' => $configuration['period_end'], 'expires_at' => $checked->expires_at->utc()->toIso8601String()];
                unset($checked,$configuration);
            } catch (HttpExceptionInterface) {
            }
        }

        return response()->view('portal.packs.shared-index', ['shares' => $visible, 'pages' => $shares])->header('Cache-Control', 'no-store, private');
    }

    public function show(Request $request, AuditPackShare $share)
    {
        $share = $this->access->read($request->user('client'), $share);

        return response()->view('portal.packs.shared-show', ['share' => $share, 'release' => $share->revision, 'body' => $share->revision->data, 'approval' => $share->revision->approval])->header('Cache-Control', 'no-store, private');
    }

    public function download(Request $request, AuditPackShare $share)
    {
        $share = $this->access->read($request->user('client'), $share);

        return response()->json(['snapshot' => $share->revision->data, 'revision' => $share->revision->only(['id', 'number', 'content_hash']), 'approval' => $this->access->publication($share->revision), 'grant' => ['id' => $share->id, 'pack_id' => $share->pack_id, 'revision_id' => $share->revision_id, 'revision_hash' => $share->revision_hash, 'expires_at' => $share->expires_at->utc()->toIso8601String(), 'scope' => 'This exact approved release only; no workspace access.', 'copy_handling' => 'Expiry or revocation stops later portal requests. Downloaded copies remain subject to the stated confidentiality requirements.']])->header('Cache-Control', 'no-store, private')->header('Content-Disposition', 'attachment; filename="shared-audit-pack-'.$share->id.'.json"');
    }

    public function attachment(Request $request, AuditPackShare $share, int $evidence)
    {
        return $this->access->attachment($request->user('client'), $share, $evidence);
    }
}
