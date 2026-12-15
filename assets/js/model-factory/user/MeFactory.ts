import * as Yup from 'yup';
import {InferType as YupInferType, array as YupArray, object as YupObject} from 'yup';
import Me from '../../model/user/Me';
import FactoryInterface from '../../types/FactoryInterface';

export const MeSchema = YupObject({
    email: Yup.string().required(),
    roles: YupArray().of(Yup.string().required()).required(),
    locale: Yup.string().required(),
});

export default class MeFactory implements FactoryInterface<Me> {
    supports(data: YupInferType<typeof MeSchema>): boolean {
        try {
            MeSchema.validateSync(data);

            return true;
        } catch (e) {
            console.error('MeFactory:not:supports: ', e);
            return false;
        }
    }

    create(data: YupInferType<typeof MeSchema>): Me {
        data = MeSchema.validateSync(data);

        return new Me(
            data.email,
            data.roles,
            data.locale,
        );
    }
}
