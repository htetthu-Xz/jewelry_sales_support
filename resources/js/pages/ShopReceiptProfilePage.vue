<script setup>
import { computed, inject, nextTick, ref } from 'vue';

const props = defineProps({
    payload: { type: Object, required: true },
    token: String,
    errors: { type: Object, default: () => ({}) },
});
const { tr } = inject('locale');
const profile = computed(() => props.payload.profile ?? {});
const hasProfile = computed(() => Boolean(profile.value.name));
const activeErrors = ref(props.errors);
const isEditing = ref(!hasProfile.value || Object.keys(props.errors).length > 0);
const useOldInput = ref(Boolean(props.payload.form));
const formValues = computed(() => useOldInput.value ? props.payload.form : profile.value);
const nameInput = ref(null);
const editButton = ref(null);

async function startEdit() {
    isEditing.value = true;
    await nextTick();
    nameInput.value?.focus();
}

async function cancelEdit() {
    useOldInput.value = false;
    activeErrors.value = {};
    isEditing.value = false;
    await nextTick();
    editButton.value?.focus();
}
</script>

<template>
    <section class="workarea shop-profile-page" aria-labelledby="shop-profile-title">
        <header class="shop-profile-intro">
            <p class="shop-profile-kicker">{{ tr('navigation.workspace') }}</p>
            <h1 id="shop-profile-title">{{ tr('shopProfile.title') }}</h1>
            <p>{{ tr('shopProfile.help') }}</p>
        </header>


        <div class="shop-profile-grid">
            <section class="shop-profile-card" aria-labelledby="shop-profile-card-title">
                <header class="shop-profile-card-title">
                    <h2 id="shop-profile-card-title">{{ tr('shopProfile.profile') }}</h2>
                    <button v-if="!isEditing" ref="editButton" class="shop-profile-primary" type="button" @click="startEdit">
                        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m4 20 1-5L16 4l4 4L9 19l-5 1Zm10-14 4 4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        {{ tr('shopProfile.edit') }}
                    </button>
                </header>
                <div v-if="!isEditing" class="shop-profile-body">
                    <dl class="shop-profile-details">
                        <div><dt>{{ tr('shopProfile.name') }}</dt><dd class="shop-profile-name">{{ profile.name }}</dd></div>
                        <div><dt>{{ tr('shopProfile.addressLabel') }}</dt><dd>{{ profile.address || tr('shopProfile.notSet') }}</dd></div>
                        <div><dt>{{ tr('shopProfile.phoneLabel') }}</dt><dd>{{ profile.phone || tr('shopProfile.notSet') }}</dd></div>
                    </dl>
                    <p class="shop-profile-brand-note">{{ tr('shopProfile.sidebarNote') }}</p>
                </div>
                <form v-else class="shop-profile-body shop-profile-form" action="/shop-settings" method="post">
                    <input type="hidden" name="_token" :value="token">
                    <input type="hidden" name="_method" value="PATCH">
                    <div>
                        <label for="shop-profile-name">{{ tr('shopProfile.name') }}</label>
                        <input id="shop-profile-name" ref="nameInput" name="name" :value="formValues.name" required maxlength="120"
                            :aria-invalid="Boolean(activeErrors.name)" :aria-describedby="activeErrors.name ? 'shop-name-error' : undefined">
                        <p v-if="activeErrors.name" id="shop-name-error" class="sale-price-error">{{ tr('shopProfile.nameError') }}</p>
                    </div>
                    <div>
                        <label for="shop-profile-address">{{ tr('shopProfile.address') }}</label>
                        <textarea id="shop-profile-address" name="address" :value="formValues.address" rows="3" maxlength="240"
                            :aria-invalid="Boolean(activeErrors.address)" :aria-describedby="activeErrors.address ? 'shop-address-error' : undefined"></textarea>
                        <p v-if="activeErrors.address" id="shop-address-error" class="sale-price-error">{{ tr('shopProfile.addressError') }}</p>
                    </div>
                    <div>
                        <label for="shop-profile-phone">{{ tr('shopProfile.phone') }}</label>
                        <input id="shop-profile-phone" name="phone" type="tel" :value="formValues.phone" maxlength="60"
                            :aria-invalid="Boolean(activeErrors.phone)" :aria-describedby="activeErrors.phone ? 'shop-phone-error' : undefined">
                        <p v-if="activeErrors.phone" id="shop-phone-error" class="sale-price-error">{{ tr('shopProfile.phoneError') }}</p>
                    </div>
                    <div class="shop-profile-actions">
                        <button v-if="hasProfile" type="button" class="shop-profile-secondary" @click="cancelEdit">{{ tr('shopProfile.cancel') }}</button>
                        <button type="submit" class="shop-profile-primary">{{ tr('shopProfile.save') }}</button>
                    </div>
                </form>
            </section>
            <section class="shop-profile-card" aria-labelledby="shop-profile-preview-title">
                <header class="shop-profile-card-title"><h2 id="shop-profile-preview-title">{{ tr('shopProfile.preview') }}</h2></header>
                <div class="shop-profile-body">
                    <div v-if="hasProfile" class="shop-profile-paper">
                        <div class="shop-profile-rule" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none"><path d="m12 1 11 11-11 11L1 12Zm0 6 5 5-5 5-5-5Z" stroke="currentColor" stroke-width="1.2"/></svg>
                        </div>
                        <h3>{{ profile.name }}</h3>
                        <p v-if="profile.address">{{ profile.address }}</p>
                        <p v-if="profile.phone">{{ profile.phone }}</p>
                    </div>
                    <p v-else class="shop-profile-empty">{{ tr('shopProfile.emptyPreview') }}</p>
                    <p class="shop-profile-preview-note">{{ tr('shopProfile.futureOnly') }}<br>{{ tr('shopProfile.historyNote') }}</p>
                </div>
            </section>
        </div>
        <section class="shop-profile-card" style="margin-top: 18px">
            <header class="shop-profile-card-title"><h2>{{ tr('pickup.walletAccounts') }}</h2></header>
            <form class="shop-profile-body shop-profile-form" action="/shop-settings/wallets" method="post">
                <input type="hidden" name="_token" :value="token">
                <input type="hidden" name="_method" value="PATCH">
                <p>{{ tr('pickup.walletHelp') }}</p>
                <fieldset v-for="method in ['wavepay','kbzpay']" :key="method" style="display:grid;gap:8px;margin:10px 0">
                    <legend>{{ tr('sale.'+method) }}</legend>
                    <label :for="method+'-name'">{{ tr('pickup.accountName') }}</label>
                    <input :id="method+'-name'" :name="method+'_name'" :value="payload.wallets?.[method]?.name" maxlength="120">
                    <label :for="method+'-number'">{{ tr('pickup.accountNumber') }}</label>
                    <input :id="method+'-number'" :name="method+'_number'" :value="payload.wallets?.[method]?.number" maxlength="60">
                </fieldset>
                <p v-if="Object.keys(errors).some(key=>key.startsWith('wavepay_')||key.startsWith('kbzpay_'))" role="alert" class="sale-price-error">{{tr('pickup.walletError')}}</p>
                <div class="shop-profile-actions"><button class="shop-profile-primary" type="submit">{{tr('shopProfile.save')}}</button></div>
            </form>
        </section>
    </section>
</template>
