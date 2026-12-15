<template>
    <v-app-bar color="primary">
        <v-app-bar-nav-icon
            variant="text"
            @click.stop="onClickLeftDrawer"
        ></v-app-bar-nav-icon>

        <v-toolbar-title>
            <slot name="header-title">
            </slot>
        </v-toolbar-title>

        <slot name="header-bar">
        </slot>

        <v-menu v-if="locales.length > 1">
            <template #activator="{props}">
                <v-btn
                    v-bind="props"
                    :icon="mdiTranslate"
                    :aria-label="t('LOCALE.LABEL')"
                    :title="t('LOCALE.LABEL')"
                    data-test="locale-menu"
                ></v-btn>
            </template>

            <v-list
                :selected="[activeLocale]"
                density="compact"
                mandatory
            >
                <v-list-item
                    v-for="item in locales"
                    :key="item.value"
                    :value="item.value"
                    :title="item.title"
                    @click="onSelectLocale(item.value)"
                ></v-list-item>
            </v-list>
        </v-menu>

        <v-app-bar-nav-icon
            :icon="mdiAccount"
            @click="onClickRightLeftDrawer"
        ></v-app-bar-nav-icon>
    </v-app-bar>

    <v-navigation-drawer
        v-model="leftDrawer"
        location="left"
        temporary
        width="300"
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
    import {mdiAccount, mdiTranslate} from '@mdi/js';
    import {useI18n} from 'vue-i18n';
    import {currentLocale, localeName, supportedLocales, switchLocale} from '../../../utils/LocaleUtils';

    const {t} = useI18n();

    const locales = supportedLocales().map(value => ({value, title: localeName(value)}));
    const activeLocale = currentLocale();

    const onSelectLocale = (locale: string) => {
        if (locale !== activeLocale) {
            switchLocale(locale);
        }
    };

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
