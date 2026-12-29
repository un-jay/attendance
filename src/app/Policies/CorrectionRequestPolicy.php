<?php

namespace App\Policies;

use App\Models\CorrectionRequest;
use App\Models\User;

class CorrectionRequestPolicy
{
    public function view(User $user, CorrectionRequest $request): bool
    {
        return $user->isAdmin() || $request->attendance->user_id === $user->id;
    }

    public function approve(User $user, CorrectionRequest $request): bool
    {
        return $user->isAdmin();
    }
}
