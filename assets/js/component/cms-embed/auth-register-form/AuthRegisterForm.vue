<template>
    <v-card variant="outlined" class="mx-auto">
        <v-card-text v-if="registered">
            <v-alert type="success" variant="tonal">
                {{ t('AUTH.REGISTER.DONE') }}
            </v-alert>
        </v-card-text>

        <v-card-text v-else>
            <form-global-error v-if="formErrors.message" :errors="[formErrors.message as string]"></form-global-error>

            <v-form
                ref="form"
                validate-on="submit"
                :disabled="registerPageStore.loading"
                @submit.prevent="onSubmit"
            >
                <v-text-field
                    v-model="formData.firstName"
                    :rules="formRules.firstName"
                    :label="t('COMMON.FIRST_NAME')"
                    name="first_name"
                    autocomplete="given-name"
                ></v-text-field>
                <v-text-field
                    v-model="formData.lastName"
                    :rules="formRules.lastName"
                    :label="t('COMMON.LAST_NAME')"
                    name="last_name"
                    autocomplete="family-name"
                ></v-text-field>
                <v-text-field
                    v-model="formData.email"
                    :rules="formRules.email"
                    :label="t('COMMON.EMAIL')"
                    name="email"
                    type="email"
                    autocomplete="email"
                ></v-text-field>
                <v-text-field
                    v-model="formData.password"
                    :rules="formRules.password"
                    :label="t('COMMON.PASSWORD')"
                    name="password"
                    :type="passwordVisible ? 'text' : 'password'"
                    autocomplete="new-password"
                    :append-inner-icon="passwordVisible ? mdiEyeOff : mdiEye"
                    @click:append-inner="passwordVisible = !passwordVisible"
                ></v-text-field>
                <v-text-field
                    v-model="formData.passwordRepeat"
                    :rules="formRules.passwordRepeat"
                    :label="t('COMMON.REPEAT_PASSWORD')"
                    name="password_repeat"
                    :type="passwordRepeatVisible ? 'text' : 'password'"
                    autocomplete="new-password"
                    :append-inner-icon="passwordRepeatVisible ? mdiEyeOff : mdiEye"
                    @click:append-inner="passwordRepeatVisible = !passwordRepeatVisible"
                ></v-text-field>

                <div ref="captcha" class="mb-2"></div>
                <div v-if="formErrors.fields.captchaToken" class="text-error mb-2">
                    {{ formErrors.fields.captchaToken }}
                </div>

                <v-btn
                    type="submit"
                    color="primary"
                    variant="tonal"
                    :loading="registerPageStore.loading"
                >
                    {{ t('AUTH.REGISTER.SUBMIT') }}
                </v-btn>
            </v-form>
        </v-card-text>
    </v-card>
</template>

<script setup lang="ts">
    import {useI18n} from 'vue-i18n';
    import {computed, onMounted, ref, useTemplateRef} from 'vue';
    import {useRegisterPageStore} from './store';
    import {loadTurnstile, Turnstile} from '../../../module/Turnstile';
    import handleApiResponse, {clearFormErrors, normalizeFormToRequest} from '../../../module/HandleApiResponse';
    import FormGlobalError from '../../../component/general/FormGlobalError.vue';
    import {mdiEye, mdiEyeOff} from '@mdi/js';

    const {t} = useI18n();
    const registerPageStore = useRegisterPageStore();
    const form = useTemplateRef<{validate: () => Promise<{valid: boolean}>, resetValidation: () => void}>('form');
    const captcha = useTemplateRef<HTMLElement>('captcha');
    const registered = ref(false);
    // each password field has its own show / hide switch
    const passwordVisible = ref(false);
    const passwordRepeatVisible = ref(false);
    const siteKey = ref(null as string | null);

    let turnstile: Turnstile | null = null;
    let widgetId: string | null = null;

    const formData = ref({
        firstName: null as string | null,
        lastName: null as string | null,
        email: null as string | null,
        password: null as string | null,
        passwordRepeat: null as string | null,
        captchaToken: null as string | null,
    });
    const formErrors = ref({
        message: null as string | null,
        fields: {
            firstName: null as string | null,
            lastName: null as string | null,
            email: null as string | null,
            password: null as string | null,
            passwordRepeat: null as string | null,
            captchaToken: null as string | null,
        },
    });

    // a rule returns the server error of its field, or true when there is none
    const serverError = (field: keyof typeof formErrors.value.fields) => [() => formErrors.value.fields[field] ?? true];
    const formRules = computed(() => ({
        firstName: serverError('firstName'),
        lastName: serverError('lastName'),
        email: serverError('email'),
        password: serverError('password'),
        passwordRepeat: serverError('passwordRepeat'),
    }));

    onMounted(async () => {
        // resolve siteKey
        siteKey.value = document.documentElement.dataset.turnstileSiteKey || null;

        try {
            turnstile = await loadTurnstile();
            widgetId = turnstile.render(captcha.value as HTMLElement, {
                sitekey: siteKey.value ?? '',
                callback: (token: string) => formData.value.captchaToken = token,
                'expired-callback': () => formData.value.captchaToken = null,
            });
        } catch (e) {
            console.error(e);
            formErrors.value.message = t('COMMON.CAPTCHA_LOAD_FAILED');
        }
    });

    const onSubmit = async () => {
        clearFormErrors(formErrors.value);
        form.value?.resetValidation();

        const result = await handleApiResponse(registerPageStore.register(normalizeFormToRequest(formData.value)), formErrors.value);

        if (!result || formErrors.value.message) {
            // a Turnstile token works only once
            formData.value.captchaToken = null;

            if (turnstile && widgetId) {
                turnstile.reset(widgetId);
            }

            await form.value?.validate();
            return;
        }

        registered.value = true;
    };
</script>
