<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import AdminLayout from '../../Layouts/AdminLayout.vue';

const props = defineProps({
    inquiries: { type: Object, required: true },   // Laravel paginator
    statuses: { type: Array, required: true },
    status: { type: String, default: null },
    newCount: { type: Number, default: 0 },
    branches: { type: Array, default: () => [] },
    branch: { type: Number, default: null },
});

function filterBy(status, branch) {
    const q = {};
    if (status) q.status = status;
    if (branch) q.branch = branch;
    router.get('/admin/inquiries', q, { preserveState: true, preserveScroll: true });
}
const setStatusFilter = (s) => filterBy(s, props.branch);

function updateStatus(inq, value) {
    router.patch(`/admin/inquiries/${inq.id}`, { status: value }, { preserveScroll: true });
}

function destroy(inq) {
    if (confirm(`Delete the inquiry from ${inq.name}?`)) {
        router.delete(`/admin/inquiries/${inq.id}`, { preserveScroll: true });
    }
}

const label = (s) => s.charAt(0).toUpperCase() + s.slice(1);
</script>

<template>
    <Head title="Inquiries" />
    <AdminLayout>
        <div>
            <h1 class="text-3xl font-bold text-white">Inquiries</h1>
            <p class="mt-1 text-sm text-mute">Requests sent from the website's "Get this plan" form · {{ newCount }} new</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <select
                v-if="branches.length > 1"
                :value="branch ?? ''"
                class="input w-auto py-2"
                aria-label="Branch"
                @change="filterBy(status, $event.target.value ? Number($event.target.value) : null)"
            >
                <option value="">All branches</option>
                <option v-for="b in branches" :key="b.id" :value="b.id">{{ b.name }}</option>
            </select>
            <button
                v-for="s in [null, ...statuses]"
                :key="s ?? 'all'"
                type="button"
                class="min-h-10 rounded-full border px-4 py-1.5 text-sm font-semibold"
                :class="s === status ? 'border-white bg-white text-ink' : 'border-navy-500 text-soft hover:border-soft'"
                @click="setStatusFilter(s)"
            >
                {{ s ? label(s) : 'All' }}
            </button>
        </div>

        <div class="overflow-x-auto rounded-xl border border-navy-600">
            <table class="w-full min-w-[900px] text-left text-sm">
                <thead class="bg-navy-750 text-mute">
                    <tr>
                        <th class="px-4 py-3 font-semibold">Received</th>
                        <th class="px-4 py-3 font-semibold">Branch</th>
                        <th class="px-4 py-3 font-semibold">Customer</th>
                        <th class="px-4 py-3 font-semibold">Address</th>
                        <th class="px-4 py-3 font-semibold">Plan</th>
                        <th class="px-4 py-3 font-semibold">Status</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="inq in inquiries.data" :key="inq.id" class="border-t border-navy-700 align-top">
                        <td class="px-4 py-3 whitespace-nowrap text-mute">{{ inq.created_at }}</td>
                        <td class="px-4 py-3 text-soft">{{ inq.branch || '—' }}</td>
                        <td class="px-4 py-3">
                            <div class="font-semibold text-white">{{ inq.name }}</div>
                            <a :href="`tel:${inq.phone}`" class="text-gold">{{ inq.phone }}</a>
                            <div v-if="inq.email" class="text-mute">{{ inq.email }}</div>
                            <div v-if="inq.message" class="mt-1 max-w-xs text-soft">“{{ inq.message }}”</div>
                        </td>
                        <td class="px-4 py-3 text-soft">{{ inq.address }}</td>
                        <td class="px-4 py-3">{{ inq.plan || '—' }}</td>
                        <td class="px-4 py-3">
                            <label class="sr-only" :for="`status-${inq.id}`">Status</label>
                            <select :id="`status-${inq.id}`" :value="inq.status" class="input py-1.5" @change="updateStatus(inq, $event.target.value)">
                                <option v-for="s in statuses" :key="s" :value="s">{{ label(s) }}</option>
                            </select>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <button type="button" class="btn-sm-danger" @click="destroy(inq)">Delete</button>
                        </td>
                    </tr>
                    <tr v-if="!inquiries.data.length">
                        <td colspan="7" class="px-4 py-8 text-center text-mute">No inquiries yet.</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <nav v-if="inquiries.last_page > 1" class="flex flex-wrap gap-1.5" aria-label="Pages">
            <template v-for="link in inquiries.links" :key="link.label">
                <Link
                    v-if="link.url"
                    :href="link.url"
                    preserve-scroll
                    class="rounded-md border px-3 py-1.5 text-sm"
                    :class="link.active ? 'border-gold text-gold' : 'border-navy-500 text-soft'"
                ><span v-html="link.label"></span></Link>
                <span v-else class="rounded-md border border-navy-700 px-3 py-1.5 text-sm text-navy-500" v-html="link.label"></span>
            </template>
        </nav>
    </AdminLayout>
</template>
