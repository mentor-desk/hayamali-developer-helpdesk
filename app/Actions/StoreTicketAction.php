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
    public function execute(array $attributes, int $requesterId): Ticket
    {
        $ticket = Ticket::create([
            ...$attributes,
            'user_id' => $requesterId,
        ]);

        $assignee = $this->assigner->assign($ticket);

        if ($assignee !== null) {
            $ticket->assignTo($assignee);
            $ticket->save();
            $this->notifier->notifyAssigned($ticket, $assignee);
        }

        return $ticket;
    }
}
