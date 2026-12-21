<?php

declare(strict_types=1);

namespace App\Presentation\UserMessage\Admin;

use App\Domain\UserMessage\Entity\UserMessage;
use App\Domain\UserMessage\Entity\UserMessageDirection;
use App\Domain\UserMessage\Entity\UserMessageStatus;
use App\Presentation\Shared\Admin\AbstractAdmin;
use App\Presentation\Shared\AdminTrait\ConfigureAdminFullTrait;
use Sonata\AdminBundle\Datagrid\DatagridMapper;
use Sonata\AdminBundle\Datagrid\ListMapper;
use Sonata\AdminBundle\Route\RouteCollectionInterface;

/**
 * Every stored message of every conversation, both directions: read only, each row links to its conversation.
 *
 * @method UserMessage|null getSubject()
 */
class UserMessageAdmin extends AbstractAdmin
{
    use ConfigureAdminFullTrait;

    protected function configureRoutes(RouteCollectionInterface $collection): void
    {
        $collection->clearExcept(['list', 'delete', 'batch']);
    }

    /**
     * A deleted message leaves its thread: the conversation forgets it before the row goes.
     */
    protected function preRemove(object $object): void
    {
        $object->getConversation()->forget($object);
    }

    protected function configureDefaultSortValues(array &$sortValues): void
    {
        $sortValues = [
            '_sort_order' => 'DESC',
            '_sort_by'    => 'createdAt',
        ];
    }

    protected function configureDatagridFilters(DatagridMapper $filter): void
    {
        $this->configureFilterFieldUser($filter, 'conversation.user', 'USER_MESSAGE_ENTITY.LABEL.USER');

        $this->configureFilterFieldChoice($filter, 'direction', [
            'USER_MESSAGE_ENTITY.DIRECTION.FROM_USER' => UserMessageDirection::FromUser,
            'USER_MESSAGE_ENTITY.DIRECTION.TO_USER'   => UserMessageDirection::ToUser,
        ], 'USER_MESSAGE_ENTITY.LABEL.DIRECTION');

        $this->configureFilterFieldChoice($filter, 'status', [
            'USER_MESSAGE_ENTITY.STATUS.SAVED'     => UserMessageStatus::Saved,
            'USER_MESSAGE_ENTITY.STATUS.DELIVERED' => UserMessageStatus::Delivered,
            'USER_MESSAGE_ENTITY.STATUS.SENT'      => UserMessageStatus::Sent,
            'USER_MESSAGE_ENTITY.STATUS.FAILED'    => UserMessageStatus::Failed,
        ], 'USER_MESSAGE_ENTITY.LABEL.STATUS');

        $filter->add('text', null, ['label' => 'USER_MESSAGE_ENTITY.LABEL.MESSAGE']);

        $this->configureFilterFieldCreatedAtDateRange($filter);
    }

    protected function configureListFields(ListMapper $list): void
    {
        $this->configureListFieldCreatedAt($list);

        // conversation, direction and status in one column; the filters of direction and status stay
        $this->configureListFieldText($list, 'summary-virtual', 'USER_MESSAGE_ENTITY.LABEL.SUMMARY', [
            'virtual_field' => true,
            'template'      => '@user_message_templates/admin/CRUD/list__message_summary.html.twig',
        ]);
        $this->configureListFieldText($list, 'text-virtual', 'USER_MESSAGE_ENTITY.LABEL.MESSAGE', [
            'virtual_field' => true,
            'template'      => '@user_message_templates/admin/CRUD/list__message_text.html.twig',
        ]);
        $this->configureListFieldActions(list: $list, actions: ['delete' => []], width: '100px');
    }
}
