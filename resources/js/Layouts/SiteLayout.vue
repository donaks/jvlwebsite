<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import { computed, onMounted, ref, watch } from 'vue';
import ApplySheet from '../Components/ApplySheet.vue';
import LocationSheet from '../Components/LocationSheet.vue';
import { loadArea, locationSeen, markLocationSeen, openApply, openCoverage, switchBranch, ui } from '../stores/site';
import { telHref } from '../utils/format';

const page = usePage();
const site = computed(() => page.props.site || {});
const branch = computed(() => page.props.branch);
const branches = computed(() => page.props.branches || []);
const settings = computed(() => page.props.settings || {});
const phone = computed(() => branch.value?.phone || site.value.phone);
const tel = computed(() => telHref(phone.value));
const messenger = computed(() => settings.value.messenger_url || '');
const advisory = computed(() => (settings.value.advisory_enabled && settings.value.advisory_text) || '');

const nav = computed(() => [
    { href: '/', label: 'Home', match: (u) => u === '/' || u.startsWith('/?') },
    { href: '/plans', label: 'Plans', match: (u) => u.startsWith('/plans') },
    ...(branches.value.length > 1 ? [{ href: '/branches', label: 'Branches', match: (u) => u.startsWith('/branches') }] : []),
    { href: '/support', label: 'Support', match: (u) => u.startsWith('/support') },
    { href: '/contact', label: 'Contact', match: (u) => u.startsWith('/contact') },
]);
const menuOpen = ref(false);
watch(() => page.url, () => { menuOpen.value = false; });

// Location sheet: barangays from each branch's coverage areas
const areas = computed(() => branches.value.map((b) => ({ slug: b.slug, name: b.name, areas: b.coverage || [] })));
const canPickLocation = computed(() => branches.value.length > 1 || areas.value.some((b) => b.areas.length));

function pickLocation({ branch: slug, area }) {
    ui.locationOpen = false;
    if (slug === branch.value?.slug) {
        // Same branch: just remember the barangay; no reload needed.
        try { localStorage.setItem('jvlstar-area', JSON.stringify({ branch: slug, area })); } catch (e) {}
        ui.area = area;
        markLocationSeen();
    } else {
        switchBranch(slug, area);
    }
}
function closeLocation() {
    markLocationSeen();
    ui.locationOpen = false;
}

onMounted(() => {
    loadArea(branch.value?.slug);
    const fromLink = new URLSearchParams(window.location.search).has('branch');
    if (canPickLocation.value && !page.props.branchChosen && !fromLink && !locationSeen()) {
        ui.locationOpen = true;   // first visit: "Where's the installation?"
    }
});
watch(() => branch.value?.slug, (slug) => loadArea(slug));
</script>

<template>
    <div class="pb-24 md:pb-0">
        <!-- Service advisory -->
        <div v-if="advisory" role="status" class="bg-gold text-ink">
            <div class="mx-auto flex max-w-7xl items-center gap-2 px-5 py-2 text-sm font-semibold md:px-6">
                <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#0A1633" stroke-width="2.2" class="shrink-0"><path d="M12 3l9 16H3z" /><path d="M12 10v4M12 17h.01" /></svg>
                <span class="flex-1">{{ advisory }}</span>
                <Link href="/support" class="shrink-0 underline">Help</Link>
            </div>
        </div>

        <!-- Header -->
        <header class="sticky top-0 z-30 border-b border-navy-700 bg-navy-950/95 backdrop-blur">
            <div class="mx-auto flex max-w-7xl items-center justify-between gap-3 px-5 py-3 md:px-6">
                <Link href="/" class="flex items-center gap-3" aria-label="JVL Star Internet and Cable TV, home">
                    <img src="/images/logo-mark.png" alt="JVL Star" width="110" height="72" class="h-14 w-auto rounded-xl md:h-[72px]" />
                    <span class="hidden leading-tight sm:block">
                        <span class="block font-display text-xl font-bold text-white md:text-2xl">JVL Star</span>
                        <span class="block text-sm font-medium text-soft">Internet and Cable TV</span>
                    </span>
                </Link>

                <nav aria-label="Main" class="hidden items-center gap-1 lg:flex">
                    <Link
                        v-for="item in nav"
                        :key="item.href"
                        :href="item.href"
                        class="rounded-lg px-3.5 py-2 text-[15px] font-semibold transition"
                        :class="item.match(page.url) ? 'bg-navy-700 text-white' : 'text-soft hover:text-white'"
                        :aria-current="item.match(page.url) ? 'page' : undefined"
                    >{{ item.label }}</Link>
                </nav>

                <div class="flex items-center gap-2">
                    <a :href="tel" class="btn-gold hidden md:inline-flex">Call {{ phone }}</a>
                    <button
                        type="button"
                        class="flex h-11 w-11 items-center justify-center rounded-lg border border-navy-500 text-white lg:hidden"
                        :aria-expanded="menuOpen"
                        aria-controls="mobile-menu"
                        aria-label="Menu"
                        @click="menuOpen = !menuOpen"
                    >
                        <svg v-if="!menuOpen" aria-hidden="true" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 7h16M4 12h16M4 17h16" /></svg>
                        <svg v-else aria-hidden="true" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 6l12 12M18 6L6 18" /></svg>
                    </button>
                </div>
            </div>

            <!-- Mobile menu -->
            <nav v-if="menuOpen" id="mobile-menu" aria-label="Main" class="border-t border-navy-700 px-5 pb-4 lg:hidden">
                <Link
                    v-for="item in nav"
                    :key="item.href"
                    :href="item.href"
                    class="flex min-h-12 items-center justify-between border-b border-navy-800 text-base font-semibold"
                    :class="item.match(page.url) ? 'text-gold' : 'text-white'"
                >
                    {{ item.label }}
                    <span aria-hidden="true" class="text-mute">›</span>
                </Link>
                <p v-if="branch" class="pt-3 text-sm text-mute">Branch: <span class="font-semibold text-white">{{ branch.name }}</span></p>
            </nav>
        </header>

        <main>
            <slot />
        </main>

        <footer class="mt-8 border-t border-navy-700">
            <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-6 px-5 py-8 text-sm text-mute md:px-6">
                <span class="flex items-center gap-3">
                    <img src="/images/logo-mark.png" alt="" width="86" height="56" class="h-14 w-auto rounded-lg" />
                    © {{ new Date().getFullYear() }} JVL Star Cable TV, Inc.
                </span>
                <nav aria-label="Footer" class="flex flex-wrap gap-x-5 gap-y-2">
                    <Link v-for="item in nav" :key="item.href" :href="item.href" class="hover:text-white">{{ item.label }}</Link>
                    <a :href="site.facebook" target="_blank" rel="noopener" class="hover:text-white">Facebook</a>
                    <a href="/login" class="hover:text-white">Staff login</a>
                </nav>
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
            <button type="button" class="flex flex-col items-center gap-0.5 rounded-xl bg-gold py-2 text-[13px] font-bold text-ink" @click="openApply()">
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
        :open="ui.locationOpen"
        :areas="areas"
        :current-slug="branch?.slug ?? null"
        @pick="pickLocation"
        @skip="closeLocation"
        @not-listed="openCoverage"
        @close="closeLocation"
    />
    <ApplySheet
        :open="ui.applyOpen"
        :mode="ui.applyMode"
        :plan="ui.applyPlan"
        :plan-options="page.props.planOptions || []"
        :branch="branch"
        :area="ui.area"
        :area-hint="ui.areaHint"
        :messenger-url="messenger"
        @close="ui.applyOpen = false"
    />
</template>
