<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\Service;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PlanController extends Controller
{
    public function index(Request $request): Response
    {
        $filter = $request->integer('service') ?: null;

        $services = Service::orderBy('sort_order')->orderBy('id')->get();
        $order = $services->pluck('id')->flip();

        $plans = Plan::with('service')->withCount('branches')
            ->when($filter, fn ($q) => $q->where('service_id', $filter))
            ->get()
            ->sortBy([
                fn ($a, $b) => ($order[$a->service_id] ?? 0) <=> ($order[$b->service_id] ?? 0),
                fn ($a, $b) => $a->sort_order <=> $b->sort_order,
                fn ($a, $b) => (float) $a->price <=> (float) $b->price,
            ])
            ->values()
            ->map(fn (Plan $p) => [
                'id' => $p->id,
                'service_id' => $p->service_id,
                'service' => $p->service?->name,
                'name' => $p->name,
                'speed' => $p->speed,
                'good_for' => $p->good_for,
                'is_popular' => $p->is_popular,
                'price' => (float) $p->price,
                'is_active' => $p->is_active,
                'branches_count' => $p->branches_count,
                'sort_order' => $p->sort_order,
            ]);

        return Inertia::render('Admin/Plans', [
            'plans' => $plans,
            'services' => $services->map(fn (Service $s) => [
                'id' => $s->id,
                'name' => $s->name,
                'label' => $s->short_label ?: $s->name,
            ]),
            'filter' => $filter,
            'branchTotal' => \App\Models\Branch::count(),
            'stats' => [
                'services' => $services->count(),
                'plans' => Plan::count(),
                'live' => Plan::where('is_active', true)
                    ->whereHas('service', fn ($q) => $q->where('is_visible', true))
                    ->count(),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $plan = Plan::create($this->validated($request));

        // New plans start out available at every branch; untick branches on the Branches page.
        $branchIds = \App\Models\Branch::pluck('id');
        $plan->branches()->sync($branchIds);
        foreach (\App\Models\Branch::whereIn('id', $branchIds)->get() as $branch) {
            $branch->services()->syncWithoutDetaching([$plan->service_id]);
        }

        return back()->with('success', 'Plan added at all branches. Change availability on the Branches page.');
    }

    public function update(Request $request, Plan $plan): RedirectResponse
    {
        $plan->update($this->validated($request));

        return back()->with('success', 'Plan updated.');
    }

    public function toggle(Plan $plan): RedirectResponse
    {
        $plan->update(['is_active' => ! $plan->is_active]);

        return back()->with('success', $plan->is_active ? 'Plan is now live on the website.' : 'Plan hidden from the website.');
    }

    public function destroy(Plan $plan): RedirectResponse
    {
        $plan->delete();

        return back()->with('success', 'Plan deleted.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'service_id' => ['required', 'integer', 'exists:services,id'],
            'name' => ['required', 'string', 'max:60'],
            'speed' => ['required', 'string', 'max:30'],
            'good_for' => ['nullable', 'string', 'max:120'],
            'is_popular' => ['boolean'],
            'price' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'is_active' => ['boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ]);

        $data['sort_order'] = $data['sort_order'] ?? 0;

        return $data;
    }
}
