<script setup>
import { Head, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import ModemGuide from '../../Components/ModemGuide.vue';
import SiteLayout from '../../Layouts/SiteLayout.vue';

defineOptions({ layout: SiteLayout });

const page = usePage();
const site = computed(() => page.props.site || {});
const settings = computed(() => page.props.settings || {});
const advisory = computed(() => (settings.value.advisory_enabled && settings.value.advisory_text) || '');
const messenger = computed(() => settings.value.messenger_url || '');

const supportNumber = computed(() => site.value.support_number || '+639176332494');
const supportDisplay = computed(() => {
    const d = supportNumber.value.replace(/[^0-9]/g, '');
    return d.startsWith('63') && d.length === 12 ? `+63 ${d.slice(2, 5)} ${d.slice(5, 8)} ${d.slice(8)}` : supportNumber.value;
});
const supportTel = computed(() => 'tel:' + supportNumber.value.replace(/[^0-9+]/g, ''));
const viberHref = computed(() => 'viber://chat?number=' + encodeURIComponent(supportNumber.value.replace(/[^0-9+]/g, '')));

const steps = [
    { title: 'Check your connections', text: 'Make sure the fiber and power cables are firmly plugged in and the router’s lights are on.', icon: 'plug' },
    { title: 'Restart your router', text: 'Unplug it for 30 seconds, plug it back in, and wait 2–3 minutes for it to fully restart.', icon: 'restart' },
    { title: 'Run a speed test', text: 'Test on a device close to the router, and note the download and upload results.', icon: 'gauge' },
    { title: 'Still a problem? Contact us', text: 'Call or Viber us with your speed test results. We’re here 24/7.', icon: 'phone' },
];
</script>

<template>
    <Head title="Support" />

    <section class="mx-auto flex max-w-7xl flex-col gap-8 px-5 py-12 md:px-6 md:py-16">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div class="flex max-w-2xl flex-col gap-2">
                <span class="text-sm font-semibold tracking-widest text-gold uppercase">Support · 24/7</span>
                <h1 class="text-4xl font-bold text-white md:text-6xl">Internet slow or down?</h1>
                <p class="text-soft md:text-lg">Most connection problems are fixed in a few minutes with these basic steps.</p>
            </div>
            <div class="card flex flex-col gap-2 p-5">
                <span class="text-sm text-mute">24/7 hotline · Call or Viber</span>
                <span class="font-display text-2xl font-bold text-gold">{{ supportDisplay }}</span>
                <div class="flex flex-wrap gap-2">
                    <a :href="supportTel" class="btn-gold">Call</a>
                    <a :href="viberHref" class="btn-ghost">Viber</a>
                    <a v-if="messenger" :href="messenger" target="_blank" rel="noopener" class="btn-ghost">Messenger</a>
                </div>
            </div>
        </div>

        <div v-if="advisory" role="status" class="flex items-start gap-3 rounded-xl bg-gold/10 px-4 py-3.5 text-gold">
            <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" class="mt-0.5 shrink-0"><path d="M12 3l9 16H3z" /><path d="M12 10v4M12 17h.01" /></svg>
            <p><b>Current advisory:</b> {{ advisory }}</p>
        </div>

        <h2 class="text-2xl font-bold text-white md:text-3xl">Basic troubleshooting</h2>
        <ol class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <li
                v-for="(step, i) in steps"
                :key="step.title"
                class="flex flex-col gap-3 rounded-2xl p-6"
                :class="i === steps.length - 1 ? 'border-2 border-gold bg-navy-800' : 'border border-navy-600 bg-navy-850'"
            >
                <div class="flex items-center gap-3">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl" :class="i === steps.length - 1 ? 'bg-gold text-ink' : 'bg-royal text-white'">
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
                <div v-if="step.icon === 'phone'" class="mt-auto flex flex-wrap gap-2">
                    <a :href="supportTel" class="btn-gold">Call</a>
                    <a :href="viberHref" class="btn-ghost">Viber</a>
                </div>
            </li>
        </ol>

        <ModemGuide />
    </section>
</template>
