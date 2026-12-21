<?php

declare(strict_types=1);

namespace App\Presentation\UserMessage\Admin;

use App\Domain\UserMessage\Entity\UserConversation;
use App\Presentation\Shared\Admin\AbstractAdmin;
use App\Presentation\Shared\AdminTrait\ConfigureAdminFullTrait;
use App\Presentation\User\Admin\Traits\ConfigureListFieldUserTrait;
use Sonata\AdminBundle\Datagrid\DatagridMapper;
use Sonata\AdminBundle\Datagrid\ListMapper;
use Sonata\AdminBundle\Route\RouteCollectionInterface;
use Sonata\AdminBundle\Show\ShowMapper;

/**
 * Contact Us conversations: read only, with an answer through the Telegram bot.
 *
 * @method UserConversation|null getSubject()
 */
class UserConversationAdmin extends AbstractAdmin
{
    use ConfigureAdminFullTrait;
    use ConfigureListFieldUserTrait;

    protected function getAccessMapping(): array
    {
        return [
            'reply' => 'EDIT',
            'start' => 'EDIT',
        ];
    }

    protected function configureRoutes(RouteCollectionInterface $collection): void
    {
        $collection->clearExcept(['list', 'show', 'delete', 'batch']);
        $collection->add('start', 'start', [], [], [], '', [], ['POST']);
        $collection->add('reply', $this->getRouterIdParameter() . '/reply', [], [], [], '', [], ['POST']);
    }

    protected function configureDefaultSortValues(array &$sortValues): void
    {
        $sortValues = [
            '_sort_order' => 'DESC',
            '_sort_by'    => 'lastMessageAt',
        ];
    }

    protected function configureDatagridFilters(DatagridMapper $filter): void
    {
        $this->configureFilterFieldUser($filter, 'user', 'USER_MESSAGE_ENTITY.LABEL.USER');
        $this->configureFilterFieldNoUser($filter, 'no_user', 'USER_MESSAGE_ENTITY.LABEL.NO_USER');

        $filter->add('email', null, ['label' => 'USER_MESSAGE_ENTITY.LABEL.EMAIL']);

        $this->configureFilterFieldDateRange($filter, 'lastMessageAt', 'USER_MESSAGE_ENTITY.LABEL.LAST_MESSAGE_AT');
    }

    protected function configureListFields(ListMapper $list): void
    {
        $this->configureListFieldDate($list, 'lastMessageAt', 'USER_MESSAGE_ENTITY.LABEL.LAST_MESSAGE_AT');
        // user, name, email and Telegram in one column; the filters stay
        $this->configureListFieldText($list, 'sender-virtual', 'USER_MESSAGE_ENTITY.LABEL.SENDER', [
            'virtual_field' => true,
            'template'      => '@user_message_templates/admin/CRUD/list__sender.html.twig',
        ]);
        $this->configureListFieldText($list, 'incoming-virtual', 'USER_MESSAGE_ENTITY.LABEL.INCOMING_COUNT', [
            'virtual_field' => true,
            'template'      => '@user_message_templates/admin/CRUD/list__incoming_count.html.twig',
        ]);
        $this->configureListFieldText($list, 'outgoing-virtual', 'USER_MESSAGE_ENTITY.LABEL.OUTGOING_COUNT', [
            'virtual_field' => true,
            'template'      => '@user_message_templates/admin/CRUD/list__outgoing_count.html.twig',
        ]);
        $this->configureListFieldText($list, 'last-message-virtual', 'USER_MESSAGE_ENTITY.LABEL.LAST_MESSAGE', [
            'virtual_field' => true,
            'template'      => '@user_message_templates/admin/CRUD/list__last_message.html.twig',
        ]);

        $this->configureListFieldActions(list: $list, actions: ['show' => [], 'delete' => []]);
    }

    protected function configureShowFields(ShowMapper $show): void
    {
        $title = $this->trans('USER_MESSAGE_ENTITY.SECTION.MAIN');
        $show->with($title, ['label' => $title]);

        $show
            ->add('user', null, [
                'label'      => 'USER_MESSAGE_ENTITY.LABEL.USER',
                'admin_code' => 'admin.user.all',
                'route'      => ['name' => 'show'],
            ])
            ->add('name', null, ['label' => 'USER_MESSAGE_ENTITY.LABEL.NAME'])
            ->add('email', null, ['label' => 'USER_MESSAGE_ENTITY.LABEL.EMAIL'])
            ->add('telegramUsername', null, ['label' => 'USER_MESSAGE_ENTITY.LABEL.TELEGRAM_USERNAME'])
            ->add('lastMessageAt', null, ['label' => 'USER_MESSAGE_ENTITY.LABEL.LAST_MESSAGE_AT']);

        $show->end();

        $title = $this->trans('USER_MESSAGE_ENTITY.SECTION.THREAD');
        $show->with($title, ['label' => $title]);

        $show->add('thread-virtual', null, [
            'label'         => 'USER_MESSAGE_ENTITY.SECTION.THREAD',
            'virtual_field' => true,
            'template'      => '@user_message_templates/admin/CRUD/show__thread.html.twig',
        ]);

        $show->end();
    }
}
