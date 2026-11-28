<?php

namespace App\Exceptions;

use App\Enums\TicketStatus;
use DomainException;

class InvalidTicketTransition extends DomainException
{
    public static function fromStatuses(TicketStatus $current, TicketStatus $next): self
    {
        return new self(
            "Cannot transition ticket from [{$current->value}] to [{$next->value}]."
        );
    }

    public static function closedTicket(string $action): self
    {
        return new self(
            "Cannot {$action} a closed ticket."
        );
    }
}
