<template>
    <v-row justify="center">
        <v-col cols="12" md="6">
            <v-card variant="outlined" class="mx-auto" max-width="500px">
                <v-card-title class="text-center mt-5">
                    Forgot password
                </v-card-title>

                <v-card-text v-if="sent">
                    <v-alert type="success" variant="tonal">
                        If this account has Telegram connected, we sent a link there.
                        No message? Ask an administrator.
                    </v-alert>
                </v-card-text>

                <v-card-text v-else>
                    <p class="mb-4">
                        We will send a link to set a new password to your Telegram.
                    </p>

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

                <v-card-text class="text-center">
                    <a :href="RouteGenerator.login()">Back to log in</a>
                </v-card-text>
            </v-card>
        </v-col>
    </v-row>
</template>

<script setup lang="ts">
    import {onMounted, ref, useTemplateRef} from 'vue';
    import HttpClient from '../../../module/HttpClient';
    import handleApiResponse, {clearFormErrors, normalizeFormToRequest} from '../../../module/HandleApiResponse';
    import RouteGenerator from '../../../module/RouteGenerator';
    import {loadTurnstile, Turnstile} from '../../../module/Turnstile';
    import FormGlobalError from '../../../component/general/FormGlobalError.vue';

    const props = defineProps({
        siteKey: {type: String, required: true},
    });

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
                sitekey: props.siteKey,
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
