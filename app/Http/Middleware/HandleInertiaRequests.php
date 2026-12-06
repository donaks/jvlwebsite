<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use App\Support\CurrentBranch;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root Blade template loaded on the first page visit.
     */
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Props available on every page.
     */
    public function share(Request $request): array
    {
        $isAdmin = $request->is('admin', 'admin/*', 'login');

        return array_merge(parent::share($request), [
            'auth' => [
                'user' => $request->user()?->only('id', 'name', 'email'),
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
            'site' => config('site'),

            // Public website only
            'settings' => $isAdmin ? null : fn () => Setting::site(),
            'branches' => $isAdmin ? [] : fn () => CurrentBranch::branches()->map(fn ($b) => CurrentBranch::present($b))->values(),
            'branch' => $isAdmin ? null : function () use ($request) {
                $b = CurrentBranch::resolve($request);

                return $b ? CurrentBranch::present($b) : null;
            },
            'branchChosen' => $isAdmin ? false : fn () => CurrentBranch::chosen($request),
            // All plans on the website; each branch above lists the plan_ids it offers.
            'catalog' => $isAdmin ? [] : fn () => CurrentBranch::catalog(),
        ]);
    }
}
