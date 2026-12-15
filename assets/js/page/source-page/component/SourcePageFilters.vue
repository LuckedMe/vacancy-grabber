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
                :text="t('COMMON.CREATE')"
                :loading="sourcePageStore.loading"
                :disabled="sourcePageStore.loading"
                color="primary"
                @click="emit('create:button')"
            ></v-btn>
        </template>
    </list-filters>
</template>

<script setup lang="ts">
    import {useI18n} from 'vue-i18n';
    import {itemsActiveFiltersOptions} from '../../../utils/itemsActiveOptions';
    import ListFilters from '../../../component/general/list-filters/ListFilters.vue';
    import {useSourcePageStore} from '../store';

    const {t} = useI18n();
    const sourcePageStore = useSourcePageStore();
    const emit = defineEmits(['filters:submit', 'filters:update', 'filters:reset', 'create:button']);

    const groups = [{
        title: t('FILTER.GROUP.SOURCE'),
        fields: [
            {key: 'active', label: t('FILTER.IS_ACTIVE'), chip: t('FILTER.IS_ACTIVE_CHIP'), items: itemsActiveFiltersOptions()},
            {key: 'startDay', label: t('FILTER.FROM')},
            {key: 'endDay', label: t('FILTER.TO')},
        ],
    }];
</script>
