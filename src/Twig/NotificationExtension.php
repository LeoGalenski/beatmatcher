<?php

declare(strict_types=1);

namespace App\Twig;

use App\Entity\User;
use App\Repository\EventRequestRepository;
use Symfony\Bundle\SecurityBundle\Security;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

final class NotificationExtension extends AbstractExtension
{
    public function __construct(
        private readonly Security $security,
        private readonly EventRequestRepository $eventRequests,
    ) {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('pending_notification_count', $this->getPendingNotificationCount(...)),
        ];
    }

    public function getPendingNotificationCount(): int
    {
        $user = $this->security->getUser();

        if (!$user instanceof User) {
            return 0;
        }

        return $this->eventRequests->countPendingForUser($user);
    }
}
