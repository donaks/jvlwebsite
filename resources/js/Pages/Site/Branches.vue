<script setup>
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import SiteLayout from '../../Layouts/SiteLayout.vue';
import { switchBranch } from '../../stores/site';
import { telHref } from '../../utils/format';
import { mapDirectionsUrl, mapEmbedUrl } from '../../utils/maps';

defineOptions({ layout: SiteLayout });

const page = usePage();
const branch = computed(() => page.props.branch);
const cards = computed(() => (page.props.branches || []).map((b) => ({
    ...b,
    current: b.slug === branch.value?.slug,
    tel: telHref(b.phone),
    directions: b.map_location ? mapDirectionsUrl(b.map_location) : null,
    coverageText: b.coverage?.length
        ? b.coverage.slice(0, 5).join(', ') + (b.coverage.length > 5 ? ` +${b.coverage.length - 5} more` : '')
        : '',
})));
// Opened from "Change branch" on Contact or Plans: pick a branch, then go straight back.
const RETURN_PAGES = { contact: 'Contact', plans: 'Plans' };
const returnTo = computed(() => {
    const r = new URLSearchParams(page.url.split('?')[1] || '').get('return');
    return RETURN_PAGES[r] ? r : null;
});
function selectAndReturn(slug) {
    switchBranch(slug, null, { path: '/' + returnTo.value, preserveScroll: false });
}

const mapSrc = computed(() => (branch.value?.map_location ? mapEmbedUrl(branch.value.map_location) : null));
</script>

<template>
    <Head title="Branches" />

    <section class="mx-auto flex max-w-7xl flex-col gap-8 px-5 py-12 md:px-6 md:py-16">
        <div v-if="returnTo" class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-gold bg-gold/10 px-4 py-3">
            <p class="font-semibold text-gold">Choose a branch to continue to {{ RETURN_PAGES[returnTo] }}.</p>
            <Link :href="'/' + returnTo" class="text-sm font-semibold text-soft underline">Cancel</Link>
        </div>

        <div class="flex max-w-2xl flex-col gap-2">
            <h1 class="text-4xl font-bold text-white md:text-6xl">{{ returnTo ? 'Choose your branch' : 'Our branches' }}</h1>
            <p class="text-soft md:text-lg">Choose the branch nearest you. Its plans, phone number and map are used across the website.</p>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <article
                v-for="b in cards"
                :key="b.slug"
                class="flex flex-col gap-3 rounded-2xl bg-navy-800 p-6 transition"
                :class="b.current ? 'border-2 border-gold' : 'border border-navy-600 hover:border-navy-500'"
            >
                <div class="flex items-start justify-between gap-3">
                    <h2 class="text-xl font-bold text-white">{{ b.name }}</h2>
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
                <div v-if="returnTo" class="mt-auto pt-2">
                    <button type="button" class="btn-gold w-full" @click="selectAndReturn(b.slug)">
                        {{ b.current ? 'Keep this branch' : 'Select this branch' }}
                    </button>
                </div>
                <div v-else class="mt-auto flex flex-wrap gap-2 pt-2">
                    <button type="button" :class="b.current ? 'btn-gold' : 'btn-ghost'" @click="switchBranch(b.slug, null, { path: '/plans', preserveScroll: false })">See plans</button>
                    <button v-if="!b.current" type="button" class="btn-ghost" @click="switchBranch(b.slug)">Show on map</button>
                    <a v-if="b.directions" :href="b.directions" target="_blank" rel="noopener" class="btn-ghost">Directions</a>
                </div>
            </article>
        </div>

        <div v-if="branch && mapSrc && !returnTo" class="card flex flex-wrap overflow-hidden">
            <div class="flex flex-[1_1_280px] flex-col gap-3 p-7">
                <span class="text-sm font-semibold tracking-widest text-gold uppercase">On the map</span>
                <h2 class="text-2xl font-bold text-white">{{ branch.name }} office</h2>
                <p class="text-soft">{{ branch.address }}</p>
                <a :href="telHref(branch.phone)" class="font-semibold text-white hover:text-gold">{{ branch.phone }}</a>
            </div>
            <iframe
                :key="mapSrc"
                :src="mapSrc"
                :title="'Map of ' + branch.name + ' office'"
                class="min-h-80 w-full flex-[999_1_420px] border-0"
                loading="lazy"
                referrerpolicy="no-referrer-when-downgrade"
                allowfullscreen
            ></iframe>
        </div>
    </section>
</template>
