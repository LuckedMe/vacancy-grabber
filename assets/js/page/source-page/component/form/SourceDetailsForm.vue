<template>
    <v-card-text v-if="formErrors.message">
        <form-global-error :errors="[formErrors.message as string]"></form-global-error>
    </v-card-text>

    <v-progress-linear v-if="loading" indeterminate></v-progress-linear>

    <v-card-text v-if="formView" class="px-0 px-sm-4">
        <v-form
            ref="form"
            validate-on="submit"
            :disabled="loading"
            @submit.prevent="onSubmit"
        >
            <v-row>
                <v-col cols="12" sm="6">
                    <v-text-field
                        v-model="formData.name"
                        :rules="formRules.name"
                        :loading="loading"
                        :autofocus="true"
                        clearable
                        :label="t('SOURCE.NAME')"
                        type="text"
                    ></v-text-field>
                </v-col>

                <v-col cols="12" sm="6">
                    <v-select
                        v-model="formData.grabber"
                        :rules="formRules.grabber"
                        :loading="loading"
                        :items="itemsGrabberOptions"
                        clearable
                        :label="t('SOURCE.HANDLER')"
                        :placeholder="t('SOURCE.HANDLER_PLACEHOLDER')"
                    ></v-select>
                </v-col>
            </v-row>

            <v-row>
                <v-col>
                    <v-text-field
                        v-model="formData.url"
                        :rules="formRules.url"
                        :loading="loading"
                        clearable
                        :label="t('VACANCY.URL')"
                        type="text"
                    ></v-text-field>
                </v-col>
            </v-row>

            <v-row>
                <v-col>
                    <v-textarea
                        v-model="formData.description"
                        :rules="formRules.description"
                        :loading="loading"
                        clearable
                        auto-grow
                        :rows="3"
                        :label="t('SOURCE.DESCRIPTION')"
                    ></v-textarea>
                </v-col>
            </v-row>

            <v-row>
                <v-col cols="12" sm="6">
                    <v-select
                        v-model="formData.active"
                        :rules="formRules.active"
                        :loading="loading"
                        :items="activeOptions"
                        :disabled="isActivationLocked(formData.grabber)"
                        clearable
                        :label="t('SOURCE.ACTIVE')"
                    ></v-select>
                </v-col>
            </v-row>
        </v-form>
    </v-card-text>
</template>

<script setup lang="ts">
    import {useI18n} from 'vue-i18n';
    import {computed, onMounted, ref, useTemplateRef, watch} from 'vue';
    import {useSourcePageStore} from '../../store';
    import {itemsActiveFormOptions} from '../../../../utils/itemsActiveOptions';
    import handleApiResponse, {clearFormErrors, normalizeFormToRequest, processApiResponse} from '../../../../module/HandleApiResponse';
    import FormGlobalError from '../../../../component/general/FormGlobalError.vue';
    import SourceDetailsFactory from '../../../../model-factory/source/SourceDetailsFactory';
    import SourceDetails from '../../../../model/source/SourceDetails';
    import {isActivationLocked, itemsGrabberOptions} from '../../types/itemsGrabberOptions';

    const {t} = useI18n();
    const sourcePageStore = useSourcePageStore();
    const emit = defineEmits(['form:done', 'form:unable-load']);
    const loading = ref(false);
    const activeOptions = itemsActiveFormOptions();

    const props = defineProps({
        id: {type: String, required: false, default: null},
    });

    const form = useTemplateRef('form');
    const formView = ref(true);
    const formData = ref({
        grabber: null as string | null,
        name: null as string | null,
        url: null as string | null,
        description: null as string | null,
        active: false,
    });
    const formErrors = ref({
        message: null,
        fields: {
            grabber: null,
            name: null,
            url: null,
            description: null,
            active: null,
        },
    });
    const formRules = computed(() => ({
        grabber: [() => formErrors.value.fields.grabber ?? true],
        name: [() => formErrors.value.fields.name ?? true],
        url: [() => formErrors.value.fields.url ?? true],
        description: [() => formErrors.value.fields.description ?? true],
        active: [() => formErrors.value.fields.active ?? true],
    }));

    watch(
        () => [formData.value.grabber, formData.value.active],
        () => {
            if (isActivationLocked(formData.value.grabber)) {
                formData.value.active = false;
            }
        },
    );

    onMounted(async () => {
        if (props.id) {
            formView.value = true;
            clearFormErrors(formErrors.value);

            // get details
            await processApiResponse(sourcePageStore.loadDetails(props.id), formErrors.value, new SourceDetailsFactory())
                .then((data: SourceDetails) => {
                    formView.value = true;
                    formData.value.grabber = data.grabber;
                    formData.value.name = data.name;
                    formData.value.url = data.url;
                    formData.value.description = data.description;
                    formData.value.active = !!data.active;
                }, (/*response: ErrorResponse*/) => {
                    formView.value = false;
                    emit('form:unable-load');
                }).finally(() => loading.value = false);
        }
    });

    const onSubmit = async () => {
        loading.value = true;
        clearFormErrors(formErrors.value);
        form.value?.resetValidation();
        const {valid: formIsValid} = await form.value?.validate() ?? {valid: false};

        if (!formIsValid) {
            loading.value = true;
            return;
        }

        loading.value = true;
        const data = normalizeFormToRequest(formData.value);
        const result = props.id
            ? await handleApiResponse(sourcePageStore.update(props.id, data), formErrors.value)
            : await handleApiResponse(sourcePageStore.create(data), formErrors.value);

        if (!result || formErrors.value.message) {
            await form.value?.validate();
            loading.value = false;
            return;
        }

        loading.value = false;
        emit('form:done');
    };

    // Explicitly expose the method to the parent
    defineExpose({
        onSubmit,
    });

</script>
