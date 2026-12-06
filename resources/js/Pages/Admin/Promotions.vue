<script setup>
import { Head, router, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import AdminLayout from '../../Layouts/AdminLayout.vue';

defineProps({
    promotions: { type: Array, required: true },
    branches: { type: Array, required: true },
});

const editingId = ref(null);   // null = closed, 0 = new, >0 = editing
const currentImage = ref(null);
const preview = ref(null);
const form = useForm({
    title: '', caption: '', link_url: '', branch_id: '', is_active: true, sort_order: 0, image: null,
});
const formTitle = computed(() => (editingId.value ? 'Edit promo' : 'Add promo'));

function openNew() {
    form.reset();
    form.clearErrors();
    currentImage.value = null;
    preview.value = null;
    editingId.value = 0;
}

function openEdit(p) {
    form.clearErrors();
    Object.assign(form, {
        title: p.title,
        caption: p.caption ?? '',
        link_url: p.link_url ?? '',
        branch_id: p.branch_id ?? '',
        is_active: p.is_active,
        sort_order: p.sort_order,
        image: null,
    });
    currentImage.value = p.image_url;
    preview.value = null;
    editingId.value = p.id;
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function pickFile(e) {
    const file = e.target.files?.[0] ?? null;
    form.image = file;
    preview.value = file ? URL.createObjectURL(file) : null;
}

function close() {
    editingId.value = null;
}

function save() {
    const url = editingId.value ? `/admin/promotions/${editingId.value}` : '/admin/promotions';
    form.transform((d) => ({ ...d, branch_id: d.branch_id || null, is_active: d.is_active ? 1 : 0 }))
        .post(url, { forceFormData: true, preserveScroll: true, onSuccess: close });
}

function toggle(p) {
    router.patch(`/admin/promotions/${p.id}/toggle`, {}, { preserveScroll: true });
}

function destroy(p) {
    if (confirm(`Delete the promo "${p.title}"?`)) {
        router.delete(`/admin/promotions/${p.id}`, { preserveScroll: true });
    }
}
</script>

<template>
    <Head title="Promos" />
    <AdminLayout>
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-3xl font-bold text-white">Promos</h1>
                <p class="mt-1 text-sm text-mute">Flyers and banners shown on the website's home page. JPG, PNG or WebP, up to 5 MB.</p>
            </div>
            <button type="button" class="btn-gold" @click="openNew">+ Add promo</button>
        </div>

        <form v-if="editingId !== null" class="flex flex-col gap-4 rounded-2xl border border-gold bg-navy-800 p-6" @submit.prevent="save">
            <h2 class="text-xl font-bold text-white">{{ formTitle }}</h2>
            <div class="flex flex-wrap gap-6">
                <div class="flex w-full flex-col gap-2 sm:w-56">
                    <div class="flex aspect-[4/5] items-center justify-center overflow-hidden rounded-xl border border-dashed border-navy-500 bg-navy-950">
                        <img v-if="preview || currentImage" :src="preview || currentImage" alt="" class="h-full w-full object-contain" />
                        <span v-else class="px-4 text-center text-sm text-mute">No image yet</span>
                    </div>
                    <label class="btn-sm justify-center">
                        {{ preview || currentImage ? 'Change image' : 'Choose image' }}
                        <input type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" @change="pickFile" />
                    </label>
                    <span v-if="form.errors.image" class="text-sm text-red-300">{{ form.errors.image }}</span>
                    <progress v-if="form.progress" :value="form.progress.percentage" max="100" class="w-full">{{ form.progress.percentage }}%</progress>
                </div>
                <div class="flex min-w-0 flex-1 flex-col gap-4">
                    <label class="field">Title
                        <input v-model="form.title" class="input" placeholder="e.g. Internet Sulit Deals" required />
                        <span v-if="form.errors.title" class="text-red-300">{{ form.errors.title }}</span>
                    </label>
                    <label class="field">Caption (optional)
                        <input v-model="form.caption" class="input" placeholder="e.g. Plans start at ₱899 — free installation" />
                    </label>
                    <label class="field">Link (optional)
                        <input v-model="form.link_url" class="input" type="url" placeholder="Paste the Facebook post link" />
                        <span v-if="form.errors.link_url" class="text-red-300">{{ form.errors.link_url }}</span>
                    </label>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <label class="field">Show at
                            <select v-model="form.branch_id" class="input">
                                <option value="">All branches</option>
                                <option v-for="b in branches" :key="b.id" :value="b.id">{{ b.name }} only</option>
                            </select>
                        </label>
                        <label class="field">Order
                            <input v-model.number="form.sort_order" type="number" min="0" class="input" />
                        </label>
                    </div>
                    <label class="flex items-center gap-2.5 text-sm text-soft">
                        <input v-model="form.is_active" type="checkbox" class="h-4 w-4 accent-gold" />
                        Show on website
                    </label>
                </div>
            </div>
            <div class="flex gap-2.5">
                <button type="submit" class="btn-gold" :disabled="form.processing">Save promo</button>
                <button type="button" class="btn-ghost" @click="close">Cancel</button>
            </div>
        </form>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div v-for="p in promotions" :key="p.id" class="card flex flex-col overflow-hidden">
                <div class="flex aspect-[4/5] items-center justify-center bg-navy-950">
                    <img :src="p.image_url" :alt="p.title" class="h-full w-full object-contain" loading="lazy" />
                </div>
                <div class="flex flex-1 flex-col gap-2 p-4">
                    <div class="flex items-start justify-between gap-2">
                        <h2 class="font-bold text-white">{{ p.title }}</h2>
                        <span
                            class="rounded-full px-2.5 py-1 text-xs font-semibold whitespace-nowrap"
                            :class="p.is_active ? 'bg-emerald-950 text-emerald-300' : 'bg-navy-700 text-mute'"
                        >{{ p.is_active ? 'Live' : 'Hidden' }}</span>
                    </div>
                    <p class="text-xs text-mute">{{ p.branch ? p.branch + ' only' : 'All branches' }}</p>
                    <div class="mt-auto flex gap-1.5 pt-2">
                        <button type="button" class="btn-sm" @click="openEdit(p)">Edit</button>
                        <button type="button" class="btn-sm" @click="toggle(p)">{{ p.is_active ? 'Hide' : 'Show' }}</button>
                        <button type="button" class="btn-sm-danger" @click="destroy(p)">Delete</button>
                    </div>
                </div>
            </div>
        </div>
        <p v-if="!promotions.length && editingId === null" class="text-mute">
            No promos yet. Click “Add promo” and upload a flyer from your Facebook page.
        </p>
    </AdminLayout>
</template>
