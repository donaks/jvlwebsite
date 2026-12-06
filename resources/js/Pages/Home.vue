<script setup>
import { Head, router, usePage } from '@inertiajs/vue3';
import { computed, onMounted, ref, watch } from 'vue';
import ApplySheet from '../Components/ApplySheet.vue';
import LocationSheet from '../Components/LocationSheet.vue';
import ModemGuide from '../Components/ModemGuide.vue';
import { peso, telHref } from '../utils/format';
import { mapDirectionsUrl, mapEmbedUrl } from '../utils/maps';

const props = defineProps({
    services: { type: Array, default: () => [] },
    startingPlan: { type: Object, default: null },
    branches: { type: Array, default: () => [] },
    branch: { type: Object, default: null },
    promotions: { type: Array, default: () => [] },
    settings: { type: Object, default: () => ({}) },
    areas: { type: Array, default: () => [] },
});

const page = usePage();
const site = computed(() => page.props.site);
const phone = computed(() => props.branch?.phone || site.value.phone);
const address = computed(() => props.branch?.address || site.value.address);
const tel = computed(() => telHref(phone.value));
const messenger = computed(() => props.settings?.messenger_url || '');
const advisory = computed(() => (props.settings?.advisory_enabled && props.settings?.advisory_text) || '');
const mapLocation = computed(() => props.branch?.map_location || address.value);
const mapSrc = computed(() => (mapLocation.value ? mapEmbedUrl(mapLocation.value) : null));
const directionsHref = computed(() => (mapLocation.value ? mapDirectionsUrl(mapLocation.value) : null));

/* ---------- Location (branch + barangay) ---------- */
const STORAGE_KEY = 'jvlstar-location';
const area = ref(null);
const locationOpen = ref(false);
const canPickLocation = computed(() => props.branches.length > 1 || props.areas.some((b) => b.areas.length));

function readSaved() {
    try { return JSON.parse(localStorage.getItem(STORAGE_KEY) || 'null'); } catch (e) { return null; }
}
function save(value) {
    try { localStorage.setItem(STORAGE_KEY, JSON.stringify(value)); } catch (e) {}
}

function pickLocation({ branch, area: picked }) {
    save({ branch, area: picked, skipped: false });
    area.value = picked;
    locationOpen.value = false;
    if (branch && branch !== props.branch?.slug) {
        router.get('/', { branch }, { preserveScroll: true });
    }
}
function skipLocation() {
    if (!readSaved()) save({ branch: props.branch?.slug ?? null, area: null, skipped: true });
    locationOpen.value = false;
}

onMounted(() => {
    const saved = readSaved();
    const urlHasBranch = new URLSearchParams(window.location.search).has('branch');
    if (saved) {
        if (saved.branch === props.branch?.slug) area.value = saved.area;
        if (!urlHasBranch && saved.branch && saved.branch !== props.branch?.slug && props.branches.some((b) => b.slug === saved.branch)) {
            router.get('/', { branch: saved.branch }, { preserveScroll: true, replace: true });
        }
    } else if (canPickLocation.value && !urlHasBranch) {
        locationOpen.value = true;   // first visit: ask where the installation is
    }
});

const locationLabel = computed(() => area.value || props.branch?.name || 'Choose location');

// Branch tabs / cards
function goBranch(slug, scrollTo = null) {
    if (slug === props.branch?.slug) {
        if (scrollTo) document.getElementById(scrollTo)?.scrollIntoView({ behavior: 'smooth' });
        return;
    }
    save({ branch: slug, area: null, skipped: false });
    area.value = null;
    router.get('/', { branch: slug }, {
        preserveScroll: true,
        onSuccess: () => { if (scrollTo) document.getElementById(scrollTo)?.scrollIntoView({ behavior: 'smooth' }); },
    });
}
const branchCards = computed(() => props.branches.map((b) => ({
    ...b,
    current: b.slug === props.branch?.slug,
    tel: telHref(b.phone),
    directions: b.map_location ? mapDirectionsUrl(b.map_location) : null,
    coverageText: b.coverage.length
        ? b.coverage.slice(0, 4).join(', ') + (b.coverage.length > 4 ? ` +${b.coverage.length - 4} more` : '')
        : '',
})));

/* ---------- Plans: For Home / For Business ---------- */
const audiences = computed(() => {
    const present = new Set(props.services.map((s) => s.audience || 'home'));
    return [
        { id: 'home', label: 'For Home' },
        { id: 'business', label: 'For Business' },
    ].filter((a) => present.has(a.id));
});
const audience = ref(audiences.value[0]?.id ?? 'home');
const groupServices = computed(() => props.services.filter((s) => (s.audience || 'home') === audience.value));
const activeId = ref(null);
const active = computed(() => groupServices.value.find((s) => s.id === activeId.value) ?? groupServices.value[0] ?? null);
watch(() => props.services, () => {
    if (!audiences.value.some((a) => a.id === audience.value)) audience.value = audiences.value[0]?.id ?? 'home';
});
function setAudience(id) {
    audience.value = id;
    activeId.value = null;
}

const planOptions = computed(() =>
    props.services.flatMap((s) => s.plans.map((p) => ({ id: p.id, label: `${s.label} · ${p.speed} — ${peso(p.price, false)}/mo` }))),
);

/* ---------- Apply sheet ---------- */
const applyOpen = ref(false);
const applyMode = ref('apply');
const applyPlan = ref(null);
const areaHint = ref('');

function apply(plan = null, service = null) {
    applyMode.value = 'apply';
    applyPlan.value = plan ? { ...plan, service: service?.label ?? '' } : null;
    applyOpen.value = true;
}
function requestCoverage(query = '') {
    locationOpen.value = false;
    applyMode.value = 'coverage';
    applyPlan.value = null;
    areaHint.value = typeof query === 'string' ? query : '';
    applyOpen.value = true;
}

/* ---------- Facebook feed ---------- */
const fbFeedUrl = computed(() =>
    'https://www.facebook.com/plugins/page.php?' + new URLSearchParams({
        href: site.value.facebook,
        tabs: 'timeline',
        width: '500',
        height: '520',
        small_header: 'true',
        adapt_container_width: 'true',
        hide_cover: 'false',
        show_facepile: 'false',
    }).toString(),
);

// Support / troubleshooting
const supportNumber = computed(() => site.value.support_number || '+639176332494');
const supportDisplay = computed(() => {
    const d = supportNumber.value.replace(/[^0-9]/g, '');
    return d.startsWith('63') && d.length === 12 ? `+63 ${d.slice(2, 5)} ${d.slice(5, 8)} ${d.slice(8)}` : supportNumber.value;
});
const supportTel = computed(() => 'tel:' + supportNumber.value.replace(/[^0-9+]/g, ''));
const viberHref = computed(() => 'viber://chat?number=' + encodeURIComponent(supportNumber.value.replace(/[^0-9+]/g, '')));
const troubleshooting = [
    { title: 'Check your connections', text: 'Make sure the fiber and power cables are firmly plugged in and the router’s lights are on.', icon: 'plug' },
    { title: 'Restart your router', text: 'Unplug it for 30 seconds, plug it back in, and wait 2–3 minutes for it to fully restart.', icon: 'restart' },
    { title: 'Run a speed test', text: 'Test on a device close to the router, and note the download and upload results.', icon: 'gauge' },
    { title: 'Still a problem? Contact us', text: 'Call or Viber us with your speed test results. We’re here 24/7.', icon: 'phone' },
];

const perks = ['Free installation', '24/7 customer support', 'No hidden charges', 'Fast and reliable fiber'];
const cardPerks = ['Free installation', 'No hidden charges', '24/7 support'];
const steps = [
    ['Choose your area & plan', 'Pick your barangay to see the plans available there.'],
    ['Send your name & number', 'Apply here, call us, or message us on Messenger.'],
    ['Free installation', 'Our team confirms coverage and installs your connection.'],
    ['Enjoy, with 24/7 support', 'Upgrade anytime as your needs grow.'],
];
</script>

<template>
    <Head title="Fiber Internet Plans" />

    <div class="pb-24 md:pb-0">
        <!-- Service advisory -->
        <div v-if="advisory" role="status" class="bg-gold text-ink">
            <div class="mx-auto flex max-w-7xl items-center gap-2 px-6 py-2 text-sm font-semibold">
                <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#0A1633" stroke-width="2.2" class="shrink-0"><path d="M12 3l9 16H3z" /><path d="M12 10v4M12 17h.01" /></svg>
                <span>{{ advisory }}</span>
            </div>
        </div>

        <!-- Header -->
        <header class="border-b border-navy-700">
            <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-3 px-5 py-3.5 md:px-6 md:py-4">
                <a href="/" class="flex items-center gap-3" aria-label="JVL Star Internet and Cable TV, home">
                    <img src="/images/logo-mark.png" alt="JVL Star" width="72" height="47" class="h-11 w-auto rounded-lg md:h-12" />
                    <span class="hidden leading-tight sm:block">
                        <span class="block font-display text-lg font-bold text-white">JVL Star</span>
                        <span class="block text-xs font-medium text-soft">Internet and Cable TV</span>
                    </span>
                </a>
                <nav class="hidden flex-wrap gap-7 text-[15px] font-medium text-slate-200 lg:flex">
                    <a href="#plans" class="hover:text-white">Plans</a>
                    <a v-if="promotions.length" href="#promos" class="hover:text-white">Promos</a>
                    <a v-if="branches.length > 1" href="#branches" class="hover:text-white">Branches</a>
                    <a href="#how" class="hover:text-white">How it works</a>
                    <a href="#support" class="hover:text-white">Support</a>
                    <a href="#location" class="hover:text-white">Location</a>
                </nav>
                <div class="flex items-center gap-2.5">
                    <button
                        v-if="canPickLocation"
                        type="button"
                        class="flex min-h-10 items-center gap-1.5 rounded-full border border-navy-500 bg-navy-800 px-3.5 py-2 text-sm font-semibold text-white hover:border-gold"
                        aria-label="Change installation location"
                        @click="locationOpen = true"
                    >
                        <svg aria-hidden="true" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#FFC23D" stroke-width="2.2"><path d="M12 21s-7-6.1-7-11.5A7 7 0 0 1 19 9.5C19 14.9 12 21 12 21z" /><circle cx="12" cy="9.5" r="2.5" /></svg>
                        <span class="max-w-36 truncate">{{ locationLabel }}</span>
                        <span aria-hidden="true">▾</span>
                    </button>
                    <a :href="tel" class="btn-gold hidden md:inline-flex">Call {{ phone }}</a>
                </div>
            </div>
        </header>

        <!-- Hero -->
        <section class="mx-auto flex max-w-7xl flex-wrap items-center gap-10 px-5 py-14 md:gap-14 md:px-6 md:py-24">
            <div class="flex min-w-0 flex-[999_1_520px] flex-col gap-5 md:gap-6">
                <span class="text-sm font-semibold tracking-widest text-gold uppercase">
                    100% fiber optic<template v-if="branch"> · {{ branch.name }}</template>
                </span>
                <h1 class="text-4xl leading-[1.05] font-bold text-white md:text-7xl">Internet Sulit Deals for homes and businesses.</h1>
                <p class="max-w-2xl text-lg text-soft">Home fiber, commercial and business plans, and dedicated internet access — installed and supported by a local team.</p>
                <div class="flex flex-wrap gap-3">
                    <a href="#plans" class="btn-gold">See plans for my area</a>
                    <button v-if="canPickLocation" type="button" class="btn-ghost" @click="locationOpen = true">Check coverage</button>
                </div>
            </div>
            <div v-if="startingPlan" class="flex flex-[1_1_300px] flex-col gap-1 rounded-3xl bg-royal p-7 md:p-8">
                <span class="text-sm font-semibold tracking-wide text-[#A9C6FF] uppercase">Plans start at</span>
                <span class="font-display text-6xl leading-none font-bold text-white md:text-7xl">{{ peso(startingPlan.price, false) }}</span>
                <span class="text-lg font-semibold text-gold">up to {{ startingPlan.speed }} · per month</span>
            </div>
        </section>

        <!-- Perks -->
        <section class="border-y border-navy-700">
            <ul class="mx-auto grid max-w-7xl grid-cols-2 gap-4 px-5 py-6 md:px-6 lg:grid-cols-4">
                <li v-for="perk in perks" :key="perk" class="flex items-center gap-2.5 text-sm font-semibold text-white md:text-base">
                    <svg aria-hidden="true" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#2F80FF" stroke-width="2.2" class="shrink-0"><circle cx="12" cy="12" r="9" /><path d="M8 12.5l2.5 2.5L16 9.5" /></svg>
                    {{ perk }}
                </li>
            </ul>
        </section>

        <!-- Promos -->
        <section v-if="promotions.length" id="promos" class="mx-auto flex max-w-7xl flex-col gap-6 px-5 pt-16 md:px-6 md:pt-20">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <h2 class="text-3xl font-bold text-white md:text-5xl">Latest promos</h2>
                <a :href="site.facebook" target="_blank" rel="noopener" class="font-semibold text-gold hover:underline">More on Facebook →</a>
            </div>
            <div class="-mx-5 flex snap-x snap-mandatory gap-4 overflow-x-auto px-5 pb-4 md:-mx-6 md:px-6">
                <component
                    :is="p.link_url ? 'a' : 'div'"
                    v-for="p in promotions"
                    :key="p.id"
                    :href="p.link_url || undefined"
                    :target="p.link_url ? '_blank' : undefined"
                    :rel="p.link_url ? 'noopener' : undefined"
                    class="card flex w-72 shrink-0 snap-start flex-col overflow-hidden transition hover:border-gold sm:w-80"
                >
                    <div class="flex aspect-[4/5] items-center justify-center bg-navy-950">
                        <img :src="p.image_url" :alt="p.title" class="h-full w-full object-contain" loading="lazy" />
                    </div>
                    <div class="flex flex-col gap-1 p-4">
                        <h3 class="text-lg font-bold text-white">{{ p.title }}</h3>
                        <p v-if="p.caption" class="text-sm text-soft">{{ p.caption }}</p>
                    </div>
                </component>
            </div>
        </section>

        <!-- Plans -->
        <section id="plans" class="mx-auto flex max-w-7xl scroll-mt-4 flex-col gap-6 px-5 py-16 md:gap-8 md:px-6 md:py-20">
            <!-- Branch tabs -->
            <div v-if="branches.length > 1" class="-mx-5 overflow-x-auto px-5 md:mx-0 md:px-0">
                <div role="tablist" aria-label="Branches" class="flex w-max gap-2 border-b border-navy-700">
                    <button
                        v-for="b in branchCards"
                        :key="b.slug"
                        type="button"
                        role="tab"
                        :aria-selected="b.current"
                        class="-mb-px flex min-h-12 items-center gap-2 border-b-2 px-4 font-semibold whitespace-nowrap transition"
                        :class="b.current ? 'border-gold text-white' : 'border-transparent text-mute hover:text-white'"
                        @click="goBranch(b.slug)"
                    >
                        <svg aria-hidden="true" width="15" height="15" viewBox="0 0 24 24" fill="none" :stroke="b.current ? '#FFC23D' : 'currentColor'" stroke-width="2.2"><path d="M12 21s-7-6.1-7-11.5A7 7 0 0 1 19 9.5C19 14.9 12 21 12 21z" /><circle cx="12" cy="9.5" r="2.5" /></svg>
                        {{ b.name }}
                    </button>
                </div>
            </div>
            <div class="flex flex-col gap-2">
                <div v-if="branch" class="flex flex-wrap items-center gap-x-3 gap-y-1">
                    <span class="text-sm font-semibold text-[#A9C6FF]">
                        {{ branch.name }} branch<template v-if="area"> · {{ area }} · fiber available</template>
                    </span>
                    <button v-if="canPickLocation" type="button" class="text-sm font-semibold text-gold underline" @click="locationOpen = true">
                        Change branch or area
                    </button>
                </div>
                <h2 class="text-3xl font-bold text-white md:text-5xl">{{ area || branch ? 'Plans for your area' : 'Choose your plan' }}</h2>
                <p class="text-soft md:text-lg">All plans are unlimited and run on 100% fiber optic.</p>
            </div>

            <!-- For Home / For Business -->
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
                                <div class="text-xs font-semibold text-[#A9C6FF]">UP TO</div>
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
                        <button
                            type="button"
                            class="mt-auto"
                            :class="p.is_popular ? 'btn-gold' : 'btn-ghost'"
                            @click="apply(p, active)"
                        >Apply for this plan</button>
                    </div>
                </div>
                <p v-else class="text-mute">
                    Call the {{ branch?.name || 'JVL Star' }} office at <a :href="tel" class="text-gold underline">{{ phone }}</a>
                    <template v-if="messenger"> or <a :href="messenger" target="_blank" rel="noopener" class="text-gold underline">message us</a></template>
                    for packages and rates.
                </p>
            </template>
            <p v-if="!services.length" class="text-mute">
                No services listed for this area yet.
                <button type="button" class="font-semibold text-gold underline" @click="requestCoverage()">Request coverage</button>
            </p>
        </section>

        <!-- Guide -->
        <section class="border-y border-navy-700 bg-navy-850">
            <div class="mx-auto flex max-w-7xl flex-col gap-8 px-5 py-16 md:px-6 md:py-20">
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
            </div>
        </section>

        <!-- How it works -->
        <section id="how" class="mx-auto flex max-w-7xl flex-col gap-10 px-5 py-16 md:px-6 md:py-20">
            <h2 class="text-3xl font-bold text-white md:text-5xl">How to get connected</h2>
            <ol class="grid grid-cols-1 gap-8 sm:grid-cols-2 lg:grid-cols-4">
                <li v-for="([title, text], i) in steps" :key="title" class="flex flex-col gap-2 border-t-2 border-gold pt-5">
                    <span class="text-sm text-mute">Step {{ i + 1 }}</span>
                    <h3 class="text-xl font-bold text-white">{{ title }}</h3>
                    <p class="text-[15px] text-soft">{{ text }}</p>
                </li>
            </ol>
            <div class="flex flex-wrap gap-3">
                <button type="button" class="btn-gold" @click="apply()">Apply now</button>
                <a v-if="messenger" :href="messenger" target="_blank" rel="noopener" class="btn-ghost">Message us</a>
            </div>
        </section>

        <!-- Support: basic troubleshooting -->
        <section id="support" class="scroll-mt-4 border-y border-navy-700 bg-navy-850">
            <div class="mx-auto flex max-w-7xl flex-col gap-8 px-5 py-16 md:px-6 md:py-20">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div class="flex max-w-2xl flex-col gap-2">
                        <span class="text-sm font-semibold tracking-widest text-gold uppercase">Already a customer?</span>
                        <h2 class="text-3xl font-bold text-white md:text-5xl">Internet slow or down? Try these first.</h2>
                        <p class="text-soft md:text-lg">Most connection problems are fixed in a few minutes with these basic steps.</p>
                    </div>
                    <div v-if="advisory" class="flex max-w-sm items-start gap-2 rounded-xl bg-gold/10 px-4 py-3 text-sm text-gold">
                        <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" class="mt-0.5 shrink-0"><path d="M12 3l9 16H3z" /><path d="M12 10v4M12 17h.01" /></svg>
                        <span><b>Current advisory:</b> {{ advisory }}</span>
                    </div>
                </div>

                <ModemGuide />

                <ol class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <li
                        v-for="(step, i) in troubleshooting"
                        :key="step.title"
                        class="flex flex-col gap-3 rounded-2xl p-6"
                        :class="i === troubleshooting.length - 1 ? 'border-2 border-gold bg-navy-800' : 'border border-navy-600 bg-navy-950'"
                    >
                        <div class="flex items-center gap-3">
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl" :class="i === troubleshooting.length - 1 ? 'bg-gold text-ink' : 'bg-royal text-white'">
                                <svg v-if="step.icon === 'plug'" aria-hidden="true" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 2v6M15 2v6M6 8h12v4a6 6 0 0 1-12 0zM12 18v4" /></svg>
                                <svg v-else-if="step.icon === 'restart'" aria-hidden="true" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 12a9 9 0 1 0 3-6.7L3 8" /><path d="M3 3v5h5" /></svg>
                                <svg v-else-if="step.icon === 'gauge'" aria-hidden="true" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 18a9 9 0 1 1 16 0" /><path d="M12 14l4-5" /><circle cx="12" cy="14" r="1.5" /></svg>
                                <svg v-else aria-hidden="true" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2" /></svg>
                            </span>
                            <span class="text-sm font-semibold text-mute">Step {{ i + 1 }}</span>
                        </div>
                        <h3 class="text-xl font-bold text-white">{{ step.title }}</h3>
                        <p class="text-[15px] text-soft">{{ step.text }}</p>

                        <a v-if="step.icon === 'gauge'" href="https://www.speedtest.net" target="_blank" rel="noopener" class="btn-sm mt-auto self-start">Open speed test ↗</a>
                        <div v-if="step.icon === 'phone'" class="mt-auto flex flex-col gap-2">
                            <span class="font-display text-xl font-bold text-gold">{{ supportDisplay }}</span>
                            <div class="flex flex-wrap gap-2">
                                <a :href="supportTel" class="btn-gold">Call</a>
                                <a :href="viberHref" class="btn-ghost">Viber</a>
                            </div>
                        </div>
                    </li>
                </ol>
            </div>
        </section>

        <!-- Our branches -->
        <section v-if="branches.length > 1" id="branches" class="mx-auto flex max-w-7xl scroll-mt-4 flex-col gap-6 px-5 pb-16 md:px-6 md:pb-20">
            <div class="flex flex-col gap-2">
                <h2 class="text-3xl font-bold text-white md:text-5xl">Our branches</h2>
                <p class="text-soft md:text-lg">Choose the branch nearest you to see its plans and contact details.</p>
            </div>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <article
                    v-for="b in branchCards"
                    :key="b.slug"
                    class="flex flex-col gap-3 rounded-2xl bg-navy-800 p-6 transition"
                    :class="b.current ? 'border-2 border-gold' : 'border border-navy-600 hover:border-navy-500'"
                >
                    <div class="flex items-start justify-between gap-3">
                        <h3 class="text-xl font-bold text-white">{{ b.name }}</h3>
                        <span v-if="b.current" class="rounded-full bg-gold px-2.5 py-0.5 text-xs font-bold whitespace-nowrap text-ink">Selected</span>
                    </div>
                    <p v-if="b.address" class="flex gap-2 text-sm text-soft">
                        <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#9FB0D4" stroke-width="2" class="mt-0.5 shrink-0"><path d="M12 21s-7-6.1-7-11.5A7 7 0 0 1 19 9.5C19 14.9 12 21 12 21z" /><circle cx="12" cy="9.5" r="2.5" /></svg>
                        {{ b.address }}
                    </p>
                    <a v-if="b.phone" :href="b.tel" class="flex items-center gap-2 text-sm font-semibold text-white hover:text-gold">
                        <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#9FB0D4" stroke-width="2"><path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2" /></svg>
                        {{ b.phone }}
                    </a>
                    <p v-if="b.coverageText" class="text-xs text-mute">Serving: {{ b.coverageText }}</p>
                    <div class="mt-auto flex flex-wrap gap-2 pt-2">
                        <button type="button" :class="b.current ? 'btn-gold' : 'btn-ghost'" @click="goBranch(b.slug, 'plans')">See plans</button>
                        <a v-if="b.directions" :href="b.directions" target="_blank" rel="noopener" class="btn-ghost">Directions</a>
                    </div>
                </article>
            </div>
        </section>

        <!-- Visit us + Facebook -->
        <section id="location" class="mx-auto mb-16 grid max-w-7xl scroll-mt-4 grid-cols-1 gap-6 px-5 md:mb-20 md:px-6 lg:grid-cols-2">
            <div class="card flex flex-col overflow-hidden">
                <iframe
                    v-if="mapSrc"
                    :key="mapSrc"
                    :src="mapSrc"
                    :title="'Map of ' + (branch ? branch.name : 'our') + ' office'"
                    class="h-72 w-full border-0 md:h-80"
                    loading="lazy"
                    referrerpolicy="no-referrer-when-downgrade"
                    allowfullscreen
                ></iframe>
                <div class="flex flex-1 flex-col gap-3 p-7 md:p-8">
                    <span class="text-sm font-semibold tracking-widest text-gold uppercase">Visit us</span>
                    <h2 class="text-3xl font-bold text-white">{{ branch ? branch.name + ' office' : 'Our office' }}</h2>
                    <p class="text-soft">{{ address }}</p>
                    <a :href="tel" class="font-semibold text-white hover:text-gold">{{ phone }}</a>
                    <p v-if="branch && branch.coverage.length" class="text-sm text-mute">Serving: {{ branch.coverage.join(' · ') }}</p>
                    <div class="mt-auto flex flex-wrap gap-3 pt-3">
                        <a v-if="directionsHref" :href="directionsHref" target="_blank" rel="noopener" class="btn-gold">Get directions</a>
                        <a :href="tel" class="btn-ghost">Call the office</a>
                    </div>
                </div>
            </div>

            <div id="facebook" class="card flex flex-col gap-5 p-7 md:p-8">
                <div class="flex flex-col gap-3">
                    <span class="text-sm font-semibold tracking-widest text-gold uppercase">Stay updated</span>
                    <h2 class="text-3xl font-bold text-white">Follow us on Facebook</h2>
                    <p class="text-soft">Promos, service advisories and announcements are posted first on our Facebook page.</p>
                </div>
                <div class="mx-auto w-full max-w-[500px] flex-1 overflow-hidden rounded-xl bg-white">
                    <iframe
                        :src="fbFeedUrl"
                        title="JVL Star Cable TV Facebook posts"
                        width="500"
                        height="520"
                        style="border: none; overflow: hidden; width: 100%"
                        scrolling="no"
                        frameborder="0"
                        allowfullscreen="true"
                        loading="lazy"
                        allow="autoplay; clipboard-write; encrypted-media; picture-in-picture; web-share"
                    ></iframe>
                </div>
                <a :href="site.facebook" target="_blank" rel="noopener" class="btn-gold self-start">Like &amp; follow our page</a>
            </div>
        </section>

        <footer class="border-t border-navy-700">
            <div class="mx-auto flex max-w-7xl flex-wrap justify-between gap-4 px-5 py-8 text-sm text-mute md:px-6">
                <span class="flex items-center gap-3">
                    <img src="/images/logo-mark.png" alt="" width="54" height="35" class="h-9 w-auto rounded-md" />
                    © {{ new Date().getFullYear() }} JVL Star Cable TV, Inc. All rights reserved.
                </span>
                <div class="flex gap-5">
                    <a href="#plans" class="hover:text-white">Plans</a>
                    <a href="#support" class="hover:text-white">Support</a>
                    <a href="/login" class="hover:text-white">Staff login</a>
                </div>
            </div>
        </footer>
    </div>

    <!-- Sticky action bar (phones) -->
    <nav aria-label="Quick actions" class="fixed inset-x-0 bottom-0 z-40 border-t border-navy-600 bg-navy-900/95 px-3.5 pt-2.5 pb-4 backdrop-blur md:hidden">
        <div class="grid gap-2" :class="messenger ? 'grid-cols-3' : 'grid-cols-2'">
            <a :href="tel" class="flex flex-col items-center gap-0.5 rounded-xl border border-navy-500 py-2 text-[13px] font-semibold text-white">
                <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2" /></svg>
                Call
            </a>
            <a v-if="messenger" :href="messenger" target="_blank" rel="noopener" class="flex flex-col items-center gap-0.5 rounded-xl bg-brand py-2 text-[13px] font-semibold text-white">
                <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 3C7 3 3 6.7 3 11.3c0 2.6 1.3 4.9 3.4 6.4V21l3.1-1.7c.8.2 1.6.3 2.5.3 5 0 9-3.7 9-8.3S17 3 12 3z" /><path d="M7.5 13l3-3 2.5 2 3.5-3" /></svg>
                Message
            </a>
            <button type="button" class="flex flex-col items-center gap-0.5 rounded-xl bg-gold py-2 text-[13px] font-bold text-ink" @click="apply()">
                <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 11l3 3 8-8" /><path d="M20 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11" /></svg>
                Apply
            </button>
        </div>
    </nav>

    <!-- Floating Messenger button (desktop) -->
    <a
        v-if="messenger"
        :href="messenger"
        target="_blank"
        rel="noopener"
        class="fixed right-6 bottom-6 z-40 hidden items-center gap-2 rounded-full bg-brand px-5 py-3.5 font-semibold text-white shadow-xl transition hover:-translate-y-0.5 md:flex"
    >
        <svg aria-hidden="true" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 3C7 3 3 6.7 3 11.3c0 2.6 1.3 4.9 3.4 6.4V21l3.1-1.7c.8.2 1.6.3 2.5.3 5 0 9-3.7 9-8.3S17 3 12 3z" /><path d="M7.5 13l3-3 2.5 2 3.5-3" /></svg>
        Chat on Messenger
    </a>

    <LocationSheet
        :open="locationOpen"
        :areas="areas"
        :current-slug="branch?.slug ?? null"
        @pick="pickLocation"
        @skip="skipLocation"
        @not-listed="requestCoverage"
        @close="skipLocation"
    />
    <ApplySheet
        :open="applyOpen"
        :mode="applyMode"
        :plan="applyPlan"
        :plan-options="planOptions"
        :branch="branch"
        :area="area"
        :area-hint="areaHint"
        :messenger-url="messenger"
        @close="applyOpen = false"
    />
</template>
