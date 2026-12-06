<script setup>
import { useForm } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import { peso } from '../utils/format';

/**
 * Quick apply / coverage request sheet.
 * The customer confirms their branch and barangay here, and we check
 * that the chosen plan is offered at that branch.
 */
const props = defineProps({
    open: { type: Boolean, default: false },
    mode: { type: String, default: 'apply' },          // apply | coverage
    plan: { type: Object, default: null },             // plan picked from a card (optional)
    catalog: { type: Array, default: () => [] },       // every plan: [{ id, service, speed, price }]
    branches: { type: Array, default: () => [] },      // [{ id, slug, name, coverage: [], plan_ids: [] }]
    branch: { type: Object, default: null },           // branch the site is showing
    area: { type: String, default: null },             // barangay picked earlier, if any
    areaHint: { type: String, default: '' },
    messengerUrl: { type: String, default: '' },
});
const emit = defineEmits(['close']);

const OTHER = '__other';
const done = ref(false);
const form = useForm({ name: '', phone: '', landmark: '', plan_id: '', branch_slug: '', barangay: '', barangay_other: '' });

const isCoverage = computed(() => props.mode === 'coverage');
const title = computed(() => (isCoverage.value ? 'Request coverage' : 'Apply in 30 seconds'));

const selectedBranch = computed(() => props.branches.find((b) => b.slug === form.branch_slug) ?? null);
const selectedPlan = computed(() => props.catalog.find((p) => p.id === Number(form.plan_id)) ?? null);
const offers = (b, planId) => !!b && (b.plan_ids || []).includes(Number(planId));

// Branches that offer the chosen plan (for the "available at" hint)
const branchesWithPlan = computed(() => (selectedPlan.value ? props.branches.filter((b) => offers(b, selectedPlan.value.id)) : []));
const planUnavailable = computed(() => !isCoverage.value && selectedPlan.value && selectedBranch.value && !offers(selectedBranch.value, selectedPlan.value.id));

// Plans offered at the chosen branch (for the plan dropdown)
const plansAtBranch = computed(() => {
    const ids = selectedBranch.value?.plan_ids;
    const list = ids ? props.catalog.filter((p) => ids.includes(p.id)) : props.catalog;
    return list.map((p) => ({ id: p.id, label: `${p.service} · ${p.speed} — ${peso(p.price, false)}/mo` }));
});

// Barangays of the chosen branch
const barangays = computed(() => selectedBranch.value?.coverage || []);
const barangayText = computed(() => {
    if (form.barangay && form.barangay !== OTHER) return form.barangay;
    return form.barangay_other.trim();
});

watch(() => props.open, (v) => {
    if (!v) return;
    done.value = false;
    form.clearErrors();
    form.name = form.name || '';
    form.plan_id = props.plan?.id ?? '';
    form.landmark = '';
    form.barangay_other = isCoverage.value ? props.areaHint : '';

    // Default branch: the one the site is showing, unless it doesn't offer the chosen plan
    let start = props.branch?.slug ?? props.branches[0]?.slug ?? '';
    if (props.plan && !offers(props.branches.find((b) => b.slug === start), props.plan.id)) {
        start = props.branches.find((b) => offers(b, props.plan.id))?.slug ?? start;
    }
    form.branch_slug = start;
    setDefaultBarangay();
});

function setDefaultBarangay() {
    const list = barangays.value;
    if (props.area && list.includes(props.area) && form.branch_slug === props.branch?.slug) form.barangay = props.area;
    else form.barangay = list.length ? '' : OTHER;
}

function chooseBranch(slug) {
    form.branch_slug = slug;
    setDefaultBarangay();
}

watch(() => form.branch_slug, () => {
    // Keep the plan dropdown valid when no specific plan card was used
    if (!props.plan && form.plan_id && !offers(selectedBranch.value, form.plan_id)) form.plan_id = '';
});

const canSubmit = computed(() => !form.processing && !planUnavailable.value && (!isCoverage.value || barangayText.value || form.landmark));

function submit() {
    if (!canSubmit.value) return;
    form.transform((d) => {
        const b = selectedBranch.value;
        const address = [d.landmark, barangayText.value, b?.name].filter(Boolean).join(', ') || null;
        return {
            name: d.name,
            phone: d.phone,
            address,
            plan_id: isCoverage.value ? null : (d.plan_id || null),
            branch_id: b?.id ?? null,
            message: isCoverage.value
                ? 'Coverage request: area not listed on the website.'
                : (form.barangay === OTHER && barangayText.value ? `Barangay not in the coverage list: ${barangayText.value}` : null),
        };
    }).post('/inquiries', {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => {
            done.value = true;
            form.reset();
        },
    });
}
</script>

<template>
    <Teleport to="body">
        <Transition enter-from-class="opacity-0" leave-to-class="opacity-0" enter-active-class="transition" leave-active-class="transition">
            <div v-if="open" class="fixed inset-0 z-50 flex items-end justify-center bg-overlay/70 md:items-center" @click.self="emit('close')">
                <div
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="apply-title"
                    class="flex max-h-[92vh] w-full max-w-lg flex-col gap-4 overflow-y-auto rounded-t-3xl bg-navy-800 px-5 pt-3 pb-6 shadow-2xl md:rounded-3xl md:p-7"
                    @keydown.esc="emit('close')"
                >
                    <span aria-hidden="true" class="mx-auto h-1 w-10 rounded bg-navy-500 md:hidden"></span>
                    <div class="flex items-center justify-between gap-3">
                        <h2 id="apply-title" class="text-2xl font-bold text-white">{{ done ? 'Thank you!' : title }}</h2>
                        <button type="button" aria-label="Close" class="flex h-9 w-9 items-center justify-center rounded-full border border-navy-500 text-soft hover:text-white" @click="emit('close')">×</button>
                    </div>

                    <!-- Thank-you state -->
                    <template v-if="done">
                        <div class="flex flex-col items-center gap-3 rounded-2xl bg-navy-850 px-6 py-8 text-center">
                            <svg aria-hidden="true" width="44" height="44" viewBox="0 0 24 24" fill="none" stroke="#5fe39a" stroke-width="2"><circle cx="12" cy="12" r="9" /><path d="M8 12.5l2.5 2.5L16 9.5" /></svg>
                            <p class="text-lg font-semibold text-white">{{ isCoverage ? 'We got your request.' : 'Your application was sent.' }}</p>
                            <p class="text-soft">
                                {{ isCoverage
                                    ? "We'll contact you when fiber is available in your area."
                                    : 'Our team will call you to confirm coverage and schedule your free installation.' }}
                            </p>
                        </div>
                        <button type="button" class="btn-gold" @click="emit('close')">Done</button>
                    </template>

                    <form v-else class="flex flex-col gap-4" @submit.prevent="submit">
                        <!-- 1. Where -->
                        <fieldset class="flex flex-col gap-3">
                            <legend class="mb-2 text-sm font-semibold text-white">Where will we install?</legend>

                            <div v-if="branches.length > 1" class="flex flex-col gap-1.5">
                                <span class="text-sm text-soft">Branch</span>
                                <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                                    <button
                                        v-for="b in branches"
                                        :key="b.slug"
                                        type="button"
                                        class="flex min-h-12 items-center gap-2.5 rounded-xl border px-3.5 py-2.5 text-left transition"
                                        :class="b.slug === form.branch_slug ? 'border-gold bg-royal text-white' : 'border-navy-600 bg-navy-950 text-soft hover:border-navy-500'"
                                        :aria-pressed="b.slug === form.branch_slug"
                                        @click="chooseBranch(b.slug)"
                                    >
                                        <span class="flex-1">
                                            <span class="block font-semibold">{{ b.name }}</span>
                                            <span v-if="!isCoverage && selectedPlan" class="block text-xs" :class="offers(b, selectedPlan.id) ? 'text-emerald-300' : 'text-mute'">
                                                {{ offers(b, selectedPlan.id) ? '✓ Plan available' : 'Plan not offered here' }}
                                            </span>
                                        </span>
                                    </button>
                                </div>
                            </div>

                            <label v-if="barangays.length" class="field">Barangay
                                <select v-model="form.barangay" class="input" :required="!isCoverage">
                                    <option value="" disabled>Choose your barangay</option>
                                    <option v-for="a in barangays" :key="a" :value="a">{{ a }}</option>
                                    <option :value="OTHER">Other / not on this list</option>
                                </select>
                            </label>
                            <label v-if="!barangays.length || form.barangay === OTHER" class="field">
                                {{ barangays.length ? 'Type your barangay' : 'Barangay / town' }}
                                <input v-model="form.barangay_other" class="input" placeholder="e.g. Barangay ___, Tacurong" :required="isCoverage && !form.landmark" />
                            </label>
                            <p v-if="!isCoverage && barangays.length && form.barangay === OTHER" class="rounded-lg bg-navy-950 px-3 py-2 text-xs text-soft">
                                Your area isn't on our coverage list yet. Send this anyway and we'll check if we can reach you.
                            </p>
                        </fieldset>

                        <!-- 2. Plan -->
                        <template v-if="!isCoverage">
                            <div v-if="plan && selectedPlan" class="flex items-center justify-between gap-3 rounded-2xl px-4 py-3.5" :class="planUnavailable ? 'bg-navy-950 ring-1 ring-red-400/60' : 'bg-royal'">
                                <div>
                                    <div class="text-xs font-semibold text-sky">YOUR PLAN</div>
                                    <div class="font-bold text-white">{{ selectedPlan.service }} · {{ selectedPlan.speed }}</div>
                                </div>
                                <div class="text-right text-lg font-bold text-gold">{{ peso(selectedPlan.price, false) }}<span class="block text-xs font-medium text-pale">per month</span></div>
                            </div>

                            <!-- Not offered at this branch -->
                            <div v-if="planUnavailable" role="alert" class="flex flex-col gap-3 rounded-xl bg-red-950 px-4 py-3.5 text-sm text-red-200">
                                <p>
                                    <b class="text-white">{{ selectedPlan.service }} {{ selectedPlan.speed }}</b> isn't offered at the
                                    <b class="text-white">{{ selectedBranch.name }}</b> branch.
                                </p>
                                <div v-if="branchesWithPlan.length" class="flex flex-wrap items-center gap-2">
                                    <span>Available at:</span>
                                    <button v-for="b in branchesWithPlan" :key="b.slug" type="button" class="btn-sm" @click="chooseBranch(b.slug)">{{ b.name }}</button>
                                </div>
                                <label v-if="plansAtBranch.length" class="field text-red-100">Or choose a plan offered in {{ selectedBranch.name }}
                                    <select v-model="form.plan_id" class="input">
                                        <option v-for="o in plansAtBranch" :key="o.id" :value="o.id">{{ o.label }}</option>
                                    </select>
                                </label>
                            </div>

                            <label v-if="!plan" class="field">Plan
                                <select v-model="form.plan_id" class="input">
                                    <option value="">Not sure yet, help me choose</option>
                                    <option v-for="o in plansAtBranch" :key="o.id" :value="o.id">{{ o.label }}</option>
                                </select>
                                <span v-if="selectedBranch && branches.length > 1" class="text-xs text-mute">Showing plans offered in {{ selectedBranch.name }}.</span>
                            </label>
                        </template>

                        <!-- 3. Contact -->
                        <label class="field">Your name
                            <input v-model="form.name" class="input" autocomplete="name" required />
                            <span v-if="form.errors.name" class="text-red-300">{{ form.errors.name }}</span>
                        </label>
                        <label class="field">Mobile number
                            <input v-model="form.phone" class="input" type="tel" inputmode="tel" autocomplete="tel" placeholder="09XX XXX XXXX" required />
                            <span v-if="form.errors.phone" class="text-red-300">{{ form.errors.phone }}</span>
                        </label>
                        <label class="field">Street or landmark <span class="text-xs text-mute">Optional, helps our technician find you</span>
                            <input v-model="form.landmark" class="input" placeholder="e.g. Purok 3, near the barangay hall" />
                            <span v-if="form.errors.address" class="text-red-300">{{ form.errors.address }}</span>
                        </label>

                        <button type="submit" class="btn-gold text-base" :disabled="!canSubmit">
                            {{ form.processing ? 'Sending…' : isCoverage ? 'Send request' : 'Send application' }}
                        </button>
                        <p v-if="!isCoverage" class="text-center text-sm text-soft">
                            Our team will call you to confirm coverage and schedule your <b class="text-white">free installation</b>.
                        </p>

                        <template v-if="messengerUrl">
                            <div class="flex items-center gap-2.5 text-sm text-mute"><span class="h-px flex-1 bg-navy-600"></span>or<span class="h-px flex-1 bg-navy-600"></span></div>
                            <a :href="messengerUrl" target="_blank" rel="noopener" class="flex min-h-11 items-center justify-center gap-2 rounded-xl border border-brand px-4 py-3 font-semibold text-white hover:bg-brand/10">
                                <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#2F80FF" stroke-width="2"><path d="M12 3C7 3 3 6.7 3 11.3c0 2.6 1.3 4.9 3.4 6.4V21l3.1-1.7c.8.2 1.6.3 2.5.3 5 0 9-3.7 9-8.3S17 3 12 3z" /><path d="M7.5 13l3-3 2.5 2 3.5-3" /></svg>
                                Send us a message on Messenger
                            </a>
                        </template>
                    </form>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>
