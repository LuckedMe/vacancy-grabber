<template>
    <!-- mobile: a tree in a list, a group expands on tap -->
    <template v-if="variant === 'list'">
        <v-list-group v-if="hasChildren" :value="value">
            <template #activator="{ props: activatorProps }">
                <v-list-item
                    v-bind="activatorProps"
                    :title="item.title ?? ''"
                    :active="isActive"
                    :prepend-icon="icon"
                ></v-list-item>
            </template>

            <app-recursive-menu-item
                v-for="child in item.items"
                :key="itemValue(child)"
                :item="child"
                variant="list"
            ></app-recursive-menu-item>
        </v-list-group>

        <v-list-item
            v-else
            :title="item.title ?? ''"
            :href="item.url ?? undefined"
            :active="isActive"
            :prepend-icon="icon"
        ></v-list-item>
    </template>

    <!-- desktop: a group opens its submenu on mouse hover, at any depth -->
    <v-menu
        v-else-if="hasChildren"
        open-on-hover
        :location="variant === 'menu' ? 'end' : 'bottom'"
    >
        <template #activator="{ props: activatorProps }">
            <v-list-item
                v-if="variant === 'menu'"
                v-bind="activatorProps"
                :title="item.title ?? ''"
                :active="isActive"
                :prepend-icon="icon"
                append-icon="$next"
            ></v-list-item>
            <v-btn
                v-else
                v-bind="activatorProps"
                :active="isActive"
                :prepend-icon="icon"
                append-icon="$dropdown"
                variant="text"
            >
                {{ item.title }}
            </v-btn>
        </template>

        <v-list density="compact" min-width="200">
            <app-recursive-menu-item
                v-for="child in item.items"
                :key="itemValue(child)"
                :item="child"
                variant="menu"
            ></app-recursive-menu-item>
        </v-list>
    </v-menu>

    <!-- desktop: a link -->
    <v-list-item
        v-else-if="variant === 'menu'"
        :title="item.title ?? ''"
        :href="item.url ?? undefined"
        :active="isActive"
        :prepend-icon="icon"
    ></v-list-item>
    <v-btn
        v-else
        :href="item.url ?? undefined"
        :active="isActive"
        :prepend-icon="icon"
        variant="text"
    >
        {{ item.title }}
    </v-btn>
</template>

<script setup lang="ts">
    import {computed, PropType} from 'vue';
    import {useHeaderStore} from './store';
    import {hasActiveItem, itemValue, NavigationItem} from './navigation';

    const props = defineProps({
        item: {type: Object as PropType<NavigationItem>, required: true},
        // bar: a button in the app bar; menu: an item in a hover menu; list: an item of the mobile tree
        variant: {type: String as PropType<'bar' | 'menu' | 'list'>, default: 'bar'},
    });

    const headerStore = useHeaderStore();

    const hasChildren = computed(() => (props.item.items?.length ?? 0) > 0);
    const value = computed(() => itemValue(props.item));
    const icon = computed(() => (props.item.prependIcon ? headerStore.getIcon(props.item.prependIcon) : null) ?? undefined);

    // a group is active when the current page is one of its descendants
    const isActive = computed(() => hasActiveItem(props.item));
</script>
