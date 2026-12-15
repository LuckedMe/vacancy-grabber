<template>
    <grab-log-page-filters
        @filters:reset="onFiltersReset"
        @filters:update="onFiltersUpdate"
        @filters:submit="onFiltersSubmit"
    >
        <template #actions>
            <v-btn
                :text="t('GRAB_LOG.ALL_NOT_VIEWED')"
                color="primary"
                variant="tonal"
                :href="RouteGenerator.generate('web.vacancy', filterUrlParams({viewed: 0}))"
            ></v-btn>
        </template>
    </grab-log-page-filters>

    <v-divider class="mt-5"></v-divider>

    <v-data-table-server
        v-model:page="grabLogPageStore.filters.page as number"
        v-model:items-per-page="grabLogPageStore.filters.perPage as number"
        v-model:items-length="grabLogPageStore.paginator.total as number"
        v-model:sort-by="tableSortBy"
        :cell-props="cellProps"
        :mobile="stacked"
        class="grab-log-table"
        :loading="loading"
        :must-sort="true"
        :multi-sort="false"
        :headers="headers"
        :items="items"
        :items-per-page-options="itemsPerPageOptions"
        item-value="id"
        @update:options="onTableOptionsUpdated"
    >
        <template #item.counter_company_created="{ item }">
            <strong>{{ item.counterCompanyCreated }}</strong>
        </template>

        <template #item.counter_vacancy_created="{ item }">
            <strong>{{ item.counterVacancyCreated }}</strong>
        </template>

        <template #item.counter_vacancy_updated="{ item }">
            <strong>{{ item.counterVacancyUpdated }}</strong>
        </template>

        <template #item.description="{ item }">
            <div class="grab-log-source">
                <strong>{{ item.source }}</strong>
            </div>
            <div v-if="item.description" class="grab-log-description">
                {{ item.description }}
            </div>

            <v-card-actions v-if="item.createdDay" class="mb-5 flex-wrap" style="position: relative; left: -10px;">
                <v-btn
                    :text="t('GRAB_LOG.SEE_GRABBED')"
                    :prepend-icon="mdiBriefcase"
                    color="primary"
                    variant="tonal"
                    :href="RouteGenerator.generate('web.vacancy', filterUrlParams({startDay: item.createdDay, endDay: item.createdDay, viewed: 0}))"
                ></v-btn>
            </v-card-actions>
        </template>

        <template #item.created_at="{ item }">
            {{ formatDateTime(item.createdAt) }}
        </template>
    </v-data-table-server>
</template>

<script setup lang="ts">
    import {useI18n} from 'vue-i18n';

    import {computed, ref, watch} from 'vue';
    import {useDisplay} from 'vuetify';
    import {useGrabLogPageStore} from '../store';
    import {itemsPerPageOptions} from '../../../utils/itemsPerPageOptions';
    import grabLogPageFilters from './GrabLogPageFilters.vue';
    import GrabLogInfo from '../../../model/grab-log/GrabLogInfo';
    import _cloneDeep from 'lodash/cloneDeep';
    import _debounce from 'lodash/debounce';
    import BaseCollectionTableOptions, {SortByInterface} from '../../../types/BaseCollectionTableOptions';
    import RouteGenerator from '../../../module/RouteGenerator';
    import {formatDateTime} from '../../../utils/DateUtils';
    import {filterUrlParams} from '../../../utils/UrlUtils';
    import {useFlashStore} from '../../../component/general/app-flash/store';
    import {clearFormErrors, processApiResponse} from '../../../module/HandleApiResponse';
    import ErrorResponse from '../../../model/transport-response/ErrorResponse';
    import GrabLogInfoCollectionFactory from '../../../model-factory/grab-log/GrabLogInfoCollectionFactory';
    import GrabLogInfoCollection from '../../../model/grab-log/GrabLogInfoCollection';
    import {scrollToDataTable} from '../../../utils/ScrollUtils';
    import {mdiBriefcase} from '@mdi/js';

    const {t} = useI18n();
    const grabLogPageStore = useGrabLogPageStore();
    const loading = computed(() => grabLogPageStore.loading);
    const flashStore = useFlashStore();

    // as on the other list pages: below 850px every log is shown as a stacked block
    const {width} = useDisplay();
    const stacked = computed(() => width.value < 850);
    const cellProps = ({column}: { column: { key: string | null } }) => ({class: `grab-log-cell-${column.key}`});

    const headers = computed(() => [
        {title: t('GRAB_LOG.COLUMN_DESCRIPTION'), key: 'description', sortable: false},
        {title: t('GRAB_LOG.COMPANY_CREATED'), key: 'counter_company_created', sortable: grabLogPageStore.hasSortBy('counter_company_created'), width: '150px'},
        {title: t('GRAB_LOG.VACANCY_CREATED'), key: 'counter_vacancy_created', sortable: grabLogPageStore.hasSortBy('counter_vacancy_created'), width: '150px'},
        {title: t('GRAB_LOG.VACANCY_UPDATED'), key: 'counter_vacancy_updated', sortable: grabLogPageStore.hasSortBy('counter_vacancy_updated'), width: '150px'},
        {title: t('COMMON.CREATED_AT'), key: 'created_at', sortable: grabLogPageStore.hasSortBy('created_at'), width: '150px'},
    ]);

    const items = ref([] as GrabLogInfo[]);
    // made a copy, items could be changed separated from original version
    const cloneItems = () => _cloneDeep(grabLogPageStore.items).map(item => ({...item, edit: false}));
    const loadCollection = _debounce(async () => {
        clearFormErrors(grabLogPageStore.errors);
        await processApiResponse(grabLogPageStore.loadCollection(), grabLogPageStore.errors, new GrabLogInfoCollectionFactory())
            .then((data: GrabLogInfoCollection) => {
                // update the originally loaded items
                grabLogPageStore.items = data.items;
                grabLogPageStore.paginator = data.paginator;
                grabLogPageStore.availableSortBy = data.filters?.availableSortBy || [];
                grabLogPageStore.availableFilters = {...grabLogPageStore.availableFilters, ...data.filters?.availableFilters ?? {}};
                // update sort
                // grabLogPageStore.filters.sort = data.filters?.sort ?? null;
                // tableSortBy.value = grabLogPageStore.filters.sortBy;
            }, (response: ErrorResponse) => {
                flashStore.addError({text: response.message});
            });
    }, 300);

    watch(
        () => grabLogPageStore.items,
        () => items.value = cloneItems(),
        {deep: true},
    );

    const onFiltersReset = (): void => {
        onFiltersSubmit();
    };

    const onFiltersUpdate = (): void => {
        grabLogPageStore.filters.pushUrlParams();
        loadCollection();
    };

    const onFiltersSubmit = (): void => {
        grabLogPageStore.filters.page = 1;
        grabLogPageStore.filters.pushUrlParams();
        loadCollection();
    };
    const tableSortBy = ref(grabLogPageStore.filters.sortBy as SortByInterface[]);
    const onTableOptionsUpdated = (options: BaseCollectionTableOptions) => {
        const [sort] = options.sortBy || [] as SortByInterface[];
        grabLogPageStore.filters.sort = sort?.key && sort?.order ? `${sort.key} ${sort.order}` : null;
        grabLogPageStore.filters.pushUrlParams();
        loadCollection();
        scrollToDataTable();
    };
</script>

<style lang="scss">
    .grab-log-table .v-data-table__tbody td {
        padding-top: 20px;
        vertical-align: top;
    }

    // a long source name or description breaks anywhere instead of widening the table
    .grab-log-table .grab-log-source,
    .grab-log-table .grab-log-description {
        min-width: 0;
        overflow-wrap: anywhere;
    }

    // plain text written in the admin: keep its line breaks
    .grab-log-table .grab-log-description {
        white-space: pre-line;
    }

    // stacked layout: the source and the button take the whole width under their label
    .grab-log-table .v-data-table__tr--mobile {
        > .grab-log-cell-description {
            grid-template-columns: minmax(0, 1fr);

            .v-data-table__td-value {
                justify-self: start;
                text-align: start;
                min-width: 0;
            }
        }
    }
</style>
