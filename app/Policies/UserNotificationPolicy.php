<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use App\Models\UserNotification;

class UserNotificationPolicy
{
    public function manage(User $user, UserNotification $notification): bool
    {
        return (int) $notification->user_id === (int) $user->id;
    }
}
