<script setup>
import { Head, router, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import AdminLayout from '../../Layouts/AdminLayout.vue';
import { peso } from '../../utils/format';

const props = defineProps({
    plans: { type: Array, required: true },
    services: { type: Array, required: true },
    filter: { type: Number, default: null },
    stats: { type: Object, required: true },
    branchTotal: { type: Number, default: 1 },
});

const editingId = ref(null);   // null = closed, 0 = new, >0 = editing that plan
const form = useForm({ service_id: '', name: '', speed: '', price: '', good_for: '', is_active: true, is_popular: false, sort_order: 0 });

const formTitle = computed(() => (editingId.value ? 'Edit plan' : 'Add plan'));

function setFilter(id) {
    router.get('/admin/plans', id ? { service: id } : {}, { preserveState: true, preserveScroll: true });
}

function openNew() {
    form.reset();
    form.clearErrors();
    form.service_id = props.filter ?? props.services[0]?.id ?? '';
    editingId.value = 0;
}

function openEdit(p) {
    form.clearErrors();
    Object.assign(form, {
        service_id: p.service_id,
        name: p.name,
        speed: p.speed,
        price: p.price,
        good_for: p.good_for ?? '',
        is_active: p.is_active,
        is_popular: p.is_popular,
        sort_order: p.sort_order,
    });
    editingId.value = p.id;
}

function close() {
    editingId.value = null;
}

function save() {
    const opts = { preserveScroll: true, onSuccess: close };
    if (editingId.value) form.put(`/admin/plans/${editingId.value}`, opts);
    else form.post('/admin/plans', opts);
}

function toggle(p) {
    router.patch(`/admin/plans/${p.id}/toggle`, {}, { preserveScroll: true });
}

function destroy(p) {
    if (confirm(`Delete ${p.name} ${p.speed}? This can't be undone.`)) {
        router.delete(`/admin/plans/${p.id}`, { preserveScroll: true });
    }
}
</script>

<template>
    <Head title="Products & plans" />
    <AdminLayout>
        <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-3">
            <div class="card p-5"><div class="text-sm text-mute">Services</div><div class="font-display text-3xl font-bold text-white">{{ stats.services }}</div></div>
            <div class="card p-5"><div class="text-sm text-mute">Plans</div><div class="font-display text-3xl font-bold text-white">{{ stats.plans }}</div></div>
            <div class="card p-5"><div class="text-sm text-mute">Live on website</div><div class="font-display text-3xl font-bold text-emerald-300">{{ stats.live }}</div></div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-3xl font-bold text-white">Products &amp; plans</h1>
            <button type="button" class="btn-gold" @click="openNew">+ Add plan</button>
        </div>

        <div class="flex flex-wrap gap-2">
            <button
                v-for="f in [{ id: null, label: 'All' }, ...services]"
                :key="f.id ?? 'all'"
                type="button"
                class="min-h-10 rounded-full border px-4 py-1.5 text-sm font-semibold"
                :class="f.id === filter ? 'border-white bg-white text-ink' : 'border-navy-500 text-soft hover:border-soft'"
                @click="setFilter(f.id)"
            >
                {{ f.label }}
            </button>
        </div>

        <form v-if="editingId !== null" class="flex flex-col gap-4 rounded-2xl border border-gold bg-navy-800 p-6" @submit.prevent="save">
            <h2 class="text-xl font-bold text-white">{{ formTitle }}</h2>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <label class="field">Service
                    <select v-model="form.service_id" class="input" required>
                        <option v-for="s in services" :key="s.id" :value="s.id">{{ s.name }}</option>
                    </select>
                    <span v-if="form.errors.service_id" class="text-red-300">{{ form.errors.service_id }}</span>
                </label>
                <label class="field">Plan name
                    <input v-model="form.name" class="input" placeholder="e.g. BPLAN" required />
                    <span v-if="form.errors.name" class="text-red-300">{{ form.errors.name }}</span>
                </label>
                <label class="field">Speed
                    <input v-model="form.speed" class="input" placeholder="e.g. 300 Mbps" required />
                    <span v-if="form.errors.speed" class="text-red-300">{{ form.errors.speed }}</span>
                </label>
                <label class="field">Monthly price (₱)
                    <input v-model="form.price" class="input" type="number" min="0" step="0.01" inputmode="decimal" required />
                    <span v-if="form.errors.price" class="text-red-300">{{ form.errors.price }}</span>
                </label>
            </div>
            <label class="field">Good for <span class="text-xs text-mute">One short line under the speed, e.g. “Online classes and HD streaming”</span>
                <input v-model="form.good_for" class="input" maxlength="120" />
                <span v-if="form.errors.good_for" class="text-red-300">{{ form.errors.good_for }}</span>
            </label>
            <div class="flex flex-wrap items-center gap-6">
                <label class="flex items-center gap-2.5 text-sm text-soft">
                    <input v-model="form.is_active" type="checkbox" class="h-4 w-4 accent-gold" />
                    Show on website
                </label>
                <label class="flex items-center gap-2.5 text-sm text-soft">
                    <input v-model="form.is_popular" type="checkbox" class="h-4 w-4 accent-gold" />
                    Mark as “Most popular”
                </label>
                <label class="flex items-center gap-2.5 text-sm text-soft">
                    Sort order
                    <input v-model.number="form.sort_order" type="number" min="0" class="input w-24" />
                </label>
            </div>
            <div class="flex gap-2.5">
                <button type="submit" class="btn-gold" :disabled="form.processing">Save plan</button>
                <button type="button" class="btn-ghost" @click="close">Cancel</button>
            </div>
        </form>

        <div class="overflow-x-auto rounded-xl border border-navy-600">
            <table class="w-full min-w-[840px] text-left text-sm">
                <thead class="bg-navy-750 text-mute">
                    <tr>
                        <th class="px-4 py-3 font-semibold">Service</th>
                        <th class="px-4 py-3 font-semibold">Plan</th>
                        <th class="px-4 py-3 font-semibold">Speed</th>
                        <th class="px-4 py-3 font-semibold">Monthly</th>
                        <th class="px-4 py-3 font-semibold">Branches</th>
                        <th class="px-4 py-3 font-semibold">Status</th>
                        <th class="px-4 py-3 text-right font-semibold">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="p in plans" :key="p.id" class="border-t border-navy-700">
                        <td class="px-4 py-3 text-mute">{{ p.service }}</td>
                        <td class="px-4 py-3 font-semibold text-white">
                            {{ p.name }}
                            <span v-if="p.is_popular" class="ml-1.5 rounded-full bg-gold px-2 py-0.5 text-xs font-bold text-ink">Popular</span>
                        </td>
                        <td class="px-4 py-3">{{ p.speed }}</td>
                        <td class="px-4 py-3 font-mono">{{ peso(p.price) }}</td>
                        <td class="px-4 py-3 text-mute">{{ p.branches_count === branchTotal ? 'All' : p.branches_count + ' of ' + branchTotal }}</td>
                        <td class="px-4 py-3">
                            <span
                                class="rounded-full px-2.5 py-1 text-xs font-semibold"
                                :class="p.is_active ? 'bg-emerald-950 text-emerald-300' : 'bg-navy-700 text-mute'"
                            >{{ p.is_active ? 'Live' : 'Hidden' }}</span>
                        </td>
                        <td class="space-x-1.5 px-4 py-2 text-right whitespace-nowrap">
                            <button type="button" class="btn-sm" @click="openEdit(p)">Edit</button>
                            <button type="button" class="btn-sm" @click="toggle(p)">{{ p.is_active ? 'Hide' : 'Show' }}</button>
                            <button type="button" class="btn-sm-danger" @click="destroy(p)">Delete</button>
                        </td>
                    </tr>
                    <tr v-if="!plans.length">
                        <td colspan="7" class="px-4 py-8 text-center text-mute">No plans yet. Click “Add plan” to create one.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </AdminLayout>
</template>
