<?php

namespace App\Services\Compliance\Learning;

use App\Models\ClientModule;
use App\Models\LearningRevision;
use App\Models\ProgrammeDocument;
use App\Services\Compliance\Documents\DocumentWorkflow;
use App\Services\Compliance\Registers\RegisterGuard;
use Illuminate\Validation\ValidationException;

class LearningSource
{
    public const POLICY_TYPES = ['security_policy', 'access_policy', 'supplier_policy'];

    public function __construct(private RegisterGuard $guard) {}

    public function policy(ClientModule $module, int $id): array
    {
        $document = ProgrammeDocument::whereKey($id)->where('client_id', $module->client_id)->where('client_module_id', $module->id)->whereIn('template_code', self::POLICY_TYPES)->with('approvedRevision.approval')->first();
        $revision = $document?->approvedRevision;
        if (! $revision || $revision->document_id !== $document->id || $revision->template_code !== $document->template_code || ! $revision->approval || app(DocumentWorkflow::class)->stale($module, $revision)) {
            throw ValidationException::withMessages(['policy_document_id' => 'Choose a current approved controlled policy release from this programme.']);
        }
        $canonical = [];
        foreach (['body', 'template_code', 'template_release', 'company_revision_id', 'activation_id', 'settings'] as $key) {
            $canonical[$key] = $revision->$key;
        }
        abort_unless(hash_equals($revision->content_hash, $revision->approval->content_hash) && hash_equals($revision->content_hash, $this->guard->hash($canonical)), 409, 'Controlled policy integrity changed.');

        return ['id' => $document->id, 'revision_id' => $revision->id, 'number' => $revision->number, 'title' => $document->title, 'hash' => $revision->content_hash, 'approved_at' => $revision->approval->approved_at->utc()->toIso8601String()];
    }

    public function assertCurrent(ClientModule $module, LearningRevision $revision): void
    {
        abort_unless($revision->approved_at && $revision->newQuery()->whereKey($revision->id)->currentSource()->exists() && hash_equals($revision->content_hash, $this->guard->hash($revision->data)), 409, 'The approved learning requirement or its company/scope/policy source changed. Rebase and approve a new requirement; old acknowledgements do not transfer.');
        if ($revision->document_id) {
            $policy = $this->policy($module, $revision->document_id);
            abort_unless($policy['revision_id'] === $revision->document_revision_id && hash_equals($policy['hash'], $revision->document_hash), 409, 'The exact policy release changed.');
        }
    }
}
