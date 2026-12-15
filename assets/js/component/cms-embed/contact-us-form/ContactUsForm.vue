<template>
    <v-card variant="outlined" class="mx-auto">
        <v-card-text v-if="sent">
            <v-alert type="success" variant="tonal">
                {{ t('CONTACT.SENT') }}
            </v-alert>
        </v-card-text>

        <v-card-text v-else>
            <form-global-error v-if="formErrors.message" :errors="[formErrors.message as string]"></form-global-error>

            <v-form
                ref="form"
                validate-on="submit"
                :disabled="loading"
                @submit.prevent="onSubmit"
            >
                <v-text-field
                    v-model="formData.name"
                    :rules="formRules.name"
                    :label="t('CONTACT.NAME')"
                    name="name"
                    autocomplete="name"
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
                    v-model="formData.telegramUsername"
                    :rules="formRules.telegramUsername"
                    :label="t('CONTACT.TELEGRAM_USERNAME')"
                    name="telegram_username"
                    placeholder="@name"
                ></v-text-field>
                <v-textarea
                    v-model="formData.message"
                    :rules="formRules.message"
                    :label="t('CONTACT.MESSAGE')"
                    name="message"
                    rows="5"
                    maxlength="2000"
                    counter="2000"
                ></v-textarea>

                <div ref="captcha" class="mb-2"></div>
                <div v-if="formErrors.fields.captchaToken" class="text-error mb-2">
                    {{ formErrors.fields.captchaToken }}
                </div>

                <v-btn
                    type="submit"
                    color="primary"
                    variant="tonal"
                    :loading="loading"
                >
                    {{ t('CONTACT.SEND') }}
                </v-btn>
            </v-form>
        </v-card-text>
    </v-card>
</template>

<script setup lang="ts">
    import {useI18n} from 'vue-i18n';
    import {computed, onMounted, ref, useTemplateRef} from 'vue';
    import {useContactUsFormStore} from './store';
    import {loadTurnstile, Turnstile} from '../../../module/Turnstile';
    import handleApiResponse, {clearFormErrors, normalizeFormToRequest} from '../../../module/HandleApiResponse';
    import FormGlobalError from '../../../component/general/FormGlobalError.vue';

    const {t} = useI18n();
    const contactUsFormStore = useContactUsFormStore();
    const loading = computed(() => contactUsFormStore.loading);
    const form = useTemplateRef<{validate: () => Promise<{valid: boolean}>, resetValidation: () => void}>('form');
    const captcha = useTemplateRef<HTMLElement>('captcha');
    const sent = ref(false);
    const siteKey = ref(null as string | null);

    let turnstile: Turnstile | null = null;
    let widgetId: string | null = null;

    const formData = ref({
        name: null as string | null,
        email: null as string | null,
        telegramUsername: null as string | null,
        message: null as string | null,
        captchaToken: null as string | null,
    });

    const formErrors = ref({
        message: null as string | null,
        fields: {
            name: null as string | null,
            email: null as string | null,
            telegramUsername: null as string | null,
            message: null as string | null,
            captchaToken: null as string | null,
        },
    });

    // a rule returns the server error of its field, or true when there is none
    const serverError = (field: keyof typeof formErrors.value.fields) => [() => formErrors.value.fields[field] ?? true];
    const formRules = computed(() => ({
        name: serverError('name'),
        email: serverError('email'),
        telegramUsername: serverError('telegramUsername'),
        message: serverError('message'),
    }));

    onMounted(async () => {
        // resolve siteKey
        siteKey.value = document.documentElement.dataset.turnstileSiteKey || null;

        // prefill the form with the logged-in user's data
        const userData = document.querySelector<HTMLElement>('[data-user-name]')?.dataset;
        formData.value.name = userData?.userName || null;
        formData.value.email = userData?.userEmail || null;
        formData.value.telegramUsername = userData?.userTelegramUsername || null;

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

        const result = await handleApiResponse(contactUsFormStore.send(normalizeFormToRequest(formData.value)), formErrors.value);

        if (!result || formErrors.value.message) {
            // a Turnstile token works only once
            formData.value.captchaToken = null;

            if (turnstile && widgetId) {
                turnstile.reset(widgetId);
            }

            await form.value?.validate();
            return;
        }

        sent.value = true;
    };
</script>
