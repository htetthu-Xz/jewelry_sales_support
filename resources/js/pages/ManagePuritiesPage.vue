<script setup>
import { computed, inject, ref } from 'vue';

const props = defineProps({ payload: Object, token: String });
const emit = defineEmits(['saved']);
const { tr, language } = inject('locale');
const names = ref(props.payload.purities);
const defaults = computed(() => names.value.filter(grade => grade.builtIn));
const custom = computed(() => names.value.filter(grade => !grade.builtIn));
const dialog = ref(null);
const labelEn = ref('');
const labelMy = ref('');
const pending = ref(false);
const formError = ref('');
const statusError = ref('');
const tx = key => tr('shopRates.' + key);
const name = grade => language.value === 'my' ? grade.label_my : grade.label_en;

function openAdd() {
    labelEn.value = '';
    labelMy.value = '';
    formError.value = '';
    dialog.value.showModal();
}

async function write(path, method, data, error) {
    if (pending.value) return false;
    pending.value = true;
    error.value = '';
    try {
        const response = await fetch(path, {
            method,
            headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': props.token },
            body: JSON.stringify(data),
        });
        if (response.status === 422 && method === 'POST') {
            error.value = 'purityInvalid';
            return false;
        }
        if (!response.ok) throw new Error();
        names.value = (await response.json()).purities;
        return true;
    } catch {
        error.value = 'saveFailed';
        return false;
    } finally {
        pending.value = false;
    }
}

async function add() {
    statusError.value = '';
    if (await write('/shop-rates/purities', 'POST', { label_en: labelEn.value.trim(), label_my: labelMy.value.trim() }, formError)) {
        dialog.value.close();
        emit('saved');
    }
}

async function toggle(grade) {
    if (await write('/shop-rates/purities/' + grade.id, 'PATCH', { is_active: !grade.is_active }, statusError)) {
        emit('saved');
    }
}
</script>

<template>
    <div class="workarea dashboard-overview-page shop-rate-page purity-page">
        <a class="purity-back back-action" href="/shop-rates">
            <span aria-hidden="true">←</span> {{ tx('nav') }}
        </a>
        <div class="dashboard-page-heading">
            <div><h1>{{ tx('manage') }}</h1><p>{{ tx('manageIntro') }}</p></div>
        </div>
        <p v-if="statusError" class="shop-rate-error" role="alert">{{ tx(statusError) }}</p>
        <section v-for="(section, index) in [{ key: 'defaultPurities', help: 'defaultsHelp', rows: defaults }, { key: 'customPurities', help: 'customHelp', rows: custom }]" :key="section.key" class="shop-rate-card purity-card" :aria-labelledby="section.key">
            <header class="shop-rate-card-head">
                <div>
                    <h2 :id="section.key">{{ tx(section.key) }}</h2>
                    <p>{{ tx(section.help) }}</p>
                </div>
                <button v-if="index === 1" class="shop-rate-primary purity-add" type="button" @click="openAdd">
                    <span aria-hidden="true">+</span>{{ tx('addPurity') }}
                </button>
            </header>
            <ul v-if="section.rows.length" class="shop-rate-purities purity-list">
                <li v-for="grade in section.rows" :key="grade.id">
                    <div><strong>{{ name(grade) }}</strong><small>{{ tx(grade.builtIn ? 'builtIn' : 'manualOnly') }}</small></div>
                    <span class="shop-rate-status" :class="{ 'is-setlive': grade.is_active }">{{ tx(grade.is_active ? 'active' : 'inactive') }}</span>
                    <button class="purity-switch" type="button" role="switch" :aria-label="name(grade)" :aria-checked="grade.is_active" :disabled="pending" @click="toggle(grade)"><span></span></button>
                </li>
            </ul>
            <p v-else class="purity-empty">{{ tx('emptyCustom') }}</p>
        </section>
        <dialog ref="dialog" class="shop-rate-dialog purity-add-dialog" aria-labelledby="add-purity-title" @cancel="pending && $event.preventDefault()">
            <form @submit.prevent="add">
                <h2 id="add-purity-title">{{ tx('addCustomPurity') }}</h2>
                <p class="shop-rate-quiet">{{ tx('customHelp') }}</p>
                <label for="purity-en">{{ tx('labelEn') }}</label>
                <input id="purity-en" v-model="labelEn" maxlength="80" placeholder="14 Pae 2 Pya" required autofocus>
                <label for="purity-my">{{ tx('labelMy') }}</label>
                <input id="purity-my" v-model="labelMy" maxlength="80" placeholder="၁၄ ပဲ ၂ ပြား" required>
                <p v-if="formError" class="shop-rate-error" role="alert">{{ tx(formError) }}</p>
                <div class="shop-rate-dialog-actions">
                    <button class="shop-rate-secondary" type="button" :disabled="pending" @click="dialog.close()">{{ tr('shopProfile.cancel') }}</button>
                    <button class="shop-rate-primary" type="submit" :disabled="pending">{{ tx(pending ? 'saving' : 'addPurity') }}</button>
                </div>
            </form>
        </dialog>
    </div>
</template>
