<template>
    <v-card variant="outlined" class="mx-auto">
        <v-card-text v-if="sent">
            <v-alert type="success" variant="tonal">
                If this account has Telegram connected, we sent a link there.
                No message? Ask an administrator.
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
                    v-model="formData.email"
                    :rules="emailRules"
                    label="Email"
                    name="email"
                    type="email"
                    autocomplete="email"
                ></v-text-field>

                <div ref="captcha" class="mb-2"></div>
                <div v-if="formErrors.fields.captchaToken" class="text-error mb-2">
                    {{ formErrors.fields.captchaToken }}
                </div>

                <v-btn type="submit" color="primary" variant="tonal" :loading="loading">
                    Send reset link
                </v-btn>
            </v-form>
        </v-card-text>
    </v-card>
</template>

<script setup lang="ts">
    import {onMounted, ref, useTemplateRef} from 'vue';
    import HttpClient from '../../../module/HttpClient';
    import handleApiResponse, {clearFormErrors, normalizeFormToRequest} from '../../../module/HandleApiResponse';
    import {loadTurnstile, Turnstile} from '../../../module/Turnstile';
    import FormGlobalError from '../../../component/general/FormGlobalError.vue';

    const form = useTemplateRef<{validate: () => Promise<{valid: boolean}>, resetValidation: () => void}>('form');
    const captcha = useTemplateRef<HTMLElement>('captcha');
    const loading = ref(false);
    const sent = ref(false);

    let turnstile: Turnstile | null = null;
    let widgetId: string | null = null;

    const formData = ref({
        email: null as string | null,
        captchaToken: null as string | null,
    });
    const formErrors = ref({
        message: null as string | null,
        fields: {
            email: null as string | null,
            captchaToken: null as string | null,
        },
    });
    const emailRules = [() => formErrors.value.fields.email ?? true];

    onMounted(async () => {
        try {
            turnstile = await loadTurnstile();
            widgetId = turnstile.render(captcha.value as HTMLElement, {
                // the page puts the key on <html>: the CMS content that holds this form cannot pass it
                sitekey: document.documentElement.dataset.turnstileSiteKey ?? '',
                callback: (token: string) => formData.value.captchaToken = token,
                'expired-callback': () => formData.value.captchaToken = null,
            });
        } catch (e) {
            console.error(e);
            formErrors.value.message = 'The check that you are human could not be loaded, please reload the page';
        }
    });

    const onSubmit = async () => {
        clearFormErrors(formErrors.value);
        form.value?.resetValidation();
        loading.value = true;

        const request = HttpClient
            .post('api.auth.forgot_password', {}, normalizeFormToRequest(formData.value))
            .finally(() => loading.value = false);
        const result = await handleApiResponse(request, formErrors.value);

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
