<?php

namespace Tests\Feature;

use App\Actions\StoreTicketAction;
use App\Contracts\TicketNotifier;
use App\Enums\TicketPriority;
use App\Enums\UserRole;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

final class StoreTicketActionTest extends TestCase
{
    use RefreshDatabase;

    private User $requester;

    protected function setUp(): void
    {
        parent::setUp();

        $this->requester = User::create([
            'name' => 'Requester User',
            'email' => 'requester@example.com',
            'password' => 'password',
            'role' => UserRole::USER->value,
        ]);
    }

    public function test_assigns_senior_agent_and_sends_notification_for_urgent_ticket(): void
    {
        $seniorAgent = User::factory()->seniorAgent()->create();

        $notifier = Mockery::mock(TicketNotifier::class);
        $notifier->shouldReceive('notifyAssigned')
            ->once()
            ->withArgs(fn (Ticket $ticket, User $assignee): bool => $assignee->is($seniorAgent));
        $this->app->instance(TicketNotifier::class, $notifier);

        $action = $this->app->make(StoreTicketAction::class);

        $ticket = $action->execute(
            [
                'title' => 'Production database down',
                'description' => 'Production database down',
                'priority' => TicketPriority::Urgent,
            ],
            $this->requester->id,
        );

        $this->assertSame($seniorAgent->id, $ticket->assignee_id);
        $this->assertDatabaseHas('tickets', [
            'id' => $ticket->id,
            'user_id' => $this->requester->id,
            'assignee_id' => $seniorAgent->id,
        ]);
    }

    public function test_leaves_low_priority_ticket_unassigned_when_no_agent_exists(): void
    {
        $notifier = Mockery::mock(TicketNotifier::class);
        $notifier->shouldNotReceive('notifyAssigned');
        $this->app->instance(TicketNotifier::class, $notifier);

        $action = $this->app->make(StoreTicketAction::class);

        $ticket = $action->execute(
            [
                'title' => 'Low priority issue',
                'description' => 'Minor UI alignment issue',
                'priority' => 'low',
            ],
            $this->requester->id,
        );

        $this->assertNull($ticket->assignee_id);
        $this->assertDatabaseHas('tickets', [
            'id' => $ticket->id,
            'user_id' => $this->requester->id,
            'assignee_id' => null,
        ]);
    }
}
