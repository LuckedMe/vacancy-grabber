<template>
    <list-filters
        :filters="notePageStore.filters"
        :errors="notePageStore.errors"
        :loading="notePageStore.loading"
        :total="notePageStore.paginator.total"
        :groups="groups"
        @submit="emit('filters:submit')"
        @update="emit('filters:update')"
        @reset="emit('filters:reset')"
    >
        <template #actions>
            <slot name="actions"></slot>
        </template>
    </list-filters>
</template>

<script setup lang="ts">
    import {useI18n} from 'vue-i18n';
    import {computed, onMounted, ref} from 'vue';
    import {processApiResponse} from '../../../module/HandleApiResponse';
    import ErrorValidation from '../../../model/transport-response/ErrorValidation';
    import CompanySummary from '../../../model/company/CompanySummary';
    import CompanySummaryCollectionFactory from '../../../model-factory/company/CompanySummaryCollectionFactory';
    import CompanySummaryCollection from '../../../model/company/CompanySummaryCollection';
    import {useCompanyPageStore} from '../../company-page/store';
    import {toFilterOptions} from '../../../component/general/list-filters/types';
    import ListFilters from '../../../component/general/list-filters/ListFilters.vue';
    import {useNotePageStore} from '../store';

    const {t} = useI18n();
    const notePageStore = useNotePageStore();
    const emit = defineEmits(['filters:submit', 'filters:update', 'filters:reset']);

    const companyPageStore = useCompanyPageStore();
    const companySummaryItems = ref([] as CompanySummary[]);

    const loadCompanies = async (params: object): Promise<CompanySummary[]> => {
        let items = [] as CompanySummary[];
        await processApiResponse(companyPageStore.loadSummary(params), new ErrorValidation(), new CompanySummaryCollectionFactory())
            .then((data: CompanySummaryCollection) => {
                items = data.items;
            });

        return items;
    };

    onMounted(async () => {
        const withNotes = await loadCompanies({with_note_only: true});
        const selected = notePageStore.filters.company;

        // a link from the Companies page may name a company without notes: its chip still needs the name
        if (selected && !withNotes.some(company => company.id === selected)) {
            withNotes.push(...(await loadCompanies({})).filter(company => company.id === selected));
        }

        companySummaryItems.value = withNotes;
    });

    const groups = computed(() => [{
        title: t('FILTER.GROUP.NOTE'),
        fields: [{key: 'company', label: t('VACANCY.COMPANY'), items: toFilterOptions(companySummaryItems.value)}],
    }]);
</script>
