<?php

namespace App\Models;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Exceptions\InvalidTicketTransition;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Ticket extends Model
{
    protected $fillable = [
        'user_id',
        'title',
        'description',
        'priority',
        'assignee_id ',
    ];

    protected $casts = [
        'priority' => TicketPriority::class,
        'status' => TicketStatus::class,
    ];

    protected $attributes = [
        'status' => TicketStatus::OPEN->value,
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    public function scopeForUser(Builder $query, ?User $user): Builder
    {
        if (! $user || $user->role !== 'admin') {
            return $query->where('user_id', $user?->id);
        }

        return $query;
    }

    public function scopeWithStatus(Builder $query, TicketStatus|string|null $status): Builder
    {
        if (! $status) {
            return $query;
        }

        $value = $status instanceof TicketStatus ? $status->value : $status;

        return $query->where('status', $value);
    }

    public function scopeWithPriority(Builder $query, TicketPriority|string|null $priority): Builder
    {
        if (! $priority) {
            return $query;
        }

        $value = $priority instanceof TicketPriority ? $priority->value : $priority;

        return $query->where('priority', $value);
    }

    public function canTransitionTo(TicketStatus $newStatus): bool
    {
        return $this->status->canTransactionTo($newStatus);
    }

    public function transitionTo(TicketStatus $newStatus): void
    {
        $this->status->ensureCanTransactionTo($newStatus);
        $this->status = $newStatus;
    }

    public function assignTo(User $assignee): void
    {
        if ($this->status === TicketStatus::CLOSED) {
            throw InvalidTicketTransition::closedTicket('assign an agent to');
        }

        $assignee->role?->ensureCanBeAssignedTickets();

        $this->assignee_id = $assignee->id;

        if ($this->status === TicketStatus::OPEN && $this->canTransitionTo(TicketStatus::IN_PROGRESS)) {
            $this->transitionTo(TicketStatus::IN_PROGRESS);
        }
    }

    public function unassign(): void
    {
        $this->assignee_id = null;
    }

    public function close(): void
    {
        $this->transitionTo(TicketStatus::CLOSED);
    }

    public function reopen(): void
    {
        $this->transitionTo(TicketStatus::OPEN);
    }

    public function escalatePriority(TicketPriority $target): void
    {
        if ($this->status === TicketStatus::CLOSED) {
            throw InvalidTicketTransition::closedTicket('escalate priority on');
        }

        if ($this->priority !== null && ! $target->isHigherThan($this->priority)) {
            throw new InvalidTicketTransition(
                "Target priority [{$target->value}] must be higher than current priority [{$this->priority->value}]."
            );
        }

        $this->priority = $target;
    }
}
