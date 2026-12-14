<template>
    <!-- a tree for the burger menu: a group expands on tap -->
    <v-list v-model:opened="opened" density="compact">
        <app-recursive-menu-item
            v-for="item in items"
            :key="itemValue(item)"
            :item="item"
        ></app-recursive-menu-item>
    </v-list>
</template>

<script setup lang="ts">
    import {PropType, ref} from 'vue';
    import AppRecursiveMenuItem from './AppRecursiveMenuItem.vue';
    import {activeGroupValues, itemValue, NavigationItem} from './navigation';

    const props = defineProps({
        items: {type: Array as PropType<NavigationItem[]>, default: () => []},
    });

    // the tree starts opened at the current page
    const opened = ref<string[]>(activeGroupValues(props.items));
</script>
