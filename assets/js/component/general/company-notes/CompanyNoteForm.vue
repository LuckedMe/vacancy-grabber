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
                <v-col>
                    <v-text-field
                        v-model="formData.notedAt"
                        :rules="formRules.notedAt"
                        :loading="loading"
                        :disabled="loading"
                        clearable
                        type="date"
                        :label="t('COMMON.NOTED_AT')"
                    ></v-text-field>
                </v-col>
            </v-row>

            <v-row>
                <v-col>
                    <v-textarea
                        v-model="formData.description"
                        :rules="formRules.description"
                        :loading="loading"
                        :autofocus="true"
                        clearable
                        :label="t('COMMON.NOTE')"
                        type="text"
                    ></v-textarea>
                </v-col>
            </v-row>
        </v-form>
    </v-card-text>
</template>

<script setup lang="ts">
    import {useI18n} from 'vue-i18n';
    import {computed, onMounted, ref, useTemplateRef} from 'vue';
    import {useCompanyNotesStore} from './store';
    import handleApiResponse, {clearFormErrors, normalizeFormToRequest, processApiResponse} from '../../../module/HandleApiResponse';
    import FormGlobalError from '../../../component/general/FormGlobalError.vue';
    import {formatDateUrl} from '../../../utils/DateUtils';
    import {scrollToFormFieldError} from '../../../utils/ScrollUtils';
    import dayjs from 'dayjs';
    import VacancyNote from '../../../model/vacancy/VacancyNote';
    import VacancyNoteFactory from '../../../model-factory/vacancy/VacancyNoteFactory';

    const {t} = useI18n();
    const companyNotesStore = useCompanyNotesStore();
    const emit = defineEmits(['form:done', 'form:unable-load']);
    const loading = ref(false);

    const props = defineProps({
        id: {type: String, required: true},
        noteId: {type: String, required: false, default: null},
    });

    const form = useTemplateRef('form');
    const formView = ref(true);
    const formData = ref({
        description: null as string | null,
        notedAt: formatDateUrl(dayjs()) as string | null,
    });
    const formErrors = ref({
        message: null,
        fields: {
            description: null,
            notedAt: null,
        },
    });
    const formRules = computed(() => ({
        description: [() => formErrors.value.fields.description ?? true],
        notedAt: [() => formErrors.value.fields.notedAt ?? true],
    }));

    onMounted(async () => {

        // load vacancy note
        if (props.noteId) {
            formView.value = true;
            clearFormErrors(formErrors.value);

            // get details
            await processApiResponse(companyNotesStore.loadCompanyNoteDetails(props.id as string, props.noteId as string), formErrors.value, new VacancyNoteFactory())
                .then((data: VacancyNote) => {
                    formView.value = true;
                    formData.value.description = data.description;
                    formData.value.notedAt = formatDateUrl(data.notedAt);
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
            scrollToFormFieldError();
            return;
        }

        loading.value = true;
        const data = normalizeFormToRequest(formData.value);
        const result = props.id && props.noteId
            ? await handleApiResponse(companyNotesStore.updateCompanyNote(props.id as string, props.noteId as string, data), formErrors.value)
            : await handleApiResponse(companyNotesStore.createCompanyNote(props.id as string, data), formErrors.value);

        if (!result || formErrors.value.message) {
            await form.value?.validate();
            loading.value = false;
            scrollToFormFieldError();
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
