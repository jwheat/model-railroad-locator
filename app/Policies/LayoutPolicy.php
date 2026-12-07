<?php

namespace App\Policies;

use App\LayoutVisibility;
use App\MembershipRole;
use App\Models\Layout;
use App\Models\User;

class LayoutPolicy
{
    public function view(?User $user, Layout $layout): bool
    {
        if (in_array($layout->visibility, [LayoutVisibility::Public, LayoutVisibility::Unlisted], true)) {
            return true;
        }

        if ($user === null) {
            return false;
        }

        if ($user->id === $layout->user_id) {
            return true;
        }

        return $layout->club_id !== null
            && $user->memberships()
                ->where('club_id', $layout->club_id)
                ->whereIn('role', [MembershipRole::Owner->value, MembershipRole::Admin->value])
                ->exists();
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Layout $layout): bool
    {
        return $user->id === $layout->user_id;
    }

    public function delete(User $user, Layout $layout): bool
    {
        return $user->id === $layout->user_id;
    }
}
