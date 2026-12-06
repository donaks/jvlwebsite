<script setup>
import { computed, nextTick, ref, watch } from 'vue';

/**
 * "Where's the installation?" bottom sheet.
 * Lists coverage areas from every branch; if no branch has areas yet, lists the branches.
 */
const props = defineProps({
    open: { type: Boolean, default: false },
    areas: { type: Array, default: () => [] },   // [{ slug, name, areas: [] }]
    currentSlug: { type: String, default: null },
});
const emit = defineEmits(['pick', 'skip', 'not-listed', 'close']);

const query = ref('');
const input = ref(null);

watch(() => props.open, async (v) => {
    if (v) {
        query.value = '';
        await nextTick();
        input.value?.focus();
    }
});

const hasAreas = computed(() => props.areas.some((b) => b.areas.length));

// Every branch is always pickable by name; branches with coverage areas also list their barangays.
const branchGroup = computed(() => {
    const q = query.value.trim().toLowerCase();
    return {
        slug: '__branches',
        name: props.areas.length > 1 ? 'Branches' : 'Branch',
        items: props.areas
            .filter((b) => !q || b.name.toLowerCase().includes(q))
            .map((b) => ({ label: `${b.name} branch`, branch: b.slug, area: null, current: b.slug === props.currentSlug })),
    };
});

const groups = computed(() => {
    const q = query.value.trim().toLowerCase();
    const areaGroups = props.areas
        .map((b) => ({
            slug: b.slug,
            name: `${b.name} branch · barangays`,
            items: b.areas
                .filter((a) => !q || a.toLowerCase().includes(q))
                .map((a) => ({ label: a, branch: b.slug, area: a, current: false })),
        }))
        .filter((g) => g.items.length);
    // While typing, show matching barangays first; otherwise branches first.
    const list = q ? [...areaGroups, branchGroup.value] : [branchGroup.value, ...areaGroups];
    return list.filter((g) => g.items.length);
});

const noMatches = computed(() => groups.value.every((g) => !g.items.length));
</script>

<template>
    <Teleport to="body">
        <Transition enter-from-class="opacity-0" leave-to-class="opacity-0" enter-active-class="transition" leave-active-class="transition">
            <div v-if="open" class="fixed inset-0 z-50 flex items-end justify-center bg-[#030818]/70 md:items-center" @click.self="emit('close')">
                <div
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="loc-title"
                    class="flex max-h-[90vh] w-full max-w-lg flex-col gap-4 rounded-t-3xl bg-navy-800 px-5 pt-3 pb-6 shadow-2xl md:rounded-3xl md:p-7"
                    @keydown.esc="emit('close')"
                >
                    <span aria-hidden="true" class="mx-auto h-1 w-10 rounded bg-navy-500 md:hidden"></span>
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h2 id="loc-title" class="text-2xl font-bold text-white">Where's the installation?</h2>
                            <p class="mt-1 text-sm text-soft">We'll show the plans, prices and phone number for your area.</p>
                        </div>
                        <button type="button" aria-label="Close" class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full border border-navy-500 text-soft hover:text-white" @click="emit('close')">×</button>
                    </div>

                    <label class="flex items-center gap-2.5 rounded-xl border-2 border-gold bg-navy-950 px-3.5 py-3">
                        <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#9fb0d4" stroke-width="2"><circle cx="11" cy="11" r="7" /><path d="M20 20l-3.5-3.5" /></svg>
                        <span class="sr-only">Barangay or town</span>
                        <input ref="input" v-model="query" class="flex-1 bg-transparent text-base text-white outline-none placeholder:text-navy-500" :placeholder="hasAreas ? 'Type your barangay or town' : 'Type your town'" />
                        <button v-if="query" type="button" class="text-sm text-mute" @click="query = ''">Clear</button>
                    </label>

                    <div class="-mx-1 flex flex-col gap-4 overflow-y-auto px-1">
                        <div v-for="g in groups" :key="g.slug ?? 'branches'" class="flex flex-col gap-2">
                            <span class="text-xs font-semibold tracking-wider text-mute uppercase">{{ g.name }}</span>
                            <button
                                v-for="item in g.items"
                                :key="g.slug + item.label"
                                type="button"
                                class="flex min-h-12 items-center gap-3 rounded-xl border px-3.5 py-3 text-left text-[15px] text-white transition"
                                :class="item.current ? 'border-brand bg-royal' : 'border-navy-600 bg-navy-850 hover:border-brand'"
                                @click="emit('pick', { branch: item.branch, area: item.area })"
                            >
                                <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#FFC23D" stroke-width="2"><path d="M12 21s-7-6.1-7-11.5A7 7 0 0 1 19 9.5C19 14.9 12 21 12 21z" /><circle cx="12" cy="9.5" r="2.5" /></svg>
                                <span class="flex-1">{{ item.label }}</span>
                                <span v-if="item.area" class="text-xs text-[#A9C6FF]">Fiber available</span>
                            </button>
                        </div>
                        <p v-if="noMatches" class="rounded-xl bg-navy-850 px-4 py-3 text-sm text-soft">No match for “{{ query }}”.</p>
                    </div>

                    <div class="flex flex-col gap-2.5 border-t border-navy-700 pt-4">
                        <p class="text-sm text-soft">
                            Not on the list?
                            <button type="button" class="font-semibold text-gold underline" @click="emit('not-listed', query)">Leave your number</button>
                            and we'll tell you when fiber reaches your area.
                        </p>
                        <button type="button" class="btn-ghost" @click="emit('skip')">Skip, show all plans</button>
                    </div>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>
