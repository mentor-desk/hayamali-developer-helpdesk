<?php

namespace App\Contracts;

use App\Models\Ticket;
use App\Models\User;

interface TicketNotifier
{
    public function notifyAssigned(Ticket $ticket, User $assignee): void;
}
