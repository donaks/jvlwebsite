<script setup>
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { switchBranch } from '../stores/site';

const page = usePage();
const branches = computed(() => page.props.branches || []);
const current = computed(() => page.props.branch?.slug);
</script>

<template>
    <div v-if="branches.length > 1" class="-mx-5 overflow-x-auto px-5 md:mx-0 md:px-0">
        <div role="tablist" aria-label="Branches" class="flex w-max gap-2 border-b border-navy-700">
            <button
                v-for="b in branches"
                :key="b.slug"
                type="button"
                role="tab"
                :aria-selected="b.slug === current"
                class="-mb-px flex min-h-12 items-center gap-2 border-b-2 px-4 font-semibold whitespace-nowrap transition"
                :class="b.slug === current ? 'border-gold text-white' : 'border-transparent text-mute hover:text-white'"
                @click="b.slug !== current && switchBranch(b.slug)"
            >
                <svg aria-hidden="true" width="15" height="15" viewBox="0 0 24 24" fill="none" :stroke="b.slug === current ? '#FFC23D' : 'currentColor'" stroke-width="2.2"><path d="M12 21s-7-6.1-7-11.5A7 7 0 0 1 19 9.5C19 14.9 12 21 12 21z" /><circle cx="12" cy="9.5" r="2.5" /></svg>
                {{ b.name }}
            </button>
        </div>
    </div>
</template>
