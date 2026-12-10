<template>
    <v-row justify="center">
        <v-col cols="12" md="6">
            <v-card variant="outlined" class="mx-auto" max-width="500px">
                <v-card-title class="text-center mt-5">
                    New password
                </v-card-title>

                <v-card-text v-if="changed">
                    <v-alert type="success" variant="tonal">
                        Password changed.
                    </v-alert>
                </v-card-text>

                <v-card-text v-else-if="!formData.token">
                    <v-alert type="warning" variant="tonal">
                        This link is incomplete. Open it from the Telegram message, or ask for a new one.
                    </v-alert>
                </v-card-text>

                <v-card-text v-else>
                    <form-global-error v-if="formErrors.message" :errors="[formErrors.message as string]"></form-global-error>
                    <div v-if="formErrors.fields.token" class="text-error mb-4">
                        {{ formErrors.fields.token }}
                    </div>

                    <v-form
                        ref="form"
                        validate-on="submit"
                        :disabled="loading"
                        @submit.prevent="onSubmit"
                    >
                        <v-text-field
                            v-model="formData.password"
                            :rules="passwordRules"
                            label="New password"
                            name="password"
                            type="password"
                            autocomplete="new-password"
                        ></v-text-field>
                        <v-text-field
                            v-model="formData.passwordRepeat"
                            :rules="passwordRepeatRules"
                            label="Repeat password"
                            name="password_repeat"
                            type="password"
                            autocomplete="new-password"
                        ></v-text-field>

                        <v-btn type="submit" color="primary" variant="tonal" :loading="loading">
                            Save
                        </v-btn>
                    </v-form>
                </v-card-text>

                <v-card-text class="text-center">
                    <a :href="RouteGenerator.login()">Log in</a>
                    <template v-if="!changed">
                        · <a :href="forgotPasswordUrl">Ask for a new link</a>
                    </template>
                </v-card-text>
            </v-card>
        </v-col>
    </v-row>
</template>

<script setup lang="ts">
    import {ref, useTemplateRef} from 'vue';
    import HttpClient from '../../../module/HttpClient';
    import handleApiResponse, {clearFormErrors, normalizeFormToRequest} from '../../../module/HandleApiResponse';
    import RouteGenerator from '../../../module/RouteGenerator';
    import FormGlobalError from '../../../component/general/FormGlobalError.vue';

    const form = useTemplateRef<{validate: () => Promise<{valid: boolean}>, resetValidation: () => void}>('form');
    const loading = ref(false);
    const changed = ref(false);
    const forgotPasswordUrl = RouteGenerator.generate('web.auth.forgot_password', {});

    const formData = ref({
        // after "#", so the browser never sends it to the server with the page request
        token: window.location.hash.slice(1) || null,
        password: null as string | null,
        passwordRepeat: null as string | null,
    });
    const formErrors = ref({
        message: null as string | null,
        fields: {
            token: null as string | null,
            password: null as string | null,
            passwordRepeat: null as string | null,
        },
    });
    const passwordRules = [() => formErrors.value.fields.password ?? true];
    const passwordRepeatRules = [() => formErrors.value.fields.passwordRepeat ?? true];

    const onSubmit = async () => {
        clearFormErrors(formErrors.value);
        form.value?.resetValidation();
        loading.value = true;

        const request = HttpClient
            .post('api.auth.reset_password', {}, normalizeFormToRequest(formData.value))
            .finally(() => loading.value = false);
        const result = await handleApiResponse(request, formErrors.value);

        if (!result || formErrors.value.message) {
            await form.value?.validate();
            return;
        }

        changed.value = true;
    };
</script>
