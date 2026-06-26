<?php

namespace App\Services\Central;

use App\Models\Central\CentralNotification;
use App\Models\Central\Tenant;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class CentralNotifier
{
    public function notify(
        string $category,
        string $severity,
        string $title,
        string $message,
        ?Tenant $tenant = null,
        ?User $recipient = null,
        ?Model $notifiable = null,
        ?string $actionLabel = null,
        ?string $actionUrl = null,
        array $payload = [],
    ): CentralNotification {
        $notification = new CentralNotification([
            'tenant_id' => $tenant?->getKey(),
            'recipient_user_id' => $recipient?->getKey(),
            'category' => $category,
            'severity' => $severity,
            'status' => 'unread',
            'title' => $title,
            'message' => $message,
            'action_label' => $actionLabel,
            'action_url' => $actionUrl,
            'payload' => $payload,
        ]);

        if ($notifiable !== null) {
            $notification->notifiable()->associate($notifiable);
        }

        $notification->save();

        return $notification;
    }
}
