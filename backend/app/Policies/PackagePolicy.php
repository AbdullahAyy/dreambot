<?php

namespace App\Policies;

use App\Models\Package;
use App\Models\User;

class PackagePolicy
{
    public function view(User $user, Package $package): bool
    {
        return $this->owns($user, $package);
    }

    public function update(User $user, Package $package): bool
    {
        return $this->owns($user, $package);
    }

    public function delete(User $user, Package $package): bool
    {
        return $this->owns($user, $package);
    }

    protected function owns(User $user, Package $package): bool
    {
        return $user->isSuperadmin() || $user->client_id === $package->client_id;
    }
}
