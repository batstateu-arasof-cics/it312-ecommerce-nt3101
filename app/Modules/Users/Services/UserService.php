<?php

namespace App\Modules\Users\Services;

use App\Contracts\UserServiceInterface;
use App\Models\User;
use App\Modules\Users\Models\Address;
use Illuminate\Support\Facades\Auth;

class UserService implements UserServiceInterface
{
    public function find(int $id): ?User
    {
        return User::find($id);
    }

    public function currentUser(): ?User
    {
        return Auth::user();
    }

   public function getDefaultAddress(int $userId): ?Address
{
    $user = User::find($userId);

    if (!$user) {
        return null;
    }

    return $user->addresses()
        ->orderByDesc('is_default')
        ->latest()
        ->first();
}
}
