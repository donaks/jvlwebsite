<script setup>
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import SiteLayout from '../../Layouts/SiteLayout.vue';
import { openApply, openCoverage, openLocation, ui } from '../../stores/site';
import { peso, telHref } from '../../utils/format';

defineOptions({ layout: SiteLayout });

const props = defineProps({
    services: { type: Array, default: () => [] },
});

const page = usePage();
const branch = computed(() => page.props.branch);
const branches = computed(() => page.props.branches || []);
const messenger = computed(() => page.props.settings?.messenger_url || '');
const phone = computed(() => branch.value?.phone || page.props.site?.phone);
const tel = computed(() => telHref(phone.value));
const hasAreas = computed(() => branches.value.some((b) => b.coverage?.length));

const audiences = computed(() => {
    const present = new Set(props.services.map((s) => s.audience || 'home'));
    return [
        { id: 'home', label: 'For Home' },
        { id: 'business', label: 'For Business' },
    ].filter((a) => present.has(a.id));
});
const audience = ref(new URLSearchParams(typeof window !== 'undefined' ? window.location.search : '').get('for') === 'business' ? 'business' : 'home');
if (!audiences.value.some((a) => a.id === audience.value)) audience.value = audiences.value[0]?.id ?? 'home';
watch(audiences, (list) => { if (!list.some((a) => a.id === audience.value)) audience.value = list[0]?.id ?? 'home'; });

const groupServices = computed(() => props.services.filter((s) => (s.audience || 'home') === audience.value));
const activeId = ref(null);
const active = computed(() => groupServices.value.find((s) => s.id === activeId.value) ?? groupServices.value[0] ?? null);
function setAudience(id) {
    audience.value = id;
    activeId.value = null;
}
const cardPerks = ['Free installation', 'No hidden charges', '24/7 support'];
</script>

<template>
    <Head title="Plans & prices" />

    <section class="mx-auto flex max-w-7xl flex-col gap-6 px-5 py-12 md:gap-8 md:px-6 md:py-16">
        <div class="flex flex-col gap-2">
            <div v-if="branch" class="flex flex-wrap items-center gap-x-3 gap-y-1">
                <span class="text-sm font-semibold text-sky">
                    {{ branch.name }} branch<template v-if="ui.area"> · {{ ui.area }} · fiber available</template>
                </span>
                <Link v-if="branches.length > 1" href="/branches?return=plans" class="text-sm font-semibold text-gold underline">Change branch</Link>
                <button v-if="hasAreas" type="button" class="text-sm font-semibold text-gold underline" @click="openLocation()">
                    {{ ui.area ? 'Change barangay' : 'Check my barangay' }}
                </button>
            </div>
            <h1 class="text-4xl font-bold text-white md:text-6xl">Plans &amp; prices</h1>
            <p class="text-soft md:text-lg">All plans are unlimited and run on 100% fiber optic.</p>
        </div>

        <div v-if="audiences.length > 1" role="tablist" aria-label="Plan type" class="grid w-full max-w-md grid-cols-2 rounded-xl border border-navy-600 bg-navy-800 p-1">
            <button
                v-for="a in audiences"
                :key="a.id"
                type="button"
                role="tab"
                :aria-selected="audience === a.id"
                class="min-h-11 rounded-lg px-4 font-semibold transition"
                :class="audience === a.id ? 'bg-gold text-ink' : 'text-soft hover:text-white'"
                @click="setAudience(a.id)"
            >{{ a.label }}</button>
        </div>

        <div v-if="groupServices.length > 1" class="flex flex-wrap gap-2">
            <button
                v-for="s in groupServices"
                :key="s.id"
                type="button"
                class="min-h-10 rounded-full border px-4 py-2 text-sm font-semibold transition"
                :class="active && s.id === active.id ? 'border-royal bg-royal text-white' : 'border-navy-500 text-soft hover:border-soft'"
                @click="activeId = s.id"
            >{{ s.label }}</button>
        </div>

        <template v-if="active">
            <p v-if="active.tagline" class="-mt-2 text-soft">{{ active.tagline }}</p>

            <div v-if="active.plans.length" class="grid grid-cols-1 gap-5 pt-2 sm:grid-cols-2 lg:grid-cols-4">
                <div
                    v-for="p in active.plans"
                    :key="p.id"
                    class="relative flex flex-col gap-2 rounded-2xl bg-navy-800 p-6"
                    :class="p.is_popular ? 'border-2 border-gold' : 'border border-navy-600'"
                >
                    <span v-if="p.is_popular" class="absolute -top-3 left-5 rounded-full bg-gold px-3 py-0.5 text-xs font-bold text-ink">Most popular</span>
                    <div class="flex items-end justify-between gap-3 lg:flex-col lg:items-start">
                        <div>
                            <div class="text-xs font-semibold text-sky">UP TO</div>
                            <div class="font-display text-4xl leading-none font-bold text-white">{{ p.speed }}</div>
                        </div>
                        <div class="text-right lg:text-left">
                            <div class="text-2xl font-bold text-gold">{{ peso(p.price, false) }}</div>
                            <div class="text-xs text-mute">per month</div>
                        </div>
                    </div>
                    <p v-if="p.good_for" class="text-sm text-soft">{{ p.good_for }}</p>
                    <ul class="flex flex-wrap gap-x-3 gap-y-1 text-xs text-soft">
                        <li v-for="perk in cardPerks" :key="perk">✓ {{ perk }}</li>
                    </ul>
                    <button type="button" class="mt-auto" :class="p.is_popular ? 'btn-gold' : 'btn-ghost'" @click="openApply(p, active.label)">Apply for this plan</button>
                </div>
            </div>
            <p v-else class="text-mute">
                Call the {{ branch?.name || 'JVL Star' }} office at <a :href="tel" class="text-gold underline">{{ phone }}</a>
                <template v-if="messenger"> or <a :href="messenger" target="_blank" rel="noopener" class="text-gold underline">message us</a></template>
                for packages and rates.
            </p>
        </template>
        <p v-if="!services.length" class="text-mute">
            No services listed for this branch yet.
            <button type="button" class="font-semibold text-gold underline" @click="openCoverage()">Request coverage</button>
        </p>
    </section>

    <!-- Guide -->
    <section class="border-y border-navy-700 bg-navy-850">
        <div class="mx-auto flex max-w-7xl flex-col gap-8 px-5 py-14 md:px-6 md:py-16">
            <h2 class="text-3xl font-bold text-white md:text-4xl">Shared fiber or dedicated access? A quick guide.</h2>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <div class="flex flex-col gap-3 rounded-2xl border border-navy-600 bg-navy-950 p-7 md:p-8">
                    <h3 class="text-2xl font-bold text-white">Home, Commercial &amp; Business plans</h3>
                    <p class="text-soft">Unlimited fiber at an affordable monthly rate. Speeds are "up to" the plan's rating.</p>
                    <p class="text-sm text-mute">Best for: households, shops, cafés and small offices.</p>
                </div>
                <div class="flex flex-col gap-3 rounded-2xl border border-gold bg-navy-950 p-7 md:p-8">
                    <h3 class="text-2xl font-bold text-white">Dedicated Internet Access (DIA)</h3>
                    <p class="text-soft">Exclusive, stable, ultra-fast. Dedicated and symmetrical speed with 24/7 priority support.</p>
                    <p class="text-sm text-mute">Best for: companies that can't afford downtime.</p>
                </div>
            </div>
            <p class="text-soft">Not sure which plan fits? <button type="button" class="font-semibold text-gold underline" @click="openApply()">Send us your number</button> and we'll help you choose, or see <Link href="/support" class="font-semibold text-gold underline">Support</Link>.</p>
        </div>
    </section>
</template>
