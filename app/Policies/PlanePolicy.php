<?php

namespace App\Policies;

use App\Models\Plane;
use App\Models\User;

class PlanePolicy
{
    public function view(User $user, Plane $plane): bool
    {
        return !$plane->trashed() || $user->is_admin;
    }

    public function create(User $user): bool
    {
        return $user->exists;
    }

    public function update(User $user, Plane $plane): bool
    {
        return !$plane->trashed() && ($user->is_admin || $user->id === $plane->user_id);
    }

    public function delete(User $user, Plane $plane): bool
    {
        return $this->update($user, $plane);
    }

    public function restore(User $user, Plane $plane): bool
    {
        return $user->is_admin && $plane->getRawOriginal('deleted_at') !== null;
    }

    public function forceDelete(User $user, Plane $plane): bool
    {
        return $this->restore($user, $plane);
    }
}
