<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\Shipment;
use App\Models\User;

class NotificationService
{
    /**
     * Send an in-app notification to a specific user.
     */
    public function notifyUser(
        User|int $user,
        string $type,
        string $title,
        string $message,
        ?Shipment $shipment = null
    ): Notification {
        $userId = $user instanceof User ? $user->id : $user;

        return Notification::create([
            'user_id' => $userId,
            'shipment_id' => $shipment?->id,
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'is_read' => false,
        ]);
    }

    /**
     * Notify the shipment's customer and active operations staff.
     */
    public function notifyShipmentStakeholders(
        Shipment $shipment,
        string $type,
        string $title,
        string $message,
        ?int $excludeUserId = null
    ): void {
        $recipientIds = User::query()
            ->where('is_active', true)
            ->where(function ($query) use ($shipment) {
                $query->where('id', $shipment->customer_id)
                    ->orWhereIn('role', [User::ROLE_ADMIN, User::ROLE_OPERATOR]);
            })
            ->pluck('id')
            ->unique()
            ->filter(fn (int $id) => $excludeUserId === null || $id !== $excludeUserId);

        foreach ($recipientIds as $recipientId) {
            $this->notifyUser($recipientId, $type, $title, $message, $shipment);
        }
    }
}
