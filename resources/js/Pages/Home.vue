<script setup>
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, onMounted, ref } from 'vue';
import { peso, telHref } from '../utils/format';
import { mapDirectionsUrl, mapEmbedUrl } from '../utils/maps';

const props = defineProps({
    services: { type: Array, default: () => [] },
    startingPlan: { type: Object, default: null },
    branches: { type: Array, default: () => [] },
    branch: { type: Object, default: null },
    promotions: { type: Array, default: () => [] },
});

const page = usePage();
const site = computed(() => page.props.site);
const flash = computed(() => page.props.flash || {});
const phone = computed(() => props.branch?.phone || site.value.phone);
const address = computed(() => props.branch?.address || site.value.address);
const tel = computed(() => telHref(phone.value));
const mapLocation = computed(() => props.branch?.map_location || address.value);
const mapSrc = computed(() => (mapLocation.value ? mapEmbedUrl(mapLocation.value) : null));
const directionsHref = computed(() => (mapLocation.value ? mapDirectionsUrl(mapLocation.value) : null));

// Branch picker: reloads the page with that branch's plans and remembers the choice.
const STORAGE_KEY = 'jvlstar-branch';
function pickBranch(slug) {
    try { localStorage.setItem(STORAGE_KEY, slug); } catch (e) {}
    router.get('/', { branch: slug }, { preserveScroll: true });
}
onMounted(() => {
    if (props.branches.length < 2 || new URLSearchParams(window.location.search).has('branch')) return;
    let saved = null;
    try { saved = localStorage.getItem(STORAGE_KEY); } catch (e) {}
    if (saved && saved !== props.branch?.slug && props.branches.some((b) => b.slug === saved)) {
        router.get('/', { branch: saved }, { preserveScroll: true, replace: true });
    }
});

const activeId = ref(props.services[0]?.id ?? null);
const active = computed(() => props.services.find((s) => s.id === activeId.value) ?? props.services[0] ?? null);

const planOptions = computed(() =>
    props.services.flatMap((s) =>
        s.plans.map((p) => ({ id: p.id, label: `${s.label} · ${p.name} ${p.speed} — ${peso(p.price)}/mo` })),
    ),
);

const form = useForm({ name: '', phone: '', email: '', address: '', plan_id: '', message: '' });

function choose(plan) {
    form.plan_id = plan.id;
    document.getElementById('inquire')?.scrollIntoView({ behavior: 'smooth' });
}

function submit() {
    form.transform((data) => ({ ...data, plan_id: data.plan_id || null, branch_id: props.branch?.id ?? null })).post('/inquiries', {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
}

// Facebook's official Page Plugin: shows the latest posts from the page, updated automatically.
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

const perks = ['Free installation', '24/7 customer support', 'No hidden charges', 'Fast and reliable fiber'];
const steps = [
    ['Call or message us', 'Tell us your address and the plan you want.'],
    ['We check your area', 'Our team confirms fiber coverage at your location.'],
    ['Free installation', 'A technician installs and tests your connection.'],
    ['Enjoy, with 24/7 support', 'Upgrade anytime as your needs grow.'],
];
</script>

<template>
    <Head title="Fiber Internet Plans" />

    <!-- Utility bar -->
    <div class="border-b border-navy-700 text-sm text-mute">
        <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-3 px-6 py-2">
            <div class="flex flex-wrap items-center gap-3">
                <label v-if="branches.length > 1" class="flex items-center gap-2">
                    <span class="text-mute">Branch:</span>
                    <select
                        :value="branch?.slug"
                        class="rounded-md border border-navy-500 bg-navy-900 px-2 py-1 font-semibold text-white"
                        @change="pickBranch($event.target.value)"
                    >
                        <option v-for="b in branches" :key="b.slug" :value="b.slug">{{ b.name }}</option>
                    </select>
                </label>
                <span>{{ address }}</span>
            </div>
            <div class="flex flex-wrap items-center gap-5">
                <a :href="site.facebook" class="hover:text-white" target="_blank" rel="noopener">Facebook</a>
                <a :href="tel" class="hover:text-white">24/7 support: {{ phone }}</a>
            </div>
        </div>
    </div>

    <!-- Header -->
    <header class="border-b border-navy-700">
        <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-4 px-6 py-4">
            <a href="/" class="flex items-center gap-2.5 font-display text-xl font-bold text-white">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-brand">
                    <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#FFC23D" stroke-width="2.2" stroke-linejoin="round"><path d="M12 2l3 7h7l-5.5 4.5L18.5 21 12 16.5 5.5 21l2-7.5L2 9h7z" /></svg>
                </span>
                JVL Star Cable TV
            </a>
            <nav class="flex flex-wrap gap-7 text-[15px] font-medium text-slate-200">
                <a href="#plans" class="hover:text-white">Plans</a>
                <a href="#guide" class="hover:text-white">Business &amp; DIA</a>
                <a href="#how" class="hover:text-white">How it works</a>
                <a href="#location" class="hover:text-white">Location</a>
                <a href="#inquire" class="hover:text-white">Apply</a>
            </nav>
            <a :href="tel" class="btn-gold">Call {{ phone }}</a>
        </div>
    </header>

    <!-- Hero -->
    <section class="mx-auto flex max-w-7xl flex-wrap items-center gap-14 px-6 py-20 md:py-28">
        <div class="flex min-w-0 flex-[999_1_520px] flex-col gap-6">
            <span class="text-sm font-semibold tracking-widest text-gold uppercase">100% fiber optic · Tacurong City</span>
            <h1 class="text-5xl leading-[1.04] font-bold text-white md:text-7xl">Internet Sulit Deals for homes and businesses.</h1>
            <p class="max-w-2xl text-lg text-soft">
                Home fiber, commercial and business plans, and dedicated internet access — installed and supported by a local team.
            </p>
            <div class="flex flex-wrap gap-3">
                <a href="#plans" class="btn-gold">See all plans</a>
                <a :href="tel" class="btn-ghost">Call us now</a>
            </div>
        </div>
        <div v-if="startingPlan" class="flex flex-[1_1_320px] flex-col gap-1 rounded-3xl bg-royal p-8">
            <span class="text-sm font-semibold tracking-wide text-[#A9C6FF] uppercase">Plans start at</span>
            <span class="font-display text-7xl leading-none font-bold text-white">{{ peso(startingPlan.price, false) }}</span>
            <span class="text-lg font-semibold text-gold">up to {{ startingPlan.speed }} · per month</span>
        </div>
    </section>

    <!-- Perks -->
    <section class="border-y border-navy-700">
        <ul class="mx-auto grid max-w-7xl grid-cols-1 gap-6 px-6 py-8 sm:grid-cols-2 lg:grid-cols-4">
            <li v-for="perk in perks" :key="perk" class="flex items-center gap-3 font-semibold text-white">
                <svg aria-hidden="true" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#2F80FF" stroke-width="2.2"><circle cx="12" cy="12" r="9" /><path d="M8 12.5l2.5 2.5L16 9.5" /></svg>
                {{ perk }}
            </li>
        </ul>
    </section>

    <!-- Promos (uploaded in Admin → Promos) -->
    <section v-if="promotions.length" id="promos" class="mx-auto flex max-w-7xl flex-col gap-6 px-6 pt-20">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <h2 class="text-4xl font-bold text-white md:text-5xl">Latest promos</h2>
            <a :href="site.facebook" target="_blank" rel="noopener" class="font-semibold text-gold hover:underline">More on Facebook →</a>
        </div>
        <div class="-mx-6 flex snap-x snap-mandatory gap-4 overflow-x-auto px-6 pb-4">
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
    <section id="plans" class="mx-auto flex max-w-7xl flex-col gap-8 px-6 py-20">
        <div class="flex max-w-2xl flex-col gap-3">
            <h2 class="text-4xl font-bold text-white md:text-5xl">Choose your plan</h2>
            <p class="text-lg text-soft">All plans are unlimited and run on 100% fiber optic.</p>
        </div>

        <div v-if="branch" class="flex flex-col gap-3 rounded-2xl border border-navy-600 bg-navy-850 p-5 md:flex-row md:items-center md:justify-between">
            <div class="flex flex-col gap-1">
                <span class="text-sm text-mute">Showing plans available in</span>
                <span class="font-display text-2xl font-bold text-white">{{ branch.name }}</span>
                <span v-if="branch.coverage.length" class="text-sm text-soft">Serving: {{ branch.coverage.join(' · ') }}</span>
            </div>
            <label v-if="branches.length > 1" class="field md:w-64">Change branch
                <select :value="branch.slug" class="input" @change="pickBranch($event.target.value)">
                    <option v-for="b in branches" :key="b.slug" :value="b.slug">{{ b.name }}</option>
                </select>
            </label>
        </div>

        <div class="flex flex-wrap gap-2.5" role="tablist" aria-label="Service types">
            <button
                v-for="s in services"
                :key="s.id"
                type="button"
                role="tab"
                :aria-selected="s.id === activeId"
                class="min-h-11 rounded-full border px-5 py-2.5 font-semibold transition"
                :class="s.id === activeId ? 'border-gold bg-gold text-ink' : 'border-navy-500 text-slate-200 hover:border-soft'"
                @click="activeId = s.id"
            >
                {{ s.label }}
            </button>
        </div>

        <template v-if="active">
            <div class="flex flex-col gap-1.5">
                <h3 class="text-2xl font-bold text-white">{{ active.name }}</h3>
                <p v-if="active.tagline" class="text-soft">{{ active.tagline }}</p>
            </div>

            <div v-if="active.plans.length" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div v-for="p in active.plans" :key="p.id" class="card flex flex-col gap-2 p-7">
                    <span class="text-xs font-semibold tracking-wider text-mute uppercase">{{ p.name }}</span>
                    <span class="text-xs font-semibold text-[#A9C6FF]">UP TO</span>
                    <span class="font-display text-4xl leading-none font-bold text-white">{{ p.speed }}</span>
                    <span class="mt-2 text-2xl font-bold text-gold">
                        {{ peso(p.price) }}<span class="text-sm font-medium text-mute"> /month</span>
                    </span>
                    <button type="button" class="btn-ghost mt-3" @click="choose(p)">Get this plan</button>
                </div>
            </div>
            <p v-else class="text-mute">
                Call the {{ branch?.name || 'JVL Star' }} office at <a :href="tel" class="text-gold underline">{{ phone }}</a> for packages and rates.
            </p>
        </template>
        <p v-if="!services.length" class="text-mute">
            No services listed for this branch yet. Call <a :href="tel" class="text-gold underline">{{ phone }}</a>.
        </p>
    </section>

    <!-- Guide -->
    <section id="guide" class="border-y border-navy-700 bg-navy-850">
        <div class="mx-auto flex max-w-7xl flex-col gap-8 px-6 py-20">
            <h2 class="text-3xl font-bold text-white md:text-4xl">Shared fiber or dedicated access? A quick guide.</h2>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <div class="flex flex-col gap-3 rounded-2xl border border-navy-600 bg-navy-950 p-8">
                    <h3 class="text-2xl font-bold text-white">Home, Commercial &amp; Business plans</h3>
                    <p class="text-soft">Unlimited fiber at an affordable monthly rate. Speeds are "up to" the plan's rating.</p>
                    <p class="text-sm text-mute">Best for: households, shops, cafés and small offices.</p>
                </div>
                <div class="flex flex-col gap-3 rounded-2xl border border-gold bg-navy-950 p-8">
                    <h3 class="text-2xl font-bold text-white">Dedicated Internet Access (DIA)</h3>
                    <p class="text-soft">Exclusive, stable, ultra-fast. Dedicated and symmetrical speed with 24/7 priority support.</p>
                    <p class="text-sm text-mute">Best for: companies that can't afford downtime.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- How it works -->
    <section id="how" class="mx-auto flex max-w-7xl flex-col gap-10 px-6 py-20">
        <h2 class="text-4xl font-bold text-white md:text-5xl">How to get connected</h2>
        <ol class="grid grid-cols-1 gap-8 sm:grid-cols-2 lg:grid-cols-4">
            <li v-for="([title, text], i) in steps" :key="title" class="flex flex-col gap-2 border-t-2 border-gold pt-5">
                <span class="text-sm text-mute">Step {{ i + 1 }}</span>
                <h3 class="text-xl font-bold text-white">{{ title }}</h3>
                <p class="text-[15px] text-soft">{{ text }}</p>
            </li>
        </ol>
    </section>

    <!-- Visit us + Facebook (two columns) -->
    <section id="location" class="mx-auto mb-20 grid max-w-7xl grid-cols-1 gap-6 px-6 lg:grid-cols-2">
        <!-- Visit us -->
        <div class="card flex flex-col overflow-hidden">
            <iframe
                v-if="mapSrc"
                :key="mapSrc"
                :src="mapSrc"
                :title="'Map of ' + (branch ? branch.name : 'our') + ' office'"
                class="h-80 w-full border-0"
                loading="lazy"
                referrerpolicy="no-referrer-when-downgrade"
                allowfullscreen
            ></iframe>
            <div class="flex flex-1 flex-col gap-3 p-8">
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

        <!-- Follow us on Facebook -->
        <div id="facebook" class="card flex flex-col gap-5 p-8">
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

    <!-- Inquiry form + contact -->
    <section id="inquire" class="mx-auto mb-20 max-w-7xl px-6">
        <div class="flex flex-wrap gap-12 rounded-3xl bg-royal p-8 md:p-14">
            <div class="flex flex-[1_1_300px] flex-col gap-4">
                <h2 class="text-4xl font-bold text-white">Apply or ask about coverage.</h2>
                <p class="text-lg text-[#D2DDF7]">Send your details and we'll call you back. Prefer to talk now?</p>
                <a :href="tel" class="btn-gold self-start text-xl">{{ phone }}</a>
                <dl class="mt-4 flex flex-col gap-4 text-[15px]">
                    <div>
                        <dt class="text-sm text-[#D2DDF7]">{{ branch ? branch.name + ' office' : 'Office' }}</dt>
                        <dd class="text-white">{{ address }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm text-[#D2DDF7]">Facebook</dt>
                        <dd><a :href="site.facebook" class="text-white underline" target="_blank" rel="noopener">JVL Star Cable TV Page</a></dd>
                    </div>
                </dl>
            </div>

            <form class="flex flex-[999_1_420px] flex-col gap-4 rounded-2xl bg-navy-950 p-6 md:p-8" @submit.prevent="submit">
                <p v-if="flash.success" class="rounded-lg bg-emerald-950 px-4 py-3 text-emerald-300" role="status">{{ flash.success }}</p>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <label class="field">Full name
                        <input v-model="form.name" class="input" autocomplete="name" required />
                        <span v-if="form.errors.name" class="text-red-300">{{ form.errors.name }}</span>
                    </label>
                    <label class="field">Mobile number
                        <input v-model="form.phone" class="input" type="tel" autocomplete="tel" required />
                        <span v-if="form.errors.phone" class="text-red-300">{{ form.errors.phone }}</span>
                    </label>
                </div>
                <label class="field">Installation address
                    <input v-model="form.address" class="input" autocomplete="street-address" required />
                    <span v-if="form.errors.address" class="text-red-300">{{ form.errors.address }}</span>
                </label>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <label class="field">Email (optional)
                        <input v-model="form.email" class="input" type="email" autocomplete="email" />
                        <span v-if="form.errors.email" class="text-red-300">{{ form.errors.email }}</span>
                    </label>
                    <label class="field">Plan
                        <select v-model="form.plan_id" class="input">
                            <option value="">Not sure yet</option>
                            <option v-for="o in planOptions" :key="o.id" :value="o.id">{{ o.label }}</option>
                        </select>
                    </label>
                </div>
                <label class="field">Message (optional)
                    <textarea v-model="form.message" class="input" rows="3"></textarea>
                </label>
                <button type="submit" class="btn-gold self-start" :disabled="form.processing">
                    {{ form.processing ? 'Sending…' : 'Send inquiry' }}
                </button>
            </form>
        </div>
    </section>

    <footer class="border-t border-navy-700">
        <div class="mx-auto flex max-w-7xl flex-wrap justify-between gap-4 px-6 py-8 text-sm text-mute">
            <span>© {{ new Date().getFullYear() }} JVL Star Cable TV, Inc. All rights reserved.</span>
            <div class="flex gap-5">
                <a href="#plans" class="hover:text-white">Plans</a>
                <a href="/login" class="hover:text-white">Staff login</a>
            </div>
        </div>
    </footer>
</template>
