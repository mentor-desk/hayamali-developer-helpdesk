<?php

namespace Tests\Feature\Fakes;

use App\Contracts\TicketNotifier;
use App\Models\Ticket;
use App\Models\User;

final class FakeTicketNotifier implements TicketNotifier
{
    /** @var list<array{ticket_id: int, assignee_id: int}> */
    public array $sent = [];

    public function notifyAssigned(Ticket $ticket, User $assignee): void
    {
        $this->sent[] = [
            'ticket_id' => $ticket->id,
            'assignee_id' => $assignee->id,
        ];
    }
}
