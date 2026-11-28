<?php

namespace Tests\Feature;

use App\Actions\StoreTicketAction;
use App\Contracts\TicketAssigner;
use App\Contracts\TicketNotifier;
use App\Enums\TicketPriority;
use App\Enums\UserRole;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

final class StoreTicketActionTest extends TestCase
{
    use RefreshDatabase;

    private User $requester;

    private User $adminUser;

    /** @var list<array{ticket_id: int, assignee_id: int}> */
    private array $notifiedAssignments = [];

    private StoreTicketAction $action;

    protected function setUp(): void
    {
        parent::setUp();

        $this->requester = User::create([
            'name' => 'Requester User',
            'email' => 'requester@example.com',
            'password' => Hash::make('password'),
            'role' => UserRole::USER->value,
        ]);

        $this->adminUser = User::create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => Hash::make('password'),
            'role' => UserRole::ADMIN->value,
        ]);

        $this->notifiedAssignments = [];

        $assigner = new class($this->adminUser) implements TicketAssigner
        {
            public function __construct(
                private readonly ?User $adminUser,
            ) {}

            public function assign(Ticket $ticket): ?User
            {
                return $ticket->priority === TicketPriority::Urgent
                    ? $this->adminUser
                    : null;
            }
        };

        $notifier = new class($this->notifiedAssignments) implements TicketNotifier
        {
            /**
             * @param  list<array{ticket_id: int, assignee_id: int}>  $log
             */
            public function __construct(
                public array &$log,
            ) {}

            public function notifyAssigned(Ticket $ticket, User $assignee): void
            {
                $this->log[] = [
                    'ticket_id' => $ticket->id,
                    'assignee_id' => $assignee->id,
                ];
            }
        };

        $this->action = new StoreTicketAction($assigner, $notifier);
    }

    public function test_assigns_admin_user_and_sends_notification_for_urgent_ticket(): void
    {
        $ticket = $this->action->execute([
            'user_id' => $this->requester->id,
            'title' => 'Production database down',
            'description' => 'Production database down',
            'priority' => TicketPriority::Urgent,
        ]);

        $this->assertSame($this->requester->id, $ticket->user_id);
        $this->assertSame($this->adminUser->id, $ticket->assignee_id);
        $this->assertSame([
            [
                'ticket_id' => $ticket->id,
                'assignee_id' => $this->adminUser->id,
            ],
        ], $this->notifiedAssignments);
    }

    public function test_leaves_low_priority_ticket_unassigned_and_sends_no_notification(): void
    {
        $ticket = $this->action->execute([
            'user_id' => $this->requester->id,
            'title' => 'Minor typo in footer',
            'description' => 'Minor typo in footer',
            'priority' => TicketPriority::Low,
        ]);

        $this->assertSame($this->requester->id, $ticket->user_id);
        $this->assertNull($ticket->assigned_to);
        $this->assertSame([], $this->notifiedAssignments);
    }
}
