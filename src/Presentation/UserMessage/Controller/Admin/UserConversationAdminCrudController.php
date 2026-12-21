<?php

declare(strict_types=1);

namespace App\Presentation\UserMessage\Controller\Admin;

use App\Application\Exception\Validation\ValidationFailedException;
use App\Application\Shared\Bus\MessageBus;
use App\Application\UserMessage\Message\Command\ReplyToConversationCommand;
use App\Application\UserMessage\Message\Command\StartConversationCommand;
use App\Domain\UserMessage\Entity\UserConversation;
use App\Infrastructure\Security\SecurityUser;
use App\Presentation\Shared\Admin\AbstractAdminCrudController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Messenger\Exception\HandlerFailedException;
use Symfony\Component\Uid\Uuid;

use function is_string;

class UserConversationAdminCrudController extends AbstractAdminCrudController
{
    /**
     * Starts the conversation with a user who has not written to us (a button of the user lists) and opens it.
     */
    public function startAction(Request $request, MessageBus $messageBus): Response
    {
        $this->admin->checkAccess('start');

        $back   = $this->redirect($this->admin->generateUrl('list'));
        $userId = $request->request->get('user_id');

        if (!$this->isCsrfTokenValid('user_conversation_start', (string) $request->request->get('_token'))) {
            $this->addErrorFlash($this->trans('USER_MESSAGE_ENTITY.REPLY.CSRF', [], 'admin-messages'));

            return $back;
        }

        if (!is_string($userId) || !Uuid::isValid($userId)) {
            throw $this->createNotFoundException();
        }

        try {
            $conversationId = $messageBus->handleCommand(new StartConversationCommand(Uuid::fromString($userId)));
        } catch (HandlerFailedException $e) {
            $validation = $e->getWrappedExceptions(ValidationFailedException::class)[0] ?? null;

            if ($validation === null) {
                throw $e;
            }

            $this->addErrorFlash($validation->getViolations()->get(0)->getMessage());

            return $this->redirect($request->headers->get('referer') ?: $this->admin->generateUrl('list'));
        }

        return $this->redirect($this->admin->generateUrl('show', ['id' => (string) $conversationId]));
    }

    public function replyAction(Request $request, MessageBus $messageBus): Response
    {
        $conversation = $this->admin->getObject($request->attributes->get($this->admin->getIdParameter()));

        if (!$conversation instanceof UserConversation) {
            throw $this->createNotFoundException();
        }

        $this->admin->checkAccess('reply', $conversation);

        $redirect = $this->redirect($this->admin->generateObjectUrl('show', $conversation));
        $text     = $request->request->get('text');
        $about    = $request->request->get('in_reply_to');

        if (!$this->isCsrfTokenValid('user_message_reply', (string) $request->request->get('_token'))) {
            $this->addErrorFlash($this->trans('USER_MESSAGE_ENTITY.REPLY.CSRF', [], 'admin-messages'));

            return $redirect;
        }

        $admin = $this->getUser();

        try {
            $error = $messageBus->handleCommand(new ReplyToConversationCommand(
                conversationId: $conversation->getId(),
                adminId: $admin instanceof SecurityUser ? $admin->getId() : null,
                text: is_string($text) ? $text : '',
                inReplyToMessageId: is_string($about) && Uuid::isValid($about) ? Uuid::fromString($about) : null,
            ));
        } catch (HandlerFailedException $e) {
            $validation = $e->getWrappedExceptions(ValidationFailedException::class)[0] ?? null;

            if ($validation === null) {
                throw $e;
            }

            $this->addErrorFlash($validation->getViolations()->get(0)->getMessage());

            return $redirect;
        } catch (ValidationFailedException $e) {
            $this->addErrorFlash($e->getViolations()->get(0)->getMessage());

            return $redirect;
        }

        if (is_string($error)) {
            $this->addErrorFlash($this->trans('USER_MESSAGE_ENTITY.REPLY.FAILED', ['%error%' => $error], 'admin-messages'));
        } else {
            $this->addSuccessFlash($this->trans('USER_MESSAGE_ENTITY.REPLY.SENT', [], 'admin-messages'));
        }

        return $redirect;
    }
}
