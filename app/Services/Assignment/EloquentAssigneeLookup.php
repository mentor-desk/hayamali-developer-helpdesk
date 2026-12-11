<?php

namespace App\Services\Assignment;
use App\Contracts\AssigneeLookup;
use App\Models\User;

final class EloquentAssigneeLookup implements AssigneeLookup
{
    public function findAssignee(int $id): ?User
    {
        /** @var ?User */
        return User::query()
            ->select(['id', 'role'])
            ->find($id);
    }
}