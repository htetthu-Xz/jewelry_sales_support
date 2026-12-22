<script setup>
import { computed, inject, nextTick, onMounted, ref } from 'vue';
import PasswordField from '../components/PasswordField.vue';

const { tr } = inject('locale');
const props = defineProps({ token: String, previousEmail: String, error: String });
const email = ref(props.previousEmail);
const busy = ref(false);
const errorSummary = ref(null);
const invalidCredentials = computed(() => props.error === 'invalid');
const message = computed(() => props.error === 'throttled'
    ? tr('auth.throttled')
    : tr('auth.invalid'));

onMounted(async () => {
    if (props.error) {
        await nextTick();
        errorSummary.value?.focus();
    }
});
</script>

<template>
    <section class="signin-wrap" id="signin" aria-labelledby="signin-title">
        <div class="intro">
            <div class="brand">
                <div class="brand-mark" aria-hidden="true">J</div>
                <div>
                    <div class="brand-name">{{ tr('app.name') }}</div>
                    <div class="brand-caption">{{ tr('app.workspace') }}</div>
                </div>
            </div>
            <div class="intro-copy">
                <div class="eyebrow">{{ tr('auth.administration') }}</div>
                <h1>{{ tr('auth.introduction') }}</h1>
                <p>{{ tr('auth.continue') }}</p>
            </div>
            <div class="intro-foot">{{ tr('auth.staff') }}</div>
        </div>
        <div class="form-pane">
            <form class="form-card" method="post" action="/admin/login" @submit="busy = true">
                <input type="hidden" name="_token" :value="token">
                <h2 id="signin-title">{{ tr('auth.signIn') }}</h2>
                <p class="form-sub">{{ tr('auth.details') }}</p>
                <div class="error-box" v-if="error" id="signin-error" ref="errorSummary" role="alert" tabindex="-1">
                    <span class="error-icon" aria-hidden="true">!</span>
                    <span>{{ message }}</span>
                </div>
                <div class="field">
                    <label for="email">{{ tr('auth.email') }}</label>
                    <div class="input-wrap">
                        <input id="email" name="email" type="email" autocomplete="username" placeholder="name@shop.com" v-model="email" required maxlength="255" :aria-invalid="invalidCredentials || undefined" :aria-describedby="error ? 'signin-error' : undefined">
                    </div>
                </div>
                <PasswordField :invalid="invalidCredentials" :error-id="error ? 'signin-error' : undefined" />
                <button class="primary" type="submit" :disabled="busy">{{ busy ? tr('auth.busy') : tr('auth.signIn') }}</button>
                <p class="form-note">{{ tr('auth.access') }}</p>
            </form>
        </div>
    </section>
</template>
