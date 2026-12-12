<template>
    <!-- desktop: the top-level items as buttons in the app bar, submenus open on hover -->
    <div v-if="mdAndUp" class="d-flex align-center">
        <app-recursive-menu-item
            v-for="item in items"
            :key="itemValue(item)"
            :item="item"
            variant="bar"
        ></app-recursive-menu-item>
    </div>

    <!-- mobile: one button that opens the whole tree as a list -->
    <v-menu v-else v-model="mobileMenu" location="bottom end" :close-on-content-click="false">
        <template #activator="{ props: activatorProps }">
            <v-btn v-bind="activatorProps" :icon="mdiDotsVertical" aria-label="Menu"></v-btn>
        </template>

        <v-list
            v-model:opened="opened"
            density="compact"
            min-width="260"
            max-height="70vh"
            class="overflow-y-auto"
        >
            <app-recursive-menu-item
                v-for="item in items"
                :key="itemValue(item)"
                :item="item"
                variant="list"
            ></app-recursive-menu-item>
        </v-list>
    </v-menu>
</template>

<script setup lang="ts">
    import {PropType, ref} from 'vue';
    import {useDisplay} from 'vuetify';
    import {mdiDotsVertical} from '@mdi/js';
    import AppRecursiveMenuItem from './AppRecursiveMenuItem.vue';
    import {activeGroupValues, itemValue, NavigationItem} from './navigation';

    const props = defineProps({
        items: {type: Array as PropType<NavigationItem[]>, default: () => []},
    });

    const {mdAndUp} = useDisplay();
    const mobileMenu = ref(false);
    // the mobile tree starts opened at the current page
    const opened = ref<string[]>(activeGroupValues(props.items));
</script>
