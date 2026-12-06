<script setup>
import { Head, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import SiteLayout from '../../Layouts/SiteLayout.vue';
import { openApply } from '../../stores/site';
import { telHref } from '../../utils/format';
import { mapDirectionsUrl, mapEmbedUrl } from '../../utils/maps';

defineOptions({ layout: SiteLayout });

const page = usePage();
const site = computed(() => page.props.site || {});
const branch = computed(() => page.props.branch);
const messenger = computed(() => page.props.settings?.messenger_url || '');
const phone = computed(() => branch.value?.phone || site.value.phone);
const address = computed(() => branch.value?.address || site.value.address);
const tel = computed(() => telHref(phone.value));
const loc = computed(() => branch.value?.map_location || address.value);
const mapSrc = computed(() => (loc.value ? mapEmbedUrl(loc.value) : null));
const directionsHref = computed(() => (loc.value ? mapDirectionsUrl(loc.value) : null));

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
</script>

<template>
    <Head title="Contact & location" />

    <section class="mx-auto flex max-w-7xl flex-col gap-8 px-5 py-12 md:px-6 md:py-16">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div class="flex max-w-2xl flex-col gap-2">
                <h1 class="text-4xl font-bold text-white md:text-6xl">Contact &amp; location</h1>
                <p class="text-soft md:text-lg">Visit, call or message us. We'll get back to you as soon as we can.</p>
                <p v-if="branch && (page.props.branches || []).length > 1" class="text-sm text-sky">
                    Showing the {{ branch.name }} office · <Link href="/branches?return=contact" class="font-semibold text-gold underline">Change branch</Link>
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <button type="button" class="btn-gold" @click="openApply()">Apply / ask about coverage</button>
                <a v-if="messenger" :href="messenger" target="_blank" rel="noopener" class="btn-ghost">Message us</a>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <!-- Visit us -->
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

            <!-- Facebook -->
            <div class="card flex flex-col gap-5 p-7 md:p-8">
                <div class="flex flex-col gap-3">
                    <span class="text-sm font-semibold tracking-widest text-gold uppercase">Stay updated</span>
                    <h2 class="text-3xl font-bold text-white">Follow us on Facebook</h2>
                    <p class="text-soft">Promos, service advisories and announcements are posted first on our Facebook page.</p>
                </div>
                <div class="mx-auto w-full max-w-[500px] flex-1 overflow-hidden rounded-xl bg-white">
                    <iframe
                        :src="fbFeedUrl"
                        title="JVL Star Cable TV Facebook posts"
                        class="fb-feed"
                        width="500"
                        height="520"
                        scrolling="no"
                        frameborder="0"
                        allowfullscreen="true"
                        loading="lazy"
                        allow="autoplay; clipboard-write; encrypted-media; picture-in-picture; web-share"
                    ></iframe>
                </div>
                <a :href="site.facebook" target="_blank" rel="noopener" class="btn-gold self-start">Like &amp; follow our page</a>
            </div>
        </div>
    </section>
</template>
