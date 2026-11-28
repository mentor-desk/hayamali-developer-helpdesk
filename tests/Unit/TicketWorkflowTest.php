<?php

namespace Tests\Unit;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Exceptions\InvalidTicketTransition;
use App\Models\Ticket;
use App\Models\User;
use PHPUnit\Framework\TestCase;

class TicketWorkflowTest extends TestCase
{
   public function test_status_transitions_allowed_and_forbidden(): void
    {
        
        $this->assertTrue(TicketStatus::OPEN->canTransactionTo(TicketStatus::IN_PROGRESS));
        $this->assertTrue(TicketStatus::OPEN->canTransactionTo(TicketStatus::ESCALATED));
        $this->assertTrue(TicketStatus::OPEN->canTransactionTo(TicketStatus::CLOSED));
        $this->assertTrue(TicketStatus::IN_PROGRESS->canTransactionTo(TicketStatus::RESOLVED));
        $this->assertTrue(TicketStatus::CLOSED->canTransactionTo(TicketStatus::OPEN));

        $this->assertFalse(TicketStatus::OPEN->canTransactionTo(TicketStatus::OPEN));
        $this->assertFalse(TicketStatus::OPEN->canTransactionTo(TicketStatus::RESOLVED));
        $this->assertFalse(TicketStatus::CLOSED->canTransactionTo(TicketStatus::IN_PROGRESS));
        $this->assertFalse(TicketStatus::CLOSED->canTransactionTo(TicketStatus::CLOSED));
    }

    public function test_assign_to_assigns_agent_and_moves_open_to_in_progress(): void
    {
        $ticket = new Ticket();
        $ticket->status = TicketStatus::OPEN;

        $agent = new User();
        $agent->id = 1;

        $ticket->assignTo($agent);

        $this->assertSame(1, $ticket->assignee_id);
        $this->assertSame(TicketStatus::IN_PROGRESS, $ticket->status);
    }

    public function test_close_moves_ticket_to_closed(): void
    {
        $ticket = new Ticket();
        $ticket->status = TicketStatus::IN_PROGRESS;

        $ticket->close();

        $this->assertSame(TicketStatus::CLOSED, $ticket->status);
    }

    public function test_reopen_moves_closed_ticket_to_open(): void
    {
        $ticket = new Ticket();
        $ticket->status = TicketStatus::CLOSED;

        $ticket->reopen();

        $this->assertSame(TicketStatus::OPEN, $ticket->status);
    }

public function test_escalate_priority_rejects_lower_or_equal_priority(): void
    {
        $ticket = new Ticket();
        $ticket->status = TicketStatus::OPEN;
        $ticket->priority = TicketPriority::Urgent;

        $this->expectException(InvalidTicketTransition::class);
        $ticket->escalatePriority(TicketPriority::Medium);
    }
}
