<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Plan;
use App\Models\Service;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BranchController extends Controller
{
    public function index(): Response
    {
        $branches = Branch::with(['services', 'plans'])
            ->withCount('inquiries')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (Branch $b) => [
                'id' => $b->id,
                'name' => $b->name,
                'slug' => $b->slug,
                'phone' => $b->phone,
                'address' => $b->address,
                'map_location' => $b->map_location,
                'coverage' => $b->coverage,
                'coverage_list' => $b->coverageList(),
                'is_active' => $b->is_active,
                'sort_order' => $b->sort_order,
                'service_ids' => $b->services->pluck('id')->values(),
                'plan_ids' => $b->plans->pluck('id')->values(),
                'inquiries_count' => $b->inquiries_count,
            ]);

        // The full catalog, for the "available at this branch" checkboxes
        $catalog = Service::with('plans')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (Service $s) => [
                'id' => $s->id,
                'name' => $s->name,
                'label' => $s->short_label ?: $s->name,
                'plans' => $s->plans->map(fn (Plan $p) => [
                    'id' => $p->id,
                    'name' => $p->name,
                    'speed' => $p->speed,
                    'price' => (float) $p->price,
                ])->values(),
            ]);

        return Inertia::render('Admin/Branches', [
            'branches' => $branches,
            'catalog' => $catalog,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        [$data, $serviceIds, $planIds] = $this->validated($request);
        $data['slug'] = Branch::uniqueSlug($data['name']);

        $branch = Branch::create($data);
        $branch->services()->sync($serviceIds);
        $branch->plans()->sync($planIds);

        return back()->with('success', 'Branch added.');
    }

    public function update(Request $request, Branch $branch): RedirectResponse
    {
        [$data, $serviceIds, $planIds] = $this->validated($request);
        $data['slug'] = Branch::uniqueSlug($data['name'], $branch->id);

        $branch->update($data);
        $branch->services()->sync($serviceIds);
        $branch->plans()->sync($planIds);

        return back()->with('success', 'Branch updated.');
    }

    public function toggle(Branch $branch): RedirectResponse
    {
        if ($branch->is_active && Branch::where('is_active', true)->count() <= 1) {
            return back()->with('error', 'At least one branch must stay live on the website.');
        }

        $branch->update(['is_active' => ! $branch->is_active]);

        return back()->with('success', $branch->is_active ? 'Branch is now live on the website.' : 'Branch hidden from the website.');
    }

    public function destroy(Branch $branch): RedirectResponse
    {
        if (Branch::count() <= 1) {
            return back()->with('error', 'You need at least one branch.');
        }

        $branch->delete();   // its inquiries are kept, with no branch

        return back()->with('success', 'Branch deleted.');
    }

    /**
     * @return array{0: array, 1: array<int,int>, 2: array<int,int>}
     */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'phone' => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'string', 'max:255'],
            'map_location' => ['nullable', 'string', 'max:255'],
            'coverage' => ['nullable', 'string', 'max:5000'],
            'is_active' => ['boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'service_ids' => ['array'],
            'service_ids.*' => ['integer', 'exists:services,id'],
            'plan_ids' => ['array'],
            'plan_ids.*' => ['integer', 'exists:plans,id'],
        ]);

        $planIds = array_values(array_unique(array_map('intval', $data['plan_ids'] ?? [])));

        // Offering a plan means offering its service too.
        $serviceIds = collect($data['service_ids'] ?? [])
            ->map(fn ($id) => (int) $id)
            ->merge(Plan::whereIn('id', $planIds)->pluck('service_id'))
            ->unique()
            ->values()
            ->all();

        unset($data['service_ids'], $data['plan_ids']);
        $data['sort_order'] = $data['sort_order'] ?? 0;

        return [$data, $serviceIds, $planIds];
    }
}
