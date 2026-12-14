<template>
    <list-filters
        :filters="vacancyPageStore.filters"
        :errors="vacancyPageStore.errors"
        :loading="vacancyPageStore.loading"
        :total="vacancyPageStore.paginator.total"
        :groups="groups"
        @submit="emit('filters:submit')"
        @update="emit('filters:update')"
        @reset="emit('filters:reset')"
    >
        <template #actions>
            <v-btn
                text="Create"
                :loading="vacancyPageStore.loading"
                :disabled="vacancyPageStore.loading"
                color="primary"
                @click="emit('create:button')"
            ></v-btn>
        </template>
    </list-filters>
</template>

<script setup lang="ts">
    import {computed, onMounted, ref} from 'vue';
    import {processApiResponse} from '../../../module/HandleApiResponse';
    import ErrorValidation from '../../../model/transport-response/ErrorValidation';
    import SourceSummary from '../../../model/source/SourceSummary';
    import SourceSummaryCollectionFactory from '../../../model-factory/source/SourceSummaryCollectionFactory';
    import SourceSummaryCollection from '../../../model/source/SourceSummaryCollection';
    import {useSourcePageStore} from '../../source-page/store';
    import {toFilterOptions} from '../../../component/general/list-filters/types';
    import CompanySummary from '../../../model/company/CompanySummary';
    import CompanySummaryCollectionFactory from '../../../model-factory/company/CompanySummaryCollectionFactory';
    import CompanySummaryCollection from '../../../model/company/CompanySummaryCollection';
    import {useCompanyPageStore} from '../../company-page/store';
    import {itemsViewedFiltersOptions} from './types/itemsViewedOptions';
    import {itemsIsResumeSentOptions} from './types/itemsIsResumeSentOptions';
    import {itemsIsResumeStatusOptions} from './types/itemsIsResumeStatusOptions';
    import {itemsIsDeadLineOptions} from './types/itemsIsDeadLineOptions';
    import ListFilters from '../../../component/general/list-filters/ListFilters.vue';
    import {useVacancyPageStore} from '../store';

    const vacancyPageStore = useVacancyPageStore();
    const emit = defineEmits(['filters:submit', 'filters:update', 'filters:reset', 'create:button']);

    const sourcePageStore = useSourcePageStore();
    const sourceSummaryItems = ref([] as SourceSummary[]);

    const companyPageStore = useCompanyPageStore();
    const companySummaryItems = ref([] as CompanySummary[]);

    onMounted(async () => {
        await processApiResponse(sourcePageStore.loadSummary(), new ErrorValidation(), new SourceSummaryCollectionFactory())
            .then((data: SourceSummaryCollection) => {
                sourceSummaryItems.value = data.items;
            });
        await processApiResponse(companyPageStore.loadSummary({with_vacancy_only: true}), new ErrorValidation(), new CompanySummaryCollectionFactory())
            .then((data: CompanySummaryCollection) => {
                companySummaryItems.value = data.items;
            });
    });

    // one list for the panel and for the chips; a field without options is a date
    const groups = computed(() => [
        {
            title: 'Vacancy',
            fields: [
                {key: 'status', label: 'Status', chip: 'Status', items: itemsIsResumeStatusOptions},
                {key: 'source', label: 'Source', chip: 'Source', items: toFilterOptions(sourceSummaryItems.value)},
                {key: 'company', label: 'Company', chip: 'Company', items: toFilterOptions(companySummaryItems.value)},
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
</script>
