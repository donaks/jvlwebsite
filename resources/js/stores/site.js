import { router } from '@inertiajs/vue3';
import { reactive } from 'vue';

/**
 * Shared UI state for the public website (lives across page visits).
 */
export const ui = reactive({
    locationOpen: false,
    applyOpen: false,
    applyMode: 'apply',     // apply | coverage
    applyPlan: null,
    areaHint: '',
    area: null,             // chosen barangay (label only)
});

const AREA_KEY = 'jvlstar-area';
const SEEN_KEY = 'jvlstar-location-seen';

export function loadArea(branchSlug) {
    try {
        const saved = JSON.parse(localStorage.getItem(AREA_KEY) || 'null');
        ui.area = saved && saved.branch === branchSlug ? saved.area : null;
    } catch (e) {
        ui.area = null;
    }
}

export function locationSeen() {
    try { return !!localStorage.getItem(SEEN_KEY); } catch (e) { return true; }
}

export function markLocationSeen() {
    try { localStorage.setItem(SEEN_KEY, '1'); } catch (e) {}
}

/** Switch branch on the current page; the server remembers it for the other pages. */
export function switchBranch(slug, area = null, options = {}) {
    try { localStorage.setItem(AREA_KEY, JSON.stringify({ branch: slug, area })); } catch (e) {}
    ui.area = area;
    markLocationSeen();
    router.get(options.path ?? window.location.pathname, { branch: slug }, { preserveScroll: true, ...options });
}

export function openLocation() {
    ui.locationOpen = true;
}

export function openApply(plan = null, serviceLabel = '') {
    ui.applyMode = 'apply';
    ui.applyPlan = plan ? { ...plan, service: serviceLabel || plan.service || '' } : null;
    ui.applyOpen = true;
}

export function openCoverage(query = '') {
    ui.locationOpen = false;
    ui.applyMode = 'coverage';
    ui.applyPlan = null;
    ui.areaHint = typeof query === 'string' ? query : '';
    ui.applyOpen = true;
}
