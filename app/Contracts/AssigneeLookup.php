<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Models\User;

interface AssigneeLookup
{
    public function findAssignee(int $id): ?User;
}
