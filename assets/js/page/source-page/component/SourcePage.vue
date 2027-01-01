<template>
    <source-page-filters
        @filters:reset="onFiltersReset"
        @filters:update="onFiltersUpdate"
        @filters:submit="onFiltersSubmit"
        @create:button="handleDialogActivator('create', null)"
    ></source-page-filters>

    <v-divider class="mt-5"></v-divider>

    <v-data-table-server
        v-model:page="sourcePageStore.filters.page as number"
        v-model:items-per-page="sourcePageStore.filters.perPage as number"
        v-model:items-length="sourcePageStore.paginator.total as number"
        v-model:sort-by="tableSortBy"
        :cell-props="cellProps"
        :mobile="stacked"
        class="source-table"
        :loading="loading"
        :must-sort="true"
        :multi-sort="false"
        :headers="headers"
        :items="items"
        :items-per-page-options="itemsPerPageOptions"
        item-value="id"
        @update:options="onTableOptionsUpdated"
    >
        <template #item.name="{ item: entry, index }">
            <div :class="{'d-flex align-center ga-4': !stacked}">
                <div class="d-flex align-center flex-shrink-0" :class="{'mb-1': stacked}">
                    <span class="mr-2">{{ t('SOURCE.ACTIVE') }}</span>
                    <v-switch
                        v-model="entry.active"
                        class="flex-grow-0"
                        hide-details
                        :loading="loading"
                        :disabled="isActivationLocked(entry.grabber)"
                        :true-icon="mdiCheck"
                        :false-icon="mdiClose"
                        color="success"
                        size="x-large"
                        @update:model-value="handleDialogActivator('active', sourcePageStore.items[index])"
                    ></v-switch>
                </div>

                <div class="source-link">
                    <div>
                        <strong><a :href="entry.url ?? undefined" target="_blank">{{ entry.name }}</a></strong>
                    </div>
                    <div v-if="entry.url">
                        <a :href="entry.url" target="_blank">{{ entry.url }}</a>
                    </div>
                    <app-html v-if="entry.description" class="text-medium-emphasis mt-1" :html="entry.description" :max-width="null"></app-html>
                </div>
            </div>

            <v-card-actions class="mb-5 flex-wrap" style="position: relative; left: -10px;">
                <v-btn
                    :disabled="!entry.active || !entry.grabber || !entry.url"
                    :text="t('SOURCE.GRAB')"
                    :prepend-icon="mdiDownload"
                    color="secondary"
                    variant="tonal"
                    @click.prevent="handleDialogActivator('grab', sourcePageStore.items[index])"
                ></v-btn>

                <v-btn
                    :text="t('COMMON.EDIT')"
                    :prepend-icon="mdiPencil"
                    color="primary"
                    variant="tonal"
                    @click.prevent="handleDialogActivator('edit', sourcePageStore.items[index])"
                ></v-btn>

                <v-btn
                    :text="t('COMMON.DELETE')"
                    :prepend-icon="mdiDelete"
                    color="error"
                    variant="tonal"
                    @click.prevent="handleDialogActivator('delete', sourcePageStore.items[index])"
                ></v-btn>
            </v-card-actions>
        </template>

        <template #item.last_grabbed_at="{ item: entry }">
            {{ formatDateTime(entry.lastGrabbedAt) ?? t('SOURCE.NEVER') }}
        </template>

        <template #item.created_at="{ item: entry }">
            {{ formatDateTime(entry.createdAt) }}
        </template>
    </v-data-table-server>

    <source-item-active-dialog
        v-if="dialogs.active.model"
        v-model:dialog="dialogs.active.model"
        :item="item as SourceInfo"
        @confirmed="handleDialogDeActivator('active', true)"
        @canceled="handleDialogDeActivator('active', false)"
    ></source-item-active-dialog>

    <source-item-grab-dialog
        v-if="dialogs.grab.model"
        v-model:dialog="dialogs.grab.model"
        :item="item as SourceInfo"
        @confirmed="handleDialogDeActivator('grab', true)"
        @canceled="handleDialogDeActivator('grab', false)"
    ></source-item-grab-dialog>

    <source-item-create-dialog
        v-if="dialogs.create.model"
        v-model:dialog="dialogs.create.model"
        :item="item as SourceInfo"
        @confirmed="handleDialogDeActivator('create', true)"
        @canceled="handleDialogDeActivator('create', false)"
    ></source-item-create-dialog>

    <source-item-edit-dialog
        v-if="dialogs.edit.model"
        v-model:dialog="dialogs.edit.model"
        :item="item as SourceInfo"
        @confirmed="handleDialogDeActivator('edit', true)"
        @canceled="handleDialogDeActivator('edit', false)"
    ></source-item-edit-dialog>

    <source-item-delete-dialog
        v-if="dialogs.delete.model"
        v-model:dialog="dialogs.delete.model"
        :item="item as SourceInfo"
        @confirmed="handleDialogDeActivator('delete', true)"
        @canceled="handleDialogDeActivator('delete', false)"
    ></source-item-delete-dialog>
</template>

<script setup lang="ts">
    import {useI18n} from 'vue-i18n';
    import {computed, ref, watch} from 'vue';
    import {useDisplay} from 'vuetify';
    import {useSourcePageStore} from '../store';
    import {itemsPerPageOptions} from '../../../utils/itemsPerPageOptions';
    import SourcePageFilters from './SourcePageFilters.vue';
    import {isActivationLocked} from '../types/itemsGrabberOptions';
    import AppHtml from '../../../component/general/AppHtml.vue';
    import SourceItemActiveDialog from './dialog/SourceItemActiveDialog.vue';
    import SourceInfo from '../../../model/source/SourceInfo';
    import _cloneDeep from 'lodash/cloneDeep';
    import _debounce from 'lodash/debounce';
    import SourceItemGrabDialog from './dialog/SourceItemGrabDialog.vue';
    import SourceItemEditDialog from './dialog/SourceItemEditDialog.vue';
    import SourceItemDeleteDialog from './dialog/SourceItemDeleteDialog.vue';
    import SourceItemCreateDialog from './dialog/SourceItemCreateDialog.vue';
    import BaseCollectionTableOptions, {SortByInterface} from '../../../types/BaseCollectionTableOptions';
    import {useFlashStore} from '../../../component/general/app-flash/store';
    import {clearFormErrors, processApiResponse} from '../../../module/HandleApiResponse';
    import ErrorResponse from '../../../model/transport-response/ErrorResponse';
    import SourceInfoCollection from '../../../model/source/SourceInfoCollection';
    import SourceInfoCollectionFactory from '../../../model-factory/source/SourceInfoCollectionFactory';
    import {mdiCheck, mdiClose, mdiDelete, mdiDownload, mdiPencil} from '@mdi/js';
    import {formatDateTime} from '../../../utils/DateUtils';
    import {scrollToDataTable} from '../../../utils/ScrollUtils';

    const sourcePageStore = useSourcePageStore();
    const loading = computed(() => sourcePageStore.loading);
    const {t} = useI18n();
    const flashStore = useFlashStore();

    // as on the companies page: below 850px every source is shown as a stacked block
    const {width} = useDisplay();
    const stacked = computed(() => width.value < 850);
    const cellProps = ({column}: { column: { key: string | null } }) => ({class: `source-cell-${column.key}`});

    const headers = computed(() => [
        {title: t('SOURCE.COLUMN_DESCRIPTION'), key: 'name', sortable: sourcePageStore.hasSortBy('name')},
        {title: t('SOURCE.LAST_GRABBED_AT'), key: 'last_grabbed_at', sortable: false, width: '150px'},
        {title: t('COMMON.CREATED_AT'), key: 'created_at', sortable: sourcePageStore.hasSortBy('created_at'), width: '150px'},
    ]);

    const item = ref(null as SourceInfo | null);
    const items = ref([] as SourceInfo[]);

    // made a copy, items could be changed separated from original version
    const cloneItems = () => _cloneDeep(sourcePageStore.items).map(item => ({...item, edit: false}));
    const loadCollection = _debounce(async () => {
        clearFormErrors(sourcePageStore.errors);
        await processApiResponse(sourcePageStore.loadCollection(), sourcePageStore.errors, new SourceInfoCollectionFactory())
            .then((data: SourceInfoCollection) => {
                // update the originally loaded items
                sourcePageStore.items = data.items;
                sourcePageStore.paginator = data.paginator;
                sourcePageStore.availableSortBy = data.filters?.availableSortBy || [];
                sourcePageStore.availableFilters = {...sourcePageStore.availableFilters, ...data.filters?.availableFilters ?? {}};
                // update sort
                // sourcePageStore.filters.sort = data.filters?.sort ?? null;
                // tableSortBy.value = sourcePageStore.filters.sortBy;
            }, (response: ErrorResponse) => {
                flashStore.addError({text: response.message});
            });
    }, 300);

    watch(
        () => sourcePageStore.items,
        () => items.value = cloneItems(),
        {deep: true},
    );

    const onFiltersReset = (): void => {
        onFiltersSubmit();
    };

    const onFiltersUpdate = (): void => {
        sourcePageStore.filters.pushUrlParams();
        loadCollection();
    };

    const onFiltersSubmit = (): void => {
        sourcePageStore.filters.page = 1;
        sourcePageStore.filters.pushUrlParams();
        loadCollection();
    };

    const tableSortBy = ref(sourcePageStore.filters.sortBy as SortByInterface[]);
    const onTableOptionsUpdated = (options: BaseCollectionTableOptions) => {
        const [sort] = options.sortBy || [] as SortByInterface[];
        sourcePageStore.filters.sort = sort?.key && sort?.order ? `${sort.key} ${sort.order}` : null;
        sourcePageStore.filters.pushUrlParams();
        loadCollection();
        scrollToDataTable();
    };

    // dialogs
    const dialogs = ref({
        active: {model: false},
        grab: {model: false},
        edit: {model: false},
        delete: {model: false},
        create: {model: false},
    });

    const handleDialogActivator = (action: string, activatorItem: SourceInfo | null) => {
        item.value = activatorItem;

        // open dialog
        dialogs.value[action] && (dialogs.value[action].model = true);
    };

    const handleDialogDeActivator = (action: string, confirmed: boolean): void => {
        // restore
        if (!confirmed) {
            item.value = null;
            items.value = cloneItems();
            dialogs.value[action] && (dialogs.value[action].model = false);

            return;
        }

        setTimeout(() => {
            Promise
                .all([loadCollection()])
                .then(() => {
                    item.value = null;
                    // close dialog
                    dialogs.value[action] && (dialogs.value[action].model = false);
                });
        }, 300);
    };

</script>

<style lang="scss">
    .source-table .v-data-table__tbody td {
        padding-top: 20px;
        vertical-align: top;
    }

    // a long URL breaks anywhere instead of widening the table
    .source-table .source-link {
        min-width: 0;
        overflow-wrap: anywhere;
    }

    // stacked layout: the source and the buttons take the whole width under their label
    .source-table .v-data-table__tr--mobile {
        > .source-cell-name {
            grid-template-columns: minmax(0, 1fr);

            .v-data-table__td-value {
                justify-self: start;
                text-align: start;
                min-width: 0;
            }
        }
    }

    // stacked layout: a lower "created_at" cell (cell padding, row min-height), with room before the next source
    .source-table .v-data-table__tr--mobile > .source-cell-created_at {
        min-height: 0;
        padding-top: 4px;
        padding-bottom: 40px;
    }
</style>
