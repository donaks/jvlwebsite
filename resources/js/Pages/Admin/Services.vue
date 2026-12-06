<script setup>
import { Head, router, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import AdminLayout from '../../Layouts/AdminLayout.vue';

defineProps({
    services: { type: Array, required: true },
});

const editingId = ref(null);   // null = closed, 0 = new, >0 = editing
const form = useForm({ name: '', short_label: '', tagline: '', audience: 'home', is_visible: true, sort_order: 0 });
const formTitle = computed(() => (editingId.value ? 'Edit service' : 'Add service'));

function openNew() {
    form.reset();
    form.clearErrors();
    editingId.value = 0;
}

function openEdit(s) {
    form.clearErrors();
    Object.assign(form, {
        name: s.name,
        short_label: s.short_label ?? '',
        tagline: s.tagline ?? '',
        audience: s.audience ?? 'home',
        is_visible: s.is_visible,
        sort_order: s.sort_order,
    });
    editingId.value = s.id;
}

function close() {
    editingId.value = null;
}

function save() {
    const opts = { preserveScroll: true, onSuccess: close };
    if (editingId.value) form.put(`/admin/services/${editingId.value}`, opts);
    else form.post('/admin/services', opts);
}

function toggle(s) {
    router.patch(`/admin/services/${s.id}/toggle`, {}, { preserveScroll: true });
}

function destroy(s) {
    if (confirm(`Delete the service "${s.name}"?`)) {
        router.delete(`/admin/services/${s.id}`, { preserveScroll: true });
    }
}
</script>

<template>
    <Head title="Services" />
    <AdminLayout>
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-3xl font-bold text-white">Services</h1>
                <p class="mt-1 text-sm text-mute">Each service is a tab on the website's plans section.</p>
            </div>
            <button type="button" class="btn-gold" @click="openNew">+ Add service</button>
        </div>

        <form v-if="editingId !== null" class="flex flex-col gap-4 rounded-2xl border border-gold bg-navy-800 p-6" @submit.prevent="save">
            <h2 class="text-xl font-bold text-white">{{ formTitle }}</h2>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <label class="field">Service name
                    <input v-model="form.name" class="input" placeholder="e.g. Business Plan (BPLAN)" required />
                    <span v-if="form.errors.name" class="text-red-300">{{ form.errors.name }}</span>
                </label>
                <label class="field">Tab label
                    <input v-model="form.short_label" class="input" placeholder="e.g. Business" />
                    <span v-if="form.errors.short_label" class="text-red-300">{{ form.errors.short_label }}</span>
                </label>
            </div>
            <label class="field sm:max-w-xs">Show under
                <select v-model="form.audience" class="input">
                    <option value="home">For Home</option>
                    <option value="business">For Business</option>
                </select>
            </label>
            <label class="field">Short description
                <input v-model="form.tagline" class="input" />
                <span v-if="form.errors.tagline" class="text-red-300">{{ form.errors.tagline }}</span>
            </label>
            <div class="flex flex-wrap items-center gap-6">
                <label class="flex items-center gap-2.5 text-sm text-soft">
                    <input v-model="form.is_visible" type="checkbox" class="h-4 w-4 accent-gold" />
                    Show on website
                </label>
                <label class="flex items-center gap-2.5 text-sm text-soft">
                    Tab order
                    <input v-model.number="form.sort_order" type="number" min="0" class="input w-24" />
                </label>
            </div>
            <div class="flex gap-2.5">
                <button type="submit" class="btn-gold" :disabled="form.processing">Save service</button>
                <button type="button" class="btn-ghost" @click="close">Cancel</button>
            </div>
        </form>

        <div class="grid grid-cols-1 gap-3.5 md:grid-cols-2 xl:grid-cols-3">
            <div v-for="s in services" :key="s.id" class="card flex flex-col gap-2.5 p-5">
                <div class="flex items-start justify-between gap-3">
                    <h2 class="text-lg font-bold text-white">{{ s.name }}</h2>
                    <span
                        class="rounded-full px-2.5 py-1 text-xs font-semibold whitespace-nowrap"
                        :class="s.is_visible ? 'bg-emerald-950 text-emerald-300' : 'bg-navy-700 text-mute'"
                    >{{ s.is_visible ? 'Live' : 'Hidden' }}</span>
                </div>
                <p class="text-sm text-soft">{{ s.tagline }}</p>
                <p class="text-xs text-mute">{{ s.audience === 'business' ? 'For Business' : 'For Home' }} · Tab: {{ s.short_label || s.name }} · {{ s.plans_count }} {{ s.plans_count === 1 ? 'plan' : 'plans' }}</p>
                <div class="mt-1 flex gap-1.5">
                    <button type="button" class="btn-sm" @click="openEdit(s)">Edit</button>
                    <button type="button" class="btn-sm" @click="toggle(s)">{{ s.is_visible ? 'Hide' : 'Show' }}</button>
                    <button type="button" class="btn-sm-danger" @click="destroy(s)">Delete</button>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
