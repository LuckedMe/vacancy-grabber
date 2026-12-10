<template>
    <v-row justify="center">
        <v-col cols="12" md="6">
            <v-card variant="outlined" class="mx-auto" max-width="500px">
                <v-card-title class="text-center mt-5">
                    Contact us
                </v-card-title>

                <v-card-text v-if="sent">
                    <v-alert type="success" variant="tonal">
                        Thanks! Your message has been sent.
                    </v-alert>
                </v-card-text>

                <v-card-text v-else>
                    <form-global-error v-if="formErrors.message" :errors="[formErrors.message as string]"></form-global-error>

                    <v-form
                        ref="form"
                        validate-on="submit"
                        :disabled="contactUsPageStore.loading"
                        @submit.prevent="onSubmit"
                    >
                        <v-text-field
                            v-model="formData.name"
                            :rules="formRules.name"
                            label="Name"
                            name="name"
                            autocomplete="name"
                        ></v-text-field>
                        <v-text-field
                            v-model="formData.email"
                            :rules="formRules.email"
                            label="Email"
                            name="email"
                            type="email"
                            autocomplete="email"
                        ></v-text-field>
                        <v-text-field
                            v-model="formData.telegramUsername"
                            :rules="formRules.telegramUsername"
                            label="Telegram username (optional)"
                            name="telegram_username"
                            placeholder="@name"
                        ></v-text-field>
                        <v-textarea
                            v-model="formData.message"
                            :rules="formRules.message"
                            label="Message"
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
                            :loading="contactUsPageStore.loading"
                        >
                            Send
                        </v-btn>
                    </v-form>
                </v-card-text>
            </v-card>
        </v-col>
    </v-row>
</template>

<script setup lang="ts">
    import {computed, onMounted, ref, useTemplateRef} from 'vue';
    import {useContactUsPageStore} from '../store';
    import {loadTurnstile, Turnstile} from '../../../module/Turnstile';
    import handleApiResponse, {clearFormErrors, normalizeFormToRequest} from '../../../module/HandleApiResponse';
    import FormGlobalError from '../../../component/general/FormGlobalError.vue';

    const props = defineProps({
        siteKey: {type: String, required: true},
        name: {type: String, default: ''},
        email: {type: String, default: ''},
        telegramUsername: {type: String, default: ''},
    });

    const contactUsPageStore = useContactUsPageStore();
    const form = useTemplateRef<{validate: () => Promise<{valid: boolean}>, resetValidation: () => void}>('form');
    const captcha = useTemplateRef<HTMLElement>('captcha');
    const sent = ref(false);

    let turnstile: Turnstile | null = null;
    let widgetId: string | null = null;

    const formData = ref({
        name: (props.name || null) as string | null,
        email: (props.email || null) as string | null,
        telegramUsername: (props.telegramUsername || null) as string | null,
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

        const result = await handleApiResponse(contactUsPageStore.send(normalizeFormToRequest(formData.value)), formErrors.value);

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
