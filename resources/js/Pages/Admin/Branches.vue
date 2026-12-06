<script setup>
import { Head, router, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import AdminLayout from '../../Layouts/AdminLayout.vue';
import { peso } from '../../utils/format';
import { isShortMapsLink, mapEmbedUrl, normalizeLocation } from '../../utils/maps';

const props = defineProps({
    branches: { type: Array, required: true },
    catalog: { type: Array, required: true },   // services with their plans
});

const editingId = ref(null);   // null = closed, 0 = new, >0 = editing
const form = useForm({
    name: '', phone: '', address: '', map_location: '', coverage: '', is_active: true, sort_order: 0,
    service_ids: [], plan_ids: [],
});
const formTitle = computed(() => (editingId.value ? 'Edit branch' : 'Add branch'));

const allPlanIds = computed(() => props.catalog.flatMap((s) => s.plans.map((p) => p.id)));
const allServiceIds = computed(() => props.catalog.map((s) => s.id));

function openNew() {
    form.reset();
    form.clearErrors();
    // New branches start with everything ticked; untick what they don't offer.
    form.service_ids = [...allServiceIds.value];
    form.plan_ids = [...allPlanIds.value];
    editingId.value = 0;
}

function openEdit(b) {
    form.clearErrors();
    Object.assign(form, {
        name: b.name,
        phone: b.phone ?? '',
        address: b.address ?? '',
        map_location: b.map_location ?? '',
        coverage: b.coverage ?? '',
        is_active: b.is_active,
        sort_order: b.sort_order,
        service_ids: [...b.service_ids],
        plan_ids: [...b.plan_ids],
    });
    editingId.value = b.id;
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

const mapPreview = computed(() => {
    const loc = form.map_location || form.address;
    return loc && !isShortMapsLink(loc) ? mapEmbedUrl(loc) : null;
});
const shortLinkWarning = computed(() => isShortMapsLink(form.map_location));

function cleanMapLocation() {
    form.map_location = normalizeLocation(form.map_location);
}

function close() {
    editingId.value = null;
}

function save() {
    const opts = { preserveScroll: true, onSuccess: close };
    if (editingId.value) form.put(`/admin/branches/${editingId.value}`, opts);
    else form.post('/admin/branches', opts);
}

// Ticking a service ticks all its plans; unticking removes them.
function toggleService(service, checked) {
    const ids = service.plans.map((p) => p.id);
    if (checked) {
        if (!form.service_ids.includes(service.id)) form.service_ids.push(service.id);
        form.plan_ids = [...new Set([...form.plan_ids, ...ids])];
    } else {
        form.service_ids = form.service_ids.filter((id) => id !== service.id);
        form.plan_ids = form.plan_ids.filter((id) => !ids.includes(id));
    }
}

// Ticking a plan also ticks its service.
function togglePlan(service, plan, checked) {
    if (checked) {
        if (!form.plan_ids.includes(plan.id)) form.plan_ids.push(plan.id);
        if (!form.service_ids.includes(service.id)) form.service_ids.push(service.id);
    } else {
        form.plan_ids = form.plan_ids.filter((id) => id !== plan.id);
    }
}

function toggle(b) {
    router.patch(`/admin/branches/${b.id}/toggle`, {}, { preserveScroll: true });
}

function destroy(b) {
    if (confirm(`Delete the ${b.name} branch? Its inquiries are kept.`)) {
        router.delete(`/admin/branches/${b.id}`, { preserveScroll: true });
    }
}

function summary(b) {
    const services = props.catalog.filter((s) => b.service_ids.includes(s.id)).map((s) => s.label);
    return `${services.length} services · ${b.plan_ids.length} of ${allPlanIds.value.length} plans`;
}
</script>

<template>
    <Head title="Branches" />
    <AdminLayout>
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-3xl font-bold text-white">Branches</h1>
                <p class="mt-1 text-sm text-mute">Choose which services and plans each branch offers. Prices are the same at every branch.</p>
            </div>
            <button type="button" class="btn-gold" @click="openNew">+ Add branch</button>
        </div>

        <form v-if="editingId !== null" class="flex flex-col gap-5 rounded-2xl border border-gold bg-navy-800 p-6" @submit.prevent="save">
            <h2 class="text-xl font-bold text-white">{{ formTitle }}</h2>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <label class="field">Branch name
                    <input v-model="form.name" class="input" placeholder="e.g. Isulan" required />
                    <span v-if="form.errors.name" class="text-red-300">{{ form.errors.name }}</span>
                </label>
                <label class="field">Phone number
                    <input v-model="form.phone" class="input" placeholder="e.g. 0917-633-2494" />
                    <span v-if="form.errors.phone" class="text-red-300">{{ form.errors.phone }}</span>
                </label>
                <label class="field">Tab order
                    <input v-model.number="form.sort_order" type="number" min="0" class="input" />
                </label>
            </div>
            <label class="field">Office address
                <input v-model="form.address" class="input" />
                <span v-if="form.errors.address" class="text-red-300">{{ form.errors.address }}</span>
            </label>
            <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                <label class="field">Map location
                    <span class="text-xs text-mute">
                        In Google Maps, find the office, then copy the link from the address bar (on a computer) and paste it here.
                        Coordinates like <span class="font-mono">6.6929,124.6765</span> also work. Leave empty to use the address.
                    </span>
                    <input v-model="form.map_location" class="input" placeholder="Paste Google Maps link or lat,lng" @blur="cleanMapLocation" @paste="$nextTick(cleanMapLocation)" />
                    <span v-if="shortLinkWarning" class="text-amber-300">
                        Short share links (maps.app.goo.gl) can't be read. Open the link in a browser first, then copy the full address-bar link,
                        or right-click the spot on the map and copy the coordinates.
                    </span>
                    <span v-if="form.errors.map_location" class="text-red-300">{{ form.errors.map_location }}</span>
                </label>
                <div class="overflow-hidden rounded-xl border border-navy-600 bg-navy-950">
                    <iframe v-if="mapPreview" :src="mapPreview" title="Map preview" class="h-56 w-full border-0" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
                    <div v-else class="flex h-56 items-center justify-center px-6 text-center text-sm text-mute">Map preview appears here</div>
                </div>
            </div>
            <label class="field">Coverage areas <span class="text-xs text-mute">One barangay or town per line</span>
                <textarea v-model="form.coverage" class="input" rows="4" placeholder="Poblacion&#10;San Emmanuel&#10;New Isabela"></textarea>
                <span v-if="form.errors.coverage" class="text-red-300">{{ form.errors.coverage }}</span>
            </label>
            <label class="flex items-center gap-2.5 text-sm text-soft">
                <input v-model="form.is_active" type="checkbox" class="h-4 w-4 accent-gold" />
                Show this branch on the website
            </label>

            <fieldset class="flex flex-col gap-3">
                <legend class="mb-2 text-sm font-semibold text-white">Available at this branch</legend>
                <div class="grid grid-cols-1 gap-3 lg:grid-cols-2">
                    <div v-for="s in catalog" :key="s.id" class="rounded-xl border border-navy-600 bg-navy-950 p-4">
                        <label class="flex items-center gap-2.5 font-semibold text-white">
                            <input
                                type="checkbox"
                                class="h-4 w-4 accent-gold"
                                :checked="form.service_ids.includes(s.id)"
                                @change="toggleService(s, $event.target.checked)"
                            />
                            {{ s.name }}
                        </label>
                        <div v-if="s.plans.length" class="mt-3 grid grid-cols-1 gap-1.5 pl-6 sm:grid-cols-2">
                            <label v-for="p in s.plans" :key="p.id" class="flex items-center gap-2 text-sm text-soft">
                                <input
                                    type="checkbox"
                                    class="h-4 w-4 accent-gold"
                                    :checked="form.plan_ids.includes(p.id)"
                                    @change="togglePlan(s, p, $event.target.checked)"
                                />
                                {{ p.speed }} <span class="text-mute">· {{ peso(p.price, false) }}</span>
                            </label>
                        </div>
                        <p v-else class="mt-2 pl-6 text-xs text-mute">No plans yet. Customers will be asked to call the branch.</p>
                    </div>
                </div>
            </fieldset>

            <div class="flex gap-2.5">
                <button type="submit" class="btn-gold" :disabled="form.processing">Save branch</button>
                <button type="button" class="btn-ghost" @click="close">Cancel</button>
            </div>
        </form>

        <div class="grid grid-cols-1 gap-3.5 md:grid-cols-2 xl:grid-cols-3">
            <div v-for="b in branches" :key="b.id" class="card flex flex-col gap-2.5 p-5">
                <div class="flex items-start justify-between gap-3">
                    <h2 class="text-lg font-bold text-white">{{ b.name }}</h2>
                    <span
                        class="rounded-full px-2.5 py-1 text-xs font-semibold whitespace-nowrap"
                        :class="b.is_active ? 'bg-emerald-950 text-emerald-300' : 'bg-navy-700 text-mute'"
                    >{{ b.is_active ? 'Live' : 'Hidden' }}</span>
                </div>
                <p v-if="b.phone" class="text-sm text-gold">{{ b.phone }}</p>
                <p v-if="b.address" class="text-sm text-soft">{{ b.address }}</p>
                <p class="text-xs" :class="b.map_location ? 'text-emerald-300' : 'text-mute'">{{ b.map_location ? 'Map pin set' : 'Map uses the address' }}</p>
                <p class="text-xs text-mute">{{ summary(b) }} · {{ b.inquiries_count }} inquiries</p>
                <p v-if="b.coverage_list.length" class="text-xs text-mute">Covers: {{ b.coverage_list.join(', ') }}</p>
                <p class="text-xs text-mute">Link: <span class="font-mono text-soft">/?branch={{ b.slug }}</span></p>
                <div class="mt-1 flex gap-1.5">
                    <button type="button" class="btn-sm" @click="openEdit(b)">Edit</button>
                    <button type="button" class="btn-sm" @click="toggle(b)">{{ b.is_active ? 'Hide' : 'Show' }}</button>
                    <button type="button" class="btn-sm-danger" @click="destroy(b)">Delete</button>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
