<template>
    <v-card-text v-if="formErrors.message">
        <form-global-error :errors="[formErrors.message as string]"></form-global-error>
    </v-card-text>

    <v-progress-linear v-if="loading" indeterminate></v-progress-linear>

    <v-card-text v-if="formView">
        <div class="v-col-md-12 v-col-lg-9 v-col-xl-8 v-col-xxl-6">
            <v-form
                ref="form"
                validate-on="submit"
                :disabled="loading"
                name="login-form"
                @submit.prevent="onSubmit"
            >
                <v-row>
                    <v-col>
                        <v-text-field
                            v-model="formData.username"
                            :rules="formRules.username"
                            :loading="loading"
                            :autofocus="true"
                            clearable
                            name="username"
                            label="Username"
                            type="text"
                        ></v-text-field>
                    </v-col>
                </v-row>

                <v-row>
                    <v-col>
                        <v-text-field
                            v-model="formData.password"
                            :rules="formRules.password"
                            :loading="loading"
                            clearable
                            name="password"
                            label="Password"
                            :type="passwordVisible ? 'text' : 'password'"
                            :append-inner-icon="passwordVisible ? mdiEyeOff : mdiEye"
                            @click:append-inner="passwordVisible = !passwordVisible"
                        ></v-text-field>
                    </v-col>
                </v-row>

                <v-row>
                    <v-col>
                        <v-btn
                            :prepend-icon="mdiLoginVariant"
                            :loading="loading"
                            :disabled="loading"
                            type="submit"
                            color="primary"
                            text="Login"
                            class="px-4"
                            variant="tonal"
                            @click="onSubmit"
                        ></v-btn>
                    </v-col>
                </v-row>
            </v-form>
        </div>
    </v-card-text>
</template>

<script setup lang="ts">
    import {computed, ref, useTemplateRef} from 'vue';
    import {useLoginPageStore} from '../store';
    import {clearFormErrors} from '../../../module/HandleApiResponse';
    import FormGlobalError from '../../../component/general/FormGlobalError.vue';
    import {mdiEye, mdiEyeOff, mdiLoginVariant} from '@mdi/js';

    const loginPageStore = useLoginPageStore();
    const emit = defineEmits(['form:done', 'form:unable-load']);
    const loading = ref(false);

    const form = useTemplateRef('form');
    const formView = ref(true);
    const passwordVisible = ref(false);
    const formData = ref({
        username: null as string | null,
        password: null as string | null,
    });
    const formErrors = ref({
        message: null,
        fields: {
            username: null,
            password: null,
        },
    });
    const formRules = computed(() => ({
        username: [() => formErrors.value.fields.username ?? true],
        password: [() => formErrors.value.fields.password ?? true],
    }));

    const onSubmit = async () => {
        loading.value = true;

        // the spinner and the disabled form are reset on every way out, an unexpected error included
        try {
            clearFormErrors(formErrors.value);
            form.value?.resetValidation();
            const {valid: formIsValid} = await form.value?.validate() ?? {valid: false};

            if (!formIsValid) {
                return;
            }

            // apiLogin reports a failure in formErrors; after a successful login webLogin redirects the page
            await loginPageStore.apiLogin(formData.value.username ?? '', formData.value.password ?? '', formErrors.value);

            if (formErrors.value.message || Object.values(formErrors.value.fields).some(Boolean)) {
                await form.value?.validate();
                return;
            }

            emit('form:done');
        } finally {
            loading.value = false;
        }
    };

    // Explicitly expose the method to the parent
    defineExpose({
        onSubmit,
    });

</script>
