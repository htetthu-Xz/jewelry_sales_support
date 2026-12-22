<script setup>
import { computed, inject, nextTick, ref } from 'vue';
import InventoryCategoryIcon from '../components/InventoryCategoryIcon.vue';
import InventoryActionIcon from '../components/InventoryActionIcon.vue';

const role=inject('internalRole','admin');
const { tr, language } = inject('locale');
const props = defineProps({ payload: Object });
const item = props.payload.item;
const documentToken = document.querySelector('#app').dataset.token;
const preview = ref(false);
const deleteDialog = ref(false);
const availability = ref(false);
const closeButton = ref(null);
const cancelDeleteButton = ref(null);
let previewOpener;
let deleteOpener;
const openPreview = async event => { previewOpener = event.currentTarget; preview.value = true; await nextTick(); closeButton.value?.focus(); };
const closePreview = () => { preview.value = false; nextTick(() => previewOpener?.focus()); };
const openDelete = async event => { deleteOpener = event.currentTarget; deleteDialog.value = true; await nextTick(); cancelDeleteButton.value?.focus(); };
const closeDelete = () => { deleteDialog.value = false; nextTick(() => deleteOpener?.focus()); };
const printLabel = () => window.print();
const trapDialogTab = event => {
    const controls = [...event.currentTarget.querySelectorAll('button')];
    const first = controls[0];
    const last = controls[controls.length - 1];
    if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
    else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
};
const myDigits = value => String(value).replace(/\d/g, digit => '၀၁၂၃၄၅၆၇၈၉'[Number(digit)]);
const myDate = value => `${myDigits(value.getDate())} ${tr(`inventory.month.${value.getMonth() + 1}`)} ${myDigits(value.getFullYear())}`;
const date = value => {
    const parsed = new Date(`${value}T00:00:00`);
    return language.value === 'my' ? myDate(parsed) : new Intl.DateTimeFormat('en-GB', { dateStyle: 'medium' }).format(parsed);
};
const dateTime = value => {
    const parsed = new Date(value);
    if (language.value === 'my') {
        const hour = myDigits(String(parsed.getHours()).padStart(2, '0'));
        const minute = myDigits(String(parsed.getMinutes()).padStart(2, '0'));
        return `${myDate(parsed)}, ${hour}:${minute}`;
    }
    return new Intl.DateTimeFormat('en-GB', { dateStyle: 'medium', timeStyle: 'short' }).format(parsed);
};
const grade = () => language.value === 'my' ? item.grade.label_my : item.grade.label_en;
const photos = [...(item.photos ?? [])].sort((a, b) => Number(b.cover) - Number(a.cover));
const selectedPhotoIndex = ref(0);
const selectedPhoto = computed(() => photos[selectedPhotoIndex.value]);
const localizedNumber = n => language.value === 'my' ? myDigits(n) : String(n);
const photoLabel = index => `${tr('inventory.photos.photo')} ${localizedNumber(index + 1)}`;
const photoCount = computed(() => language.value === 'my'
    ? `${localizedNumber(photos.length)} ${tr('inventory.photos.many')}`
    : `${photos.length} ${tr(photos.length === 1 ? 'inventory.photos.one' : 'inventory.photos.many')}`);
</script>

<template>
    <div class="workarea inventory-page inventory-detail-page" :class="{ 'inventory-print-open': preview }">
        <a class="inventory-back back-action" href="/inventory">← {{ tr('inventory.title') }}</a>
        <div class="inventory-detail-heading">
            <div class="inventory-detail-primary">
                <InventoryCategoryIcon :category="item.category" />
                <div>
                <div class="crumb">{{ tr('inventory.recordPiece') }}</div>
                <h1>{{ item.name }}</h1>
                <div class="inventory-identity"><code>{{ item.code }}</code><span class="inventory-status" :class="{ 'is-unavailable': item.status !== 'available' }">{{ tr(`inventory.${item.status}`) }}</span></div>
                </div>
            </div>
        </div>

        <div class="inventory-detail-actions"><a v-if="role!=='staff'&&!['sold','reserved'].includes(item.status)" class="inventory-action inventory-icon-action" :href="`/inventory/${encodeURIComponent(item.code)}/edit`"><InventoryActionIcon name="edit" />{{ tr('inventory.edit') }}</a><button v-if="role!=='staff'&&!['sold','reserved'].includes(item.status)" class="inventory-secondary-action" type="button" @click="availability = !availability">{{ tr('inventory.changeAvailability') }}</button><button class="inventory-secondary-action inventory-icon-action" type="button" @click="openPreview"><InventoryActionIcon name="label" />{{ tr('inventory.labelPreview') }}</button><button v-if="role!=='staff'&&!['sold','reserved'].includes(item.status)" class="inventory-secondary-action inventory-destructive-action" type="button" @click="openDelete">{{ tr('inventory.deletePiece') }}</button></div>
        <form v-if="availability" class="inventory-availability-change" method="post" :action="`/inventory/${encodeURIComponent(item.code)}/availability`"><input type="hidden" name="_token" :value="documentToken"><input type="hidden" name="_method" value="PATCH"><p>{{ tr('inventory.chooseAvailability') }}</p><label><input type="radio" name="status" value="available" :checked="item.status === 'available'">{{ tr('inventory.available') }}</label><label><input type="radio" name="status" value="unavailable" :checked="item.status === 'unavailable'">{{ tr('inventory.unavailable') }}</label><button class="inventory-action" type="submit">{{ tr('inventory.saveChanges') }}</button></form>

        <div class="inventory-detail-content-grid"><section class="inventory-detail-panel" :aria-label="tr('inventory.pieceInformation')">
            <h2>{{ tr('inventory.pieceInformation') }}</h2>
            <dl class="inventory-detail-grid">
                <div class="inventory-weight-highlight"><dt>{{ tr('inventory.weight') }}</dt><dd>{{ item.weight.kyattha }} / {{ item.weight.pae }} / {{ item.weight.yway }}<small>{{ tr('inventory.weightUnits') }}</small></dd></div>
                <div><dt>{{ tr('inventory.purity') }}</dt><dd>{{ grade() }}</dd></div>
                <div><dt>{{ tr('inventory.category') }}</dt><dd>{{ tr(`category.${item.category}`) }}</dd></div>
                <div><dt>{{ tr('inventory.intakeDate') }}</dt><dd>{{ date(item.intakeDate) }}</dd></div>
                <div><dt>{{ tr('inventory.source') }}</dt><dd>{{ tr(item.source === 'purchased' ? 'inventory.purchased' : 'inventory.inHouse') }}</dd></div>
                <div><dt>{{ tr('inventory.wastageAllowance') }}</dt><dd v-if="item.saleDefaults.wastage">{{ item.saleDefaults.wastage.pae }} {{ tr('inventory.pae') }} / {{ item.saleDefaults.wastage.yway }} {{ tr('inventory.yway') }}</dd><dd v-else>{{ tr('inventory.unset') }}</dd></div>
                <div><dt>{{ tr('inventory.workmanship') }}</dt><dd>{{ item.saleDefaults.workmanship === null ? tr('inventory.unset') : `${Number(item.saleDefaults.workmanship).toLocaleString(language === 'my' ? 'my-MM' : 'en-US')} MMK` }}</dd></div>
            </dl>
        </section>
        <div class="inventory-detail-side" :class="{ 'has-item-photos': photos.length }">
        <section v-if="selectedPhoto" class="inventory-detail-photos" aria-labelledby="item-photos-heading">
            <div class="inventory-detail-photos-heading">
                <h2 id="item-photos-heading">{{ tr('inventory.gems.photos') }}</h2>
                <span>{{ photoCount }}</span>
            </div>
            <div class="inventory-detail-photo-main">
                <img :src="selectedPhoto.url" :alt="`${item.name}: ${photoLabel(selectedPhotoIndex)}`">
                <span v-if="selectedPhoto.cover">{{ tr('inventory.photos.cover') }}</span>
            </div>
            <div v-if="photos.length > 1" class="inventory-detail-photo-thumbs">
                <button v-for="(photo, index) in photos" :key="photo.id" type="button"
                    :aria-label="photo.cover ? `${photoLabel(index)} (${tr('inventory.photos.cover')})` : photoLabel(index)"
                    :aria-pressed="index === selectedPhotoIndex" @click="selectedPhotoIndex = index">
                    <img :src="photo.url" alt="">
                </button>
            </div>
        </section>
        <section class="inventory-detail-panel inventory-audit" :aria-label="tr('inventory.recordHistory')">
            <h2>{{ tr('inventory.recordHistory') }}</h2>
            <dl class="inventory-detail-grid">
                <div><dt>{{ tr('inventory.creator') }}</dt><dd>{{ item.creator }}</dd></div>
                <div><dt>{{ tr('inventory.createdAt') }}</dt><dd>{{ dateTime(item.createdAt) }}</dd></div>
                <div><dt>{{ tr('inventory.updatedAt') }}</dt><dd>{{ dateTime(item.updatedAt) }}</dd></div>
            </dl>
        </section></div></div>
        <div v-if="preview" class="inventory-preview-backdrop" @click.self="closePreview"><section class="inventory-preview-drawer" role="dialog" aria-modal="true" :aria-label="tr('inventory.labelPreview')" @keydown.esc.stop="closePreview" @keydown.tab="trapDialogTab"><button ref="closeButton" class="inventory-preview-close" type="button" @click="closePreview" :aria-label="tr('inventory.close')">×</button><h2>{{ tr('inventory.labelPreview') }}</h2><div class="inventory-paper-label"><img :src="payload.qrImage" :alt="tr('inventory.qrAlt')"><div><strong>{{ item.name }}</strong><code>{{ item.code }}</code><span>{{ grade() }}</span><span>{{ item.weight.kyattha }} / {{ item.weight.pae }} / {{ item.weight.yway }}</span><small>{{ tr('inventory.weightUnits') }}</small></div></div><p>{{ tr('inventory.labelContents') }}</p><button class="inventory-action" type="button" @click="printLabel">{{ tr('inventory.printLabel') }}</button><button class="inventory-secondary-action" type="button" @click="closePreview">{{ tr('inventory.close') }}</button></section></div>
        <div v-if="deleteDialog" class="inventory-delete-backdrop" @click.self="closeDelete"><section class="inventory-delete-dialog" role="dialog" aria-modal="true" aria-labelledby="inventory-delete-title" aria-describedby="inventory-delete-explanation" @keydown.esc.stop="closeDelete" @keydown.tab="trapDialogTab"><h2 id="inventory-delete-title">{{ tr('inventory.deleteTitle') }}</h2><div class="inventory-delete-identity"><strong>{{ item.name }}</strong><code>{{ item.code }}</code></div><p id="inventory-delete-explanation">{{ tr('inventory.deleteExplanation') }}</p><form method="post" :action="`/inventory/${encodeURIComponent(item.code)}`"><input type="hidden" name="_token" :value="documentToken"><input type="hidden" name="_method" value="DELETE"><div class="inventory-delete-actions"><button ref="cancelDeleteButton" class="inventory-secondary-action" type="button" @click="closeDelete">{{ tr('inventory.cancel') }}</button><button class="inventory-delete-confirm" type="submit">{{ tr('inventory.deletePiece') }}</button></div></form></section></div>
    </div>
</template>
