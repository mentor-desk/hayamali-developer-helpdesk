<?php

namespace App\Services\Notifications;

use App\Contracts\TicketNotifier;
use App\Models\Ticket;
use App\Models\User;

final class CompositeTicketNotifier implements TicketNotifier
{
    /**
     * @param  iterable<TicketNotifier>  $notifiers
     */
    public function __construct(
        private readonly iterable $notifiers,
    ) {}

    public function notifyAssigned(Ticket $ticket, User $assignee): void
    {
        foreach ($this->notifiers as $notifier) {
            $notifier->notifyAssigned($ticket, $assignee);
        }
    }
}
