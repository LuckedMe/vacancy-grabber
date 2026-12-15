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
                    {{ t('VACANCY.VIEWED_COLON') }}
                    <v-switch
                        v-model="formData.viewed"
                        :rules="formRules.viewed"
                        :loading="loading"
                        clearable
                        :true-icon="mdiCheck"
                        :false-icon="mdiClose"
                        color="success"
                        size="x-large"
                    ></v-switch>
                </v-col>

                <v-col cols="12" sm="6">
                    <v-text-field
                        v-model="formData.deadLineAt"
                        :rules="formRules.deadLineAt"
                        :loading="loading"
                        :disabled="loading"
                        clearable
                        type="date"
                        :label="t('VACANCY.DEADLINE_AT')"
                        @update:modelValue="onDeadLineAtUpdated"
                    ></v-text-field>
                </v-col>
            </v-row>

            <v-row>
                <v-col cols="12" sm="6">
                    <v-select
                        v-model="formData.status"
                        :rules="formRules.status"
                        :loading="loading"
                        :items="statusOptions"
                        clearable
                        :label="t('VACANCY.STATUS_LABEL')"
                        @update:modelValue="onStatusUpdated"
                    ></v-select>
                </v-col>

                <v-col cols="12" sm="6">
                    <v-text-field
                        v-model="formData.resumeSentAt"
                        :rules="formRules.resumeSentAt"
                        :loading="loading"
                        :disabled="loading"
                        clearable
                        type="date"
                        :label="t('VACANCY.RESUME_SENT_AT')"
                        @update:modelValue="onResumeSentAtUpdated"
                    ></v-text-field>
                    <!-- <a @click.prevent="onResumeSentAtToday" href="javascript:void(0)">Today</a>-->
                </v-col>
            </v-row>

            <v-row>
                <v-col cols="12" sm="6">
                    <v-text-field
                        v-model="formData.notedAt"
                        :rules="formRules.notedAt"
                        :loading="loading"
                        :disabled="loading"
                        clearable
                        type="date"
                        :label="t('COMMON.NOTED_AT')"
                        @update:modelValue="onNotedAtUpdated"
                    ></v-text-field>
                </v-col>
            </v-row>

            <v-row>
                <v-col cols="12">
                    <div class="d-flex flex-column align-start mb-2">
                        <a
                            v-for="item in noteTemplates"
                            :key="item.key"
                            class="py-1"
                            href="javascript:void(0)"
                            @click.prevent="onNoteAddTemplate(item.key, item.title)"
                        >
                            {{ item.title }}
                        </a>
                    </div>
                    <v-textarea
                        v-model="formData.note"
                        :rules="formRules.note"
                        :loading="loading"
                        clearable
                        :label="t('COMMON.NOTE')"
                        type="text"
                        @update:modelValue="onNoteUpdated"
                    ></v-textarea>
                </v-col>
            </v-row>
        </v-form>
    </v-card-text>
</template>

<script setup lang="ts">
    import {useI18n} from 'vue-i18n';
    import {computed, onMounted, ref, useTemplateRef} from 'vue';
    import {useVacancyPageStore} from '../../store';
    import handleApiResponse, {
        clearFormErrors,
        normalizeFormToRequest,
        processApiResponse,
    } from '../../../../module/HandleApiResponse';
    import FormGlobalError from '../../../../component/general/FormGlobalError.vue';
    import VacancyDetailsFactory from '../../../../model-factory/vacancy/VacancyDetailsFactory';
    import VacancyDetails from '../../../../model/vacancy/VacancyDetails';
    import {formatDateUrl} from '../../../../utils/DateUtils';
    import {itemsIsResumeStatusOptions} from '../types/itemsIsResumeStatusOptions';
    import {scrollToFormFieldError} from '../../../../utils/ScrollUtils';
    import {mdiCheck, mdiClose} from '@mdi/js';
    import dayjs from 'dayjs';

    const {t} = useI18n();
    const vacancyPageStore = useVacancyPageStore();
    const emit = defineEmits(['form:done', 'form:unable-load']);
    const loading = ref(false);
    const statusOptions = itemsIsResumeStatusOptions();

    const props = defineProps({
        id: {type: String, required: true},
    });

    const form = useTemplateRef('form');
    const formView = ref(true);
    const formData = ref({
        viewed: false,
        status: null as string | null,
        resumeSentAt: null as string | null,
        deadLineAt: null as string | null,
        notedAt: null as string | null,
        note: null as string | null,
    });
    const formErrors = ref({
        message: null,
        fields: {
            viewed: null,
            status: null,
            resumeSentAt: null,
            deadLineAt: null,
            notedAt: null,
            note: null,
        },
    });
    const formRules = computed(() => ({
        viewed: [() => formErrors.value.fields.viewed ?? true],
        status: [() => formErrors.value.fields.status ?? true],
        resumeSentAt: [() => formErrors.value.fields.resumeSentAt ?? true],
        deadLineAt: [() => formErrors.value.fields.deadLineAt ?? true],
        notedAt: [() => formErrors.value.fields.notedAt ?? true],
        note: [() => formErrors.value.fields.note ?? true],
    }));

    const noteTemplates = computed(() => [
        {key: 'DOU', title: t('VACANCY.NOTE_TEMPLATE.DOU')},
        {key: 'Djinni', title: t('VACANCY.NOTE_TEMPLATE.DJINNI')},
        {key: 'no-feedback', title: t('VACANCY.NOTE_TEMPLATE.NO_FEEDBACK')},
        {key: 'inactive-vacancy', title: t('VACANCY.NOTE_TEMPLATE.INACTIVE')},
    ]);

    onMounted(async () => {
        // load vacancy
        if (props.id) {
            formView.value = true;
            clearFormErrors(formErrors.value);

            // get details
            await processApiResponse(vacancyPageStore.loadDetails(props.id), formErrors.value, new VacancyDetailsFactory())
                .then((data: VacancyDetails) => {
                    formData.value.viewed = !!data.viewed;
                    formData.value.status = data.status;
                    formData.value.resumeSentAt = formatDateUrl(data.resumeSentAt);
                    formData.value.deadLineAt = formatDateUrl(data.deadLineAt);
                    formData.value.notedAt = null;
                    formData.value.note = null;
                }, (/*response: ErrorResponse*/) => {
                    formView.value = false;
                    emit('form:unable-load');
                }).finally(() => loading.value = false);
        }
    });

    const onStatusUpdated = () => {
        formData.value.viewed = true;
    };

    // const onResumeSentAtToday = () => {
    //     formData.value.resumeSentAt = formatDateUrl(dayjs());
    //     onResumeSentAtUpdated();
    // };

    const onResumeSentAtUpdated = () => {
        formData.value.viewed = true;
    };

    const onDeadLineAtUpdated = () => {
        formData.value.viewed = true;
    };

    const onNotedAtUpdated = () => {
        formData.value.viewed = true;
    };

    const onNoteAddTemplate = (key: string, value: string) => {

        if (key === 'no-feedback' || key === 'inactive-vacancy') {
            formData.value.status = 'done';
        }

        if (formData.value.resumeSentAt === null) {
            formData.value.resumeSentAt = formatDateUrl(dayjs());
        }

        if (formData.value.notedAt === null) {
            formData.value.notedAt = formatDateUrl(dayjs());
        }

        if (formData.value.note === null) {
            formData.value.note = '';
        }

        formData.value.note = formData.value.note + value + '\n';
        onNoteUpdated(formData.value.note as string);
    };

    const onNoteUpdated = (value: string) => {
        formData.value.viewed = true;

        if (value.length === 0
            && formData.value.notedAt
        ) {
            formData.value.notedAt = null;
        }

        if (value.length > 0
            && !formData.value.notedAt
        ) {
            const today = dayjs();
            formData.value.notedAt = formatDateUrl(today);
        }
    };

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
        const data = {
            properties: Object.keys(normalizeFormToRequest(formData.value)),
            ... normalizeFormToRequest(formData.value),
        };

        const result = await handleApiResponse(vacancyPageStore.createDetails(props.id as string, data), formErrors.value);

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
