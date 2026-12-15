<template>
    <v-sheet
        class="pa-4 text-center mx-auto"
        elevation="4"
        max-width="600"
        rounded="lg"
        width="100%"
    >
        <p style="text-align:center">
            <i18n-t keypath="HOMEPAGE.LOG_IN" tag="span">
                <template #link>
                    <a :href="loginUrl">{{ t('HOMEPAGE.LOG_IN_LINK') }}</a>
                </template>
            </i18n-t>
        </p>
        <p style="text-align:center">
            <i18n-t keypath="HOMEPAGE.REGISTER" tag="span">
                <template #link>
                    <a :href="registerUrl">{{ t('HOMEPAGE.REGISTER_LINK') }}</a>
                </template>
            </i18n-t>
        </p>
        <p style="text-align:center">
            <i18n-t keypath="HOMEPAGE.QUESTION" tag="span">
                <template #link>
                    <a :href="contactUsUrl">{{ t('HOMEPAGE.QUESTION_LINK') }}</a>
                </template>
            </i18n-t>
        </p>
    </v-sheet>
</template>

<script setup lang="ts">
    import {useI18n} from 'vue-i18n';
    import RouteGenerator from '../../module/RouteGenerator';

    const {t} = useI18n();
    const loginUrl = RouteGenerator.login();
    const registerUrl = RouteGenerator.register();
    const contactUsUrl = RouteGenerator.contactUs();

</script>
