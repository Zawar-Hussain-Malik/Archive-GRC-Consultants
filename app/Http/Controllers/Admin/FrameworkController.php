<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreFrameworkRequest;
use App\Http\Requests\UpdateFrameworkRequest;
use App\Models\Framework;
use App\Models\Service;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;

class FrameworkController extends Controller
{
    public function index(): View
    {
        $frameworks = Framework::orderBy('order', 'asc')->get();

        return view('admin.frameworks.index', [
            'frameworks' => $frameworks,
            'counts' => [
                'total' => $frameworks->count(),
                'published' => $frameworks->where('is_published', true)->count(),
            ],
        ]);
    }

    public function create(): View
    {
        $framework = new Framework([
            'order' => Framework::max('order') + 1,
            'is_published' => true,
        ]);

        return $this->form('admin.frameworks.create', $framework);
    }

    public function store(StoreFrameworkRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $validated['slug'] = $validated['slug'] ?: Str::slug($validated['title']);
        $validated['outputs'] = $this->parseOutputs($validated['outputs'] ?? null);
        $validated['categories'] = $this->parseOutputs($validated['categories'] ?? null);
        $validated['is_published'] = $request->has('is_published');
        $validated['order'] = $validated['order'] ?? 0;
        $serviceIds = $validated['service_ids'] ?? [];
        unset($validated['service_ids']);

        $framework = Framework::create($validated);
        $framework->services()->sync($serviceIds);

        return redirect()->route('admin.frameworks.edit', $framework)->with('success', 'Framework created.');
    }

    public function edit(Framework $framework): View
    {
        return $this->form('admin.frameworks.edit', $framework->load('services'));
    }

    public function update(UpdateFrameworkRequest $request, Framework $framework): RedirectResponse
    {
        $validated = $request->validated();

        $validated['slug'] = $validated['slug'] ?: Str::slug($validated['title']);
        $validated['outputs'] = $this->parseOutputs($validated['outputs'] ?? null);
        $validated['categories'] = $this->parseOutputs($validated['categories'] ?? null);
        $validated['is_published'] = $request->has('is_published');
        $validated['order'] = $validated['order'] ?? 0;
        $serviceIds = $validated['service_ids'] ?? [];
        unset($validated['service_ids']);

        $framework->update($validated);
        $framework->services()->sync($serviceIds);

        return redirect()->route('admin.frameworks.edit', $framework)->with('success', 'Framework updated everywhere it appears.');
    }

    public function destroy(Framework $framework): RedirectResponse
    {
        $framework->delete();

        return redirect()->route('admin.frameworks.index')->with('success', 'Framework deleted.');
    }

    private function parseOutputs(?string $raw): array
    {
        if ($raw === null || trim($raw) === '') {
            return [];
        }

        return array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $raw))));
    }

    private function form(string $view, Framework $framework): View
    {
        return view($view, [
            'framework' => $framework,
            'services' => Service::orderBy('order')->get(),
        ]);
    }
}
