<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\AssigneeLookup;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;
use DomainException;
use Illuminate\Validation\ValidationException;

final class TicketService
{
    public function __construct(
        private readonly AssigneeLookup $assigneeLookup,
    ) {}

    public function createTicket(array $data, User $user): Ticket
    {
        $ticket = new Ticket([
            'title' => $data['title'],
            'description' => $data['description'],
            'priority' => $data['priority'] ?? TicketPriority::Medium->value,
        ]);

        $ticket->user()->associate($user);
        $ticket->status = TicketStatus::OPEN;
        $ticket->save();

        return $ticket;
    }

    public function updateTicket(array $data, Ticket $ticket): Ticket
    {
        if (array_key_exists('status', $data)) {
            $this->updateStatus($ticket, $data['status']);
        }

        if (array_key_exists('assignee_id', $data)) {
            $this->updateAssignee($ticket, $data['assignee_id']);
        }

        $ticket->save();

        return $ticket->load(['user', 'assignee']);
    }

    private function updateStatus(Ticket $ticket, TicketStatus|string $status): void
    {
        $newStatus = $status instanceof TicketStatus
            ? $status
            : TicketStatus::from($status);

        $this->runDomainAction(
            fn () => $ticket->transitionTo($newStatus),
            'status'
        );
    }

    private function updateAssignee(Ticket $ticket, ?int $assigneeId): void
    {
        if ($assigneeId === null) {
            $ticket->unassign();

            return;
        }

        $assignee = $this->assigneeLookup->findAssignee($assigneeId);

        if ($assignee === null) {
            throw ValidationException::withMessages([
                'assignee_id' => ["Selected assignee [{$assigneeId}] was not found."],
            ]);
        }

        $this->runDomainAction(
            fn () => $ticket->assignTo($assignee),
            'assignee_id'
        );
    }

    private function runDomainAction(callable $action, string $field): void
    {
        try {
            $action();
        } catch (DomainException $e) {
            throw ValidationException::withMessages([$field => [$e->getMessage()]]);
        }
    }
}