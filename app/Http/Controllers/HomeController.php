<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use App\Models\Service;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function __invoke(): Response
    {
        $services = Service::query()
            ->where('is_visible', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->with(['plans' => fn ($q) => $q->where('is_active', true)])
            ->get()
            ->map(fn (Service $s) => [
                'id' => $s->id,
                'name' => $s->name,
                'label' => $s->short_label ?: $s->name,
                'tagline' => $s->tagline,
                'plans' => $s->plans->map(fn (Plan $p) => [
                    'id' => $p->id,
                    'name' => $p->name,
                    'speed' => $p->speed,
                    'price' => (float) $p->price,
                ])->values(),
            ]);

        $cheapest = Plan::query()
            ->where('is_active', true)
            ->whereHas('service', fn ($q) => $q->where('is_visible', true))
            ->orderBy('price')
            ->first();

        return Inertia::render('Home', [
            'services' => $services,
            'startingPlan' => $cheapest ? [
                'speed' => $cheapest->speed,
                'price' => (float) $cheapest->price,
            ] : null,
        ]);
    }
}
