<?php

namespace App\Services;

use App\Models\AppNotification;
use App\Models\Role;
use App\Models\User;

class NotificationService
{
    public static function send(int $userId, string $title, string $message, ?string $link = null): void
    {
        AppNotification::create([
            'user_id' => $userId,
            'title' => $title,
            'message' => $message,
            'link' => $link,
        ]);
    }

    /** Kirim ke semua user dengan role tertentu (atau semua jika role null). */
    public static function sendToRole(?string $roleSlug, string $title, string $message, ?string $link = null): void
    {
        $query = User::query()->where('is_active', true);

        if ($roleSlug) {
            $roleId = Role::where('slug', $roleSlug)->value('id');
            $query->where('role_id', $roleId);
        }

        $query->select('id')->chunkById(200, function ($users) use ($title, $message, $link) {
            $rows = $users->map(fn ($u) => [
                'user_id' => $u->id,
                'title' => $title,
                'message' => $message,
                'link' => $link,
                'created_at' => now(),
                'updated_at' => now(),
            ])->all();

            AppNotification::insert($rows);
        });
    }
}
