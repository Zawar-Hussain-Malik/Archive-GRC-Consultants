<?php

namespace App\Services\Compliance\Imports;

use App\Http\Requests\SaveCompanyProfileRequest;
use App\Http\Requests\SaveModuleActivationRequest;
use App\Jobs\ProcessComplianceImport;
use App\Models\ClientModule;
use App\Models\ClientUser;
use App\Models\CompanyProfile;
use App\Models\ComplianceImport;
use App\Models\ImportSource;
use App\Services\Compliance\CompanyProfileService;
use App\Services\Compliance\ComplianceAccess;
use App\Services\Compliance\ComplianceAudit;
use App\Services\Compliance\ModuleActivationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class ImportWorkflow
{
    public function __construct(private readonly ComplianceAccess $access, private readonly ComplianceAudit $audit) {}

    public function readable(ClientModule $module, ClientUser $actor): void
    {
        abort_unless($this->access->canRead($module, $actor), 404);
    }

    public function writable(ClientModule $module, ClientUser $actor): void
    {
        $this->readable($module, $actor);
        abort_unless($this->access->canEdit($module, $actor), 403, 'A programme manager, contributor or account owner is required.');
        abort_if($module->onboarding_status === 'in_review', 409, 'Return the activation submission for changes before importing.');
    }

    public function upload(ClientModule $module, ClientUser $actor, array $files, ?string $requestKey = null): ComplianceImport
    {
        $queueDatabase = config('queue.connections.database.connection') ?: config('database.default');
        if ($queueDatabase !== config('database.default')) {
            throw ValidationException::withMessages(['documents' => 'Import queue and application records must use the same database connection.']);
        }
        $requestKey ??= (string) Str::uuid();
        $payloadHash = hash('sha256', json_encode(array_map(fn ($f) => [$f->getClientOriginalName(), hash_file('sha256', $f->getPathname())], $files), JSON_THROW_ON_ERROR));
        $stored = [];
        try {
            return DB::transaction(function () use ($module, $actor, $files, $requestKey, $payloadHash, &$stored): ComplianceImport {
                $module = ClientModule::whereKey($module->id)->lockForUpdate()->firstOrFail();
                $this->writable($module, $actor);
                $existing = ComplianceImport::where('client_id', $module->client_id)->where('request_key', $requestKey)->first();
                if ($existing) {
                    abort_unless($existing->client_module_id === $module->id && hash_equals($existing->payload_hash, $payloadHash), 409, 'This upload key was used for different files. Reload the upload form.');

                    return $existing;
                }
                $policy = DB::table('import_policies')->where('client_id', $module->client_id)->first();
                if (! $policy) {
                    throw ValidationException::withMessages(['documents' => 'Your administrator must select an import retention policy before documents can be uploaded.']);
                }
                if (array_sum(array_map(fn ($f) => $f->getSize(), $files)) > config('imports.max_upload_kb') * 1024) {
                    throw ValidationException::withMessages(['documents' => 'The combined upload exceeds 20 MB.']);
                }
                $batch = ComplianceImport::create(['client_id' => $module->client_id, 'client_module_id' => $module->id, 'uploaded_by' => $actor->id, 'request_key' => $requestKey, 'payload_hash' => $payloadHash, 'consented_at' => now(), 'raw_expires_at' => now()->addDays($policy->raw_days), 'review_expires_at' => now()->addDays($policy->review_days)]);
                foreach ($files as $file) {
                    $name = str_replace('\\', '/', $file->getClientOriginalName());
                    $name = mb_substr(basename($name), 0, 240);
                    $path = $file->storeAs('compliance-imports/'.$module->client_id.'/'.$batch->id, Str::uuid().'.upload', 'local');
                    if (! $path) {
                        throw ValidationException::withMessages(['documents' => 'The private upload could not be stored.']);
                    }
                    $stored[] = $path;
                    $batch->sources()->create(['client_id' => $module->client_id, 'is_upload' => true, 'original_name' => $name, 'stored_path' => $path, 'sha256' => hash_file('sha256', Storage::disk('local')->path($path)), 'size_bytes' => $file->getSize()]);
                }
                $this->audit->record($module->client_id, $module->id, $actor, 'import_uploaded', ['import_id' => $batch->id, 'files' => count($files)]);
                ProcessComplianceImport::dispatch($batch->id)->onConnection('database')->onQueue('imports')->beforeCommit();

                return $batch;
            });
        } catch (Throwable $e) {
            Storage::disk('local')->delete($stored);
            throw $e;
        }
    }

    public function review(ComplianceImport $batch, ClientUser $actor, array $input): void
    {
        DB::transaction(function () use ($batch, $actor, $input): void {
            $batch = ComplianceImport::whereKey($batch->id)->lockForUpdate()->firstOrFail();
            $module = ClientModule::whereKey($batch->client_module_id)->lockForUpdate()->firstOrFail();
            $this->writable($module, $actor);
            abort_unless($actor->role === 'account_owner', 403, 'The account owner confirms shared company information.');
            abort_unless($batch->status === 'needs_review' && $batch->version === (int) $input['version'], 409, 'This import changed. Reload it before review.');
            abort_if($batch->review_expires_at->isPast() || $batch->working_disposed_at, 409, 'The import review period has expired.');
            $profile = CompanyProfile::where('client_id', $batch->client_id)->lockForUpdate()->first();
            abort_if(($profile?->version ?? 0) !== (int) $input['profile_version'] || $module->version !== (int) $input['module_version'], 409, 'Company or activation details changed. Reload and compare the current drafts before applying this import.');
            $candidates = $batch->candidates()->get();
            $decisions = $input['decisions'] ?? [];
            if (count($decisions) !== $candidates->count() || array_diff(array_map('strval', array_keys($decisions)), $candidates->modelKeys())) {
                throw ValidationException::withMessages(['decisions' => 'Review every suggestion and explicitly accept or reject it.']);
            }
            $company = [];
            $context = [];
            $accepted = [];
            $record = [];
            foreach ($candidates as $candidate) {
                $decision = $decisions[$candidate->id] ?? [];
                if (! in_array($decision['choice'] ?? '', ['accept', 'reject'], true)) {
                    throw ValidationException::withMessages(['decisions' => 'Choose accept or reject for every suggestion.']);
                }
                $value = trim($decision['value'] ?? '');
                if ($decision['choice'] === 'accept' && $value === '') {
                    throw ValidationException::withMessages(['decisions' => 'Accepted values cannot be empty. Enter a reviewed value or reject the suggestion.']);
                }
                $record[$candidate->id] = ['choice' => $decision['choice'], 'target' => $candidate->target, 'field' => $candidate->field, 'edited' => $value !== $candidate->value, 'reviewed_value_sha256' => hash('sha256', $value), 'source_sha256' => ImportSource::findOrFail($candidate->source_id)->sha256, 'locator' => $candidate->locator];
                if ($decision['choice'] === 'reject') {
                    continue;
                }
                $key = $candidate->target.'.'.$candidate->field;
                if (isset($accepted[$key])) {
                    throw ValidationException::withMessages(['decisions' => 'Conflicting or repeated suggestions: accept only one value per field, editing it to combine supported information if needed.']);
                }
                $accepted[$key] = true;
                if ($candidate->target === 'company') {
                    $company[$candidate->field] = $value;
                } else {
                    $context[$candidate->field] = $value;
                }
            }
            if ($company || (isset($context['management_name']) && isset($context['management_title']))) {
                $current = $profile?->draft ?? app(CompanyProfileService::class)->defaults($module->client);
                foreach (['services', 'sites', 'departments', 'processes', 'systems', 'suppliers'] as $field) {
                    $current[$field] = implode("\n", $current[$field] ?? []);
                }
                $merged = array_replace($current, $company);
                if (filled($context['management_name'] ?? null) && filled($context['management_title'] ?? null)) {
                    $people = $merged['people'] ?? [];
                    if (! collect($people)->contains(fn ($p) => ($p['name'] ?? '') === $context['management_name'] && ($p['title'] ?? '') === $context['management_title'])) {
                        $people[] = ['name' => $context['management_name'], 'title' => $context['management_title']];
                    }
                    $merged['people'] = $people;
                }
                $merged['version'] = (int) $input['profile_version'];
                Validator::make($merged, (new SaveCompanyProfileRequest)->rules())->validate();
                app(CompanyProfileService::class)->save($module->client, $merged, $merged['version'], $actor);
            }
            if ($context) {
                $merged = array_replace($module->draft ?? [], $context, ['version' => (int) $input['module_version']]);
                Validator::make($merged, (new SaveModuleActivationRequest)->rules())->validate();
                app(ModuleActivationService::class)->save($module, $merged, $merged['version'], $actor);
            }
            $batch->update(['status' => 'accepted', 'version' => $batch->version + 1, 'reviewed_by' => $actor->id, 'reviewed_by_name' => $actor->name, 'reviewed_at' => now(), 'decisions' => $record]);
            $this->audit->record($batch->client_id, $module->id, $actor, 'import_review_confirmed', ['import_id' => $batch->id, 'accepted_fields' => array_keys($accepted)]);
        }, 3);
    }

    public function changeState(ComplianceImport $batch, ClientUser $actor, int $version, bool $retry): void
    {
        DB::transaction(function () use ($batch, $actor, $version, $retry): void {
            $batch = ComplianceImport::whereKey($batch->id)->lockForUpdate()->firstOrFail();
            $this->writable($batch->programme, $actor);
            abort_unless($actor->role === 'account_owner' || $batch->uploaded_by === $actor->id, 403);
            abort_if(($retry ? $batch->version !== $version : ($version < $batch->attempt_version || $version > $batch->version)) || in_array($batch->status, ['accepted', 'cancelled', 'expired'], true), 409, 'This import cannot be changed.');
            if ($retry) {
                abort_if((config('queue.connections.database.connection') ?: config('database.default')) !== config('database.default'), 503, 'Import queue and application records must use the same database connection.');
                abort_if($batch->on_hold, 409, 'A disposal hold prevents cleanup for retry.');
                abort_unless($batch->status === 'failed' || ($batch->status === 'processing' && $batch->started_at?->lt(now()->subMinutes(3))), 409);
                abort_if($batch->raw_expires_at->isPast() || $batch->raw_disposed_at || $batch->review_expires_at->isPast(), 409, 'The original sources have expired; upload again.');
                $attemptDirectory = 'compliance-imports/'.$batch->client_id.'/'.$batch->id.'/attempts';
                if (! Storage::disk('local')->deleteDirectory($attemptDirectory)) {
                    throw new \RuntimeException('Previous attempt cleanup failed; retry was not queued.');
                }
                $batch->candidates()->delete();
                foreach ($batch->sources()->where('is_upload', false)->get() as $source) {
                    $source->delete();
                }
                $batch->sources()->update(['status' => 'queued', 'units' => null, 'message' => null]);
                $batch->update(['status' => 'queued', 'version' => $batch->version + 1, 'attempt_token' => null, 'attempt_version' => $batch->version + 1, 'attempt' => $batch->attempt + 1, 'message' => null]);
                ProcessComplianceImport::dispatch($batch->id)->onConnection('database')->onQueue('imports')->beforeCommit();
            } else {
                abort_if($batch->on_hold, 409, 'A disposal hold prevents cancellation. Ask your administrator to review the hold.');
                $batch->update(['status' => 'cancelled', 'version' => $batch->version + 1]);
                $this->dispose($batch, true, true);
            }
            $this->audit->record($batch->client_id, $batch->client_module_id, $actor, $retry ? 'import_retried' : 'import_cancelled', ['import_id' => $batch->id]);
        });
    }

    public function dispose(ComplianceImport $batch, bool $raw, bool $working): void
    {
        // Called under the batch lock; a worker cannot repopulate files during disposal.
        if ($raw && ! $batch->raw_disposed_at) {
            $directory = 'compliance-imports/'.$batch->client_id.'/'.$batch->id;
            if (! Storage::disk('local')->deleteDirectory($directory)) {
                throw new \RuntimeException('Private import directory disposal is incomplete.');
            }
            foreach ($batch->sources()->whereNotNull('stored_path')->get() as $source) {
                if (! Storage::disk('local')->delete($source->stored_path)) {
                    throw new \RuntimeException('A private source could not be disposed of.');
                }
                $source->update(['stored_path' => null]);
            }
            $batch->raw_disposed_at = now();
        }
        if ($working && ! $batch->working_disposed_at) {
            $batch->sources()->update(['units' => null]);
            $batch->candidates()->delete();
            $batch->working_disposed_at = now();
        }
        $batch->save();
    }
}
