<?php

namespace Tests\Feature\Fakes;

use App\Contracts\TicketAssigner;
use App\Enums\TicketPriority;
use App\Models\Ticket;
use App\Models\User;

final class FakeTicketAssigner implements TicketAssigner
{
    public function __construct(
        private readonly ?User $admin = null,
    ) {}

    public function assign(Ticket $ticket): ?User
    {
        if ($ticket->priority === TicketPriority::Urgent) {
            return $this->admin;
        }

        return null;
    }
}
