<?php

namespace App\Actions;

use App\Contracts\TicketAssigner;
use App\Contracts\TicketNotifier;
use App\Models\Ticket;

final class StoreTicketAction
{
    public function __construct(
        private readonly TicketAssigner $assigner,
        private readonly TicketNotifier $notifier,
    ) {}

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function execute(array $attributes): Ticket
    {
        $ticket = Ticket::create($attributes);

        $agent = $this->assigner->assign($ticket);

        if ($agent !== null) {
            $ticket->assignTo($agent);
            $this->notifier->notifyAssigned($ticket, $agent);
        }

        return $ticket;
    }
}
