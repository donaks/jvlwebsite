<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Plan;
use App\Models\Promotion;
use App\Models\Setting;
use App\Models\Service;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $branches = Branch::where('is_active', true)->orderBy('sort_order')->orderBy('id')->get();

        // ?branch=slug picks the branch; otherwise the first one (the main branch).
        $branch = $branches->firstWhere('slug', $request->query('branch')) ?? $branches->first();

        $serviceIds = $branch?->services()->pluck('services.id');
        $planIds = $branch?->plans()->pluck('plans.id');

        $services = Service::query()
            ->where('is_visible', true)
            ->when($branch, fn ($q) => $q->whereIn('id', $serviceIds))
            ->orderBy('sort_order')
            ->orderBy('id')
            ->with(['plans' => fn ($q) => $q
                ->where('is_active', true)
                ->when($branch, fn ($q) => $q->whereIn('plans.id', $planIds)),
            ])
            ->get()
            ->map(fn (Service $s) => [
                'id' => $s->id,
                'name' => $s->name,
                'label' => $s->short_label ?: $s->name,
                'tagline' => $s->tagline,
                'audience' => $s->audience ?: 'home',
                'plans' => $s->plans->map(fn (Plan $p) => [
                    'id' => $p->id,
                    'name' => $p->name,
                    'speed' => $p->speed,
                    'good_for' => $p->good_for,
                    'is_popular' => $p->is_popular,
                    'price' => (float) $p->price,
                ])->values(),
            ]);

        $cheapest = $services->flatMap(fn ($s) => $s['plans'])->sortBy('price')->first();

        $promotions = Promotion::where('is_active', true)
            ->where(fn ($q) => $q->whereNull('branch_id')->when($branch, fn ($q) => $q->orWhere('branch_id', $branch->id)))
            ->orderBy('sort_order')
            ->latest('id')
            ->get()
            ->map(fn (Promotion $p) => [
                'id' => $p->id,
                'title' => $p->title,
                'caption' => $p->caption,
                'link_url' => $p->link_url,
                'image_url' => $p->imageUrl(),
            ]);

        return Inertia::render('Home', [
            'promotions' => $promotions,
            'settings' => Setting::site(),
            // Every live branch with its coverage areas, for the "Where's the installation?" picker
            'areas' => $branches->map(fn (Branch $b) => [
                'slug' => $b->slug,
                'name' => $b->name,
                'areas' => $b->coverageList(),
            ])->values(),
            'services' => $services,
            'startingPlan' => $cheapest ? ['speed' => $cheapest['speed'], 'price' => $cheapest['price']] : null,
            'branches' => $branches->map(fn (Branch $b) => [
                'name' => $b->name,
                'slug' => $b->slug,
                'phone' => $b->phone ?: config('site.phone'),
                'address' => $b->address,
                'map_location' => $b->map_location ?: $b->address,
                'coverage' => $b->coverageList(),
            ])->values(),
            'branch' => $branch ? [
                'id' => $branch->id,
                'name' => $branch->name,
                'slug' => $branch->slug,
                'phone' => $branch->phone,
                'address' => $branch->address,
                'map_location' => $branch->map_location ?: $branch->address,
                'coverage' => $branch->coverageList(),
            ] : null,
        ]);
    }
}
