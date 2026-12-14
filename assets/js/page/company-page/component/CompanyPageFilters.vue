<template>
    <list-filters
        :filters="companyPageStore.filters"
        :errors="companyPageStore.errors"
        :loading="companyPageStore.loading"
        :total="companyPageStore.paginator.total"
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
    import ListFilters from '../../../component/general/list-filters/ListFilters.vue';
    import {useCompanyPageStore} from '../store';

    const companyPageStore = useCompanyPageStore();
    const emit = defineEmits(['filters:submit', 'filters:update', 'filters:reset']);
</script>
