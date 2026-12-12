// Lets TypeScript resolve `import X from './X.vue'` in .ts files and in the code ts-loader gets from vue-loader.
// vue-tsc (`yarn type-check`) reads the real component types instead.
declare module '*.vue' {
    import type {DefineComponent} from 'vue';

    const component: DefineComponent;
    export default component;
}
