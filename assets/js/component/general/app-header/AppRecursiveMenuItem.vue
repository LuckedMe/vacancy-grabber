<template>
    <!-- an item with children: its submenu opens on mouse hover, at any depth -->
    <v-menu
        v-if="item.items?.length"
        open-on-hover
        :location="nested ? 'end' : 'bottom'"
    >
        <template #activator="{ props: activatorProps }">
            <v-list-item
                v-if="nested"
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

        <v-list density="compact">
            <app-recursive-menu-item
                v-for="child in item.items"
                :key="child.key ?? child.title ?? ''"
                :item="child"
                nested
            ></app-recursive-menu-item>
        </v-list>
    </v-menu>

    <!-- a leaf: a link -->
    <v-list-item
        v-else-if="nested"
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

    // the JSON of App\Application\Shared\DTO\Navigation\NavigationDTO
    export interface NavigationItem {
        key: string | null;
        route: string | null;
        url: string | null;
        title: string | null;
        active: boolean | null;
        prependIcon: string | null;
        items: NavigationItem[] | null;
    }

    const props = defineProps({
        item: {type: Object as PropType<NavigationItem>, required: true},
        // false for the items in the app bar, true for the items inside a menu
        nested: {type: Boolean, default: false},
    });

    const headerStore = useHeaderStore();

    const icon = computed(() => (props.item.prependIcon ? headerStore.getIcon(props.item.prependIcon) : null) ?? undefined);

    // a group is active when the current page is one of its descendants
    const hasActive = (item: NavigationItem): boolean => !!item.active || (item.items ?? []).some(hasActive);
    const isActive = computed(() => hasActive(props.item));
</script>
