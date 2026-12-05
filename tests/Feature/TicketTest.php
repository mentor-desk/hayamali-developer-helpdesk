<?php

namespace Tests\Feature;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Enums\UserRole;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

final class TicketTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role = UserRole::USER->value, ?int $id = null): User
    {
        $user = new User;

        if ($id !== null) {
            $user->id = $id;
        }

        $user->name = 'Test User';
        $user->email = uniqid('user_', true).'@example.com';
        $user->password = Hash::make('password');
        $user->role = $role;
        $user->save();

        return $user;
    }

    public function makeTicket(User $owner, array $overrides = []): Ticket
    {
        $ticket = new Ticket;
        $ticket->user_id = $owner->id;
        $ticket->title = $overrides['title'] ?? 'Sample Ticket';
        $ticket->description = $overrides['description'] ?? 'Sample description';
        $ticket->priority = $overrides['priority'] ?? TicketPriority::Medium->value;
        $ticket->status = $overrides['status'] ?? TicketStatus::OPEN->value;
        $ticket->assignee_id = $overrides['assignee_id'] ?? null;
        $ticket->save();

        return $ticket;
    }

    public function test_signed_in_user_can_create_ticket_and_status_is_always_open(): void
    {
        $user = $this->makeUser(UserRole::USER->value);

        $response = $this->actingAs($user)->postJson('/api/tickets', [
            'title' => 'Server error on checkout',
            'description' => 'Getting 500 error when submitting order.',
            'status' => 'closed',
        ]);

        $response
            ->assertStatus(201)
            ->assertJsonPath('data.title', 'Server error on checkout')
            ->assertJsonPath('data.status', TicketStatus::OPEN->value);
    }

    public function test_agent_or_admin_can_update_ticket_status_and_assignee(): void
    {
        $agent = $this->makeUser('support_agent');
        $assignee = $this->makeUser('support_agent', 3);
        $ticket = $this->makeTicket($agent, [
            'status' => TicketStatus::OPEN->value,
            'assignee_id' => null,
        ]);

        $response = $this->actingAs($agent)->patchJson("/api/tickets/{$ticket->id}", [
            'status' => 'in_progress',
            'assignee_id' => $assignee->id,
        ]);

        $response
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'in_progress')
            ->assertJsonPath('data.assignee.id', $assignee->id);
    }

    public function test_disallowed_status_transition_or_assignee_returns_422(): void
    {
        $admin = $this->makeUser('admin');
        $regularUser = $this->makeUser(UserRole::USER->value);
        $ticket = $this->makeTicket($admin, [
            'status' => TicketStatus::OPEN->value,
        ]);

        $this->actingAs($admin)
            ->patchJson("/api/tickets/{$ticket->id}", [
                'assignee_id' => $regularUser->id,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['assignee_id']);

        $this->actingAs($admin)
            ->patchJson("/api/tickets/{$ticket->id}", [
                'status' => 'resolved',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['status']);
    }

    public function test_ac2_forbidden_status_move_is_rejected(): void
    {
        $user = User::create([
            'name' => 'Admin User',
            'email' => 'admin-ac2@example.com',
            'password' => bcrypt('password'),
            'role' => UserRole::ADMIN->value,
        ]);

        $ticket = Ticket::create([
            'user_id' => $user->id,
            'title' => 'Sample Ticket',
            'description' => 'Testing forbidden status transition.',
            'status' => TicketStatus::OPEN->value,
            'priority' => TicketPriority::Medium->value,
        ]);

        $response = $this->actingAs($user)->patchJson("/api/tickets/{$ticket->id}", [
            'status' => TicketStatus::RESOLVED->value,
        ]);

        $response->assertStatus(422);

        $this->assertDatabaseHas('tickets', [
            'id' => $ticket->id,
            'status' => TicketStatus::OPEN->value,
        ]);
    }
}
