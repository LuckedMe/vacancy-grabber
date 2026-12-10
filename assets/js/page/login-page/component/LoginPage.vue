<template>
    <v-row justify="center">
        <v-col cols="12" md="6">
            <v-card variant="outlined" class="mx-auto" min-height="350px" max-width="500px">
                <v-card-title class="text-center mt-5">
                    Login
                </v-card-title>
                <v-card-item>
                    <login-form></login-form>
                </v-card-item>
                <v-card-text class="text-center">
                    <a :href="forgotPasswordUrl">Forgot password?</a><br>
                    No account yet? Please <a :href="registerUrl">register</a>.<br>
                    <a :href="contactUsUrl">Contact us</a>
                </v-card-text>
            </v-card>
        </v-col>
    </v-row>
</template>

<script setup lang="ts">
    import LoginForm from './loginForm.vue';
    import RouteGenerator from '../../../module/RouteGenerator';

    const registerUrl = RouteGenerator.register();
    const contactUsUrl = RouteGenerator.contactUs();
    const forgotPasswordUrl = RouteGenerator.forgotPasswordUrl();
</script>
