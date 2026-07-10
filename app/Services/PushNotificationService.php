<?php

namespace App\Services;

use App\Models\User;

/**
 * In-app push notification dispatcher.
 *
 * Stores notifications against the user record for display in the portal
 * notification drawer. Queued for performance; real-time via Laravel Echo
 * and a Pusher/Reverb broadcast channel.
 */
class PushNotificationService
{
    public function send(User $user, string $title, string $body, ?string $link = null): void
    {
        // Persist notification to user_notifications table
        // Broadcast via Echo for real-time badge update
        // ...
    }

    public function markRead(User $user, int $notificationId): void
    {
        // Mark a single notification as read
        // ...
    }

    public function markAllRead(User $user): void
    {
        // Bulk mark all unread notifications as read for the user
        // ...
    }
}
