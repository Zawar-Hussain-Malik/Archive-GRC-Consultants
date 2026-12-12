<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateSiteSettingRequest;
use App\Models\SiteSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SiteSettingController extends Controller
{
    public function edit(): View
    {
        return view('admin.site-settings.edit', [
            'content' => SiteSetting::resolvedContent(),
        ]);
    }

    public function update(UpdateSiteSettingRequest $request): RedirectResponse
    {
        $content = $request->validated('content');
        foreach (['footer_items'] as $key) {
            $content['navigation'][$key] = collect($content['navigation'][$key] ?? [])
                ->filter(fn (array $item): bool => filled($item['label'] ?? null) || filled($item['href'] ?? null))
                ->map(fn (array $item): array => [
                    'label' => trim((string) ($item['label'] ?? '')),
                    'href' => trim((string) ($item['href'] ?? '')),
                ])
                ->values()
                ->all();
        }

        unset(
            $content['frameworks'],
            $content['services'],
            $content['navigation']['framework_items'],
            $content['navigation']['service_items'],
        );

        $content['testimonials'] = collect($content['testimonials'] ?? [])
            ->filter(fn (array $item): bool => filled($item['quote'] ?? null))
            ->map(fn (array $item): array => array_map(
                fn ($v) => is_string($v) ? trim($v) : $v,
                $item
            ))
            ->values()
            ->all();

        $setting = SiteSetting::query()->firstOrNew();
        $setting->content = $content;
        $setting->save();

        return redirect()->route('admin.site-settings.edit')->with('success', 'Website settings updated.');
    }
}
