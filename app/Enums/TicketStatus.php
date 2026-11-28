<?php

namespace App\Enums;

use App\Exceptions\InvalidTicketTransition;

enum TicketStatus: string
{
    case OPEN = 'open';
    case IN_PROGRESS = 'in_progress';
    case RESOLVED = 'resolved';
    case CLOSED = 'closed';
    case ESCALATED = 'escalated';

    /**
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::OPEN => [self::IN_PROGRESS, self::ESCALATED, self::CLOSED],
            self::IN_PROGRESS => [self::RESOLVED, self::ESCALATED, self::CLOSED],
            self::RESOLVED => [self::IN_PROGRESS, self::CLOSED],
            self::ESCALATED => [self::IN_PROGRESS, self::RESOLVED, self::CLOSED],
            self::CLOSED => [self::OPEN],
        };
    }

    public function canTransactionTo(TicketStatus $action): bool
    {
        return in_array($action, $this->allowedTransitions(), true);
    }

    public function ensureCanTransactionTo(self $newStatus): void
    {
        if ($this === $newStatus || ! $this->canTransactionTo($newStatus)) {
            throw new InvalidTicketTransition(
                "Changing the ticket status from '{$this->value}' to '{$newStatus->value}' is not allowed."
            );
        }
    }
}
