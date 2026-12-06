<?php

namespace App\Http\Controllers;

use App\Models\Promotion;
use App\Support\CurrentBranch;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Public website pages. The current branch, branch list and site settings
 * are shared with every page by HandleInertiaRequests.
 */
class SiteController extends Controller
{
    public function home(Request $request): Response
    {
        $branch = CurrentBranch::resolve($request);
        // Landing page is branch-neutral: featured plans and "starts at" use the whole catalog.
        $services = CurrentBranch::services(null);

        $allPlans = $services->flatMap(fn ($s) => collect($s['plans'])->map(fn ($p) => $p + ['service' => $s['label'], 'audience' => $s['audience']]));
        $featured = $allPlans->where('is_popular', true)->values();
        if ($featured->isEmpty()) {
            // No "Most popular" set yet: show the cheapest plan of each service.
            $featured = $services->filter(fn ($s) => count($s['plans']))
                ->map(fn ($s) => collect($s['plans'])->sortBy('price')->first() + ['service' => $s['label'], 'audience' => $s['audience']])
                ->values();
        }

        $cheapest = $allPlans->sortBy('price')->first();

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

        return Inertia::render('Site/Home', [
            'featured' => $featured->take(4)->values(),
            'startingPlan' => $cheapest ? ['speed' => $cheapest['speed'], 'price' => $cheapest['price']] : null,
            'promotions' => $promotions,
        ]);
    }

    public function plans(Request $request): Response
    {
        $branch = CurrentBranch::resolve($request);

        return Inertia::render('Site/Plans', [
            'services' => CurrentBranch::services($branch),
        ]);
    }

    public function branches(Request $request): Response
    {
        CurrentBranch::resolve($request);

        return Inertia::render('Site/Branches');
    }

    public function support(Request $request): Response
    {
        CurrentBranch::resolve($request);

        return Inertia::render('Site/Support');
    }

    public function contact(Request $request): Response
    {
        CurrentBranch::resolve($request);

        return Inertia::render('Site/Contact');
    }
}
