export default class Profile {
    constructor(
        public readonly firstName: string | null,
        public readonly lastName: string | null,
        public readonly email: string,
        public readonly telegramUsername: string | null,
        public readonly telegramNotificationsEnabled: boolean,
        public readonly telegramPhone: string | null,
        public readonly telegramChatLinked: boolean,
        public readonly locale: string,
    ) {
    }
}
