<?php

namespace App\Services\Compliance\Packs;

use App\Models\ClientModule;
use App\Services\Compliance\ComplianceAccess;
use App\Services\Compliance\Registers\RegisterGuard;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PackCapture
{
    public const MAX_BYTES = 16777216;

    public function __construct(private RegisterGuard $guard, private PackSources $sources) {}

    public function configuration(array $input): array
    {
        $rules = ['title' => ['required', 'string', 'max:255'], 'purpose' => ['required', 'string', 'max:5000'], 'audience' => ['required', 'string', 'max:2000'], 'confidentiality' => ['required', 'string', 'max:2000'], 'period_start' => ['required', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:9998-12-31'], 'period_end' => ['required', 'date_format:Y-m-d', 'after_or_equal:period_start', 'before_or_equal:9998-12-31'], 'limitations' => ['required', 'string', 'max:5000'], 'authority_user_id' => ['required', 'integer', 'min:1'], 'authority_role' => ['required', 'string', 'max:255'], 'authority_basis' => ['required', 'string', 'max:5000'], 'sections' => ['required', 'array', 'list', 'min:1', 'max:13'], 'sections.*' => ['required', 'string', 'distinct', Rule::in(array_keys(PackSources::SECTIONS))], 'selections' => ['nullable', 'array']];
        foreach (PackSources::SECTIONS as $key => $label) {
            $rules['selections.'.$key] = ['nullable', 'string', 'max:2200'];
        }
        $c = Validator::make($input, $rules)->validate();
        $c['authority_user_id'] = (int) $c['authority_user_id'];
        if (array_diff(array_keys($c['selections'] ?? []), array_keys(PackSources::SECTIONS))) {
            throw ValidationException::withMessages(['selections' => 'Unknown selection section.']);
        }
        $selections = [];
        foreach ($c['selections'] ?? [] as $key => $value) {
            if ($value === null || trim($value) === '') {
                continue;
            }if (! in_array($key, $c['sections'], true) || ! preg_match('/^\s*#?[1-9][0-9]{0,17}(?:\s*,\s*#?[1-9][0-9]{0,17})*\s*$/D', $value)) {
                throw ValidationException::withMessages(['selections.'.$key => 'Use comma-separated positive exact IDs for a selected section.']);
            }$ids = array_map(fn ($v) => (int) ltrim(trim($v), '#'), explode(',', $value));
            if (count($ids) > 100 || count(array_unique($ids)) !== count($ids)) {
                throw ValidationException::withMessages(['selections.'.$key => 'Use at most100distinct exact IDs.']);
            }sort($ids);
            $selections[$key] = implode(',', $ids);
        }
        $c['sections'] = array_values(array_intersect(array_keys(PackSources::SECTIONS), $c['sections']));
        ksort($selections);
        $c['selections'] = $selections;
        ksort($c);

        return $c;
    }

    public function capture(ClientModule $module, array $configuration, ?string $capturedAt = null): array
    {
        $c = $this->configuration($configuration);
        $authority = $this->guard->user($module, $c['authority_user_id']);
        if (! app(ComplianceAccess::class)->canApprove($module, $authority)) {
            throw ValidationException::withMessages(['authority_user_id' => 'Select an active client approval authority for this release.']);
        }
        $body = ['format_version' => 1, 'captured_at' => $capturedAt ?? now()->utc()->toIso8601String(), 'configuration' => $c, 'core' => $this->sources->core($module), 'sections' => [], 'dependencies' => ['documents' => []], 'coverage' => ['per_section_limit' => 100, 'byte_limit' => self::MAX_BYTES, 'excluded_sections' => array_values(array_diff(array_keys(PackSources::SECTIONS), $c['sections']))], 'limitations' => ['Not a certification result or compliance score. Approved client records do not independently verify operating effectiveness.', 'Company/scope/SoA/current policies and open actions describe capture time. Assessment definitions are the exact releases used for each result, with separate operative and source-current flags. Activity dates use the source-recorded local calendar; this is not a reconstruction of the past period.', 'Evidence metadata is frozen; file availability, scan, retention and withdrawal are checked live. Files are not copied into this pack.']];
        $body['release_authority'] = ['id' => $authority->id, 'name' => $authority->name, 'role' => $c['authority_role'], 'basis' => $c['authority_basis']];
        if (! $body['core']['soa']) {
            $body['limitations'][] = 'Missing approved SoA';
        }
        $bytes = strlen(json_encode($body, JSON_THROW_ON_ERROR));
        foreach ($c['sections'] as $section) {
            $q = $this->sources->query($module, $section, $c);
            $total = (clone $q)->count();
            $ids = isset($c['selections'][$section]) ? array_map('intval', explode(',', $c['selections'][$section])) : [];
            if ($ids) {
                $q->whereKey($ids);
                if ((clone $q)->count() !== count($ids)) {
                    throw ValidationException::withMessages(['selections.'.$section => 'An exact ID is foreign, unapproved, withdrawn or outside this selected period.']);
                }
            }
            $area = ['label' => PackSources::SECTIONS[$section], 'selection' => $ids ? 'explicit_ids' : 'all_eligible', 'selected_ids' => $ids, 'eligible' => $total, 'included' => 0, 'omitted' => 0, 'items' => []];
            foreach ($q->orderBy('id')->limit(100)->get() as $row) {
                $item = $this->sources->entry($module, $section, $row, $c);
                $item['item_hash'] = $this->guard->hash($item);
                $bytes += strlen(json_encode($item, JSON_THROW_ON_ERROR));
                if ($bytes > self::MAX_BYTES) {
                    throw ValidationException::withMessages(['content' => 'This pack exceeds16MiB. Narrow the selected records or prepare separate packs.']);
                }$area['items'][] = $item;
            }
            $area['included'] = count($area['items']);
            $area['omitted'] = $total - $area['included'];
            $body['sections'][$section] = $area;
        }
        $body['dependencies']['documents'] = $this->sources->documentDependencies($module, $body);
        if (strlen(json_encode($body, JSON_THROW_ON_ERROR)) > self::MAX_BYTES) {
            throw ValidationException::withMessages(['content' => 'This pack exceeds16MiB including exact source dependencies. Narrow the selection.']);
        }

        return $body;
    }
}
