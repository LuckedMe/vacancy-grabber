<template>
    <v-sheet
        class="pa-4 text-center mx-auto"
        elevation="4"
        max-width="600"
        rounded="lg"
        width="100%"
    >
        <app-html
            :html="page?.content"
            no-nl2br
            :max-width="null"
            :max-height="null"
        ></app-html>

        <p style="text-align:center">
            Please <a :href="RouteGenerator.login()">log in</a> to view updates.
        </p>
        <p style="text-align:center">
            No account yet? Please <a :href="RouteGenerator.register()">Register</a>.
        </p>

    </v-sheet>
</template>

<script setup lang="ts">
    import Page from '../../model/page/Page';
    import AppHtml from '../../component/general/AppHtml.vue';
    import RouteGenerator from '../../module/RouteGenerator';

    defineProps({
        page: {
            type: Page,
            required: false,
            default: () => null,
        },
    });

</script>
