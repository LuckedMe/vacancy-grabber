<template>
    <v-list-group v-if="hasChildren" :value="value">
        <template #activator="{ props: activatorProps }">
            <v-list-item
                v-bind="activatorProps"
                :title="item.title ?? ''"
                :href="item.url ?? undefined"
                :target="item.target"
                :active="isActive"
                :prepend-icon="icon"
            ></v-list-item>
        </template>

        <app-recursive-menu-item
            v-for="child in item.items"
            :key="itemValue(child)"
            :item="child"
        ></app-recursive-menu-item>
    </v-list-group>

    <v-list-item
        v-else
        :title="item.title ?? ''"
        :href="item.url ?? undefined"
        :target="item.target"
        :active="isActive"
        :prepend-icon="icon"
    ></v-list-item>
</template>

<script setup lang="ts">
    import {computed, PropType} from 'vue';
    import {useHeaderStore} from './store';
    import {hasActiveItem, itemValue, NavigationItem} from './navigation';

    const props = defineProps({
        item: {type: Object as PropType<NavigationItem>, required: true},
    });

    const headerStore = useHeaderStore();

    const hasChildren = computed(() => (props.item.items?.length ?? 0) > 0);
    const value = computed(() => itemValue(props.item));
    const icon = computed(() => (props.item.prependIcon ? headerStore.getIcon(props.item.prependIcon) : null) ?? undefined);

    // a group is active when the current page is one of its descendants
    const isActive = computed(() => hasActiveItem(props.item));
</script>
