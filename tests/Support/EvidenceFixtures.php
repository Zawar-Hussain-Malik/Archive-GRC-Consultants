<?php

namespace Tests\Support;

use App\Models\ClientModule;
use App\Models\EvidenceItem;
use App\Models\SoaEntry;
use App\Models\SoaWorkspace;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

trait EvidenceFixtures
{
    private function retention($client, $owner): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin, 'web')->post('/admin/clients/'.$client->id.'/evidence-policy', ['retention_days' => 90, 'reason' => 'Explicit synthetic test retention.'])->assertSessionHasNoErrors()->assertRedirect();
        $this->actingAs($owner, 'client');
    }

    private function evidenceData(ClientModule $module, array $extra = []): array
    {
        $policy = DB::table('evidence_policies')->where('client_id', $module->client_id)->first();
        $policyHash = $policy ? hash('sha256', json_encode(['retention_days' => (int) $policy->retention_days, 'reason' => (string) $policy->reason, 'selected_by' => (int) $policy->selected_by, 'updated_at' => (string) $policy->updated_at])) : '';

        return [...$this->base($module), 'expected_policy_hash' => $policyHash, 'title' => 'Access review evidence', 'owner_user_id' => $module->client->clientUsers()->first()->id, 'activity' => 'Quarterly access review', 'scope' => 'Consulting client information system', 'source' => 'Manual export from test system', 'frequency' => 'Quarterly', 'period_start' => now()->subDays(10)->toDateString(), 'period_end' => now()->toDateString(), 'observed_at' => now()->toDateString(), 'review_due' => now()->addMonth()->toDateString(), 'notes' => 'Reviewed sample and recorded actual actions.', 'consent' => 1, ...$extra];
    }

    private function control(ClientModule $module): SoaEntry
    {
        $this->post('/portal/modules/'.$module->id.'/soa/initialize')->assertRedirect();

        return SoaEntry::where('workspace_id', SoaWorkspace::where('client_module_id', $module->id)->value('id'))->firstOrFail();
    }

    private function controlLink(SoaEntry $entry): array
    {
        return ['entry_id' => $entry->id, 'version' => $entry->version, 'content_hash' => $entry->content_hash];
    }

    private function upload(ClientModule $module, array $extra = []): EvidenceItem
    {
        $entry = $this->control($module);
        $this->post('/portal/modules/'.$module->id.'/evidence', $this->evidenceData($module, ['control_links' => [$this->controlLink($entry)], 'document' => UploadedFile::fake()->createWithContent('review.txt', 'Synthetic actual access review record.'), ...$extra]))->assertSessionHasNoErrors()->assertRedirect();

        return EvidenceItem::where('client_module_id', $module->id)->latest('id')->firstOrFail();
    }

    private function exact(EvidenceItem $item): array
    {
        $item->refresh();

        return ['version' => $item->version, 'revision_id' => $item->latest_revision_id, 'content_hash' => $item->latestRevision->content_hash, 'confirm' => 1, 'reason' => 'I reviewed the exact artifact, period, scope and links.'];
    }

    private function approveEvidence(ClientModule $module, EvidenceItem $item): void
    {
        foreach (['submit', 'approve'] as $action) {
            $this->post('/portal/modules/'.$module->id.'/evidence/'.$item->id.'/'.$action, $this->exact($item))->assertSessionHasNoErrors()->assertRedirect();
        }
    }
}
