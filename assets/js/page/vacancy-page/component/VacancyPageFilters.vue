<template>
    <v-card-text>
        <div class="v-col-md-12 v-col-lg-9 v-col-xl-8 v-col-xxl-6">
            <v-form
                ref="form"
                validate-on="submit"
                :loading="loading"
                @submit.prevent="onSubmit"
            >
                <v-row v-if="formErrors.message">
                    <v-col cols="auto">
                        <div class="text-red">
                            {{ formErrors.message }}
                        </div>
                    </v-col>
                </v-row>

                <v-row>
                    <v-col cols="auto" style="min-width: 200px;">
                        <v-text-field
                            v-model="vacancyPageStore.filters.startDay"
                            :rules="formRules.startDay"
                            :loading="loading"
                            :disabled="loading"
                            clearable
                            type="date"
                            label="Created At From"
                            @update:model-value="onUpdate()"
                        ></v-text-field>
                    </v-col>

                    <v-col cols="auto" style="min-width: 200px;">
                        <v-text-field
                            v-model="vacancyPageStore.filters.endDay"
                            :rules="formRules.endDay"
                            :loading="loading"
                            :disabled="loading"
                            clearable
                            type="date"
                            label="Created At To"
                            @update:model-value="onUpdate()"
                        ></v-text-field>
                    </v-col>

                    <v-col cols="auto" style="min-width: 200px;">
                        <v-autocomplete
                            v-model="vacancyPageStore.filters.viewed"
                            :rules="formRules.viewed"
                            :loading="loading"
                            :disabled="loading"
                            :items="itemsViewedFiltersOptions"
                            clearable
                            label="Is Viewed?"
                            placeholder="All"
                            autocomplete="off"
                            @update:model-value="onUpdate()"
                        ></v-autocomplete>
                    </v-col>
                </v-row>

                <v-row>
                    <v-col cols="auto" style="min-width: 200px;">
                        <v-autocomplete
                            v-model="vacancyPageStore.filters.status"
                            :rules="formRules.status"
                            :loading="loading"
                            :disabled="loading"
                            :items="itemsIsResumeStatusOptions"
                            clearable
                            label="Status"
                            placeholder="All"
                            @update:model-value="onUpdate()"
                        ></v-autocomplete>
                    </v-col>

                    <v-col cols="auto" style="min-width: 200px;">
                        <v-autocomplete
                            v-model="vacancyPageStore.filters.source"
                            :rules="formRules.source"
                            :loading="loading"
                            :disabled="loading"
                            :items="sourceSummaryItems"
                            item-value="id"
                            item-title="name"
                            clearable
                            label="Source"
                            placeholder="All"
                            autocomplete="off"
                            @update:model-value="onUpdate()"
                        ></v-autocomplete>
                    </v-col>

                    <v-col cols="auto" style="min-width: 200px;">
                        <v-autocomplete
                            v-model="vacancyPageStore.filters.company"
                            :rules="formRules.company"
                            :loading="loading"
                            :disabled="loading"
                            :items="companySummaryItems"
                            item-value="id"
                            item-title="name"
                            clearable
                            label="Company"
                            placeholder="All"
                            autocomplete="off"
                            @update:model-value="onUpdate()"
                        ></v-autocomplete>
                    </v-col>
                </v-row>

                <v-divider class="my-2"></v-divider>

                <v-row>
                    <v-col cols="auto" style="min-width: 200px;">
                        <v-autocomplete
                            v-model="vacancyPageStore.filters.isResumeSent"
                            :rules="formRules.isResumeSent"
                            :loading="loading"
                            :disabled="loading"
                            :items="itemsIsResumeSentOptions"
                            clearable
                            label="Is Resume Sent?"
                            placeholder="All"
                            autocomplete="off"
                            @update:model-value="onUpdate()"
                        ></v-autocomplete>
                    </v-col>

                    <v-col cols="auto" style="min-width: 200px;">
                        <v-text-field
                            v-model="vacancyPageStore.filters.resumeSentStartDay"
                            :rules="formRules.resumeSentStartDay"
                            :loading="loading"
                            :disabled="loading"
                            clearable
                            type="date"
                            label="Resume Sent From"
                            @update:model-value="onUpdate()"
                        ></v-text-field>
                    </v-col>

                    <v-col cols="auto" style="min-width: 200px;">
                        <v-text-field
                            v-model="vacancyPageStore.filters.resumeSentEndDay"
                            :rules="formRules.resumeSentEndDay"
                            :loading="loading"
                            :disabled="loading"
                            clearable
                            type="date"
                            label="Resume Sent To"
                            @update:model-value="onUpdate()"
                        ></v-text-field>
                    </v-col>
                </v-row>
                <v-divider class="my-2"></v-divider>

                <v-row>
                    <v-col cols="auto" style="min-width: 200px;">
                        <v-autocomplete
                            v-model="vacancyPageStore.filters.isDeadLine"
                            :rules="formRules.isDeadLine"
                            :loading="loading"
                            :disabled="loading"
                            :items="itemsIsDeadLineOptions"
                            clearable
                            label="Is Dead Line?"
                            placeholder="All"
                            autocomplete="off"
                            @update:model-value="onUpdate()"
                        ></v-autocomplete>
                    </v-col>

                    <v-col cols="auto" style="min-width: 200px;">
                        <v-text-field
                            v-model="vacancyPageStore.filters.deadLineStartDay"
                            :rules="formRules.deadLineStartDay"
                            :loading="loading"
                            :disabled="loading"
                            clearable
                            type="date"
                            label="Dead Line From"
                            @update:model-value="onUpdate()"
                        ></v-text-field>
                    </v-col>

                    <v-col cols="auto" style="min-width: 200px;">
                        <v-text-field
                            v-model="vacancyPageStore.filters.deadLineEndDay"
                            :rules="formRules.deadLineEndDay"
                            :loading="loading"
                            :disabled="loading"
                            clearable
                            type="date"
                            label="Dead Line To"
                            @update:model-value="onUpdate()"
                        ></v-text-field>
                    </v-col>
                </v-row>
                <v-divider class="my-2"></v-divider>

                <v-row>
                    <v-col cols="auto" style="min-width: 200px;">
                        <v-text-field
                            v-model="vacancyPageStore.filters.query"
                            :rules="formRules.query"
                            :loading="loading"
                            :disabled="loading"
                            clearable
                            label="Search"
                            placeholder="Search"
                        ></v-text-field>
                    </v-col>

                    <v-col cols="auto" style="min-width: 200px;">
                        <v-btn
                            text="Search"
                            :loading="loading"
                            :disabled="loading"
                            color="secondary"
                            class="ml-5 text-right"
                            type="submit"
                        ></v-btn>
                    </v-col>

                    <v-col cols="auto" style="min-width: 200px;">
                        <v-btn
                            text="Reset"
                            :loading="loading"
                            :disabled="loading"
                            color="secondary"
                            class="ml-5 text-right"
                            variant="tonal"
                            @click="onReset"
                        ></v-btn>
                    </v-col>
                </v-row>
            </v-form>
        </div>
    </v-card-text>
</template>

<script setup lang="ts">
    import {computed, onMounted, ref, useTemplateRef, watch} from 'vue';
    import {useVacancyPageStore} from '../store';
    import {useFlashStore} from '../../../component/general/app-flash/store';
    import {clearFormErrors, parseErrorValidation, processApiResponse} from '../../../module/HandleApiResponse';
    import {itemsViewedFiltersOptions} from './types/itemsViewedOptions';
    import {itemsIsResumeSentOptions} from './types/itemsIsResumeSentOptions';
    import SourceSummary from '../../../model/source/SourceSummary';
    import CompanySummary from '../../../model/company/CompanySummary';
    import {itemsIsResumeStatusOptions} from './types/itemsIsResumeStatusOptions';
    import SourceSummaryCollectionFactory from '../../../model-factory/source/SourceSummaryCollectionFactory';
    import SourceSummaryCollection from '../../../model/source/SourceSummaryCollection';
    import CompanySummaryCollectionFactory from '../../../model-factory/company/CompanySummaryCollectionFactory';
    import CompanySummaryCollection from '../../../model/company/CompanySummaryCollection';
    import {useSourcePageStore} from '../../source-page/store';
    import {useCompanyPageStore} from '../../company-page/store';
    import {itemsIsDeadLineOptions} from './types/itemsIsDeadLineOptions';

    const flashStore = useFlashStore();
    const vacancyPageStore = useVacancyPageStore();
    const sourcePageStore = useSourcePageStore();
    const companyPageStore = useCompanyPageStore();
    const emit = defineEmits(['filters:submit', 'filters:update', 'filters:reset', 'create:button']);
    const loading = computed(() => vacancyPageStore.loading);

    const sourceSummaryItems = ref([] as SourceSummary[]);
    const companySummaryItems = ref([] as CompanySummary[]);

    onMounted(async () => {
        parseErrorValidation(vacancyPageStore.errors, formErrors.value);
        await form.value?.validate();

        // load source
        await processApiResponse(sourcePageStore.loadSummary(), formErrors.value, new SourceSummaryCollectionFactory())
            .then((data: SourceSummaryCollection) => {
                sourceSummaryItems.value = data.items;
            });

        // load company
        await processApiResponse(companyPageStore.loadSummary({with_vacancy_only: true}), formErrors.value, new CompanySummaryCollectionFactory())
            .then((data: CompanySummaryCollection) => {
                companySummaryItems.value = data.items;
            });
    });

    const form = useTemplateRef('form');

    interface formErrorsInterface {
        message: string | null,
        fields: {
            query: string | null,
            viewed: string | null,
            startDay: string | null,
            endDay: string | null,

            isResumeSent: string | null,
            resumeSentStartDay: string | null,
            resumeSentEndDay: string | null,

            isDeadLine: string | null,
            deadLineStartDay: string | null,
            deadLineEndDay: string | null,

            source: string | null,
            company: string | null,
            status: string | null,
        },
    }

    const formErrors = computed<formErrorsInterface>(() => {
        const {message, fields} = vacancyPageStore.errors;
        return {
            message: message ?? null,
            fields: Object.fromEntries(
                Object.entries(fields).map(([key, value]) => [key, value ?? null]),
            ),
        } as formErrorsInterface;
    });

    const formRules = computed(() => ({
        query: [() => formErrors.value.fields.query ?? true],
        viewed: [() => formErrors.value.fields.viewed ?? true],
        startDay: [() => formErrors.value.fields.startDay ?? true],
        endDay: [() => formErrors.value.fields.endDay ?? true],

        isResumeSent: [() => formErrors.value.fields.isResumeSent ?? true],
        resumeSentStartDay: [() => formErrors.value.fields.resumeSentStartDay ?? true],
        resumeSentEndDay: [() => formErrors.value.fields.resumeSentEndDay ?? true],

        isDeadLine: [() => formErrors.value.fields.isDeadLine ?? true],
        deadLineStartDay: [() => formErrors.value.fields.deadLineStartDay ?? true],
        deadLineEndDay: [() => formErrors.value.fields.deadLineEndDay ?? true],

        source: [() => formErrors.value.fields.source ?? true],
        company: [() => formErrors.value.fields.company ?? true],
        status: [() => formErrors.value.fields.status ?? true],
    }));

    watch(
        () => vacancyPageStore.errors,
        async () => {
            parseErrorValidation(vacancyPageStore.errors, formErrors.value);
            await form.value?.validate();
        },
        {deep: true},
    );

    const onReset = () => {
        vacancyPageStore.filters.reset();
        emit('filters:reset');
    };

    const onUpdate = async () => {
        form.value?.resetValidation();
        // const {valid: formIsValid} = await form.value?.validate() ?? {valid: false};

        emit('filters:update');
    };

    const onSubmit = async () => {
        clearFormErrors(formErrors.value);
        form.value?.resetValidation();
        const {valid: formIsValid} = await form.value?.validate() ?? {valid: false};

        if (!formIsValid) {
            flashStore.addError({text: formErrors.value.message});
            return;
        }

        emit('filters:submit');
    };

</script>
