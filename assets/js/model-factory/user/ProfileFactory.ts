import * as Yup from 'yup';
import {InferType as YupInferType, object as YupObject} from 'yup';
import Profile from '../../model/user/Profile';
import FactoryInterface from '../../types/FactoryInterface';

export const ProfileSchema = YupObject({
    first_name: Yup.string().nullable(),
    last_name: Yup.string().nullable(),
    email: Yup.string().required(),
    telegram_username: Yup.string().nullable(),
    telegram_notifications_enabled: Yup.boolean().required(),
    telegram_phone: Yup.string().nullable(),
    telegram_chat_linked: Yup.boolean().required(),
    locale: Yup.string().required(),
});

export default class ProfileFactory implements FactoryInterface<Profile> {
    supports(data: YupInferType<typeof ProfileSchema>): boolean {
        try {
            ProfileSchema.validateSync(data);

            return true;
        } catch (e) {
            console.error('ProfileFactory:not:supports: ', e);
            return false;
        }
    }

    create(data: YupInferType<typeof ProfileSchema>): Profile {
        data = ProfileSchema.validateSync(data);

        return new Profile(
            data.first_name ?? null,
            data.last_name ?? null,
            data.email,
            data.telegram_username ?? null,
            data.telegram_notifications_enabled,
            data.telegram_phone ?? null,
            data.telegram_chat_linked,
            data.locale,
        );
    }
}
