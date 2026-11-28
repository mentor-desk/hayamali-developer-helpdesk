<?php

namespace App\Contracts;

use App\Models\Ticket;
use App\Models\User;

interface TicketAssigner
{
    public function assign(Ticket $ticket): ?User;
}
