<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Service;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ServiceController extends Controller
{
    public function index(): Response
    {
        $services = Service::withCount('plans')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (Service $s) => [
                'id' => $s->id,
                'name' => $s->name,
                'short_label' => $s->short_label,
                'tagline' => $s->tagline,
                'audience' => $s->audience,
                'is_visible' => $s->is_visible,
                'sort_order' => $s->sort_order,
                'plans_count' => $s->plans_count,
            ]);

        return Inertia::render('Admin/Services', ['services' => $services]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['slug'] = Service::uniqueSlug($data['name']);

        Service::create($data);

        return back()->with('success', 'Service added.');
    }

    public function update(Request $request, Service $service): RedirectResponse
    {
        $data = $this->validated($request);
        $data['slug'] = Service::uniqueSlug($data['name'], $service->id);

        $service->update($data);

        return back()->with('success', 'Service updated.');
    }

    public function toggle(Service $service): RedirectResponse
    {
        $service->update(['is_visible' => ! $service->is_visible]);

        return back()->with('success', $service->is_visible ? 'Service is now live on the website.' : 'Service hidden from the website.');
    }

    public function destroy(Service $service): RedirectResponse
    {
        $count = $service->plans()->count();

        if ($count > 0) {
            return back()->with('error', "\"{$service->name}\" still has {$count} plan(s). Delete or move them first.");
        }

        $service->delete();

        return back()->with('success', 'Service deleted.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'short_label' => ['nullable', 'string', 'max:30'],
            'tagline' => ['nullable', 'string', 'max:255'],
            'audience' => ['required', 'in:home,business'],
            'is_visible' => ['boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ]);

        $data['sort_order'] = $data['sort_order'] ?? 0;

        return $data;
    }
}
