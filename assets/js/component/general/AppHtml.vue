<template>
    <div
        :class="{'app-html-scroll': props.maxHeight !== null}"
        :style="style"
        v-html="htmlContent"
    ></div>
</template>

<script setup lang="ts">
    import {nl2br} from '../../utils/HtmlUtils';
    import { computed, type CSSProperties } from 'vue';

    const props = defineProps({
        html: {type: [String, null], required: false, default: null},
        noNl2br: {type: [Boolean], required: false, default: false},
        maxWidth: {type: [String, Number, null], default: '600px'},
        maxHeight: {type: [String, Number, null], default: '300px'},
    });

    const style = computed<CSSProperties>(() => {
        return {
            'max-width': props.maxWidth ?? undefined,
            'max-height': props.maxHeight ?? undefined,
            'overflow-y': 'auto',
            'overflow-wrap': 'break-word',
            'white-space': 'normal',
        };
    });

    const htmlContent = computed(() => {
        return props.noNl2br
            ? props.html
            : nl2br(props.html);
    });

</script>

<style scoped lang="scss">
    // a shadow at the edge where the text continues: the two "covers" scroll with the text and hide it at the ends
    .app-html-scroll {
        // inside a flex row the box would shrink to its longest line, and the shadow with it
        width: 100%;
        background:
            linear-gradient(rgb(var(--v-theme-surface)) 30%, transparent) top / 100% 40px no-repeat local,
            linear-gradient(transparent, rgb(var(--v-theme-surface)) 70%) bottom / 100% 40px no-repeat local,
            radial-gradient(farthest-side at 50% 0, rgba(0, 0, 0, .25), transparent) top / 100% 14px no-repeat scroll,
            radial-gradient(farthest-side at 50% 100%, rgba(0, 0, 0, .25), transparent) bottom / 100% 14px no-repeat scroll;
    }
</style>
