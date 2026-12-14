<template>
    <v-row>
        <v-col cols="12" sm="8">
            <v-expansion-panels :loading="loading">
                <v-expansion-panel :loading="loading">
                    <template #title>
                        <h3>Filters (total rows: {{ companyPageStore.paginator.total }})</h3>
                    </template>
                    <template #text>
                        <company-page-filters
                            @filters:reset="onFiltersReset"
                            @filters:update="onFiltersUpdate"
                            @filters:submit="onFiltersSubmit"
                        ></company-page-filters>
                    </template>
                </v-expansion-panel>
            </v-expansion-panels>
        </v-col>

        <!--        <v-col cols="4" style="min-width: 150px;">-->
        <!--            <v-btn-->
        <!--                text="Create"-->
        <!--                :loading="loading"-->
        <!--                :disabled="loading"-->
        <!--                color="primary"-->
        <!--                class="ml-5 text-right"-->
        <!--                @click="handleDialogActivator('create', null)"-->
        <!--            />-->
        <!--        </v-col>-->
    </v-row>

    <v-divider class="mt-5"></v-divider>

    <v-data-table-server
        v-model:page="companyPageStore.filters.page as number"
        v-model:items-per-page="companyPageStore.filters.perPage as number"
        v-model:items-length="companyPageStore.paginator.total as number"
        v-model:sort-by="tableSortBy"
        :loading="loading"
        :must-sort="true"
        :multi-sort="false"
        :headers="headers"
        :items="items"
        :items-per-page-options="itemsPerPageOptions"
        :mobile="xs"
        @update:options="onTableOptionsUpdated"
    >
        <template #item.name="{ item }">
            {{ item.name }}
        </template>

        <template #item.url="{ item }">
            <div style="max-width: 300px; overflow-wrap: break-word; white-space: normal;">
                <a :href="item.url ?? undefined" target="_blank">{{ item.url }}</a>
            </div>
        </template>

        <template #item.created_at="{ item }">
            {{ formatDateTime(item.createdAt) }}
        </template>

        <template #item.actions="{ item, index }">
            <v-card-actions>
                <v-btn
                    text="Vacancies"
                    class="ml-1"
                    color="primary"
                    variant="tonal"
                    :href="RouteGenerator.generate('web.vacancy', filterUrlParams({company: item.id}))"
                ></v-btn>
                <v-btn
                    text="Notes"
                    class="ml-1"
                    color="primary"
                    variant="tonal"
                    :href="RouteGenerator.generate('web.note', filterUrlParams({company: item.id}))"
                ></v-btn>
            </v-card-actions>
        </template>
    </v-data-table-server>
</template>

<script setup lang="ts">
    import {computed, ref, watch} from 'vue';
    import {useDisplay} from 'vuetify';
    import {useCompanyPageStore} from '../store';
    import {itemsPerPageOptions} from '../../../utils/itemsPerPageOptions';
    import CompanyPageFilters from './CompanyPageFilters.vue';
    import _cloneDeep from 'lodash/cloneDeep';
    import _debounce from 'lodash/debounce';
    import BaseCollectionTableOptions, {SortByInterface} from '../../../types/BaseCollectionTableOptions';
    import {useFlashStore} from '../../../component/general/app-flash/store';
    import {clearFormErrors, processApiResponse} from '../../../module/HandleApiResponse';
    import ErrorResponse from '../../../model/transport-response/ErrorResponse';
    import {formatDateTime} from '../../../utils/DateUtils';
    import CompanyInfo from '../../../model/company/CompanyInfo';
    import CompanyInfoCollectionFactory from '../../../model-factory/company/CompanyInfoCollectionFactory';
    import CompanyInfoCollection from '../../../model/company/CompanyInfoCollection';
    import RouteGenerator from '../../../module/RouteGenerator';
    import {filterUrlParams} from '../../../utils/UrlUtils';
    import {scrollToDataTable} from '../../../utils/ScrollUtils';

    const companyPageStore = useCompanyPageStore();
    const loading = computed(() => companyPageStore.loading);
    const flashStore = useFlashStore();

    // on phones every row is shown as a stacked block instead of scrolling sideways
    const {xs} = useDisplay();

    const headers = computed(() => [
        {title: 'Name', key: 'name', sortable: companyPageStore.hasSortBy('name'), width: '200px'},
        {title: 'URL', key: 'url', sortable: companyPageStore.hasSortBy('url')},

        {title: 'Created At', key: 'created_at', sortable: companyPageStore.hasSortBy('created_at'), width: '150px'},
        {title: 'Actions', key: 'actions', sortable: false, width: '150px'},
    ]);

    const items = ref([] as CompanyInfo[]);
    // made a copy, items could be changed separated from original version
    const cloneItems = () => _cloneDeep(companyPageStore.items).map(item => ({...item, edit: false}));
    const loadCollection = _debounce(async () => {
        clearFormErrors(companyPageStore.errors);
        await processApiResponse(companyPageStore.loadCollection(), companyPageStore.errors, new CompanyInfoCollectionFactory())
            .then((data: CompanyInfoCollection) => {
                // update the originally loaded items
                companyPageStore.items = data.items;
                companyPageStore.paginator = data.paginator;
                companyPageStore.availableSortBy = data.filters?.availableSortBy || [];
                companyPageStore.availableFilters = {...companyPageStore.availableFilters, ...data.filters?.availableFilters ?? {}};
                // update sort
                // companyPageStore.filters.sort = data.filters?.sort ?? null;
                // tableSortBy.value = companyPageStore.filters.sortBy;
            }, (response: ErrorResponse) => {
                flashStore.addError({text: response.message});
            });
    }, 300);

    watch(
        () => companyPageStore.items,
        () => items.value = cloneItems(),
        {deep: true},
    );

    const onFiltersReset = (): void => {
        onFiltersSubmit();
    };

    const onFiltersUpdate = (): void => {
        companyPageStore.filters.pushUrlParams();
        loadCollection();
    };

    const onFiltersSubmit = (): void => {
        companyPageStore.filters.page = 1;
        companyPageStore.filters.pushUrlParams();
        loadCollection();
    };

    const tableSortBy = ref(companyPageStore.filters.sortBy as SortByInterface[]);
    const onTableOptionsUpdated = (options: BaseCollectionTableOptions) => {
        const [sort] = options.sortBy || [] as SortByInterface[];
        companyPageStore.filters.sort = sort?.key && sort?.order ? `${sort.key} ${sort.order}` : null;
        companyPageStore.filters.pushUrlParams();
        loadCollection();
        scrollToDataTable();
    };

</script>
