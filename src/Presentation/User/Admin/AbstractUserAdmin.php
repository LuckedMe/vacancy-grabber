<?php

declare(strict_types=1);

namespace App\Presentation\User\Admin;

use App\Application\Shared\Bus\MessageBus;
use App\Application\Shared\Locale\SupportedLocales;
use App\Application\User\Message\Command\LinkTelegramUserCommand;
use App\Domain\User\Entity\User;
use App\Domain\User\Entity\UserRole;
use App\Domain\User\PasswordHasher;
use App\Domain\User\Repository\UserRepository;
use App\Presentation\Shared\Admin\AbstractAdmin;
use App\Presentation\Shared\AdminTrait\ConfigureAdminFullTrait;
use Doctrine\ORM\QueryBuilder;
use Sonata\AdminBundle\Datagrid\DatagridMapper;
use Sonata\AdminBundle\Datagrid\ListMapper;
use Sonata\AdminBundle\Datagrid\ProxyQueryInterface;
use Sonata\AdminBundle\Filter\Model\FilterData;
use Sonata\AdminBundle\Form\FormMapper;
use Sonata\AdminBundle\Form\Type\ChoiceFieldMaskType;
use Sonata\DoctrineORMAdminBundle\Datagrid\ProxyQuery;
use Sonata\DoctrineORMAdminBundle\Filter\CallbackFilter;
use Sonata\DoctrineORMAdminBundle\Filter\ChoiceFilter;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\String\UnicodeString;
use Symfony\Component\Validator\Constraints\Callback;
use Symfony\Component\Validator\Constraints\Email;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Context\ExecutionContextInterface;
use Symfony\Contracts\Service\Attribute\Required;

use function current;
use function implode;
use function in_array;
use function sprintf;
use function strtoupper;
use function Symfony\Component\String\u;

/**
 * @method User|null getSubject()
 */
abstract class AbstractUserAdmin extends AbstractAdmin
{
    use ConfigureAdminFullTrait;
    // use ConfigureFilterAutocompleteUsersTrait;
    // use ConfigureFormAutocompleteUsersTrait;

    protected MessageBus $messageBus;

    #[Required]
    public function initMessageBus(
        MessageBus $messageBus,
    ): void {
        $this->messageBus = $messageBus;
    }

    public const bool MULTIPLE_ROLES           = false;
    public const bool USE_GOOGLE_AUTHENTICATOR = false;

    /**
     * @return string[]
     */
    abstract protected function resolveUserRoles(): array;

    abstract protected function resolveUserRolesChoices(): array;

    protected UserRepository $userRepository;

    private PasswordHasher $passwordHasher;

    private SupportedLocales $supportedLocales;

    #[Required]
    public function initDependencies(
        UserRepository $userRepository,
        PasswordHasher $passwordHasher,
        SupportedLocales $supportedLocales,
    ): void {
        $this->supportedLocales = $supportedLocales;
        $this->userRepository   = $userRepository;
        $this->passwordHasher   = $passwordHasher;
    }

    protected function configureDefaultSortValues(array &$sortValues): void
    {
        $sortValues = [
            '_sort_order' => 'DESC',
            '_sort_by'    => 'createdAt',
        ];
    }

    protected function configureQuery(ProxyQueryInterface $query): ProxyQueryInterface
    {
        /** @var ProxyQueryInterface|QueryBuilder $query */
        parent::configureQuery($query);

        // disable soft deletable
        if ($query->getEntityManager()->getFilters()->isEnabled('softdeleteable')) {
            $query->getEntityManager()->getFilters()->disable('softdeleteable');
        }

        $alias      = current($query->getRootAliases());
        $conditions = ["{$alias}.roles = 'ROLES_ARE_NOT_SET'"];

        if ($roles = $this->resolveUserRoles()) {
            $conditions = [];

            foreach ($roles as $key => $role) {
                $conditions[] = "{$alias}.roles LIKE :role_{$key}";
                $query->setParameter(":role_{$key}", '%' . $role . '%');
            }
        }
        $query->andWhere($query->expr()->orX(...$conditions));

        return $query;
    }

    protected function getRolesChoices(): array
    {
        // return [];
        $choices = [];
        $roles   = $this->resolveUserRolesChoices();

        foreach ($roles as $role) {
            $choices[$this->trans('USER_ENTITY.ROLE.' . strtoupper($role))] = $role;
        }

        return $choices;
    }

    protected function isRegularUserRole(): bool
    {
        return in_array(UserRole::User->value, $this->resolveUserRoles(), true);
    }

    protected function configureFilterFieldRoles(
        DatagridMapper $filter,
        ?string $name = null,
        array $choices = [],
        ?string $label = null,
        array $options = [],
    ): void {
        $name ??= 'roles';
        $choices = $choices ?: $this->getRolesChoices();
        $label ??= 'USER_ENTITY.LABEL.ROLES';

        $filter->add(
            $name,
            CallbackFilter::class,
            [
                'label'         => $label,
                'field_type'    => ChoiceType::class,
                'field_options' => [
                    'choices'            => $choices,
                    'translation_domain' => $this->getTranslationDomain(),
                ],
                'callback' => static function (
                    ProxyQuery|QueryBuilder $qb,
                    string $alias,
                    string $field,
                    FilterData $data,
                ) {
                    if ($data->hasValue() && $role = $data->getValue()) {
                        $qb->andWhere(sprintf('%s.%s LIKE :role ', $alias, $field))
                            ->setParameter('role', '%' . new UnicodeString((string) $role)->toString() . '%');

                        return true;
                    }

                    return false;
                },
            ]
        );
    }

    /**
     * @return array<string, string> translation key of the name => locale
     */
    private function getLocaleChoices(): array
    {
        $choices = [];

        foreach ($this->supportedLocales->all() as $locale) {
            $choices['USER_ENTITY.LOCALE.' . $locale] = $locale;
        }

        return $choices;
    }

    private function configureFilterFieldLocale(DatagridMapper $filter): void
    {
        $filter->add('locale', ChoiceFilter::class, [
            'label'         => 'USER_ENTITY.LABEL.LOCALE',
            'field_type'    => ChoiceType::class,
            'field_options' => [
                'choices'            => $this->getLocaleChoices(),
                'translation_domain' => $this->getTranslationDomain(),
            ],
        ]);
    }

    protected function configureDatagridFilters(DatagridMapper $filter): void
    {
        $this->configureFilterFieldText($filter, 'email', 'USER_ENTITY.LABEL.EMAIL');
        $this->configureFilterFieldText($filter, 'firstName', 'USER_ENTITY.LABEL.FIRST_NAME');
        $this->configureFilterFieldText($filter, 'lastName', 'USER_ENTITY.LABEL.LAST_NAME');
        $this->configureFilterFieldRoles($filter);
        $this->configureFilterFieldLocale($filter);
        // $this->configureFilterFieldAutocompleteSites($filter);

        if (static::USE_GOOGLE_AUTHENTICATOR) {
            $this->configureFilterFieldActive(
                $filter,
                'googleAuthenticatorEnabled',
                'USER_ENTITY.LABEL.GOOGLE_AUTHENTICATOR_ENABLED'
            );
        }

        $this->configureFilterFieldText($filter, 'telegramNotificationsEnabled', 'USER_ENTITY.LABEL.TELEGRAM_NOTIFICATIONS_ENABLED');
        $this->configureFilterFieldText($filter, 'telegramUsername', 'USER_ENTITY.LABEL.TELEGRAM_USERNAME');
        $this->configureFilterFieldText($filter, 'telegramChatId', 'USER_ENTITY.LABEL.TELEGRAM_CHAT_ID');
        $this->configureFilterFieldText($filter, 'telegramPhone', 'USER_ENTITY.LABEL.TELEGRAM_PHONE');

        $this->configureFilterFieldActive($filter);
        $this->configureFilterFieldCreatedAtDateRange($filter);
        $this->configureFilterFieldUpdatedAtDateRange($filter);
    }

    protected function configureListFields(ListMapper $list): void
    {
        $optionsEdit = ['identifier' => true, 'route' => ['name' => 'edit']];
        $this->configureListFieldText($list, 'email', 'USER_ENTITY.LABEL.EMAIL', $optionsEdit);
        $this->configureListFieldText($list, 'firstName', 'USER_ENTITY.LABEL.FIRST_NAME');
        $this->configureListFieldText($list, 'lastName', 'USER_ENTITY.LABEL.LAST_NAME');

        $this->configureListFieldActive(
            $list,
            'telegramNotificationsEnabled',
            'USER_ENTITY.LABEL.TELEGRAM_NOTIFICATIONS_ENABLED'
        );

        $this->configureListFieldRoles($list);

        $this->configureListFieldText($list, 'locale', 'USER_ENTITY.LABEL.LOCALE', [
            'accessor' => fn (User $user): string => $this->trans('USER_ENTITY.LOCALE.' . $user->getLocale()),
        ]);

        //        $this->configureListFieldManyToMany(
        //            $list,
        //            'sites',
        //            'domain',
        //            'USER_ENTITY.LABEL.SITES',
        //            [
        //                'route'      => ['name' => 'show'],
        //                'admin_code' => 'admin.site',
        //            ],
        //        );

        if (static::USE_GOOGLE_AUTHENTICATOR) {
            $this->configureListFieldActive(
                $list,
                'googleAuthenticatorEnabled',
                'USER_ENTITY.LABEL.GOOGLE_AUTHENTICATOR_ENABLED_LIST_LABEL'
            );
        }

        $this->configureListFieldText($list, 'messages-virtual', 'USER_ENTITY.LABEL.MESSAGES', [
            'virtual_field' => true,
            'template'      => '@user_templates/admin/CRUD/list__messages.html.twig',
        ]);

        $this->configureListFieldActive($list);
        $this->configureListFieldChangedAt($list);
        $this->configureListFieldActions($list);
    }

    protected function configureListFieldRoles(ListMapper $list): void
    {
        if (!$this->getRolesChoices()) {
            return;
        }

        $accessor = static function (User $subject) {
            $list = [];

            foreach ($subject->getRoles() as $role) {
                $list[] = u(UserRole::from($role)->name)->snake()->replace('_', ' ')->title(true);
            }

            return implode(', ', $list);
        };

        $this->configureListFieldText(
            $list,
            'roles',
            'USER_ENTITY.LABEL.ROLES',
            [
                'accessor' => $accessor,
                'sortable' => false,
            ]
        );
    }

    protected function configureFormFields(FormMapper $form): void
    {
        $this->configureFormSectionMain($form);
        $this->configureFormSectionTelegram($form);
    }

    protected function configureFormSectionMain(FormMapper $form): void
    {
        $title = $this->trans('USER_ENTITY.SECTION.MAIN');
        $form->with($title, ['label' => $title, 'class' => 'col-md-9']);

        $form->add(
            'email',
            TextType::class,
            [
                'required'    => true,
                'label'       => 'USER_ENTITY.LABEL.EMAIL',
                'help'        => 'USER_ENTITY.HELP.EMAIL',
                'constraints' => [
                    new NotBlank(),
                    new Email(),
                    new Callback([$this, 'validateFormFieldUserEmail']),
                ],
                'translation_domain' => $this->getTranslationDomain(),
            ]
        );

        $this->configureFormFieldText(
            $form,
            'firstName',
            'USER_ENTITY.LABEL.FIRST_NAME',
            'USER_ENTITY.HELP.FIRST_NAME'
        );

        $this->configureFormFieldText(
            $form,
            'lastName',
            'USER_ENTITY.LABEL.LAST_NAME',
            'USER_ENTITY.HELP.LAST_NAME'
        );

        $form->add(
            'locale',
            ChoiceType::class,
            [
                'label'              => 'USER_ENTITY.LABEL.LOCALE',
                'help'               => 'USER_ENTITY.HELP.LOCALE',
                'choices'            => $this->getLocaleChoices(),
                'translation_domain' => $this->getTranslationDomain(),
            ]
        );

        $user = $this->getSubject();

        $isPasswordRequired = $user && !$user->getId();

        $form
            ->add(
                'plainPassword',
                RepeatedType::class,
                [
                    'mapped'        => false,
                    'type'          => PasswordType::class,
                    'required'      => $isPasswordRequired,
                    'first_options' => [
                        'label' => 'USER_ENTITY.LABEL.PASSWORD',
                        'attr'  => ['autocomplete' => 'new-password'],
                    ],
                    'second_options' => [
                        'label' => 'USER_ENTITY.LABEL.PASSWORD_REPEAT',
                        'attr'  => ['autocomplete' => 'new-password'],
                    ],
                    'invalid_message'    => $this->trans('USER_ENTITY.ERROR.PASSWORD_MISMATCH'),
                    'translation_domain' => $this->getTranslationDomain(),
                ]
            );

        if (static::USE_GOOGLE_AUTHENTICATOR) {
            $this->configureFormFieldsGoogleAuthenticator($form);
        }

        if ($rolesChoices = $this->getRolesChoices()) {
            if (static::MULTIPLE_ROLES) {
                $form
                    ->add(
                        'roles',
                        ChoiceType::class,
                        [
                            'required'           => true,
                            'multiple'           => static::MULTIPLE_ROLES,
                            'mapped'             => static::MULTIPLE_ROLES,
                            'label'              => 'USER_ENTITY.LABEL.ROLES',
                            'help'               => 'USER_ENTITY.HELP.ROLES',
                            'choices'            => $rolesChoices,
                            'constraints'        => [new NotBlank()],
                            'translation_domain' => $this->getTranslationDomain(),
                        ]
                    );
            } else {
                $form
                    ->add(
                        'roles',
                        ChoiceFieldMaskType::class,
                        [
                            'required' => false,
                            'multiple' => static::MULTIPLE_ROLES,
                            'mapped'   => static::MULTIPLE_ROLES,
                            'label'    => 'USER_ENTITY.LABEL.ROLES',
                            'help'     => 'USER_ENTITY.HELP.ROLES',
                            'choices'  => $rolesChoices,
                            'map'      => [
                                // UserRole::SiteManager->value => ['sites'],
                            ],
                            'placeholder'        => 'CHOICE.NONE',
                            'data'               => $this->getSubject()?->getRoles()[0] ?? null,
                            'translation_domain' => $this->getTranslationDomain(),
                        ]
                    );
            }
        }

        // $this->configureFormFieldAutocompleteSites($form);

        $form->end();
    }

    protected function configureFormSectionTelegram(FormMapper $form): void
    {
        $title = $this->trans('USER_ENTITY.SECTION.TELEGRAM');
        $form->with($title, ['label' => $title, 'class' => 'col-md-3']);

        $form->add(
            'telegramUsername',
            TextType::class,
            [
                'required'           => false,
                'label'              => 'USER_ENTITY.LABEL.TELEGRAM_USERNAME',
                'help'               => 'USER_ENTITY.HELP.TELEGRAM_USERNAME',
                'constraints'        => [new Callback([$this, 'validateFormFieldUserTelegramUsername'])],
                'translation_domain' => $this->getTranslationDomain(),
            ]
        );

        $this->configureFormFieldText(
            $form,
            'telegramChatId',
            'USER_ENTITY.LABEL.TELEGRAM_CHAT_ID',
            'USER_ENTITY.HELP.TELEGRAM_CHAT_ID'
        );

        $this->configureFormFieldText(
            $form,
            'telegramPhone',
            'USER_ENTITY.LABEL.TELEGRAM_PHONE',
            'USER_ENTITY.HELP.TELEGRAM_PHONE'
        );

        $this->configureFormFieldYesNo(
            $form,
            'telegramNotificationsEnabled',
            'USER_ENTITY.LABEL.TELEGRAM_NOTIFICATIONS_ENABLED',
            'USER_ENTITY.HELP.TELEGRAM_NOTIFICATIONS_ENABLED'
        );

        $form->end();
    }

    public function validateFormFieldUserEmail(?string $value, ExecutionContextInterface $context): void
    {
        if ($value === null) {
            return;
        }

        $entity = $this->userRepository->findOneByIdentifier($value);

        if ($entity !== null
            && $this->getSubject() !== null
            && $entity->getId() !== $this->getSubject()->getId()
        ) {
            $context
                ->buildViolation('USER_ENTITY.ERROR.EMAIL_TAKEN')
                ->setParameter('%EMAIL%', $value)
                ->setTranslationDomain($this->getTranslationDomain())
                ->atPath('email')->addViolation();
        }
    }

    public function validateFormFieldUserTelegramUsername(?string $value, ExecutionContextInterface $context): void
    {
        if ($value === null) {
            return;
        }

        $entity = $this->userRepository->findOneByTelegramUsername($value);

        if ($entity !== null
            && $this->getSubject() !== null
            && $entity->getId() !== $this->getSubject()->getId()
        ) {
            $context
                ->buildViolation('USER_ENTITY.ERROR.TELEGRAM_USERNAME_TAKEN')
                ->setParameter('%TELEGRAM-USERNAME%', $value)
                ->setTranslationDomain($this->getTranslationDomain())
                ->atPath('telegramUsername')->addViolation();
        }
    }

    protected function configureFormFieldsGoogleAuthenticator(FormMapper $form): void
    {
        $form
            ->add(
                'googleAuthenticatorEnabled',
                ChoiceFieldMaskType::class,
                [
                    'label'   => 'USER_ENTITY.LABEL.GOOGLE_AUTHENTICATOR_ENABLED',
                    'help'    => 'USER_ENTITY.HELP.GOOGLE_AUTHENTICATOR_ENABLED',
                    'choices' => self::$choicesYesNo,
                    'map'     => [
                        1 => ['googleAuthenticatorToken'],
                        0 => [],
                    ],
                    'required'           => true,
                    'translation_domain' => $this->getTranslationDomain(),
                ]
            )
            ->add(
                'googleAuthenticatorToken',
                TextType::class,
                [
                    'label' => 'USER_ENTITY.LABEL.GOOGLE_AUTHENTICATOR_TOKEN',
                    'help'  => $this->getSubject()?->getGoogleAuthenticatorToken()
                        ? 'USER_ENTITY.HELP.GOOGLE_AUTHENTICATOR_TOKEN_IS_SET'
                        : 'USER_ENTITY.HELP.GOOGLE_AUTHENTICATOR_TOKEN_NOT_SET',
                    'required' => false,
                ]
            );
    }

    protected function prePersist(object $object): void
    {
        /** @var User $object */
        $this->prepareUserRoles($object);
        $this->preparePassword($object);
    }

    protected function preUpdate(object $object): void
    {
        /** @var User $object */
        $this->prepareUserRoles($object);
        $this->preparePassword($object);
    }

    private function preparePassword(User $user): void
    {
        if ($this->hasSubject()
            && ($form = $this->getForm())
            && $form->has('plainPassword')
            && ($plainPassword = $form->get('plainPassword')->getData())
        ) {
            $user->changePassword($plainPassword, $this->passwordHasher);
        }
    }

    private function prepareUserRoles(User $user): void
    {
        if (!static::MULTIPLE_ROLES
            && $this->hasSubject()
            && $this->getRolesChoices()
            && ($form = $this->getForm())
            && $form->has('roles')
            && ($role = $form->get('roles')->getData())
            && in_array($role, $this->getRolesChoices(), true)
        ) {
            $user->changeRoles([$role]);
        }
    }

    protected function postPersist(object $object): void
    {
        /** @var User $object */
        $this->LinkTelegramUser($object);
    }

    protected function postUpdate(object $object): void
    {
        /** @var User $object */
        $this->LinkTelegramUser($object);
    }

    private function LinkTelegramUser(User $object): void
    {
        if ($object->getTelegramUsername() && !$object->getTelegramChatId()) {
            $this->messageBus->handleCommand(new LinkTelegramUserCommand($object->getId()));
        }
    }
}
