<script setup>
import { computed, inject, nextTick, onMounted, onScopeDispose, ref, watch } from 'vue';
import { useSaleCamera } from '../composables/useSaleCamera.js';
import SaleReview from '../components/SaleReview.vue';
import { markReceiptArrival } from '../sales/receiptArrival.js';
import { checkoutLines, isStoneSet, normalizeDigits, reviewPiece, stoneSetIssue } from '../sales/reviewPricing.js';

const props = defineProps({ payload: { type: Object, required: true }, token: { type: String, required: true } });
const { tr, language } = inject('locale');
const query = ref('');
const category = ref('');
const purity = ref('');
const page = ref(1);
const rows = ref([]);
const hasMore = ref(false);
const loading = ref(true);
const listError = ref(false);
const listAttempt = ref(0);
const resultsRegion = ref(null);
const draft = ref([]);
const pending = ref(new Set());
const saleRates = ref({});
const rateProblem = ref(false);
const rateLoading = ref(false);
const draftGrades = computed(() => [...new Set(draft.value.map(item => item.grade.id))].sort((a, b) => a - b).join(','));
const rateStamp = ref(0);
const rateDate = ref('');
let request;
let refreshTimer;
let refreshOnFocus;
const dayFormatter = new Intl.DateTimeFormat('en-GB', { timeZone: 'Asia/Yangon', year: 'numeric', month: '2-digit', day: '2-digit' });
const localDay = () => {
    const fields = Object.fromEntries(dayFormatter.formatToParts().map(({ type, value }) => [type, value]));
    return [fields.year, fields.month, fields.day].join('-');
};

function activeRate(id) {
    const rate = saleRates.value[id];
    return rateDate.value === localDay() && rate && (!rate.expiresAt || Date.parse(rate.expiresAt) > rateStamp.value) ? rate : null;
}

const missingRateGrades = computed(() => new Map(draft.value
    .filter(item => !activeRate(item.grade.id)?.amount)
    .map(item => [item.grade.id, item.grade])));

async function checkSaleRates() {
    const grades = draftGrades.value;
    request?.abort();
    if (!grades) {
        request = null;
        saleRates.value = {};
        rateProblem.value = false;
        rateLoading.value = false;
        return;
    }
    const current = new AbortController();
    request = current;
    rateLoading.value = true;
    rateProblem.value = false;
    try {
        const response = await fetch('/sales/rates', {
            method: 'POST', signal: current.signal,
            headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': props.token },
            body: JSON.stringify({ grades: grades.split(',').map(Number) }),
        });
        if (!response.ok) throw new Error('Rate lookup failed');
        const data = await response.json();
        if (data.date !== localDay()) throw new Error('Rate date out of sync');
        if (request !== current || grades !== draftGrades.value) return false;
        rateStamp.value = Date.now();
        rateDate.value = data.date;
        saleRates.value = data.rates;
        return true;
    } catch {
        if (request === current && !current.signal.aborted) {
            rateProblem.value = true;
            saleRates.value = {};
        }
    } finally {
        if (request === current) rateLoading.value = false;
    }
}

watch(draftGrades, () => {
    rateStamp.value = Date.now();
    checkSaleRates();
});
onMounted(() => {
    let day = localDay();
    let checkedAt = 0;
    refreshOnFocus = () => {
        const currentDay = localDay();
        rateStamp.value = Date.now();
        if (day !== currentDay) {
            day = currentDay;
            checkedAt = 0;
            saleRates.value = {};
        }
        if (draftGrades.value && !rateLoading.value && rateStamp.value - checkedAt >= 60000) {
            checkedAt = rateStamp.value;
            checkSaleRates();
        }
    };
    refreshTimer = window.setInterval(refreshOnFocus, 15000);
    window.addEventListener('focus', refreshOnFocus);
});
onScopeDispose(() => {
    request?.abort();
    window.clearInterval(refreshTimer);
    if (refreshOnFocus) window.removeEventListener('focus', refreshOnFocus);
});
const notice = ref('');
const { video: cameraVideo, state: cameraState, start: startCamera, stop: stopCamera } = useSaleCamera(submitScan);
const cameraActive = computed(() => ['sale.cameraStarting', 'sale.cameraReady'].includes(cameraState.value));
const formatter = computed(() => new Intl.NumberFormat(language.value === 'my' ? 'my-MM' : 'en-US'));
const selectedCodes = computed(() => new Set(draft.value.map(item => item.code)));
const gradeLabel = grade => language.value === 'my' ? grade.label_my : grade.label_en;
const amount = value => formatter.value.format(value);
const yway = value => new Intl.NumberFormat(language.value === 'my' ? 'my-MM' : 'en-US', {
    minimumFractionDigits: 2, maximumFractionDigits: 2,
}).format(Number(value));
const weight = parts => [amount(parts.kyattha), amount(parts.pae), yway(parts.yway)].join(' / ');

function headers() {
    return { Accept: 'application/json' };
}

const lookupRequests = new Set();

function warnBeforeLeaving(event) {
    event.preventDefault();
    event.returnValue = true;
}

watch(() => draft.value.length > 0, hasDraft => {
    if (hasDraft) window.addEventListener('beforeunload', warnBeforeLeaving);
    else window.removeEventListener('beforeunload', warnBeforeLeaving);
}, { flush: 'sync' });

const reviewItems = ref(null);
const reviewedDate = ref('');
const checkoutBusy = ref(false);
const checkoutAttempt = ref(null);
const checkoutError = ref('');
const customerName = ref('');
const customerPhone = ref('');
const customerError = ref('');
watch([customerName, customerPhone], () => { customerError.value = ''; });
watch(() => draft.value.length, count => {
    if (count === 0) {
        customerName.value = '';
        customerPhone.value = '';
    }
});
const reviewHeading = ref(null);
const reviewButton = ref(null);
const discount = ref('');
const openingReview = ref(false);
const missingCharges = computed(() => draft.value.some(item => item.wastage == null || item.workmanship == null));
const missingComposition = computed(() => draft.value.some(stoneSetIssue));
const canReview = computed(() => draft.value.length > 0 && !pending.value.size && !missingCharges.value && !missingComposition.value
    && !rateLoading.value && !rateProblem.value && !missingRateGrades.value.size);
const reviewHint = computed(() => {
    if (!draft.value.length) return '';
    if (rateLoading.value) return '';
    if (rateProblem.value || missingRateGrades.value.size) return 'shopRates.reviewBlocked';
    if (missingComposition.value) return 'sale.stoneReviewBlocked';
    if (missingCharges.value) return 'sale.reviewChargesRequired';
    return '';
});

async function openReview() {
    if (!canReview.value || openingReview.value) return;

    openingReview.value = true;
    stopCamera();
    try {
        // Recheck server-resolved rates on entry instead of reusing the last draft refresh.
        if (!(await checkSaleRates()) || !canReview.value) return;
        const items = draft.value.map(item => reviewPiece(item, activeRate(item.grade.id)));
        if (items.some(item => item === null)) return;
        reviewedDate.value = rateDate.value;
        checkoutError.value = '';
        reviewItems.value = items;
        await nextTick();
        reviewHeading.value?.focus();
    } finally {
        openingReview.value = false;
    }
}

async function returnToDraft(focusHeading = false) {
    if (checkoutAttempt.value) return;
    reviewItems.value = null;
    await nextTick();
    if (focusHeading || reviewButton.value?.disabled) reviewHeading.value?.focus();
    else reviewButton.value?.focus();
}

watch([saleRates, rateStamp, rateDate, rateLoading, rateProblem], () => {
    if (!reviewItems.value || rateLoading.value || checkoutAttempt.value) return;
    const changed = rateProblem.value || reviewedDate.value !== rateDate.value || reviewItems.value.some(item => {
        const rate = activeRate(item.grade.id);
        return !rate || rate.amount !== item.rate.amount || rate.source !== item.rate.source;
    });
    if (changed) {
        notice.value = 'sale.reviewRateChanged';
        void returnToDraft(true);
    }
});

function checkoutRequestId() {
    const bytes = crypto.getRandomValues(new Uint8Array(16));
    bytes[6] = (bytes[6] & 15) | 64;
    bytes[8] = (bytes[8] & 63) | 128;
    const hex = Array.from(bytes, byte => byte.toString(16).padStart(2, '0')).join('');
    return [hex.slice(0, 8), hex.slice(8, 12), hex.slice(12, 16), hex.slice(16, 20), hex.slice(20)].join('-');
}

async function confirmSale({ discount: rebate, due, received } = {}) {
    if (!reviewItems.value || checkoutBusy.value) return;
    checkoutBusy.value = true;
    let navigatingToReceipt = false;
    checkoutError.value = '';
    customerError.value = '';
    try {
        if (!checkoutAttempt.value) {
            checkoutAttempt.value = {
                request_id: checkoutRequestId(), rate_date: reviewedDate.value,
                expected_total: due, discount: rebate, payment: { method: 'cash', received },
                items: checkoutLines(reviewItems.value),
                customer: { name: customerName.value.trim() || null, phone: customerPhone.value.trim() || null },
            };
        }

        const response = await fetch('/sales/checkout', {
            method: 'POST', headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': props.token },
            body: JSON.stringify(checkoutAttempt.value),
        });
        if (response.ok) {
            const { receipt } = await response.json();
            if (typeof receipt !== 'string' || !/^\/sales\/receipts\/[0-9A-HJKMNP-TV-Z]{26}$/i.test(receipt)) throw new Error('Receipt missing');
            draft.value = [];
            markReceiptArrival(receipt);
            window.location.assign(receipt);
            // Keep confirmation locked until the receipt replaces this document.
            navigatingToReceipt = true;
            return;
        }
        if (response.status === 409) {
            const { reason } = await response.json();
            checkoutAttempt.value = null;
            if (reason === 'shop-profile') {
                checkoutError.value = 'shopProfile.checkoutRequired';
                return;
            }
            if (reason === 'rate' || reason === 'stock') {
                notice.value = reason === 'rate' ? 'sale.reviewRateChanged' : 'sale.checkoutStockChanged';
                void returnToDraft(true);
                if (reason === 'rate') void checkSaleRates();
                else listAttempt.value++;
                return;
            }
        }
        if (response.status === 422) {
            checkoutAttempt.value = null;
            const errors = (await response.json().catch(() => ({}))).errors ?? {};
            if (errors['customer.phone'] || errors['customer.name']) {
                customerError.value = errors['customer.phone'] ? 'phone' : 'name';
                await nextTick();
                document.getElementById('sale-customer-' + customerError.value)?.focus();
            } else if (errors.discount?.includes('Discount must leave a positive amount due.')) {
                checkoutError.value = 'sale.reviewPositiveDue';
            } else {
                checkoutError.value = 'sale.checkoutRejected';
            }
        } else {
            // An uncertain response might have posted. Retry the same request, not a new sale.
            checkoutError.value = 'sale.checkoutRetry';
        }
    } catch {
        checkoutError.value = checkoutAttempt.value ? 'sale.checkoutRetry' : 'sale.checkoutRejected';
    } finally {
        if (!navigatingToReceipt) checkoutBusy.value = false;
    }
}

const chargesDialog = ref(null);
const editingItem = ref(null);
const chargeFields = ref({ pae: '', yway: '', workmanship: '' });
const chargeErrors = ref({});

function editCharges(item) {
    stopCamera();
    editingItem.value = item;
    chargeFields.value = {
        pae: String(item.wastage?.pae ?? ''),
        yway: String(item.wastage?.yway ?? ''),
        workmanship: String(item.workmanship ?? ''),
    };
    chargeErrors.value = {};
    chargesDialog.value.showModal();
}

function saveCharges() {
    if (!editingItem.value) return;
    const { pae, yway, workmanship } = Object.fromEntries(
        Object.entries(chargeFields.value).map(([field, value]) => [field, normalizeDigits(value)]),
    );
    const errors = {};
    if (pae && !/^(?:[0-9]|1[0-5])$/.test(pae)) errors.pae = 'inventory.error.defaultWastagePae';
    if (yway && !/^[0-7](?:\.[0-9]{1,2})?$/.test(yway)) errors.yway = 'inventory.error.defaultWastageYway';
    if (workmanship && !/^(?:0|[1-9][0-9]{0,8})$/.test(workmanship)) errors.workmanship = 'inventory.error.defaultWorkmanship';
    chargeErrors.value = errors;
    if (Object.keys(errors).length) {
        chargesDialog.value.querySelector('#sale-charge-' + Object.keys(errors)[0])?.focus();
        return;
    }

    // Only update the selected item in the in-memory draft.
    const item = draft.value.find(piece => piece.code === editingItem.value.code);
    if (!item) return;
    item.wastage = pae || yway ? { pae: Number(pae || '0'), yway: yway || '0' } : null;
    item.workmanship = workmanship === '' ? null : Number(workmanship);
    chargesDialog.value.close();
}

const leaveDialog = ref(null);
let pendingNavigation = null;
let leaveTrigger = null;

function requestDraftDeparture(event, navigate, trigger) {
    if (!draft.value.length || !leaveDialog.value) return;

    event.preventDefault();
    if (checkoutAttempt.value) return;
    if (leaveDialog.value.open) return;

    stopCamera();
    pendingNavigation = navigate;
    leaveTrigger = trigger;
    leaveDialog.value.showModal();
}

function interceptWorkspaceLink(event) {
    if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.altKey || event.shiftKey) return;
    if (!(event.target instanceof Element)) return;

    const link = event.target.closest('#sidebar a[href]');
    if (!link || link.hasAttribute('download') || (link.target && link.target !== '_self')) return;
    if (new URL(link.href).origin !== window.location.origin) return;

    requestDraftDeparture(event, () => window.location.assign(link.href), link);
}

function interceptSignOut(event) {
    const form = event.target;
    if (event.defaultPrevented || !(form instanceof HTMLFormElement) || !form.matches('.account form[action="/logout"]')) return;

    const submitter = event.submitter;
    requestDraftDeparture(event, () => form.requestSubmit(submitter ?? undefined), submitter);
}

function dismissDraftDeparture() {
    pendingNavigation = null;
    const trigger = leaveTrigger;
    leaveTrigger = null;
    trigger?.focus();
}

function discardAndLeave() {
    const navigate = pendingNavigation;
    if (!navigate) return;

    pendingNavigation = null;
    leaveTrigger = null;
    draft.value = [];
    leaveDialog.value.close();
    navigate();
}

onMounted(() => {
    document.addEventListener('click', interceptWorkspaceLink, true);
    document.addEventListener('submit', interceptSignOut, true);
});

onScopeDispose(() => {
    document.removeEventListener('click', interceptWorkspaceLink, true);
    document.removeEventListener('submit', interceptSignOut, true);
    window.removeEventListener('beforeunload', warnBeforeLeaving);
    lookupRequests.forEach(request => request.abort());
});

watch([query, category, purity], () => { page.value = 1; }, { flush: 'sync' });
watch([query, category, purity, page, listAttempt], (_, __, onCleanup) => {
    const controller = new AbortController();
    loading.value = true;
    listError.value = false;
    if (resultsRegion.value) resultsRegion.value.scrollTop = 0;
    rows.value = [];
    hasMore.value = false;
    const timer = setTimeout(async () => {
        const params = new URLSearchParams({ q: query.value.trim(), category: category.value, grade: purity.value, page: page.value });
        try {
            const response = await fetch('/sales/inventory?' + params, { headers: headers(), signal: controller.signal, cache: 'no-store' });
            if (!response.ok) throw new Error('Inventory request failed');
            const data = await response.json();
            if (controller.signal.aborted) return;
            rows.value = data.items;
            hasMore.value = data.hasMore;
        } catch {
            if (!controller.signal.aborted) listError.value = true;
        } finally {
            if (!controller.signal.aborted) loading.value = false;
        }
    }, 200);
    onCleanup(() => {
        clearTimeout(timer);
        controller.abort();
    });
}, { immediate: true });

async function add(code, signal) {
    if (signal?.aborted) return false;
    if (selectedCodes.value.has(code)) {
        notice.value = 'sale.alreadyAdded';
        return false;
    }
    if (pending.value.has(code)) return false;

    const request = new AbortController();
    const cancelLookup = () => request.abort();
    signal?.addEventListener('abort', cancelLookup, { once: true });
    lookupRequests.add(request);
    pending.value.add(code);
    notice.value = '';
    try {
        const response = await fetch('/sales/inventory/' + encodeURIComponent(code), {
            headers: headers(), signal: request.signal, cache: 'no-store',
        });
        if (response.status === 404) {
            notice.value = 'sale.notAvailable';
            rows.value = rows.value.filter(item => item.code !== code);
            return false;
        }
        if (!response.ok) throw new Error('Inventory lookup failed');
        const item = await response.json();
        if (request.signal.aborted) return false;
        if (!selectedCodes.value.has(item.code)) draft.value.push(item);
        notice.value = 'sale.added';
        return true;
    } catch {
        if (!request.signal.aborted) notice.value = 'sale.lookupError';
        return false;
    } finally {
        signal?.removeEventListener('abort', cancelLookup);
        lookupRequests.delete(request);
        pending.value.delete(code);
    }
}

function remove(code) {
    draft.value = draft.value.filter(item => item.code !== code);
    notice.value = 'sale.removed';
}

function toggleCamera() {
    if (cameraActive.value) stopCamera();
    else {
        notice.value = '';
        void startCamera();
    }
}

async function submitScan(raw, signal) {
    // Printed labels place the permanent code on line one. Never trust other QR lines.
    const code = raw.trim().split(/\r?\n/, 1)[0].trim().toUpperCase();
    if (!/^JSS-[0-9A-F]{12}$/.test(code)) {
        notice.value = 'sale.invalidScan';
        return false;
    }
    return add(code, signal);
}
</script>

<template>
    <div class="workarea sale-preview-page">
        <div class="sale-preview-heading">
            <h1 ref="reviewHeading" tabindex="-1">{{ tr(reviewItems ? 'sale.reviewDisabled' : 'sale.title') }}</h1>
            <button v-if="reviewItems" type="button" class="sale-draft-secondary sale-price-back" :disabled="!!checkoutAttempt" @click="returnToDraft()">
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m12 5-7 7 7 7M5 12h14" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                {{ tr('sale.reviewBack') }}
            </button>
        </div>
        <SaleReview v-if="reviewItems" :items="reviewItems" v-model:discount="discount"
            v-model:customer-name="customerName" v-model:customer-phone="customerPhone" :customer-error="customerError"
            :busy="checkoutBusy" :locked="!!checkoutAttempt" :checkout-error="checkoutError" @confirm="confirmSale" />
        <div v-show="!reviewItems" class="sale-preview-grid">
            <section class="sale-preview-panel" :aria-label="tr('sale.addPieces')">
                <h2>{{ tr('sale.addPieces') }}</h2>
                <div class="sale-add-toolbar">
                    <button type="button" class="sale-scan" :aria-expanded="Boolean(cameraState)" aria-controls="sale-camera" @click="toggleCamera"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true" focusable="false"><path d="M8 3H5a2 2 0 0 0-2 2v3m13-5h3a2 2 0 0 1 2 2v3M3 16v3a2 2 0 0 0 2 2h3m13-5v3a2 2 0 0 1-2 2h-3M7 12h10" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>{{ tr(cameraActive ? 'sale.cameraStop' : 'sale.scanQr') }}</button>
                    <span class="sale-search-field"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true" focusable="false"><circle cx="10.5" cy="10.5" r="6.5" stroke="currentColor" stroke-width="1.7"/><path d="m15.5 15.5 5 5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg><input v-model="query" type="search" maxlength="160" :aria-label="tr('sale.search')" :placeholder="tr('sale.search')"></span>
                </div>
                <div v-show="cameraState" id="sale-camera" class="sale-camera">
                    <p v-if="cameraState" class="sale-preview-hint" role="status">{{ tr(cameraState) }}</p>
                    <div v-if="cameraActive" class="sale-camera-preview">
                        <video ref="cameraVideo" autoplay muted playsinline :aria-label="tr('sale.cameraPreview')"></video>
                        <span v-show="cameraState === 'sale.cameraReady'" class="sale-camera-guide" aria-hidden="true"></span>
                    </div>
                </div>
                <p class="sale-preview-hint sale-draft-notice" :class="{ 'sale-assistive-status': notice === 'sale.added' }" role="status">{{ notice ? tr(notice) : '' }}</p>
                <div class="sale-filters">
                    <label>{{ tr('inventory.category') }}<select v-model="category"><option value="">{{ tr('inventory.all') }}</option><option v-for="type in payload.categories" :key="type" :value="type">{{ tr(`category.${type}`) }}</option></select></label>
                    <label>{{ tr('inventory.purity') }}<select v-model="purity"><option value="">{{ tr('inventory.all') }}</option><option v-for="grade in payload.grades" :key="grade.id" :value="grade.id">{{ gradeLabel(grade) }}</option></select></label>
                </div>
                <div ref="resultsRegion" class="sale-piece-list sale-scroll-region" role="region" tabindex="0" :aria-label="tr('sale.resultsRegion')" :aria-busy="loading">
                    <div class="sale-piece-head"><span>{{ tr('sale.itemName') }}</span><span>{{ tr('inventory.code') }}</span><span>{{ tr('inventory.category') }}</span><span>{{ tr('sale.action') }}</span></div>
                    <div v-for="item in rows" :key="item.code" class="sale-piece-row">
                        <strong>{{ item.name }}<small v-if="isStoneSet(item)" class="sale-list-stone-label">{{ tr('inventory.gems.stoneSet') }}</small></strong>
                        <code>{{ item.code }}</code>
                        <span>{{ tr(`category.${item.category}`) }}</span>
                        <button type="button" :disabled="selectedCodes.has(item.code) || pending.has(item.code)" @click="add(item.code)">
                            {{ tr(selectedCodes.has(item.code) ? 'sale.inDraft' : pending.has(item.code) ? 'sale.loading' : 'sale.addItem') }}
                        </button>
                    </div>
                    <p v-if="loading || listError || !rows.length" class="sale-preview-hint sale-draft-list-state" role="status">{{ tr(loading ? 'sale.loading' : listError ? 'sale.loadError' : 'sale.emptyResults') }}</p>
                    <div v-if="listError" class="sale-draft-list-state sale-draft-retry">
                        <button type="button" class="sale-draft-secondary" @click="listAttempt++">{{ tr('sale.retry') }}</button>
                    </div>
                </div>
                <div v-if="page > 1 || hasMore" class="sale-draft-pagination">
                    <button type="button" class="sale-draft-secondary" :disabled="loading || page === 1" @click="page--">{{ tr('inventory.previous') }}</button>
                    <span>{{ amount(page) }}</span>
                    <button type="button" class="sale-draft-secondary" :disabled="loading || !hasMore" @click="page++">{{ tr('inventory.next') }}</button>
                </div>
            </section>
            <section class="sale-preview-panel" :aria-label="tr('sale.currentDraft')">
                <h2>{{ tr('sale.currentDraft') }}</h2>
                <div v-if="draft.length && (rateProblem || (!rateLoading && missingRateGrades.size))" class="shop-rate-banner" role="status">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 11v5m0-8h.01"/></svg>
                    <div>
                        <strong>{{ tr(rateProblem ? 'shopRates.lookupFailed' : 'shopRates.saleMissing') }}</strong>
                        <p v-if="!rateProblem">{{ [...missingRateGrades.values()].map(gradeLabel).join(', ') }} · {{ tr('shopRates.askAdmin') }}</p>
                        <button v-else class="sale-draft-secondary" type="button" @click="checkSaleRates">{{ tr('sale.retry') }}</button>
                    </div>
                </div>
                <div class="sale-draft-items sale-scroll-region" role="region" tabindex="0" :aria-label="tr('sale.draftRegion')">
                    <p v-if="!draft.length" class="sale-preview-hint">{{ tr('sale.emptyDraft') }}</p>
                    <div v-for="item in draft" :key="item.code" class="sale-summary-card">
                        <div class="sale-summary-head">
                            <div class="sale-summary-actions">
                                <button type="button" class="sale-edit-charges" :aria-label="tr('sale.editCharges') + ': ' + item.name" @click="editCharges(item)">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="m16 3 5 5L9 20l-6 1 1-6L16 3Zm-2 2 5 5" stroke-linejoin="round"/></svg>{{ tr('sale.editCharges') }}
                                </button>
                                <button type="button" :aria-label="tr('sale.removeItem') + ': ' + item.name" @click="remove(item.code)">{{ tr('sale.removeItem') }}</button>
                            </div>
                            <div><strong>{{ item.name }}</strong><code>{{ item.code }}</code><span v-if="isStoneSet(item)" class="sale-stone-badge">{{ tr('inventory.gems.stoneSet') }}</span></div>
                        </div>
                        <dl>
                            <div>
                                <dt>{{ tr('shopRates.goldRate') }}</dt>
                                <dd v-if="activeRate(item.grade.id)?.amount">
                                    <strong>{{ amount(activeRate(item.grade.id).amount) }} {{ tr('shopRates.unit') }}</strong>
                                    <small class="sale-rate-source">{{ tr('shopRates.source.' + activeRate(item.grade.id).source) }}</small>
                                </dd>
                                <dd v-else>{{ tr(rateLoading ? 'shopRates.checking' : 'shopRates.status.missing') }}</dd>
                            </div>
                            <div><dt>{{ tr('inventory.purity') }}</dt><dd>{{ gradeLabel(item.grade) }}</dd></div>
                            <div><dt>{{ tr('inventory.weight') }}</dt><dd>{{ weight(item.weight) }} <small>{{ tr('inventory.weightUnits') }}</small></dd></div>
                            <div v-if="isStoneSet(item)"><dt>{{ tr('inventory.gems.net') }}</dt><dd>{{ item.net ? weight(item.net) : tr('sale.unset') }} <small v-if="item.net">{{ tr('inventory.weightUnits') }}</small></dd></div>
                            <div><dt>{{ tr('inventory.wastageAllowance') }}</dt><dd>{{ item.wastage === null ? tr('sale.unset') : amount(item.wastage.pae) + ' / ' + yway(item.wastage.yway) }} <small v-if="item.wastage !== null">{{ tr('sale.wastageUnits') }}</small></dd></div>
                            <div><dt>{{ tr('inventory.workmanship') }}</dt><dd>{{ item.workmanship === null ? tr('sale.unset') : amount(item.workmanship) + ' MMK' }}</dd></div>
                        </dl>
                        <p v-if="stoneSetIssue(item)" class="sale-stone-warning" role="status">{{ tr(stoneSetIssue(item)) }}</p>
                    </div>
                </div>
                <footer class="sale-draft-footer" :class="{ 'is-docked': draft.length > 0 }">
                    <div v-if="draft.length" class="sale-draft-count">{{ tr('sale.currentDraft') }} <strong>{{ amount(draft.length) }}</strong></div>
                    <button ref="reviewButton" type="button" class="sale-review" :disabled="!canReview || openingReview"
                        :aria-busy="openingReview" @click="openReview">
                        <span v-if="openingReview" class="sale-review-spinner" aria-hidden="true"></span>
                        {{ tr('sale.reviewDisabled') }}
                    </button>
                    <p v-if="reviewHint" class="sale-preview-hint" role="status">{{ tr(reviewHint) }}</p>
                </footer>
            </section>
        </div>
        <dialog ref="chargesDialog" class="inventory-delete-dialog sale-leave-dialog sale-charge-dialog"
            aria-labelledby="sale-charge-title" aria-describedby="sale-charge-help" @close="editingItem = null">
            <h2 id="sale-charge-title">{{ tr('sale.editCharges') }}</h2>
            <p v-if="editingItem" class="sale-charge-item">{{ editingItem.name }} · {{ editingItem.code }}</p>
            <p id="sale-charge-help">{{ tr('sale.chargeHelp') }}</p>
            <form novalidate @submit.prevent="saveCharges">
                <fieldset>
                    <legend>{{ tr('inventory.wastageAllowance') }}</legend>
                    <div class="sale-charge-weight">
                        <label for="sale-charge-pae">{{ tr('inventory.pae') }}
                            <input id="sale-charge-pae" v-model="chargeFields.pae" inputmode="numeric" maxlength="2" autofocus
                                :aria-invalid="!!chargeErrors.pae" :aria-describedby="chargeErrors.pae ? 'sale-charge-pae-error' : undefined">
                            <span v-if="chargeErrors.pae" id="sale-charge-pae-error" class="sale-charge-error" role="alert">{{ tr(chargeErrors.pae) }}</span>
                        </label>
                        <label for="sale-charge-yway">{{ tr('inventory.yway') }}
                            <input id="sale-charge-yway" v-model="chargeFields.yway" inputmode="decimal" maxlength="4"
                                :aria-invalid="!!chargeErrors.yway" :aria-describedby="chargeErrors.yway ? 'sale-charge-yway-error' : undefined">
                            <span v-if="chargeErrors.yway" id="sale-charge-yway-error" class="sale-charge-error" role="alert">{{ tr(chargeErrors.yway) }}</span>
                        </label>
                    </div>
                </fieldset>
                <label for="sale-charge-workmanship">{{ tr('inventory.workmanship') }} (MMK)
                    <input id="sale-charge-workmanship" v-model="chargeFields.workmanship" inputmode="numeric" maxlength="9"
                        :aria-invalid="!!chargeErrors.workmanship" :aria-describedby="chargeErrors.workmanship ? 'sale-charge-workmanship-error' : undefined">
                    <span v-if="chargeErrors.workmanship" id="sale-charge-workmanship-error" class="sale-charge-error" role="alert">{{ tr(chargeErrors.workmanship) }}</span>
                </label>
                <div class="inventory-delete-actions">
                    <button type="button" class="inventory-secondary-action" @click="chargesDialog.close()">{{ tr('inventory.cancel') }}</button>
                    <button type="submit" class="sale-charge-save">{{ tr('inventory.saveChanges') }}</button>
                </div>
            </form>
        </dialog>
        <dialog ref="leaveDialog" class="inventory-delete-dialog sale-leave-dialog"
            aria-labelledby="sale-leave-title" aria-describedby="sale-leave-explanation" @close="dismissDraftDeparture">
            <h2 id="sale-leave-title">{{ tr('sale.leaveTitle') }}</h2>
            <p id="sale-leave-explanation">{{ tr('sale.leaveExplanation') }}</p>
            <div class="inventory-delete-actions">
                <button type="button" autofocus class="inventory-secondary-action" @click="leaveDialog.close()">{{ tr('sale.keepEditing') }}</button>
                <button type="button" class="inventory-delete-confirm" @click="discardAndLeave">{{ tr('sale.discardAndLeave') }}</button>
            </div>
        </dialog>
    </div>
</template>
