<script setup>
import { computed, inject, nextTick, onMounted, onUnmounted, ref } from 'vue';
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
const initialValue = (key, fallback = '') => {
    if (Object.prototype.hasOwnProperty.call(props.payload.old ?? {}, key)) return props.payload.old[key] ?? '';
    if (!props.edit) return fallback;
    if (key === 'intake_date') return props.payload.item.intakeDate;
    if (['kyattha', 'pae', 'yway'].includes(key)) return props.payload.item.weight[key];
    return props.payload.item[key] ?? fallback;
};
const defaultValue = key => {
    if (Object.prototype.hasOwnProperty.call(props.payload.old ?? {}, key)) return props.payload.old[key] ?? '';
    if (!props.edit) return '';
    const saved = props.payload.item.saleDefaults;
    if (key === 'default_workmanship_mmk') return saved.workmanship ?? '';
    return saved.wastage?.[key === 'default_wastage_pae' ? 'pae' : 'yway'] ?? '';
};
// Keep native form fields in Vue state so a gemstone or photo update cannot reapply server defaults.
const formValues = ref(Object.fromEntries(fieldOrder.map(key => [
    key,
    key.startsWith('default_') ? defaultValue(key)
        : initialValue(key, ['kyattha', 'pae', 'yway'].includes(key) ? '0' : ''),
])));
const errorFields = computed(() => fieldOrder.filter(field => props.errors[field]?.length));
const message = field => tr(props.errors[field]?.[0]) || tr('inventory.error.generic');
const description = (field, helper) => [helper, props.errors[field] ? `error-${field}` : null].filter(Boolean).join(' ') || undefined;


const pieceType = ref(props.payload.old?.piece_type ?? props.payload.item?.piece_type ?? 'plain_gold');
const net = ref(props.payload.old?.net ?? props.payload.item?.net ?? {});
let nextStoneId = 0;
const newStone = () => ({ rowId: nextStoneId++, type: '', quantity: '1', carats: '', value: '', details: '' });
const rawStones = props.payload.old?.gemstones ?? props.payload.item?.gemstones;
const stones = ref(Array.isArray(rawStones) && rawStones.length ? rawStones.map(row => ({ ...newStone(), ...row })) : [newStone()]);
const kept = ref((props.payload.item?.photos ?? []).filter(photo =>
    !Object.prototype.hasOwnProperty.call(props.payload.old ?? {}, 'cover') || (props.payload.old?.keep_photos ?? []).includes(photo.id)));
const picked = ref([]);
const cover = ref(props.payload.old?.cover ?? kept.value.find(photo => photo.cover)?.id ?? '');
const photoInput = ref(null);
const filePicker = ref(null);
const photoError = ref('');
const photoErrors = computed(() => Object.keys(props.errors).filter(key => key.startsWith('new_photos') || key.startsWith('keep_photos') || key === 'cover'));
const stoneErrors = computed(() => Object.keys(props.errors).filter(key => key.startsWith('gemstones')));
const netErrors = computed(() => Object.keys(props.errors).filter(key => key.startsWith('net')));
const gem = key => tr('inventory.gems.' + key);
const total = computed(() => stones.value.some(row => row.value === null || !/^(0|[1-9][0-9]{0,8})$/.test(String(row.value)))
    ? null : stones.value.reduce((sum,row) => sum + Number(row.value), 0));
const syncPhotos = () => {
    const files = new DataTransfer();
    picked.value.forEach(entry => files.items.add(entry.file));
    photoInput.value.files = files.files;
    if (![...kept.value, ...picked.value].some(photo => photo.id === cover.value)) {
        cover.value = kept.value[0]?.id ?? picked.value[0]?.id ?? '';
    }
};
let photoIndex = 0;
const choosePhotos = event => {
    const files = [...event.target.files];
    photoError.value = '';
    if (files.length + kept.value.length + picked.value.length > 6) photoError.value = 'errorPhotoCount';
    else if (files.some(file => !['image/jpeg','image/png','image/webp'].includes(file.type) || file.size > 4 * 1024 * 1024)) photoError.value = 'errorPhoto';
    else {
        picked.value.push(...files.map(file => ({ file, id: 'pending-' + photoIndex++, url: URL.createObjectURL(file) })));
        syncPhotos();
    }
    event.target.value = '';
};
const removePhoto = id => {
    const pending = picked.value.find(photo => photo.id === id);
    if (pending) URL.revokeObjectURL(pending.url);
    picked.value = picked.value.filter(photo => photo.id !== id);
    kept.value = kept.value.filter(photo => photo.id !== id);
    syncPhotos();
};
const coverField = computed(() => {
    const i = picked.value.findIndex(photo => photo.id === cover.value);
    return i >= 0 ? 'new-' + i : cover.value;
});
onUnmounted(() => picked.value.forEach(photo => URL.revokeObjectURL(photo.url)));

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
        <form class="inventory-form" method="post" enctype="multipart/form-data" :action="edit ? `/inventory/${encodeURIComponent(payload.item.code)}` : '/inventory'" novalidate>
            <input type="hidden" name="_token" :value="token">
            <input v-if="edit" type="hidden" name="_method" value="PUT">
            <div class="inventory-form-left">
            <div class="inventory-form-left-card">
            <div class="inventory-form-section-label">{{ tr('inventory.pieceDetails') }}</div>
            <div class="inventory-form-field span-full">
                <label for="field-name">{{ tr('inventory.name') }}</label>
                <input id="field-name" name="name" required maxlength="160" v-model="formValues.name" :aria-invalid="!!errors.name || undefined" :aria-describedby="description('name')">
                <p v-if="errors.name" id="error-name" class="inventory-field-error">{{ message('name') }}</p>
            </div>
            <div class="inventory-form-field">
                <label for="field-category">{{ tr('inventory.category') }}</label>
                <select id="field-category" name="category" v-model="formValues.category" required :aria-invalid="!!errors.category || undefined" :aria-describedby="description('category')">
                    <option value="">{{ tr('inventory.selectOption') }}</option>
                    <option v-for="category in payload.categories" :key="category" :value="category">{{ tr(`category.${category}`) }}</option>
                </select>
                <p v-if="errors.category" id="error-category" class="inventory-field-error">{{ message('category') }}</p>
            </div>
            <div class="inventory-form-field">
                <label for="field-purity_grade_id">{{ tr('inventory.purity') }}</label>
                <select id="field-purity_grade_id" name="purity_grade_id" v-model="formValues.purity_grade_id" required :aria-invalid="!!errors.purity_grade_id || undefined" :aria-describedby="description('purity_grade_id')">
                    <option value="">{{ tr('inventory.selectOption') }}</option>
                    <option v-for="grade in payload.grades" :key="grade.id" :value="grade.id">{{ language === 'my' ? grade.label_my : grade.label_en }}</option>
                </select>
                <p v-if="errors.purity_grade_id" id="error-purity_grade_id" class="inventory-field-error">{{ message('purity_grade_id') }}</p>
            </div>

            <fieldset class="inventory-composition-mode span-full"><legend>{{ gem('pieceType') }}</legend>
                <label><input type="radio" name="piece_type" value="plain_gold" v-model="pieceType">{{ gem('plain') }}</label>
                <label><input type="radio" name="piece_type" value="stone_set" v-model="pieceType">{{ gem('stoneSet') }}</label>
            </fieldset>
            </div>

            <div class="inventory-form-left-card inventory-item-photos">
                <div class="inventory-form-section-label"><span>{{ gem('photos') }}</span>
                    <button class="inventory-secondary-action" type="button" @click="filePicker.click()">＋ {{ gem('addPhotos') }}</button>
                </div>
                <div class="span-full">
                    <p class="inventory-helper">{{ gem('photoHelp') }}</p>
                    <input type="file" ref="filePicker" hidden multiple accept="image/jpeg,image/png,image/webp" @change="choosePhotos">
                    <input type="file" ref="photoInput" name="new_photos[]" hidden multiple>
                    <input type="hidden" name="cover" :value="coverField">
                    <input v-for="photo in kept" :key="photo.id" type="hidden" name="keep_photos[]" :value="photo.id">
                    <div v-if="kept.length || picked.length" class="inventory-photo-grid">
                        <div v-for="photo in [...kept, ...picked]" :key="photo.id" class="inventory-photo-tile">
                            <img :src="photo.url" alt="">
                            <div>
                                <strong v-if="cover === photo.id">{{ gem('cover') }}</strong>
                                <button v-else type="button" class="inventory-photo-control" @click="cover = photo.id">{{ gem('setCover') }}</button>
                                <button type="button" class="inventory-photo-control" @click="removePhoto(photo.id)" :aria-label="gem('removePhoto')">×</button>
                            </div>
                        </div>
                    </div>
                    <p v-if="photoError" class="inventory-field-error" role="alert">{{ gem(photoError) }}</p>
                    <p v-for="error in photoErrors" :key="error" class="inventory-field-error">{{ message(error) }}</p>
                    <p v-if="photoErrors.length || errorFields.length || stoneErrors.length || netErrors.length" class="inventory-helper">{{ gem('reselect') }}</p>
                </div>
            </div>

            <div class="inventory-form-left-card">
            <div class="inventory-form-section-label">{{ tr('inventory.intakeSection') }}</div>
            <div class="inventory-form-field">
                <label for="field-intake_date">{{ tr('inventory.intakeDate') }}</label>
                <input id="field-intake_date" name="intake_date" type="date" required v-model="formValues.intake_date" :aria-invalid="!!errors.intake_date || undefined" :aria-describedby="description('intake_date')">
                <p v-if="errors.intake_date" id="error-intake_date" class="inventory-field-error">{{ message('intake_date') }}</p>
            </div>
            <div class="inventory-form-field">
                <label for="field-source">{{ tr('inventory.source') }}</label>
                <select id="field-source" name="source" v-model="formValues.source" required :aria-invalid="!!errors.source || undefined" :aria-describedby="description('source')">
                    <option value="">{{ tr('inventory.selectOption') }}</option>
                    <option value="purchased">{{ tr('inventory.purchased') }}</option>
                    <option value="in_house">{{ tr('inventory.inHouse') }}</option>
                </select>
                <p v-if="errors.source" id="error-source" class="inventory-field-error">{{ message('source') }}</p>
            </div>
            </div>
            </div>
            <div class="inventory-form-right-stack"><div class="inventory-form-right">
            <div class="inventory-form-section-label">{{ tr('inventory.weightAndPreviewDefaults') }}</div>
            <fieldset class="inventory-weight" aria-describedby="weight-help">
                <legend>{{ tr('inventory.weight') }}</legend>
                <p id="weight-help" class="inventory-helper">{{ tr('inventory.weightHelp') }}</p>
                <div class="weight-fields">
                    <div class="inventory-form-field">
                        <label for="field-kyattha">{{ tr('inventory.kyattha') }}</label>
                        <input id="field-kyattha" name="kyattha" inputmode="numeric" required v-model="formValues.kyattha" :aria-invalid="!!errors.kyattha || undefined" :aria-describedby="description('kyattha', 'weight-help')">
                        <p v-if="errors.kyattha" id="error-kyattha" class="inventory-field-error">{{ message('kyattha') }}</p>
                    </div>
                    <div class="inventory-form-field">
                        <label for="field-pae">{{ tr('inventory.pae') }}</label>
                        <input id="field-pae" name="pae" inputmode="numeric" required v-model="formValues.pae" :aria-invalid="!!errors.pae || undefined" :aria-describedby="description('pae', 'weight-help')">
                        <p v-if="errors.pae" id="error-pae" class="inventory-field-error">{{ message('pae') }}</p>
                    </div>
                    <div class="inventory-form-field">
                        <label for="field-yway">{{ tr('inventory.yway') }}</label>
                        <input id="field-yway" name="yway" inputmode="decimal" required v-model="formValues.yway" :aria-invalid="!!errors.yway || undefined" :aria-describedby="description('yway', 'weight-help')">
                        <p v-if="errors.yway" id="error-yway" class="inventory-field-error">{{ message('yway') }}</p>
                    </div>
                </div>
            </fieldset>

            <fieldset v-if="pieceType === 'stone_set'" class="inventory-weight inventory-net-weight">
                <legend>{{ gem('net') }}</legend>
                <div class="weight-fields">
                    <div v-for="unit in ['kyattha','pae','yway']" :key="unit" class="inventory-form-field">
                        <label :for="'net-' + unit">{{ tr('inventory.' + unit) }}</label>
                        <input :id="'net-' + unit" :name="'net[' + unit + ']'" v-model="net[unit]" :inputmode="unit === 'yway' ? 'decimal' : 'numeric'">
                        <p v-if="errors['net.' + unit]" class="inventory-field-error">{{ message('net.' + unit) }}</p>
                    </div>
                </div>
                <p class="inventory-helper">{{ gem('netHelp') }}</p>
            </fieldset>
            <fieldset v-if="edit" id="field-status" class="inventory-availability" :aria-invalid="!!errors.status || undefined" :aria-describedby="description('status')"><legend>{{ tr('inventory.status') }}</legend><label><input type="radio" name="status" value="available" v-model="formValues.status">{{ tr('inventory.available') }}</label><label><input type="radio" name="status" value="unavailable" v-model="formValues.status">{{ tr('inventory.unavailable') }}</label><p v-if="errors.status" id="error-status" class="inventory-field-error">{{ message('status') }}</p></fieldset>
            <div class="inventory-preview-defaults" :aria-label="tr('inventory.saleDefaults')">
                <strong>{{ tr('inventory.saleDefaults') }}</strong>
                <div class="inventory-preview-grid"><fieldset><legend>{{ tr('inventory.wastageAllowance') }}</legend><label for="field-default_wastage_pae">{{ tr('inventory.pae') }}<input id="field-default_wastage_pae" name="default_wastage_pae" inputmode="numeric" v-model="formValues.default_wastage_pae" :aria-invalid="!!errors.default_wastage_pae || undefined" :aria-describedby="description('default_wastage_pae', 'sale-defaults-help')"></label><label for="field-default_wastage_yway">{{ tr('inventory.yway') }}<input id="field-default_wastage_yway" name="default_wastage_yway" inputmode="decimal" v-model="formValues.default_wastage_yway" :aria-invalid="!!errors.default_wastage_yway || undefined" :aria-describedby="description('default_wastage_yway', 'sale-defaults-help')"></label><p v-if="errors.default_wastage_pae" id="error-default_wastage_pae" class="inventory-field-error">{{ message('default_wastage_pae') }}</p><p v-if="errors.default_wastage_yway" id="error-default_wastage_yway" class="inventory-field-error">{{ message('default_wastage_yway') }}</p></fieldset><label for="field-default_workmanship_mmk">{{ tr('inventory.workmanship') }} (MMK)<input id="field-default_workmanship_mmk" name="default_workmanship_mmk" inputmode="numeric" v-model="formValues.default_workmanship_mmk" :aria-invalid="!!errors.default_workmanship_mmk || undefined" :aria-describedby="description('default_workmanship_mmk', 'sale-defaults-help')"></label><p v-if="errors.default_workmanship_mmk" id="error-default_workmanship_mmk" class="inventory-field-error">{{ message('default_workmanship_mmk') }}</p></div>
                <p id="sale-defaults-help">{{ tr('inventory.saleDefaultsHelp') }}</p>
            </div>
            </div>

            <section v-if="pieceType === 'stone_set'" class="inventory-gems-card">
                <div class="inventory-form-section-label"><span>{{ gem('heading') }}</span>
                    <button class="inventory-secondary-action" type="button" :disabled="stones.length >= 24" @click="stones.push(newStone())">＋ {{ gem('add') }}</button>
                </div>
                <p class="inventory-helper">{{ gem('rowHelp') }}</p>
                <p v-if="errors.gemstones" class="inventory-field-error">{{ message('gemstones') }}</p>
                <div v-for="(stone,index) in stones" :key="stone.rowId" class="inventory-gem-row">
                    <label>{{ gem('type') }}
                        <select v-model="stone.type" :name="'gemstones[' + index + '][type]'">
                            <option value="">{{ tr('inventory.selectOption') }}</option>
                            <option v-for="type in payload.stoneTypes" :key="type" :value="type">{{ gem(type) }}</option>
                        </select>
                    </label>
                    <label v-for="field in ['quantity','carats','value']" :key="field">{{ gem(field) }}
                        <input v-model="stone[field]" :name="'gemstones[' + index + '][' + field + ']'" :inputmode="field === 'carats' ? 'decimal' : 'numeric'">
                    </label>
                    <p v-for="error in stoneErrors.filter(key => key.startsWith('gemstones.' + index + '.'))" :key="error" class="inventory-field-error">{{ message(error) }}</p>
                    <details>
                        <summary>{{ gem('details') }}</summary>
                        <label>{{ gem('detailsHint') }}<textarea :name="'gemstones[' + index + '][details]'" v-model="stone.details" maxlength="400" rows="2"></textarea></label>
                    </details>
                    <button v-if="stones.length > 1" class="inventory-photo-control" type="button" @click="stones.splice(index, 1)">{{ gem('remove') }}</button>
                </div>
                <strong class="inventory-gem-total">{{ gem('total') }} · {{ total === null ? gem('pending') : new Intl.NumberFormat(language === 'my' ? 'my-MM' : 'en').format(total) + ' MMK' }}</strong>
            </section>

            </div>
            <div class="inventory-form-actions"><a class="inventory-secondary-action" :href="edit ? `/inventory/${encodeURIComponent(payload.item.code)}` : '/inventory'">{{ tr('inventory.cancel') }}</a><button class="inventory-action" type="submit">{{ tr(edit ? 'inventory.saveChanges' : 'inventory.save') }}</button><span v-if="!edit">{{ tr('inventory.codeAfterSave') }}</span></div>
        </form></div>
        </div>
    </div>
</template>
