<template>
    <div>
        <v-progress-linear v-if="profilePageStore.loading" indeterminate></v-progress-linear>

        <form-global-error v-if="formErrors.message" :errors="[formErrors.message as string]"></form-global-error>

        <v-alert
            v-if="saved"
            type="success"
            variant="tonal"
            class="mb-4"
        >
            {{ t('PROFILE.SAVED') }}
        </v-alert>

        <v-form
            v-if="profile"
            ref="form"
            validate-on="submit"
            :disabled="profilePageStore.loading"
            @submit.prevent="onSubmit"
        >
            <v-card variant="outlined" class="mb-4">
                <v-card-title>{{ t('PROFILE.ACCOUNT') }}</v-card-title>
                <v-card-text>
                    <v-text-field
                        v-model="formData.firstName"
                        :rules="formRules.firstName"
                        :label="t('COMMON.FIRST_NAME')"
                        autocomplete="given-name"
                    ></v-text-field>
                    <v-text-field
                        v-model="formData.lastName"
                        :rules="formRules.lastName"
                        :label="t('COMMON.LAST_NAME')"
                        autocomplete="family-name"
                    ></v-text-field>
                    <v-text-field
                        v-model="formData.email"
                        :rules="formRules.email"
                        :label="t('COMMON.EMAIL')"
                        type="email"
                        autocomplete="email"
                    ></v-text-field>
                    <v-select
                        v-model="formData.locale"
                        :items="localeItems"
                        :error-messages="formErrors.fields.locale ?? []"
                        :label="t('LOCALE.LABEL')"
                    ></v-select>
                    <v-text-field
                        v-if="emailChanged"
                        v-model="formData.currentPassword"
                        :rules="formRules.currentPassword"
                        :label="t('PROFILE.CURRENT_PASSWORD')"
                        type="password"
                        autocomplete="current-password"
                        :hint="t('PROFILE.CURRENT_PASSWORD_HINT')"
                        persistent-hint
                    ></v-text-field>
                </v-card-text>
            </v-card>

            <v-card variant="outlined" class="mb-4">
                <v-card-title>{{ t('PROFILE.TELEGRAM') }}</v-card-title>
                <v-card-text>
                    <v-text-field
                        v-model="formData.telegramUsername"
                        :rules="formRules.telegramUsername"
                        :label="t('PROFILE.TELEGRAM_USERNAME')"
                        placeholder="@username"
                    ></v-text-field>
                    <v-switch
                        v-model="formData.telegramNotificationsEnabled"
                        :rules="formRules.telegramNotificationsEnabled"
                        :label="t('PROFILE.NOTIFICATIONS')"
                        color="primary"
                    ></v-switch>
                    <div>{{ t('PROFILE.PHONE', {phone: profile.telegramPhone ?? t('PROFILE.PHONE_NOT_SHARED')}) }}</div>
                    <div>{{ t('PROFILE.CHAT', {state: profile.telegramChatLinked ? t('PROFILE.CHAT_LINKED') : t('PROFILE.CHAT_NOT_LINKED')}) }}</div>

                    <div class="mt-3">
                        <v-btn
                            v-if="!telegramLink"
                            variant="outlined"
                            color="primary"
                            :loading="profilePageStore.loading"
                            @click="connectTelegram"
                        >
                            {{ profile.telegramChatLinked ? t('PROFILE.CONNECT_ANOTHER') : t('PROFILE.CONNECT') }}
                        </v-btn>
                        <template v-else>
                            <v-btn
                                :href="telegramLink"
                                target="_blank"
                                rel="noopener"
                                color="primary"
                            >
                                {{ t('PROFILE.OPEN_TELEGRAM') }}
                            </v-btn>
                            <div class="mt-2">
                                {{ t('PROFILE.TELEGRAM_LINK_HINT') }}
                            </div>
                        </template>
                    </div>
                </v-card-text>
            </v-card>

            <div class="d-flex justify-end">
                <v-btn type="submit" color="primary" :loading="profilePageStore.loading">
                    {{ t('COMMON.SAVE') }}
                </v-btn>
            </div>
        </v-form>
    </div>
</template>

<script setup lang="ts">
    import {useI18n} from 'vue-i18n';
    import {computed, onMounted, ref, useTemplateRef} from 'vue';
    import {useProfilePageStore} from './store';
    import handleApiResponse, {clearFormErrors, normalizeFormToRequest, processApiResponse} from '../../../module/HandleApiResponse';
    import FormGlobalError from '../../../component/general/FormGlobalError.vue';
    import RouteGenerator from '../../../module/RouteGenerator';
    import {scrollToFormFieldError} from '../../../utils/ScrollUtils';
    import Profile from '../../../model/user/Profile';
    import ProfileFactory from '../../../model-factory/user/ProfileFactory';
    import {localeName, openInLocale, rememberLocale, supportedLocales} from '../../../utils/LocaleUtils';

    const {t} = useI18n();
    const profilePageStore = useProfilePageStore();
    const form = useTemplateRef<{validate: () => Promise<{valid: boolean}>, resetValidation: () => void}>('form');
    const profile = ref<Profile | null>(null);
    const saved = ref(false);
    const telegramLink = ref<string | null>(null);

    const formData = ref({
        firstName: null as string | null,
        lastName: null as string | null,
        email: '' as string | null,
        telegramUsername: null as string | null,
        telegramNotificationsEnabled: false,
        currentPassword: null as string | null,
        locale: '' as string,
    });
    const formErrors = ref({
        message: null as string | null,
        fields: {
            firstName: null as string | null,
            lastName: null as string | null,
            email: null as string | null,
            telegramUsername: null as string | null,
            telegramNotificationsEnabled: null as string | null,
            currentPassword: null as string | null,
            locale: null as string | null,
        },
    });

    // a rule returns the server error of its field, or true when there is none
    const serverError = (field: keyof typeof formErrors.value.fields) => [() => formErrors.value.fields[field] ?? true];
    const formRules = computed(() => ({
        firstName: serverError('firstName'),
        lastName: serverError('lastName'),
        email: serverError('email'),
        telegramUsername: serverError('telegramUsername'),
        telegramNotificationsEnabled: serverError('telegramNotificationsEnabled'),
        currentPassword: serverError('currentPassword'),
    }));

    const localeItems = supportedLocales().map(value => ({value, title: localeName(value)}));

    const emailChanged = computed(() => (formData.value.email ?? '').trim() !== profile.value?.email);

    const load = async () => {
        await processApiResponse<Profile>(profilePageStore.load(), formErrors.value, new ProfileFactory())
            .then((data: Profile | null) => {
                if (!data) {
                    return;
                }

                profile.value = data;
                formData.value = {
                    firstName: data.firstName,
                    lastName: data.lastName,
                    email: data.email,
                    telegramUsername: data.telegramUsername,
                    telegramNotificationsEnabled: data.telegramNotificationsEnabled,
                    currentPassword: null,
                    locale: data.locale,
                };
            }, () => {
                // the error is already shown by formErrors
            });
    };

    onMounted(load);

    // a second click opens the link: browsers block a window opened after waiting for the server
    const connectTelegram = async () => {
        clearFormErrors(formErrors.value);
        const response = await handleApiResponse(profilePageStore.createTelegramLink(), formErrors.value);

        if (response && !formErrors.value.message) {
            telegramLink.value = (response.data as {url: string}).url;
        }
    };

    const onSubmit = async () => {
        saved.value = false;
        clearFormErrors(formErrors.value);
        form.value?.resetValidation();

        const logoutAfterSave = emailChanged.value;
        const localeChanged = formData.value.locale !== profile.value?.locale;
        const data = normalizeFormToRequest({
            ...formData.value,
            currentPassword: logoutAfterSave ? formData.value.currentPassword : null,
        });
        const result = await handleApiResponse(profilePageStore.update(data), formErrors.value);

        if (!result || formErrors.value.message) {
            await form.value?.validate();
            scrollToFormFieldError();
            return;
        }

        if (localeChanged) {
            rememberLocale(formData.value.locale);
        }

        // the email is the login, so the current session and token are no longer valid
        if (logoutAfterSave) {
            window.location.href = RouteGenerator.generate('web.auth.logout', {}, true);
            return;
        }

        // the address names the language: the same page at the address of the new one
        if (localeChanged) {
            openInLocale(formData.value.locale);
            return;
        }

        await load();
        saved.value = true;
    };
</script>
