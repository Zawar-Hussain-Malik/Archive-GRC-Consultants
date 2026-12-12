<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreServiceRequest;
use App\Http\Requests\UpdateServiceRequest;
use App\Models\Framework;
use App\Models\Service;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ServiceController extends Controller
{
    public function index(): View
    {
        $services = Service::withCount('frameworks')->orderBy('order')->get();

        return view('admin.services.index', [
            'services' => $services,
            'counts' => [
                'total' => $services->count(),
                'published' => $services->where('is_published', true)->count(),
            ],
        ]);
    }

    public function create(): View
    {
        return $this->form('admin.services.create', new Service([
            'order' => Service::max('order') + 1,
            'is_published' => true,
        ]));
    }

    public function store(StoreServiceRequest $request): RedirectResponse
    {
        [$attributes, $frameworkIds] = $this->attributes($request->validated(), $request->has('is_published'));
        $service = Service::create($attributes);
        $service->frameworks()->sync($frameworkIds);

        return redirect()->route('admin.services.edit', $service)->with('success', 'Service created.');
    }

    public function edit(Service $service): View
    {
        return $this->form('admin.services.edit', $service->load('frameworks'));
    }

    public function update(UpdateServiceRequest $request, Service $service): RedirectResponse
    {
        [$attributes, $frameworkIds] = $this->attributes($request->validated(), $request->has('is_published'));
        $service->update($attributes);
        $service->frameworks()->sync($frameworkIds);

        return redirect()->route('admin.services.edit', $service)->with('success', 'Service updated everywhere it appears.');
    }

    public function destroy(Service $service): RedirectResponse
    {
        $service->delete();

        return redirect()->route('admin.services.index')->with('success', 'Service deleted from the catalogue.');
    }

    private function form(string $view, Service $service): View
    {
        return view($view, [
            'service' => $service,
            'frameworks' => Framework::orderBy('order')->get(),
        ]);
    }

    private function attributes(array $validated, bool $isPublished): array
    {
        $frameworkIds = $validated['framework_ids'] ?? [];
        unset($validated['framework_ids']);

        $validated['slug'] = $validated['slug'] ?: Str::slug($validated['title']);
        $validated['outputs'] = $this->lines($validated['outputs'] ?? null);
        $validated['is_published'] = $isPublished;
        $validated['order'] = $validated['order'] ?? 0;

        return [$validated, $frameworkIds];
    }

    private function lines(?string $raw): array
    {
        return filled($raw)
            ? array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $raw))))
            : [];
    }
}
