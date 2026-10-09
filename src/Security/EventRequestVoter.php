<?php

declare(strict_types=1);

namespace App\Security;

use App\Entity\EventRequest;
use App\Entity\User;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

final class EventRequestVoter extends Voter
{
    public const VIEW = 'EVENT_REQUEST_VIEW';
    public const RESPOND = 'EVENT_REQUEST_RESPOND';
    public const CANCEL = 'EVENT_REQUEST_CANCEL';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return $subject instanceof EventRequest
            && in_array($attribute, [self::VIEW, self::RESPOND, self::CANCEL], true);
    }

    protected function voteOnAttribute(
        string $attribute,
        mixed $subject,
        TokenInterface $token
    ): bool {
        $user = $token->getUser();

        if (!$user instanceof User) {
            return false;
        }

        /** @var EventRequest $subject */
        return match ($attribute) {
            self::VIEW => $this->canView($subject, $user),
            self::RESPOND => $this->canRespond($subject, $user),
            self::CANCEL => $this->canCancel($subject, $user),
            default => false,
        };
    }

    private function canView(EventRequest $request, User $user): bool
    {
        return $request->getEvent()->getOrganizer() === $user
            || $request->getDjProfile()->getUser() === $user;
    }

    private function canRespond(EventRequest $request, User $user): bool
    {
        if (
            $request->getStatus() !== EventRequest::STATUS_PENDING
            || !$request->getEvent()->isPubliclyAvailable()
        ) {
            return false;
        }

        return $request->getType() === EventRequest::TYPE_PROPOSAL
            ? $request->getDjProfile()->getUser() === $user
            : $request->getEvent()->getOrganizer() === $user;
    }

    private function canCancel(EventRequest $request, User $user): bool
    {
        if ($request->getStatus() !== EventRequest::STATUS_PENDING) {
            return false;
        }

        // L’émetteur peut retirer sa demande, même si l’événement n’est plus disponible.
        return match ($request->getType()) {
            EventRequest::TYPE_PROPOSAL => $request->getEvent()->getOrganizer() === $user,
            EventRequest::TYPE_APPLICATION => $request->getDjProfile()->getUser() === $user,
            default => false,
        };
    }
}
