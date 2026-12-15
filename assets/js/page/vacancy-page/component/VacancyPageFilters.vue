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
                :text="t('COMMON.CREATE')"
                :loading="vacancyPageStore.loading"
                :disabled="vacancyPageStore.loading"
                color="primary"
                @click="emit('create:button')"
            ></v-btn>
        </template>
    </list-filters>
</template>

<script setup lang="ts">
    import {useI18n} from 'vue-i18n';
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

    const {t} = useI18n();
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
            title: t('FILTER.GROUP.VACANCY'),
            fields: [
                {key: 'status', label: t('VACANCY.STATUS_LABEL'), chip: t('VACANCY.STATUS_LABEL'), items: itemsIsResumeStatusOptions()},
                {key: 'source', label: t('VACANCY.SOURCE'), chip: t('VACANCY.SOURCE'), items: toFilterOptions(sourceSummaryItems.value)},
                {key: 'company', label: t('VACANCY.COMPANY'), chip: t('VACANCY.COMPANY'), items: toFilterOptions(companySummaryItems.value)},
                {key: 'viewed', label: t('FILTER.IS_VIEWED'), chip: t('FILTER.IS_VIEWED_CHIP'), items: itemsViewedFiltersOptions()},
            ],
        },
        {
            title: t('FILTER.GROUP.CREATED'),
            fields: [
                {key: 'startDay', label: t('FILTER.FROM'), chip: t('FILTER.CREATED_FROM')},
                {key: 'endDay', label: t('FILTER.TO'), chip: t('FILTER.CREATED_TO')},
            ],
        },
        {
            title: t('FILTER.GROUP.RESUME'),
            fields: [
                {key: 'isResumeSent', label: t('FILTER.IS_RESUME_SENT'), chip: t('FILTER.IS_RESUME_SENT_CHIP'), items: itemsIsResumeSentOptions()},
                {key: 'resumeSentStartDay', label: t('FILTER.SENT_FROM'), chip: t('FILTER.SENT_FROM_CHIP')},
                {key: 'resumeSentEndDay', label: t('FILTER.SENT_TO'), chip: t('FILTER.SENT_TO_CHIP')},
            ],
        },
        {
            title: t('FILTER.GROUP.DEADLINE'),
            fields: [
                {key: 'isDeadLine', label: t('FILTER.IS_DEADLINE'), chip: t('FILTER.IS_DEADLINE_CHIP'), items: itemsIsDeadLineOptions()},
                {key: 'deadLineStartDay', label: t('FILTER.FROM'), chip: t('FILTER.DEADLINE_FROM')},
                {key: 'deadLineEndDay', label: t('FILTER.TO'), chip: t('FILTER.DEADLINE_TO')},
            ],
        },
    ]);
</script>
