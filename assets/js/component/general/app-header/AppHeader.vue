<template>
    <v-app-bar color="primary">
        <v-app-bar-nav-icon
            v-if="userId"
            variant="text"
            @click.stop="onClickLeftDrawer"
        ></v-app-bar-nav-icon>

        <v-toolbar-title>
            <slot name="header-title">
            </slot>
        </v-toolbar-title>

        <slot name="header-bar">
        </slot>

        <v-tooltip v-if="userId" text="Dashboard" location="bottom">
            <template #activator="{ props }">
                <v-app-bar-nav-icon
                    v-bind="props"
                    :icon="mdiMonitorDashboard"
                    :href="RouteGenerator.dashboard()"
                ></v-app-bar-nav-icon>
            </template>
        </v-tooltip>

        <v-tooltip v-if="userId" text="My Sources" location="bottom">
            <template #activator="{ props }">
                <v-app-bar-nav-icon
                    v-bind="props"
                    :icon="mdiSourcePull"
                    :href="RouteGenerator.source()"
                ></v-app-bar-nav-icon>
            </template>
        </v-tooltip>

        <v-tooltip v-if="userId" text="My Vacancies" location="bottom">
            <template #activator="{ props }">
                <v-app-bar-nav-icon
                    v-bind="props"
                    :icon="mdiPlaylistEdit"
                    :href="RouteGenerator.vacancy()"
                ></v-app-bar-nav-icon>
            </template>
        </v-tooltip>

        <v-tooltip text="Contact Us" location="bottom">
            <template #activator="{ props }">
                <v-app-bar-nav-icon
                    v-bind="props"
                    :icon="mdiEmailPlusOutline"
                    :href="RouteGenerator.contactUs()"
                ></v-app-bar-nav-icon>
            </template>
        </v-tooltip>

        <v-tooltip text="Profile" location="bottom">
            <template #activator="{ props }">
                <v-app-bar-nav-icon
                    v-bind="props"
                    :icon="mdiAccount"
                    @click="onClickRightLeftDrawer"
                ></v-app-bar-nav-icon>
            </template>
        </v-tooltip>

    </v-app-bar>

    <v-navigation-drawer
        v-if="userId"
        v-model="leftDrawer"
        :location="$vuetify.display.mobile ? 'top' : 'left'"
        temporary
        style="height: 350px"
    >
        <slot name="header-navigation">
        </slot>
    </v-navigation-drawer>

    <v-navigation-drawer
        v-model="rightDrawer"
        :location="$vuetify.display.mobile ? 'top' : 'right'"
        temporary
        style="height: 120px"
    >
        <slot name="user-navigation">
        </slot>
    </v-navigation-drawer>
</template>

<script setup lang="ts">
    import {computed} from 'vue';
    import {mdiAccount, mdiEmailPlusOutline, mdiMonitorDashboard, mdiPlaylistEdit, mdiSourcePull} from '@mdi/js';
    import RouteGenerator from '../../../module/RouteGenerator';
    import {useGlobalStore} from '../../global/store';

    const globalStore = useGlobalStore();
    const userId = computed(() => globalStore.userId);
    const leftDrawer = defineModel('leftDrawer', {type: Boolean, default: false});
    const rightDrawer = defineModel('rightDrawer', {type: Boolean, default: false});

    const onClickLeftDrawer = () => {
        rightDrawer.value = false;
        leftDrawer.value = !leftDrawer.value;
    };

    const onClickRightLeftDrawer = () => {
        leftDrawer.value = false;
        rightDrawer.value = !rightDrawer.value;
    };

</script>
