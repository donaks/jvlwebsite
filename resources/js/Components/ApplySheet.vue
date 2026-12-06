<script setup>
import { useForm } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import { peso } from '../utils/format';

/**
 * Quick apply / coverage request sheet.
 * mode "apply": plan is pre-filled (or picked here). mode "coverage": not-covered area request.
 */
const props = defineProps({
    open: { type: Boolean, default: false },
    mode: { type: String, default: 'apply' },          // apply | coverage
    plan: { type: Object, default: null },             // { id, name, speed, price, service }
    planOptions: { type: Array, default: () => [] },   // [{ id, label }]
    branch: { type: Object, default: null },
    area: { type: String, default: null },
    areaHint: { type: String, default: '' },
    messengerUrl: { type: String, default: '' },
});
const emit = defineEmits(['close']);

const done = ref(false);
const form = useForm({ name: '', phone: '', landmark: '', plan_id: '' });

watch(() => props.open, (v) => {
    if (v) {
        done.value = false;
        form.clearErrors();
        form.plan_id = props.plan?.id ?? '';
        form.landmark = props.mode === 'coverage' ? props.areaHint : '';
    }
});

const isCoverage = computed(() => props.mode === 'coverage');
const title = computed(() => (isCoverage.value ? 'Request coverage' : 'Apply in 30 seconds'));

function submit() {
    form.transform((d) => {
        const address = [d.landmark, props.area, props.branch?.name].filter(Boolean).join(', ') || null;
        return {
            name: d.name,
            phone: d.phone,
            address,
            plan_id: isCoverage.value ? null : (d.plan_id || null),
            branch_id: props.branch?.id ?? null,
            message: isCoverage.value ? 'Coverage request: area not listed on the website.' : null,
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
            <div v-if="open" class="fixed inset-0 z-50 flex items-end justify-center bg-[#030818]/70 md:items-center" @click.self="emit('close')">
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
                        <!-- Plan summary / picker -->
                        <div v-if="!isCoverage && plan" class="flex items-center justify-between gap-3 rounded-2xl bg-royal px-4 py-3.5">
                            <div>
                                <div class="text-xs font-semibold text-[#A9C6FF]">YOUR PLAN</div>
                                <div class="font-bold text-white">{{ plan.service }} · {{ plan.speed }}</div>
                                <div class="text-sm text-[#D2DDF7]">
                                    {{ branch ? branch.name + ' branch' : '' }}<template v-if="area"> · {{ area }}</template>
                                </div>
                            </div>
                            <div class="text-right text-lg font-bold text-gold">{{ peso(plan.price, false) }}<span class="block text-xs font-medium text-[#D2DDF7]">per month</span></div>
                        </div>
                        <label v-else-if="!isCoverage" class="field">Plan
                            <select v-model="form.plan_id" class="input">
                                <option value="">Not sure yet, help me choose</option>
                                <option v-for="o in planOptions" :key="o.id" :value="o.id">{{ o.label }}</option>
                            </select>
                        </label>

                        <label class="field">Your name
                            <input v-model="form.name" class="input" autocomplete="name" required />
                            <span v-if="form.errors.name" class="text-red-300">{{ form.errors.name }}</span>
                        </label>
                        <label class="field">Mobile number
                            <input v-model="form.phone" class="input" type="tel" inputmode="tel" autocomplete="tel" placeholder="09XX XXX XXXX" required />
                            <span v-if="form.errors.phone" class="text-red-300">{{ form.errors.phone }}</span>
                        </label>
                        <label class="field">
                            {{ isCoverage ? 'Your barangay / address' : 'Street or landmark' }}
                            <span v-if="!isCoverage" class="text-xs text-mute">Optional, helps our technician find you</span>
                            <input v-model="form.landmark" class="input" :required="isCoverage" :placeholder="isCoverage ? 'e.g. Purok 3, Barangay ___' : 'e.g. near the barangay hall'" />
                            <span v-if="form.errors.address" class="text-red-300">{{ form.errors.address }}</span>
                        </label>

                        <button type="submit" class="btn-gold text-base" :disabled="form.processing">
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
