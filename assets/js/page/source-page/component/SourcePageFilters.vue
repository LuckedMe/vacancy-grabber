<template>
    <list-filters
        :filters="sourcePageStore.filters"
        :errors="sourcePageStore.errors"
        :loading="sourcePageStore.loading"
        :total="sourcePageStore.paginator.total"
        :groups="groups"
        @submit="emit('filters:submit')"
        @update="emit('filters:update')"
        @reset="emit('filters:reset')"
    >
        <template #actions>
            <v-btn
                text="Create"
                :loading="sourcePageStore.loading"
                :disabled="sourcePageStore.loading"
                color="primary"
                @click="emit('create:button')"
            ></v-btn>
        </template>
    </list-filters>
</template>

<script setup lang="ts">
    import {itemsActiveFiltersOptions} from '../../../utils/itemsActiveOptions';
    import ListFilters from '../../../component/general/list-filters/ListFilters.vue';
    import {useSourcePageStore} from '../store';

    const sourcePageStore = useSourcePageStore();
    const emit = defineEmits(['filters:submit', 'filters:update', 'filters:reset', 'create:button']);

    const groups = [{
        title: 'Source',
        fields: [
            {key: 'active', label: 'Is Active?', chip: 'Is active', items: itemsActiveFiltersOptions},
            {key: 'startDay', label: 'From'},
            {key: 'endDay', label: 'To'},
        ],
    }];
</script>
