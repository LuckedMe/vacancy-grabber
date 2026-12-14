<template>
    <v-form
        ref="form"
        class="vacancy-filters"
        validate-on="submit"
        :loading="loading"
        @submit.prevent="onSubmit"
    >
        <div v-if="formErrors.message" class="text-red mb-2">
            {{ formErrors.message }}
        </div>

        <div class="d-flex flex-wrap align-center ga-3">
            <v-text-field
                v-model="vacancyPageStore.filters.query"
                class="vacancy-filters-search"
                :rules="formRules.query"
                :loading="loading"
                :disabled="loading"
                clearable
                label="Search"
                hide-details="auto"
                @click:clear="onSearchClear"
                @keydown.enter.prevent="onSubmit"
            >
                <template #append-inner>
                    <v-btn
                        :icon="mdiMagnify"
                        aria-label="Search"
                        variant="text"
                        density="comfortable"
                        @click="onSubmit"
                    ></v-btn>
                </template>
            </v-text-field>

            <v-btn
                :text="chips.length ? `Filters (${chips.length})` : 'Filters'"
                :prepend-icon="mdiFilterVariant"
                :aria-expanded="isOpen"
                :variant="isOpen ? 'flat' : 'tonal'"
                color="secondary"
                @click="isOpen = !isOpen"
            ></v-btn>

            <v-btn
                text="Create"
                :loading="loading"
                :disabled="loading"
                color="primary"
                @click="emit('create:button')"
            ></v-btn>

            <span class="text-medium-emphasis">Total rows: {{ vacancyPageStore.paginator.total }}</span>
        </div>

        <div v-if="chips.length || vacancyPageStore.filters.query" class="d-flex flex-wrap align-center ga-2 mt-3">
            <v-chip
                v-for="chip in chips"
                :key="chip.key"
                closable
                :close-label="`Remove ${chip.label}`"
                :disabled="loading"
                @click:close="onRemove(chip.key)"
            >
                {{ chip.label }}: {{ chip.value }}
            </v-chip>

            <v-btn
                text="Clear all"
                variant="text"
                color="secondary"
                size="small"
                :disabled="loading"
                @click="onReset"
            ></v-btn>
        </div>

        <!-- hidden, not removed: the fields stay registered in the form and show their errors -->
        <v-sheet v-show="isOpen" class="vacancy-filters-panel mt-3 pa-3" border rounded>
            <template v-for="group in groups" :key="group.title">
                <v-btn
                    v-if="xs"
                    :text="group.title"
                    :append-icon="openGroup === group.title ? mdiChevronUp : mdiChevronDown"
                    :aria-expanded="openGroup === group.title"
                    class="justify-space-between"
                    variant="text"
                    block
                    @click="openGroup = openGroup === group.title ? null : group.title"
                ></v-btn>
                <div v-else class="text-subtitle-2 mb-2">
                    {{ group.title }}
                </div>

                <v-row v-show="!xs || openGroup === group.title" density="compact" class="mb-2">
                    <v-col v-for="field in group.fields" :key="field.key" cols="12" sm="6" md="3">
                        <v-text-field
                            v-if="field.items === undefined"
                            v-model="vacancyPageStore.filters[field.key]"
                            :rules="formRules[field.key]"
                            :loading="loading"
                            :disabled="loading"
                            :label="field.label"
                            clearable
                            type="date"
                            density="compact"
                            hide-details="auto"
                            @update:model-value="onUpdate()"
                        ></v-text-field>
                        <v-autocomplete
                            v-else
                            v-model="vacancyPageStore.filters[field.key]"
                            :rules="formRules[field.key]"
                            :loading="loading"
                            :disabled="loading"
                            :items="field.items"
                            :label="field.label"
                            clearable
                            placeholder="All"
                            autocomplete="off"
                            density="compact"
                            hide-details="auto"
                            @update:model-value="onUpdate()"
                        ></v-autocomplete>
                    </v-col>
                </v-row>
            </template>
        </v-sheet>
    </v-form>
</template>

<script setup lang="ts">
    import {computed, nextTick, onMounted, ref, useTemplateRef, watch} from 'vue';
    import {useDisplay} from 'vuetify';
    import {mdiChevronDown, mdiChevronUp, mdiFilterVariant, mdiMagnify} from '@mdi/js';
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

    type SelectOption = {value: string, title: string};
    type FilterKey = Exclude<keyof formErrorsInterface['fields'], 'query'>;
    type Field = {key: FilterKey, label: string, chip: string, items?: SelectOption[]};

    const toOptions = (items: (SourceSummary | CompanySummary)[]): SelectOption[] =>
        items.map(item => ({value: item.id, title: item.name ?? item.id}));

    // one list for the panel and for the chips; a field without options is a date
    const groups = computed<{title: string, fields: Field[]}[]>(() => [
        {
            title: 'Vacancy',
            fields: [
                {key: 'status', label: 'Status', chip: 'Status', items: itemsIsResumeStatusOptions},
                {key: 'source', label: 'Source', chip: 'Source', items: toOptions(sourceSummaryItems.value)},
                {key: 'company', label: 'Company', chip: 'Company', items: toOptions(companySummaryItems.value)},
                {key: 'viewed', label: 'Is Viewed?', chip: 'Is viewed', items: itemsViewedFiltersOptions},
            ],
        },
        {
            title: 'Created',
            fields: [
                {key: 'startDay', label: 'From', chip: 'Created from'},
                {key: 'endDay', label: 'To', chip: 'Created to'},
            ],
        },
        {
            title: 'Resume',
            fields: [
                {key: 'isResumeSent', label: 'Is Resume Sent?', chip: 'Resume sent', items: itemsIsResumeSentOptions},
                {key: 'resumeSentStartDay', label: 'Sent From', chip: 'Sent from'},
                {key: 'resumeSentEndDay', label: 'Sent To', chip: 'Sent to'},
            ],
        },
        {
            title: 'Deadline',
            fields: [
                {key: 'isDeadLine', label: 'Is Dead Line?', chip: 'Dead line', items: itemsIsDeadLineOptions},
                {key: 'deadLineStartDay', label: 'From', chip: 'Dead line from'},
                {key: 'deadLineEndDay', label: 'To', chip: 'Dead line to'},
            ],
        },
    ]);

    // the active filters; the search text is not one of them, it is visible in its own field
    const chips = computed(() => groups.value
        .flatMap(group => group.fields)
        .flatMap(field => {
            const value = vacancyPageStore.filters[field.key];

            if (value === null || value === undefined || value === '') {
                return [];
            }

            const option = field.items?.find(item => item.value === String(value));

            return [{key: field.key, label: field.chip, value: option?.title ?? String(value)}];
        }));

    const {xs} = useDisplay();
    const isOpen = ref(false);
    const openGroup = ref(null as string | null);

    // an error on a field of the closed panel must not stay unseen
    watch(
        formErrors,
        () => {
            const group = groups.value.find(g => g.fields.some(field => formErrors.value.fields[field.key]));

            if (group) {
                isOpen.value = true;
                openGroup.value = group.title;
            }
        },
        {immediate: true, deep: true},
    );

    watch(
        () => vacancyPageStore.errors,
        async () => {
            parseErrorValidation(vacancyPageStore.errors, formErrors.value);
            await form.value?.validate();
        },
        {deep: true},
    );

    const onRemove = (key: FilterKey) => {
        vacancyPageStore.filters[key] = null;
        onUpdate();
    };

    const onSearchClear = async () => {
        // the field empties its value after this event
        await nextTick();
        await onSubmit();
    };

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

<style lang="scss">
    // the search takes what the buttons leave, and a whole line on a phone
    .vacancy-filters-search {
        flex: 1 1 260px;
    }
</style>
