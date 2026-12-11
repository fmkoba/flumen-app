<?php

namespace App\Policies;

use App\Models\Contract;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ContractPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasVerifiedEmail() && $user->suspended_at === null;
    }

    public function create(User $user): bool
    {
        return $user->isSystemAdministrator();
    }

    public function view(User $user, Contract $contract): Response
    {
        if ($this->viewAny($user) && ($user->isSystemAdministrator() || $user->contracts()->whereKey($contract->getKey())->exists())) {
            return Response::allow();
        }

        return Response::denyAsNotFound();
    }

    public function update(User $user, Contract $contract): Response
    {
        if ($user->isSystemAdministrator()) {
            return Response::allow();
        }

        $access = $this->view($user, $contract);

        return $access->allowed() ? Response::deny() : $access;
    }
}
