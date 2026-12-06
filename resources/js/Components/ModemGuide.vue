<script setup>
import { computed, ref } from 'vue';

/**
 * Illustrated fiber modem (ONU) guide: front lights + back ports, with common situations.
 * Generic drawing; light names follow typical GPON modems (POWER, PON, LOS, LAN, Wi-Fi).
 */
const states = {
    normal: {
        label: 'Working normally',
        lights: { power: 'green', pon: 'green', los: 'off', lan: 'blink', wifi: 'blink' },
        title: 'Everything looks good',
        text: 'POWER and PON are steady green and LOS is off. If the internet is still slow, restart the router and run a speed test.',
        tone: 'ok',
    },
    los: {
        label: 'No internet',
        lights: { power: 'green', pon: 'off', los: 'red', lan: 'blink', wifi: 'blink' },
        title: 'Red LOS light: fiber signal lost',
        text: 'Check that the green fiber cable is firmly plugged in and not bent or cut. If LOS stays red after a restart, call us. It usually needs a technician.',
        tone: 'bad',
    },
    power: {
        label: 'No lights',
        lights: { power: 'off', pon: 'off', los: 'off', lan: 'off', wifi: 'off' },
        title: 'No lights: no power',
        text: 'Check the power adapter at the outlet and at the back of the modem, and press the power button. Try another outlet.',
        tone: 'warn',
    },
};

const state = ref('normal');
const current = computed(() => states[state.value]);

const lightDefs = [
    { key: 'power', label: 'POWER' },
    { key: 'pon', label: 'PON' },
    { key: 'los', label: 'LOS' },
    { key: 'lan', label: 'LAN' },
    { key: 'wifi', label: 'Wi‑Fi' },
];
const colors = { green: '#34d399', red: '#f87171', off: '#2a3b66', blink: '#34d399' };
const lights = computed(() => lightDefs.map((l, i) => {
    const s = current.value.lights[l.key];
    return { ...l, x: 70 + i * 70, color: colors[s], on: s !== 'off', blink: s === 'blink', red: s === 'red' };
}));

const legend = [
    { name: 'POWER', good: 'Steady green', meaning: 'The modem has power.' },
    { name: 'PON', good: 'Steady green', meaning: 'Connected to the JVL Star fiber network.' },
    { name: 'LOS', good: 'Off', meaning: 'Red or blinking red means the fiber signal is lost. Call us.' },
    { name: 'LAN / Wi‑Fi', good: 'Blinking', meaning: 'Devices are connected and data is moving.' },
];
</script>

<template>
    <div class="card flex flex-col gap-6 p-6 md:p-8">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h3 class="text-2xl font-bold text-white">Know your modem</h3>
                <p class="mt-1 text-sm text-soft">Check the lights on the front and the cables at the back. Your modem may look a little different.</p>
            </div>
            <div role="tablist" aria-label="Modem situation" class="flex flex-wrap gap-1 rounded-xl border border-navy-600 bg-navy-950 p-1">
                <button
                    v-for="(s, key) in states"
                    :key="key"
                    type="button"
                    role="tab"
                    :aria-selected="state === key"
                    class="min-h-10 rounded-lg px-3.5 text-sm font-semibold transition"
                    :class="state === key ? 'bg-gold text-ink' : 'text-soft hover:text-white'"
                    @click="state = key"
                >{{ s.label }}</button>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <!-- FRONT: lights -->
            <figure class="flex flex-col gap-2">
                <figcaption class="text-xs font-semibold tracking-wider text-mute uppercase">Front · status lights</figcaption>
                <svg viewBox="0 0 420 200" class="w-full" role="img" :aria-label="'Modem front panel: ' + current.title">
                    <!-- antennas -->
                    <rect x="78" y="10" width="10" height="70" rx="5" fill="#cfd8ea" />
                    <rect x="332" y="10" width="10" height="70" rx="5" fill="#cfd8ea" />
                    <!-- body -->
                    <rect x="20" y="70" width="380" height="100" rx="18" fill="#f4f7fc" />
                    <rect x="20" y="150" width="380" height="20" rx="10" fill="#dbe3f1" />
                    <text x="40" y="98" font-family="Inter, sans-serif" font-size="12" font-weight="700" fill="#123a9c">FIBER MODEM</text>
                    <!-- lights -->
                    <g v-for="l in lights" :key="l.key">
                        <circle v-if="l.on" :cx="l.x" cy="124" r="13" :fill="l.color" opacity="0.25">
                            <animate v-if="l.blink" attributeName="opacity" values="0.35;0;0.35" dur="0.9s" repeatCount="indefinite" />
                            <animate v-if="l.red" attributeName="opacity" values="0.45;0.1;0.45" dur="1.4s" repeatCount="indefinite" />
                        </circle>
                        <circle :cx="l.x" cy="124" r="6.5" :fill="l.color" :stroke="l.on ? 'none' : '#9aa8c4'" stroke-width="1">
                            <animate v-if="l.blink" attributeName="opacity" values="1;0.25;1" dur="0.9s" repeatCount="indefinite" />
                        </circle>
                        <text :x="l.x" y="146" text-anchor="middle" font-family="Inter, sans-serif" font-size="10.5" font-weight="700" fill="#33415c">{{ l.label }}</text>
                    </g>
                </svg>
            </figure>

            <!-- BACK: ports + cables -->
            <figure class="flex flex-col gap-2">
                <figcaption class="text-xs font-semibold tracking-wider text-mute uppercase">Back · cables to check</figcaption>
                <svg viewBox="0 0 420 200" class="w-full" role="img" aria-label="Modem back panel: green fiber cable in the FIBER port, power adapter in the POWER port, LAN ports for wired devices">
                    <rect x="20" y="40" width="380" height="80" rx="16" fill="#f4f7fc" />
                    <!-- fiber port + cable -->
                    <rect x="44" y="64" width="34" height="30" rx="4" fill="#1f2a44" />
                    <rect x="50" y="70" width="22" height="18" rx="3" :fill="state === 'los' ? '#f87171' : '#22c55e'" />
                    <path d="M61 94 C61 140 40 150 40 190" fill="none" :stroke="state === 'los' ? '#f87171' : '#facc15'" stroke-width="6" stroke-linecap="round" :stroke-dasharray="state === 'los' ? '10 8' : 'none'" />
                    <text x="61" y="58" text-anchor="middle" font-family="Inter, sans-serif" font-size="10.5" font-weight="700" fill="#33415c">FIBER</text>
                    <!-- LAN ports -->
                    <g v-for="i in 4" :key="i">
                        <rect :x="102 + (i - 1) * 40" y="66" width="30" height="26" rx="3" fill="#1f2a44" />
                        <rect :x="108 + (i - 1) * 40" y="72" width="18" height="10" rx="1.5" fill="#3b4a6b" />
                    </g>
                    <text x="200" y="58" text-anchor="middle" font-family="Inter, sans-serif" font-size="10.5" font-weight="700" fill="#33415c">LAN 1–4</text>
                    <path d="M117 92 C117 140 150 150 150 190" fill="none" stroke="#60a5fa" stroke-width="5" stroke-linecap="round" />
                    <!-- power button + port + cable -->
                    <circle cx="290" cy="79" r="11" fill="#1f2a44" />
                    <circle cx="290" cy="79" r="5" fill="none" stroke="#cfd8ea" stroke-width="1.6" />
                    <text x="290" y="58" text-anchor="middle" font-family="Inter, sans-serif" font-size="10.5" font-weight="700" fill="#33415c">ON/OFF</text>
                    <circle cx="350" cy="79" r="12" fill="#1f2a44" />
                    <circle cx="350" cy="79" r="4" fill="#9aa8c4" />
                    <text x="350" y="58" text-anchor="middle" font-family="Inter, sans-serif" font-size="10.5" font-weight="700" fill="#33415c">POWER</text>
                    <path d="M350 91 C350 140 380 150 380 190" fill="none" :stroke="state === 'power' ? '#f87171' : '#e5e7eb'" stroke-width="6" stroke-linecap="round" :stroke-dasharray="state === 'power' ? '10 8' : 'none'" />
                    <!-- labels -->
                    <text x="34" y="150" font-family="Inter, sans-serif" font-size="10" fill="#c4d0ea">fiber cable</text>
                    <text x="130" y="168" font-family="Inter, sans-serif" font-size="10" fill="#c4d0ea">to computer / TV</text>
                    <text x="300" y="168" font-family="Inter, sans-serif" font-size="10" fill="#c4d0ea">power adapter</text>
                </svg>
            </figure>
        </div>

        <!-- Situation result -->
        <div
            role="status"
            class="flex items-start gap-3 rounded-xl px-4 py-3.5"
            :class="{
                'bg-emerald-950 text-emerald-200': current.tone === 'ok',
                'bg-red-950 text-red-200': current.tone === 'bad',
                'bg-amber-950 text-amber-200': current.tone === 'warn',
            }"
        >
            <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" class="mt-0.5 shrink-0">
                <circle v-if="current.tone === 'ok'" cx="12" cy="12" r="9" />
                <path v-if="current.tone === 'ok'" d="M8 12.5l2.5 2.5L16 9.5" />
                <path v-else d="M12 3l9 16H3zM12 10v4M12 17h.01" />
            </svg>
            <div>
                <p class="font-semibold text-white">{{ current.title }}</p>
                <p class="text-sm">{{ current.text }}</p>
            </div>
        </div>

        <!-- Light legend -->
        <div class="overflow-x-auto">
            <table class="w-full min-w-[520px] text-left text-sm">
                <thead class="text-mute">
                    <tr><th class="py-2 pr-4 font-semibold">Light</th><th class="py-2 pr-4 font-semibold">When it's working</th><th class="py-2 font-semibold">What it means</th></tr>
                </thead>
                <tbody>
                    <tr v-for="row in legend" :key="row.name" class="border-t border-navy-700">
                        <td class="py-2.5 pr-4 font-semibold text-white">{{ row.name }}</td>
                        <td class="py-2.5 pr-4 text-emerald-300">{{ row.good }}</td>
                        <td class="py-2.5 text-soft">{{ row.meaning }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
