<?php

namespace App\Support;

use App\Models\Branch;
use App\Models\Plan;
use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Which branch the visitor is looking at.
 * ?branch=slug picks it and remembers it in the session, so it carries across pages.
 */
class CurrentBranch
{
    private static ?Collection $branches = null;

    private static ?Branch $current = null;

    private static bool $resolved = false;

    public static function branches(): Collection
    {
        return self::$branches ??= Branch::where('is_active', true)->orderBy('sort_order')->orderBy('id')->get();
    }

    public static function resolve(Request $request): ?Branch
    {
        if (self::$resolved) {
            return self::$current;
        }
        self::$resolved = true;

        $branches = self::branches();
        $slug = $request->query('branch');

        if (is_string($slug) && ($picked = $branches->firstWhere('slug', $slug))) {
            $request->session()->put('branch', $picked->slug);

            return self::$current = $picked;
        }

        $saved = $request->session()->get('branch');

        return self::$current = ($saved ? $branches->firstWhere('slug', $saved) : null) ?? $branches->first();
    }

    public static function chosen(Request $request): bool
    {
        return (bool) $request->session()->get('branch');
    }

    /** @var array<int, array<int,int>> */
    private static array $planIdsByBranch = [];

    /**
     * IDs of the plans a branch actually offers on the website
     * (plan active, its service visible and offered at the branch).
     */
    public static function planIds(Branch $b): array
    {
        return self::$planIdsByBranch[$b->id] ??= self::services($b)
            ->flatMap(fn ($s) => collect($s['plans'])->pluck('id'))
            ->values()
            ->all();
    }

    /**
     * Every plan shown anywhere on the website, for the Apply form.
     */
    public static function catalog(): Collection
    {
        return self::services(null)->flatMap(fn ($s) => collect($s['plans'])->map(fn ($p) => [
            'id' => $p['id'],
            'service' => $s['label'],
            'speed' => $p['speed'],
            'price' => $p['price'],
        ]))->values();
    }

    public static function present(Branch $b): array
    {
        return [
            'plan_ids' => self::planIds($b),
            'id' => $b->id,
            'name' => $b->name,
            'slug' => $b->slug,
            'phone' => $b->phone ?: config('site.phone'),
            'address' => $b->address ?: config('site.address'),
            'map_location' => $b->map_location ?: ($b->address ?: config('site.address')),
            'coverage' => $b->coverageList(),
        ];
    }

    /**
     * Visible services (with active plans) offered at the branch.
     */
    public static function services(?Branch $branch): Collection
    {
        $serviceIds = $branch?->services()->pluck('services.id');
        $planIds = $branch?->plans()->pluck('plans.id');

        return Service::query()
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
    }
}
