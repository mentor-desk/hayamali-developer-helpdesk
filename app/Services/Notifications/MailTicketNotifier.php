<?php

namespace App\Services\Notifications;

use App\Contracts\TicketNotifier;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

final class MailTicketNotifier implements TicketNotifier
{
    public function notifyAssigned(Ticket $ticket, User $assignee): void
    {
        Mail::raw(
            "Ticket #{$ticket->id} ({$ticket->title}) has been assigned to you.",
            fn ($message) => $message
                ->to($assignee->email)
                ->subject("Ticket #{$ticket->id} Assigned")
        );
    }
}
