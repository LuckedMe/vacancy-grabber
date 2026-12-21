<?php

declare(strict_types=1);

namespace App\Presentation\UserMessage\Controller\Admin;

use App\Domain\UserMessage\Entity\UserMessage;
use App\Presentation\Shared\Admin\AbstractAdminCrudController;
use Sonata\AdminBundle\Datagrid\ProxyQueryInterface;
use Symfony\Component\HttpFoundation\Response;

class UserMessageAdminCrudController extends AbstractAdminCrudController
{
    /**
     * The batch delete removes the rows without the admin's preRemove: every conversation forgets its selected
     * messages first, so its last message time stays right.
     */
    public function batchActionDelete(ProxyQueryInterface $query): Response
    {
        $this->admin->checkAccess('batchDelete');

        foreach ($query->execute() as $message) {
            if ($message instanceof UserMessage) {
                $message->getConversation()->forget($message);
            }
        }

        return parent::batchActionDelete($query);
    }
}
