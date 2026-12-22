<script setup>
import { computed, inject, nextTick, onMounted, ref } from 'vue';

const props = defineProps({ wallets: [Object, Array], walletForm: Object, token: String, errors: Object });
const { tr } = inject('locale');
const methods = ['wavepay', 'kbzpay'];
const method = ref(null), name = ref(''), number = ref(''), dialog = ref(null), nameInput = ref(null);
const editingErrors = ref({});
let trigger = null;
const configured = key => Boolean(props.wallets?.[key]?.name && props.wallets?.[key]?.number);
const title = computed(() => tr(configured(method.value) ? 'pickup.walletEditTitle' : 'pickup.walletSetupTitle').replace(':wallet', tr('sale.' + method.value)));

async function open(key, event, old = null) {
    trigger = event?.currentTarget ?? null;
    method.value = key;
    name.value = old ? old.account_name ?? '' : props.wallets?.[key]?.name ?? '';
    number.value = old ? old.account_number ?? '' : props.wallets?.[key]?.number ?? '';
    editingErrors.value = old ? props.errors ?? {} : {};
    await nextTick();
    dialog.value?.showModal();
    nameInput.value?.focus();
}
function close() { dialog.value?.close(); }
function afterClose() {
    method.value = null;
    editingErrors.value = {};
    trigger?.focus();
}
onMounted(() => {
    if (methods.includes(props.walletForm?.wallet_method) && (props.errors?.account_name || props.errors?.account_number)) {
        open(props.walletForm.wallet_method, null, props.walletForm);
    }
});
</script>

<template>
    <section class="shop-profile-card wallet-panel" aria-labelledby="wallet-title">
        <header class="shop-profile-card-title wallet-panel-title">
            <div>
                <h2 id="wallet-title">{{ tr('pickup.walletAccounts') }}</h2>
                <p>{{ tr('pickup.walletOverview') }}</p>
            </div>
        </header>
        <div class="shop-profile-body">
            <div class="wallet-grid">
                <article v-for="key in methods" :key="key" class="wallet-card" :data-wallet="key">
                    <header class="wallet-card-header">
                        <div class="wallet-provider">
                            <span class="wallet-mark" :class="key" aria-hidden="true">{{ key === 'wavepay' ? 'W' : 'K' }}</span>
                            <div><h3>{{ tr('sale.' + key) }}</h3><p>{{ tr('pickup.walletType') }}</p></div>
                        </div>
                        <span class="wallet-status" :class="{ 'is-unconfigured': !configured(key) }">{{ tr(configured(key) ? 'pickup.walletConfigured' : 'pickup.walletUnconfigured') }}</span>
                    </header>
                    <dl v-if="configured(key)" class="wallet-card-body">
                        <div><dt>{{ tr('pickup.accountName') }}</dt><dd>{{ wallets[key].name }}</dd></div>
                        <div><dt>{{ tr('pickup.accountNumber') }}</dt><dd class="wallet-number">{{ wallets[key].number }}</dd></div>
                    </dl>
                    <div v-else class="wallet-card-body wallet-empty">
                        <span aria-hidden="true" class="wallet-empty-icon">+</span>
                        <div><strong>{{ tr('pickup.walletEmpty') }}</strong><p>{{ tr('pickup.walletEmptyHelp').replace(':wallet', tr('sale.'+key)) }}</p></div>
                    </div>
                    <footer class="wallet-card-footer">
                        <button type="button" :class="configured(key) ? 'shop-profile-secondary' : 'shop-profile-primary'" @click="open(key, $event)">
                            <svg v-if="configured(key)" viewBox="0 0 24 24" width="17" height="17" fill="none" aria-hidden="true"><path d="m4 20 1-5L16 4l4 4L9 19l-5 1Zm10-14 4 4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            <span v-else aria-hidden="true">+</span>
                            {{ tr(configured(key) ? 'pickup.walletEdit' : 'pickup.walletSetup') }}
                        </button>
                    </footer>
                </article>
            </div>
            <p class="wallet-helper"><span aria-hidden="true">i</span>{{ tr('pickup.walletAvailability') }}</p>
            <p v-if="Object.keys(errors ?? {}).some(key => /^(wavepay|kbzpay)_/.test(key))" class="sale-price-error" role="alert">{{ tr('pickup.walletError') }}</p>
        </div>
        <dialog ref="dialog" class="wallet-dialog" aria-labelledby="wallet-dialog-title" @close="afterClose">
            <template v-if="method">
                <header class="wallet-dialog-head">
                    <span class="wallet-mark" :class="method" aria-hidden="true">{{ method === 'wavepay' ? 'W' : 'K' }}</span>
                    <div><h2 id="wallet-dialog-title">{{ title }}</h2><p>{{ tr('pickup.walletDialogHelp') }}</p></div>
                    <button type="button" class="wallet-dialog-close" :aria-label="tr('pickup.walletClose')" @click="close">×</button>
                </header>
                <form class="shop-profile-form wallet-dialog-form" :action="'/shop-settings/wallets/' + method" method="post">
                    <input type="hidden" name="_token" :value="token">
                    <input type="hidden" name="_method" value="PATCH">
                    <div class="wallet-dialog-body">
                        <div>
                            <label for="wallet-account-name">{{ tr('pickup.accountName') }}</label>
                            <input id="wallet-account-name" ref="nameInput" name="account_name" v-model="name" maxlength="120" :aria-invalid="Boolean(editingErrors.account_name)" :aria-describedby="editingErrors.account_name ? 'wallet-name-error' : undefined">
                            <p v-if="editingErrors.account_name" id="wallet-name-error" class="sale-price-error">{{ tr('pickup.walletNameError') }}</p>
                        </div>
                        <div>
                            <label for="wallet-account-number">{{ tr('pickup.accountNumber') }}</label>
                            <input id="wallet-account-number" name="account_number" v-model="number" maxlength="60" :aria-invalid="Boolean(editingErrors.account_number)" :aria-describedby="editingErrors.account_number ? 'wallet-number-error' : undefined">
                            <p v-if="editingErrors.account_number" id="wallet-number-error" class="sale-price-error">{{ tr('pickup.walletNumberError') }}</p>
                        </div>
                        <p class="wallet-dialog-note">{{ tr('pickup.walletHelp') }}</p>
                    </div>
                    <footer class="wallet-dialog-footer shop-profile-actions">
                        <button class="shop-profile-secondary" type="button" @click="close">{{ tr('shopProfile.cancel') }}</button>
                        <button class="shop-profile-primary" type="submit">{{ tr('pickup.walletSave') }}</button>
                    </footer>
                </form>
            </template>
        </dialog>
    </section>
</template>
