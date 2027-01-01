import {Dayjs} from 'dayjs';

export default class SourceInfo {
    constructor(
        public readonly id: string,
        public readonly grabber: string | null,
        public readonly name: string | null,
        public readonly url: string | null,
        public readonly active: boolean | null,
        public readonly lastGrabbedAt: Dayjs | null = null,
        public readonly createdAt: Dayjs | null = null,
        public readonly description: string | null = null,
    ) {
    }
}
