<script setup>
import { computed, inject, nextTick, onMounted, ref } from 'vue';
import InventoryCategoryIcon from '../components/InventoryCategoryIcon.vue';

const { tr, language } = inject('locale');
const props = defineProps({ payload: Object, errors: Object, token: String, edit: Boolean });
const summary = ref(null);
const fieldOrder = ['name', 'category', 'purity_grade_id', 'intake_date', 'source', 'kyattha', 'pae', 'yway', 'default_wastage_pae', 'default_wastage_yway', 'default_workmanship_mmk', 'status'];
const fieldLabels = {
    name: 'inventory.name', category: 'inventory.category', purity_grade_id: 'inventory.purity',
    intake_date: 'inventory.intakeDate', source: 'inventory.source', kyattha: 'inventory.kyattha',
    pae: 'inventory.pae', yway: 'inventory.yway', status: 'inventory.status',
    default_wastage_pae: 'inventory.wastagePae', default_wastage_yway: 'inventory.wastageYway',
    default_workmanship_mmk: 'inventory.workmanship',
};
const value = (key, fallback = '') => props.payload.old?.[key] ?? (props.edit ? (key === 'purity_grade_id' ? props.payload.item.purity_grade_id : key === 'intake_date' ? props.payload.item.intakeDate : ['kyattha', 'pae', 'yway'].includes(key) ? props.payload.item.weight[key] : props.payload.item[key]) : fallback);
const defaultValue = key => {
    if (Object.prototype.hasOwnProperty.call(props.payload.old ?? {}, key)) return props.payload.old[key] ?? '';
    if (!props.edit) return '';
    const saved = props.payload.item.saleDefaults;
    if (key === 'default_workmanship_mmk') return saved.workmanship ?? '';
    return saved.wastage?.[key === 'default_wastage_pae' ? 'pae' : 'yway'] ?? '';
};
const errorFields = computed(() => fieldOrder.filter(field => props.errors[field]?.length));
const message = field => tr(props.errors[field]?.[0]) || tr('inventory.error.generic');
const description = (field, helper) => [helper, props.errors[field] ? `error-${field}` : null].filter(Boolean).join(' ') || undefined;

onMounted(async () => {
    if (errorFields.value.length) {
        await nextTick();
        summary.value?.focus();
    }
});
</script>

<template>
    <div class="workarea inventory-page inventory-register">
        <a class="inventory-back back-action" :href="edit ? `/inventory/${encodeURIComponent(payload.item.code)}` : '/inventory'">← {{ tr('inventory.title') }}</a>
        <div class="inventory-heading">
            <div class="crumb">{{ tr('inventory.recordPiece') }}</div>
            <h1>{{ tr(edit ? 'inventory.edit' : 'inventory.register') }}</h1>
            <p v-if="!edit">{{ tr('inventory.registerIntro') }}</p>
        </div>

        <div class="inventory-register-body"><div class="inventory-register-main">
        <div v-if="errorFields.length" ref="summary" class="inventory-error-summary" role="alert" tabindex="-1">
            <strong>{{ tr('inventory.error.summaryTitle') }}</strong>
            <p>{{ tr('inventory.error.summaryIntro') }}</p>
            <ul><li v-for="field in errorFields" :key="field"><a :href="`#field-${field}`">{{ tr(fieldLabels[field]) }}: {{ message(field) }}</a></li></ul>
        </div>

        <div v-if="edit" class="inventory-edit-identity"><InventoryCategoryIcon :category="payload.item.category" /><div><strong>{{ payload.item.name }}</strong><code>{{ payload.item.code }}</code><span class="inventory-status">{{ tr(`inventory.${payload.item.status}`) }}</span></div></div>
        <form class="inventory-form" method="post" :action="edit ? `/inventory/${encodeURIComponent(payload.item.code)}` : '/inventory'" novalidate>
            <input type="hidden" name="_token" :value="token">
            <input v-if="edit" type="hidden" name="_method" value="PUT">
            <div class="inventory-form-left">
            <div class="inventory-form-left-card">
            <div class="inventory-form-section-label">{{ tr('inventory.pieceDetails') }}</div>
            <div class="inventory-form-field span-full">
                <label for="field-name">{{ tr('inventory.name') }}</label>
                <input id="field-name" name="name" required maxlength="160" :value="value('name')" :aria-invalid="!!errors.name || undefined" :aria-describedby="description('name')">
                <p v-if="errors.name" id="error-name" class="inventory-field-error">{{ message('name') }}</p>
            </div>
            <div class="inventory-form-field">
                <label for="field-category">{{ tr('inventory.category') }}</label>
                <select id="field-category" name="category" required :aria-invalid="!!errors.category || undefined" :aria-describedby="description('category')">
                    <option value="">{{ tr('inventory.selectOption') }}</option>
                    <option v-for="category in payload.categories" :key="category" :value="category" :selected="value('category') === category">{{ tr(`category.${category}`) }}</option>
                </select>
                <p v-if="errors.category" id="error-category" class="inventory-field-error">{{ message('category') }}</p>
            </div>
            <div class="inventory-form-field">
                <label for="field-purity_grade_id">{{ tr('inventory.purity') }}</label>
                <select id="field-purity_grade_id" name="purity_grade_id" required :aria-invalid="!!errors.purity_grade_id || undefined" :aria-describedby="description('purity_grade_id')">
                    <option value="">{{ tr('inventory.selectOption') }}</option>
                    <option v-for="grade in payload.grades" :key="grade.id" :value="grade.id" :selected="String(value('purity_grade_id')) === String(grade.id)">{{ language === 'my' ? grade.label_my : grade.label_en }}</option>
                </select>
                <p v-if="errors.purity_grade_id" id="error-purity_grade_id" class="inventory-field-error">{{ message('purity_grade_id') }}</p>
            </div>
            </div>
            <div class="inventory-form-left-card">
            <div class="inventory-form-section-label">{{ tr('inventory.intakeSection') }}</div>
            <div class="inventory-form-field">
                <label for="field-intake_date">{{ tr('inventory.intakeDate') }}</label>
                <input id="field-intake_date" name="intake_date" type="date" required :value="value('intake_date')" :aria-invalid="!!errors.intake_date || undefined" :aria-describedby="description('intake_date')">
                <p v-if="errors.intake_date" id="error-intake_date" class="inventory-field-error">{{ message('intake_date') }}</p>
            </div>
            <div class="inventory-form-field">
                <label for="field-source">{{ tr('inventory.source') }}</label>
                <select id="field-source" name="source" required :aria-invalid="!!errors.source || undefined" :aria-describedby="description('source')">
                    <option value="">{{ tr('inventory.selectOption') }}</option>
                    <option value="purchased" :selected="value('source') === 'purchased'">{{ tr('inventory.purchased') }}</option>
                    <option value="in_house" :selected="value('source') === 'in_house'">{{ tr('inventory.inHouse') }}</option>
                </select>
                <p v-if="errors.source" id="error-source" class="inventory-field-error">{{ message('source') }}</p>
            </div>
            </div>
            </div>
            <div class="inventory-form-right">
            <div class="inventory-form-section-label">{{ tr('inventory.weightAndPreviewDefaults') }}</div>
            <fieldset class="inventory-weight" aria-describedby="weight-help">
                <legend>{{ tr('inventory.weight') }}</legend>
                <p id="weight-help" class="inventory-helper">{{ tr('inventory.weightHelp') }}</p>
                <div class="weight-fields">
                    <div class="inventory-form-field">
                        <label for="field-kyattha">{{ tr('inventory.kyattha') }}</label>
                        <input id="field-kyattha" name="kyattha" inputmode="numeric" required :value="value('kyattha', '0')" :aria-invalid="!!errors.kyattha || undefined" :aria-describedby="description('kyattha', 'weight-help')">
                        <p v-if="errors.kyattha" id="error-kyattha" class="inventory-field-error">{{ message('kyattha') }}</p>
                    </div>
                    <div class="inventory-form-field">
                        <label for="field-pae">{{ tr('inventory.pae') }}</label>
                        <input id="field-pae" name="pae" inputmode="numeric" required :value="value('pae', '0')" :aria-invalid="!!errors.pae || undefined" :aria-describedby="description('pae', 'weight-help')">
                        <p v-if="errors.pae" id="error-pae" class="inventory-field-error">{{ message('pae') }}</p>
                    </div>
                    <div class="inventory-form-field">
                        <label for="field-yway">{{ tr('inventory.yway') }}</label>
                        <input id="field-yway" name="yway" inputmode="decimal" required :value="value('yway', '0')" :aria-invalid="!!errors.yway || undefined" :aria-describedby="description('yway', 'weight-help')">
                        <p v-if="errors.yway" id="error-yway" class="inventory-field-error">{{ message('yway') }}</p>
                    </div>
                </div>
            </fieldset>
            <fieldset v-if="edit" id="field-status" class="inventory-availability" :aria-invalid="!!errors.status || undefined" :aria-describedby="description('status')"><legend>{{ tr('inventory.status') }}</legend><label><input type="radio" name="status" value="available" :checked="value('status') === 'available'">{{ tr('inventory.available') }}</label><label><input type="radio" name="status" value="unavailable" :checked="value('status') === 'unavailable'">{{ tr('inventory.unavailable') }}</label><p v-if="errors.status" id="error-status" class="inventory-field-error">{{ message('status') }}</p></fieldset>
            <div class="inventory-preview-defaults" :aria-label="tr('inventory.saleDefaults')">
                <strong>{{ tr('inventory.saleDefaults') }}</strong>
                <div class="inventory-preview-grid"><fieldset><legend>{{ tr('inventory.wastageAllowance') }}</legend><label for="field-default_wastage_pae">{{ tr('inventory.pae') }}<input id="field-default_wastage_pae" name="default_wastage_pae" inputmode="numeric" :value="defaultValue('default_wastage_pae')" :aria-invalid="!!errors.default_wastage_pae || undefined" :aria-describedby="description('default_wastage_pae', 'sale-defaults-help')"></label><label for="field-default_wastage_yway">{{ tr('inventory.yway') }}<input id="field-default_wastage_yway" name="default_wastage_yway" inputmode="decimal" :value="defaultValue('default_wastage_yway')" :aria-invalid="!!errors.default_wastage_yway || undefined" :aria-describedby="description('default_wastage_yway', 'sale-defaults-help')"></label><p v-if="errors.default_wastage_pae" id="error-default_wastage_pae" class="inventory-field-error">{{ message('default_wastage_pae') }}</p><p v-if="errors.default_wastage_yway" id="error-default_wastage_yway" class="inventory-field-error">{{ message('default_wastage_yway') }}</p></fieldset><label for="field-default_workmanship_mmk">{{ tr('inventory.workmanship') }} (MMK)<input id="field-default_workmanship_mmk" name="default_workmanship_mmk" inputmode="numeric" :value="defaultValue('default_workmanship_mmk')" :aria-invalid="!!errors.default_workmanship_mmk || undefined" :aria-describedby="description('default_workmanship_mmk', 'sale-defaults-help')"></label><p v-if="errors.default_workmanship_mmk" id="error-default_workmanship_mmk" class="inventory-field-error">{{ message('default_workmanship_mmk') }}</p></div>
                <p id="sale-defaults-help">{{ tr('inventory.saleDefaultsHelp') }}</p>
            </div>
            </div>
            <div class="inventory-form-actions"><a class="inventory-secondary-action" :href="edit ? `/inventory/${encodeURIComponent(payload.item.code)}` : '/inventory'">{{ tr('inventory.cancel') }}</a><button class="inventory-action" type="submit">{{ tr(edit ? 'inventory.saveChanges' : 'inventory.save') }}</button><span v-if="!edit">{{ tr('inventory.codeAfterSave') }}</span></div>
        </form></div>
        </div>
    </div>
</template>
