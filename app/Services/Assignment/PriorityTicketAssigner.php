<?php

namespace App\Services\Assignment;

use App\Contracts\TicketAssigner;
use App\Enums\TicketPriority;
use App\Enums\UserRole;
use App\Models\Ticket;
use App\Models\User;

final class PriorityTicketAssigner implements TicketAssigner
{
    public function assign(Ticket $ticket): ?User
    {
        return match ($ticket->priority) {
            TicketPriority::Urgent => User::query()
                ->where('role', UserRole::ADMIN->value)
                ->first(),

            TicketPriority::High => User::query()
                ->whereIn('role', [
                    UserRole::ADMIN->value,
                    UserRole::SUPPORT_AGENT->value,
                ])
                ->first(),

            default => null,
        };
    }
}
