<script setup>
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import SiteLayout from '../../Layouts/SiteLayout.vue';
import { openApply, openLocation } from '../../stores/site';
import { peso } from '../../utils/format';

defineOptions({ layout: SiteLayout });

defineProps({
    featured: { type: Array, default: () => [] },
    startingPlan: { type: Object, default: null },
    promotions: { type: Array, default: () => [] },
});

const page = usePage();
const site = computed(() => page.props.site || {});
const branch = computed(() => page.props.branch);
const branches = computed(() => page.props.branches || []);
const messenger = computed(() => page.props.settings?.messenger_url || '');
const canPickLocation = computed(() => branches.value.length > 1 || branches.value.some((b) => b.coverage?.length));

const perks = ['Free installation', '24/7 customer support', 'No hidden charges', 'Fast and reliable fiber'];
const steps = [
    ['Choose your area & plan', 'Pick your branch or barangay to see the plans available there.'],
    ['Send your name & number', 'Apply here, call us, or message us on Messenger.'],
    ['Free installation', 'Our team confirms coverage and installs your connection.'],
    ['Enjoy, with 24/7 support', 'Upgrade anytime as your needs grow.'],
];
const quickLinks = computed(() => [
    { href: '/plans', title: 'Plans & prices', text: 'Home, Commercial, Business and DIA plans for your branch.' },
    ...(branches.value.length > 1 ? [{ href: '/branches', title: 'Branches', text: 'Find the branch nearest you, with maps and phone numbers.' }] : []),
    { href: '/support', title: 'Support', text: 'Internet slow or down? Basic troubleshooting and our 24/7 hotline.' },
    { href: '/contact', title: 'Contact & location', text: 'Visit our office, get directions, or follow us on Facebook.' },
]);
</script>

<template>
    <Head title="Fiber Internet Plans" />

    <!-- Hero -->
    <section class="mx-auto flex max-w-7xl flex-wrap items-center gap-10 px-5 py-14 md:gap-14 md:px-6 md:py-24">
        <div class="flex min-w-0 flex-[999_1_520px] flex-col gap-5 md:gap-6">
            <span class="text-sm font-semibold tracking-widest text-gold uppercase">
                100% fiber optic<template v-if="branch"> · {{ branch.name }}</template>
            </span>
            <h1 class="text-4xl leading-[1.05] font-bold text-white md:text-7xl">Internet Sulit Deals for homes and businesses.</h1>
            <p class="max-w-2xl text-lg text-soft">Home fiber, commercial and business plans, and dedicated internet access — installed and supported by a local team.</p>
            <div class="flex flex-wrap gap-3">
                <Link href="/plans" class="btn-gold">See plans for my area</Link>
                <button v-if="canPickLocation" type="button" class="btn-ghost" @click="openLocation()">Check coverage</button>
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
    <section v-if="promotions.length" class="mx-auto flex max-w-7xl flex-col gap-6 px-5 pt-16 md:px-6 md:pt-20">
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

    <!-- Featured plans -->
    <section v-if="featured.length" class="mx-auto flex max-w-7xl flex-col gap-6 px-5 py-16 md:px-6 md:py-20">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <span v-if="branch" class="text-sm font-semibold text-[#A9C6FF]">{{ branch.name }} branch</span>
                <h2 class="text-3xl font-bold text-white md:text-5xl">Popular plans</h2>
            </div>
            <Link href="/plans" class="font-semibold text-gold hover:underline">See all plans →</Link>
        </div>
        <div class="grid grid-cols-1 gap-5 pt-2 sm:grid-cols-2 lg:grid-cols-4">
            <div
                v-for="p in featured"
                :key="p.id"
                class="relative flex flex-col gap-2 rounded-2xl bg-navy-800 p-6"
                :class="p.is_popular ? 'border-2 border-gold' : 'border border-navy-600'"
            >
                <span v-if="p.is_popular" class="absolute -top-3 left-5 rounded-full bg-gold px-3 py-0.5 text-xs font-bold text-ink">Most popular</span>
                <span class="text-xs font-semibold tracking-wider text-mute uppercase">{{ p.service }}</span>
                <div class="font-display text-4xl leading-none font-bold text-white">{{ p.speed }}</div>
                <div class="text-2xl font-bold text-gold">{{ peso(p.price, false) }}<span class="text-sm font-medium text-mute"> /month</span></div>
                <p v-if="p.good_for" class="text-sm text-soft">{{ p.good_for }}</p>
                <button type="button" class="mt-auto" :class="p.is_popular ? 'btn-gold' : 'btn-ghost'" @click="openApply(p, p.service)">Apply for this plan</button>
            </div>
        </div>
    </section>

    <!-- How it works -->
    <section class="border-y border-navy-700 bg-navy-850">
        <div class="mx-auto flex max-w-7xl flex-col gap-10 px-5 py-16 md:px-6 md:py-20">
            <h2 class="text-3xl font-bold text-white md:text-5xl">How to get connected</h2>
            <ol class="grid grid-cols-1 gap-8 sm:grid-cols-2 lg:grid-cols-4">
                <li v-for="([title, text], i) in steps" :key="title" class="flex flex-col gap-2 border-t-2 border-gold pt-5">
                    <span class="text-sm text-mute">Step {{ i + 1 }}</span>
                    <h3 class="text-xl font-bold text-white">{{ title }}</h3>
                    <p class="text-[15px] text-soft">{{ text }}</p>
                </li>
            </ol>
            <div class="flex flex-wrap gap-3">
                <button type="button" class="btn-gold" @click="openApply()">Apply now</button>
                <a v-if="messenger" :href="messenger" target="_blank" rel="noopener" class="btn-ghost">Message us</a>
            </div>
        </div>
    </section>

    <!-- Quick links to the other pages -->
    <section class="mx-auto grid max-w-7xl grid-cols-1 gap-4 px-5 py-16 sm:grid-cols-2 md:px-6 md:py-20" :class="quickLinks.length > 3 ? 'lg:grid-cols-4' : 'lg:grid-cols-3'">
        <Link v-for="q in quickLinks" :key="q.href" :href="q.href" class="card group flex flex-col gap-2 p-6 transition hover:border-gold">
            <h2 class="text-xl font-bold text-white">{{ q.title }} <span aria-hidden="true" class="text-gold transition group-hover:translate-x-0.5">→</span></h2>
            <p class="text-sm text-soft">{{ q.text }}</p>
        </Link>
    </section>
</template>
