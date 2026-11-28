<?php

namespace App\Services\Notifications;

use App\Contracts\TicketNotifier;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\Http;

final class SlackTicketNotifier implements TicketNotifier
{
    public function __construct(
        private readonly string $webhookUrl,
    ) {}

    public function notifyAssigned(Ticket $ticket, User $assignee): void
    {
        if ($this->webhookUrl === '') {
            return;
        }

        Http::post($this->webhookUrl, [
            'text' => "Ticket #{$ticket->id} ({$ticket->priority->value}) assigned to {$assignee->name}.",
        ]);
    }
}
