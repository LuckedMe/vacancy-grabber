<?php

declare(strict_types=1);

namespace App\Domain\User\Entity;

use App\Domain\Shared\AbstractEntity;
use App\Domain\User\PasswordHasher;
use App\Domain\UserMessage\Entity\UserConversation;
use DateTimeImmutable;

use function array_filter;
use function array_map;
use function array_unique;
use function array_values;
use function bin2hex;
use function hash;
use function hash_equals;
use function implode;
use function in_array;
use function ltrim;
use function preg_replace;
use function random_bytes;
use function strtolower;
use function trim;

class User extends AbstractEntity
{
    private const string TELEGRAM_LINK_CODE_LIFETIME   = '+15 minutes';
    private const string PASSWORD_RESET_TOKEN_LIFETIME = '+30 minutes';

    private ?string $email = null;

    private ?string $password = null;

    /** @var list<string> */
    private array $roles = [UserRole::User->value];

    private ?string $firstName = null;

    private ?string $lastName = null;

    private bool $active = true;

    /** The language the user reads the site and the Telegram messages in. */
    private string $locale = 'en_GB';

    private bool $googleAuthenticatorEnabled = false;

    private ?string $googleAuthenticatorToken = null;

    private ?string $telegramUsername = null;

    private ?string $telegramChatId = null;

    private ?string $telegramPhone = null;

    private bool $telegramNotificationsEnabled = false;

    /** Whether the user connected the chat themselves, with a one-time code. */
    private bool $telegramChatVerified = false;

    private bool $telegramUsernameSelfEntered = false;

    private ?string $telegramLinkCodeHash = null;

    private ?DateTimeImmutable $telegramLinkCodeExpiresAt = null;

    private ?string $passwordResetTokenHash = null;

    private ?DateTimeImmutable $passwordResetTokenExpiresAt = null;

    /** The Contact Us conversation of this user, if they wrote one. */
    private ?UserConversation $conversation = null;

    /**
     * @param list<UserRole|string> $roles
     */
    public static function register(
        string $email,
        ?string $firstName = null,
        ?string $lastName = null,
        array $roles = [UserRole::User],
    ): self {
        $user = new self();
        $user->changeEmail($email);
        $user->rename($firstName, $lastName);
        $user->changeRoles($roles);

        return $user;
    }

    /**
     * A visitor creating their own account: a regular user who cannot log in until an admin activates it.
     */
    public static function signUp(string $email, ?string $firstName = null, ?string $lastName = null): self
    {
        $user         = self::register($email, $firstName, $lastName);
        $user->active = false;

        return $user;
    }

    public function __toString(): string
    {
        $labels = [
            $this->email ?? 'New Entity',
            $this->getFullName() ? '(' . $this->getFullName() . ')' : null,
        ];

        return implode(' ', array_filter($labels));
    }

    public function getConversation(): ?UserConversation
    {
        return $this->conversation;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function changeEmail(?string $email): void
    {
        $this->email = $email;
    }

    public function getFirstName(): ?string
    {
        return $this->firstName;
    }

    public function getLastName(): ?string
    {
        return $this->lastName;
    }

    public function getFullName(): ?string
    {
        return trim(implode(' ', [$this->firstName, $this->lastName])) ?: null;
    }

    public function getLocale(): string
    {
        return $this->locale;
    }

    public function changeLocale(string $locale): void
    {
        $this->locale = $locale;
    }

    public function rename(?string $firstName, ?string $lastName): void
    {
        $this->firstName = $firstName;
        $this->lastName  = $lastName;
    }

    public function getPassword(): ?string
    {
        return $this->password;
    }

    public function changePassword(string $plainPassword, PasswordHasher $passwordHasher): void
    {
        $this->password = $passwordHasher->hash($plainPassword);

        // a reset link sent before this change must not undo it
        $this->passwordResetTokenHash      = null;
        $this->passwordResetTokenExpiresAt = null;
    }

    /**
     * A reset link opens the account, so it goes only to a chat the user proved to own: one matched by username
     * or typed in by an admin may be somebody else's. Inactive accounts cannot log in anyway.
     */
    public function canResetPasswordByTelegram(): bool
    {
        return $this->active && $this->telegramChatId !== null && $this->telegramChatVerified;
    }

    /**
     * @return string the one-time token of the reset link; only its hash is kept
     */
    public function issuePasswordResetToken(DateTimeImmutable $now): string
    {
        $token = bin2hex(random_bytes(32));

        $this->passwordResetTokenHash      = self::hashPasswordResetToken($token);
        $this->passwordResetTokenExpiresAt = $now->modify(self::PASSWORD_RESET_TOKEN_LIFETIME);

        return $token;
    }

    public function resetPassword(string $token, string $plainPassword, PasswordHasher $passwordHasher, DateTimeImmutable $now): bool
    {
        if (!$this->canResetPasswordByTelegram()
            || $this->passwordResetTokenHash === null
            || $this->passwordResetTokenExpiresAt < $now
            || !hash_equals($this->passwordResetTokenHash, self::hashPasswordResetToken($token))
        ) {
            return false;
        }

        $this->changePassword($plainPassword, $passwordHasher);

        return true;
    }

    public static function hashPasswordResetToken(string $token): string
    {
        return hash('sha256', $token);
    }

    /**
     * Replaces the stored hash with one produced elsewhere (security layer rehash on login).
     */
    public function rehashPassword(string $hashedPassword): void
    {
        $this->password = $hashedPassword;
    }

    /**
     * @return list<string>
     */
    public function getRoles(): array
    {
        return $this->roles;
    }

    public function hasRole(string $role): bool
    {
        return in_array($role, $this->roles, true);
    }

    /**
     * @param list<UserRole|string> $roles
     */
    public function changeRoles(array $roles): void
    {
        $this->roles = array_values(array_unique(array_map(
            static fn (UserRole|string $role): string => $role instanceof UserRole ? $role->value : UserRole::from($role)->value,
            $roles,
        )));
    }

    public function isActive(): bool
    {
        return $this->active;
    }

    public function activate(): void
    {
        $this->active = true;
    }

    public function deactivate(): void
    {
        $this->active = false;
    }

    public function changeActive(bool $active): void
    {
        $active ? $this->activate() : $this->deactivate();
    }

    public function isGoogleAuthenticatorEnabled(): bool
    {
        return $this->googleAuthenticatorEnabled;
    }

    public function getTelegramChatId(): ?string
    {
        return $this->telegramChatId;
    }

    public function changeTelegramChatId(?string $telegramChatId): void
    {
        $telegramChatId = $telegramChatId !== null ? trim($telegramChatId) : '';
        $telegramChatId = $telegramChatId !== '' ? $telegramChatId : null;

        if ($telegramChatId !== $this->telegramChatId) {
            $this->telegramChatVerified = false;
        }

        $this->telegramChatId = $telegramChatId;
    }

    public function isTelegramNotificationsEnabled(): bool
    {
        return $this->telegramNotificationsEnabled;
    }

    public function changeTelegramNotificationsEnabled(bool $telegramNotificationsEnabled): void
    {
        $this->telegramNotificationsEnabled = $telegramNotificationsEnabled;
    }

    public function getTelegramPhone(): ?string
    {
        return $this->telegramPhone;
    }

    /**
     * The phone number the user shared with the bot (the "Share my phone" button).
     */
    public function changeTelegramPhone(?string $telegramPhone): void
    {
        $telegramPhone       = $telegramPhone !== null ? trim($telegramPhone) : '';
        $this->telegramPhone = $telegramPhone !== '' ? $telegramPhone : null;
    }

    /**
     * As entered: "@username", "username" or "https://t.me/username".
     */
    public function getTelegramUsername(): ?string
    {
        return $this->telegramUsername;
    }

    /**
     * A username entered by an admin: it is trusted, so a chat may be linked by matching it.
     */
    public function changeTelegramUsername(?string $telegramUsername): void
    {
        if ($this->replaceTelegramUsername($telegramUsername)) {
            $this->telegramUsernameSelfEntered = false;
        }
    }

    /**
     * A username users typed themselves: nothing proves it is theirs, so no chat is ever linked by matching it.
     */
    public function enterOwnTelegramUsername(?string $telegramUsername): void
    {
        if ($this->replaceTelegramUsername($telegramUsername)) {
            $this->telegramUsernameSelfEntered = true;
        }
    }

    public function isTelegramUsernameSelfEntered(): bool
    {
        return $this->telegramUsernameSelfEntered;
    }

    /**
     * @return string the one-time code for "telegram.me/<bot>?start=<code>"; only its hash is kept
     */
    public function issueTelegramLinkCode(DateTimeImmutable $now): string
    {
        $code = bin2hex(random_bytes(16));

        $this->telegramLinkCodeHash      = self::hashTelegramLinkCode($code);
        $this->telegramLinkCodeExpiresAt = $now->modify(self::TELEGRAM_LINK_CODE_LIFETIME);

        return $code;
    }

    public function linkTelegramByCode(string $code, string $chatId, DateTimeImmutable $now): bool
    {
        if ($this->telegramLinkCodeHash === null
            || $this->telegramLinkCodeExpiresAt < $now
            || !hash_equals($this->telegramLinkCodeHash, self::hashTelegramLinkCode($code))
        ) {
            return false;
        }

        $this->changeTelegramChatId($chatId);
        $this->telegramChatVerified      = true;
        $this->telegramLinkCodeHash      = null;
        $this->telegramLinkCodeExpiresAt = null;

        return true;
    }

    public static function hashTelegramLinkCode(string $code): string
    {
        return hash('sha256', $code);
    }

    /**
     * @return bool whether the stored value changed
     */
    private function replaceTelegramUsername(?string $telegramUsername): bool
    {
        $telegramUsername = $telegramUsername !== null ? trim($telegramUsername) : '';
        $telegramUsername = $telegramUsername !== '' ? $telegramUsername : null;
        $changed          = $telegramUsername !== $this->telegramUsername;

        $this->telegramUsername = $telegramUsername;

        return $changed;
    }

    /**
     * The username without "@" or the t.me link, lower case; this is how Telegram reports it.
     */
    public function resolveTelegramUsername(): ?string
    {
        if ($this->telegramUsername === null) {
            return null;
        }

        $username = preg_replace('~^(?:https?://)?(?:www\.)?(?:t|telegram)\.me/~i', '', $this->telegramUsername) ?? '';
        $username = ltrim(trim($username, '/'), '@');

        return $username !== '' ? strtolower($username) : null;
    }

    public function getGoogleAuthenticatorToken(): ?string
    {
        return $this->googleAuthenticatorToken;
    }

    public function enableGoogleAuthenticator(): void
    {
        $this->googleAuthenticatorEnabled = true;
    }

    public function disableGoogleAuthenticator(): void
    {
        $this->googleAuthenticatorEnabled = false;
    }

    public function changeGoogleAuthenticatorEnabled(bool $enabled): void
    {
        $enabled ? $this->enableGoogleAuthenticator() : $this->disableGoogleAuthenticator();
    }

    public function pairGoogleAuthenticator(string $secret): void
    {
        $this->googleAuthenticatorToken = $secret;
    }

    public function resetGoogleAuthenticator(): void
    {
        $this->googleAuthenticatorToken = null;
    }
}
