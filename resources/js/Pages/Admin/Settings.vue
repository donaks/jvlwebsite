<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import AdminLayout from '../../Layouts/AdminLayout.vue';

const props = defineProps({
    settings: { type: Object, required: true },
});

const form = useForm({
    advisory_enabled: !!props.settings.advisory_enabled,
    advisory_text: props.settings.advisory_text ?? '',
    messenger_url: props.settings.messenger_url ?? '',
});

function save() {
    form.put('/admin/settings', { preserveScroll: true });
}
</script>

<template>
    <Head title="Settings" />
    <AdminLayout>
        <div>
            <h1 class="text-3xl font-bold text-white">Website settings</h1>
            <p class="mt-1 text-sm text-mute">Changes show on the website right away.</p>
        </div>

        <form class="flex max-w-3xl flex-col gap-6" @submit.prevent="save">
            <section class="card flex flex-col gap-4 p-6">
                <div>
                    <h2 class="text-xl font-bold text-white">Service advisory banner</h2>
                    <p class="mt-1 text-sm text-mute">A gold bar at the very top of the website, for maintenance or outage notices.</p>
                </div>
                <label class="flex items-center gap-2.5 text-sm text-soft">
                    <input v-model="form.advisory_enabled" type="checkbox" class="h-4 w-4 accent-gold" />
                    Show the banner
                </label>
                <label class="field">Message
                    <input v-model="form.advisory_text" class="input" maxlength="200" placeholder="e.g. Scheduled maintenance in Isulan, Dec 10, 1–3 AM" />
                    <span v-if="form.errors.advisory_text" class="text-red-300">{{ form.errors.advisory_text }}</span>
                </label>
                <div v-if="form.advisory_enabled && form.advisory_text" class="rounded-lg bg-gold px-4 py-2 text-sm font-semibold text-ink">
                    Preview: {{ form.advisory_text }}
                </div>
            </section>

            <section class="card flex flex-col gap-4 p-6">
                <div>
                    <h2 class="text-xl font-bold text-white">Messenger</h2>
                    <p class="mt-1 text-sm text-mute">Used by the "Message" buttons. Leave empty to hide them.</p>
                </div>
                <label class="field">Messenger link
                    <input v-model="form.messenger_url" class="input" type="url" placeholder="https://m.me/jvlstarcabletvpage" />
                    <span v-if="form.errors.messenger_url" class="text-red-300">{{ form.errors.messenger_url }}</span>
                </label>
                <a v-if="form.messenger_url" :href="form.messenger_url" target="_blank" rel="noopener" class="text-sm text-gold underline">Test this link ↗</a>
            </section>

            <button type="submit" class="btn-gold self-start" :disabled="form.processing">Save settings</button>
        </form>
    </AdminLayout>
</template>
