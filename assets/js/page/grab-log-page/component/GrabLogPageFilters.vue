<template>
    <list-filters
        :filters="grabLogPageStore.filters"
        :errors="grabLogPageStore.errors"
        :loading="grabLogPageStore.loading"
        :total="grabLogPageStore.paginator.total"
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
    import {computed, onMounted, ref} from 'vue';
    import {processApiResponse} from '../../../module/HandleApiResponse';
    import ErrorValidation from '../../../model/transport-response/ErrorValidation';
    import SourceSummary from '../../../model/source/SourceSummary';
    import SourceSummaryCollectionFactory from '../../../model-factory/source/SourceSummaryCollectionFactory';
    import SourceSummaryCollection from '../../../model/source/SourceSummaryCollection';
    import {useSourcePageStore} from '../../source-page/store';
    import {toFilterOptions} from '../../../component/general/list-filters/types';
    import ListFilters from '../../../component/general/list-filters/ListFilters.vue';
    import {useGrabLogPageStore} from '../store';

    const grabLogPageStore = useGrabLogPageStore();
    const emit = defineEmits(['filters:submit', 'filters:update', 'filters:reset']);

    const sourcePageStore = useSourcePageStore();
    const sourceSummaryItems = ref([] as SourceSummary[]);

    onMounted(async () => {
        await processApiResponse(sourcePageStore.loadSummary(), new ErrorValidation(), new SourceSummaryCollectionFactory())
            .then((data: SourceSummaryCollection) => {
                sourceSummaryItems.value = data.items;
            });
    });

    const groups = computed(() => [{
        title: 'Grab log',
        fields: [
            {key: 'source', label: 'Source', items: toFilterOptions(sourceSummaryItems.value)},
            {key: 'startDay', label: 'Created At From', chip: 'Created from'},
            {key: 'endDay', label: 'Created At To', chip: 'Created to'},
        ],
    }]);
</script>
