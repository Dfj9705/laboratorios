<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\User;

class BranchContext
{
    private function sessionKey(User $user): string
    {
        return "active_branch_id.{$user->id}";
    }

    public function current(User $user): ?Branch
    {
        $branchId = session()->get($this->sessionKey($user));

        if ($branchId === null) {
            return null;
        }

        $branch = $user->accessibleBranches()->find($branchId);

        if ($branch === null) {
            $this->clear($user);
        }

        return $branch;
    }

    public function select(User $user, int $branchId): Branch
    {
        $branch = $user->accessibleBranches()->find($branchId);

        abort_if($branch === null, 403);

        session()->put($this->sessionKey($user), $branch->id);

        return $branch;
    }

    public function clear(User $user): void
    {
        session()->forget($this->sessionKey($user));
    }

    public function allowsModule(User $user, string $code): bool
    {
        return $this->current($user)?->hasModule($code) ?? false;
    }

    public function requireModule(User $user, string $code): Branch
    {
        $branch = $this->current($user);

        abort_if(
            $branch === null || !$branch->hasModule($code),
            403,
            'El módulo no está habilitado en la sucursal activa.'
        );

        return $branch;
    }
}
