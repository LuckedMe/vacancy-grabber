<template>
    <v-row justify="center">
        <v-col cols="12" md="6">
            <v-card variant="outlined" class="mx-auto" max-width="500px">
                <v-card-title class="text-center mt-5">
                    Register
                </v-card-title>

                <v-card-text v-if="registered">
                    <v-alert type="success" variant="tonal">
                        Thanks! You can log in once your account is approved.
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
                            label="First name"
                            name="first_name"
                            autocomplete="given-name"
                        ></v-text-field>
                        <v-text-field
                            v-model="formData.lastName"
                            :rules="formRules.lastName"
                            label="Last name"
                            name="last_name"
                            autocomplete="family-name"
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
                            v-model="formData.password"
                            :rules="formRules.password"
                            label="Password"
                            name="password"
                            type="password"
                            autocomplete="new-password"
                        ></v-text-field>
                        <v-text-field
                            v-model="formData.passwordRepeat"
                            :rules="formRules.passwordRepeat"
                            label="Repeat password"
                            name="password_repeat"
                            type="password"
                            autocomplete="new-password"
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
                            Register
                        </v-btn>
                    </v-form>
                </v-card-text>

                <v-card-text class="text-center">
                    Already have an account? <a :href="loginUrl">Log in</a>.
                </v-card-text>
            </v-card>
        </v-col>
    </v-row>
</template>

<script setup lang="ts">
    import {computed, onMounted, ref, useTemplateRef} from 'vue';
    import {useRegisterPageStore} from '../store';
    import {loadTurnstile, Turnstile} from '../../../module/Turnstile';
    import handleApiResponse, {clearFormErrors, normalizeFormToRequest} from '../../../module/HandleApiResponse';
    import RouteGenerator from '../../../module/RouteGenerator';
    import FormGlobalError from '../../../component/general/FormGlobalError.vue';

    const props = defineProps({
        siteKey: {type: String, required: true},
    });

    const registerPageStore = useRegisterPageStore();
    const form = useTemplateRef<{validate: () => Promise<{valid: boolean}>, resetValidation: () => void}>('form');
    const captcha = useTemplateRef<HTMLElement>('captcha');
    const registered = ref(false);
    const loginUrl = RouteGenerator.generate('web.auth.login', {});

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
