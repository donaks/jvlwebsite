<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Plan;
use App\Models\Service;
use Illuminate\Database\Seeder;

class CatalogSeeder extends Seeder
{
    /**
     * Services and plans from the JVL Star flyers (monthly prices in PHP).
     * Only runs on an empty catalog, so it never overwrites admin edits.
     */
    public function run(): void
    {
        if (Service::exists()) {
            $this->command?->info('Catalog already has services — skipped.');

            return;
        }

        $catalog = [
            [
                'name' => 'Residential Fiber',
                'audience' => 'home',
                'short_label' => 'Home',
                'tagline' => 'Internet Sulit Deals for every home. Free installation, no hidden charges.',
                'plans' => [
                    ['Home Fiber', '50 Mbps', 899],
                    ['Home Fiber', '100 Mbps', 1299],
                    ['Home Fiber', '300 Mbps', 1699],
                    ['Home Fiber', '500 Mbps', 2099],
                ],
            ],
            [
                'name' => 'Commercial Plan (CPLAN)',
                'audience' => 'business',
                'short_label' => 'Commercial',
                'tagline' => 'Reliable and unlimited. 100% fiber optic powered for your business growth.',
                'plans' => [
                    ['CPLAN', '100 Mbps', 2999],
                    ['CPLAN', '300 Mbps', 3999],
                    ['CPLAN', '500 Mbps', 4999],
                ],
            ],
            [
                'name' => 'Business Plan (BPLAN)',
                'audience' => 'business',
                'short_label' => 'Business',
                'tagline' => 'Reliable and unlimited fiber with more headroom for growing teams.',
                'plans' => [
                    ['BPLAN', '200 Mbps', 5000],
                    ['BPLAN', '300 Mbps', 6500],
                    ['BPLAN', '500 Mbps', 8500],
                ],
            ],
            [
                'name' => 'Dedicated Internet Access (DIA)',
                'audience' => 'business',
                'short_label' => 'DIA',
                'tagline' => 'Exclusive, stable, ultra-fast. Dedicated and symmetrical speed with 24/7 priority support.',
                'plans' => [
                    ['DIA Plan', '200 Mbps', 20000],
                    ['DIA Plan', '300 Mbps', 25000],
                    ['DIA Plan', '500 Mbps', 35000],
                    ['DIA Plan', '1 Gbps', 69600],
                    ['DIA Plan', '2 Gbps', 134000],
                ],
            ],
            [
                'name' => 'Cable TV',
                'audience' => 'home',
                'short_label' => 'Cable TV',
                'tagline' => 'JVL Star Cable TV for your home. Call 0917-633-2494 for channel packages and rates.',
                'plans' => [],
            ],
        ];

        foreach ($catalog as $i => $item) {
            $service = Service::create([
                'name' => $item['name'],
                'slug' => Service::uniqueSlug($item['name']),
                'short_label' => $item['short_label'],
                'tagline' => $item['tagline'],
                'audience' => $item['audience'],
                'is_visible' => true,
                'sort_order' => $i + 1,
            ]);

            foreach ($item['plans'] as $j => [$name, $speed, $price]) {
                $service->plans()->create([
                    'is_popular' => $item['short_label'] === 'Home' && $speed === '100 Mbps',
                    'name' => $name,
                    'speed' => $speed,
                    'price' => $price,
                    'is_active' => true,
                    'sort_order' => $j + 1,
                ]);
            }
        }

        // First branch, offering everything. Add more branches in Admin → Branches.
        if (! Branch::exists()) {
            $branch = Branch::create([
                'name' => 'Tacurong City',
                'slug' => 'tacurong-city',
                'phone' => config('site.phone'),
                'address' => config('site.address'),
                'is_active' => true,
                'sort_order' => 1,
            ]);
            $branch->services()->sync(Service::pluck('id'));
            $branch->plans()->sync(Plan::pluck('id'));
        }
    }
}
