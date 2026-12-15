<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Log;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;

class UserNotificationService
{
    /** @var list<string> */
    public const COLUMNS = [
        'id',
        'user_id',
        'actor_id',
        'module',
        'type',
        'title',
        'message',
        'action_url',
        'is_popup_hidden',
        'read_at',
        'created_at',
    ];

    public function __construct(
        protected LogService $logService,
    ) {}

    /**
     * Backfill legacy activity logs into dedicated user notifications once per user.
     */
    public function ensureSeededForUser(User $user): void
    {
        $seedCacheKey = "user_notifications_seeded:{$user->id}";

        if (Cache::get($seedCacheKey)) {
            return;
        }

        if (! UserNotification::withTrashed()->where('user_id', $user->id)->exists()) {
            $seedLogs = Log::query()
                ->where('user_id', $user->id)
                ->whereIn('module', ['Skills', 'Portfolio', 'Users'])
                ->latest('id')
                ->limit(8)
                ->get();

            $rows = [];
            foreach ($seedLogs->reverse() as $seedLog) {
                $timestamp = $seedLog->created_at ?? now();
                $rows[] = [
                    'user_id' => $user->id,
                    'actor_id' => $seedLog->user_id,
                    'module' => $seedLog->module,
                    'type' => $seedLog->type ?: 'info',
                    'title' => ($seedLog->module ?: 'System') . ' Activity',
                    'message' => $seedLog->message,
                    'action_url' => $this->logService->resolveActionUrl($seedLog->module, (string) $seedLog->message),
                    'is_popup_hidden' => false,
                    'read_at' => null,
                    'created_at' => $timestamp,
                    'updated_at' => $timestamp,
                ];
            }

            if ($rows !== []) {
                UserNotification::insert($rows);
            }
        }

        Cache::forever($seedCacheKey, true);
    }

    /**
     * Fetch popup-visible notifications for the TopBar dropdown.
     *
     * @return list<array<string, mixed>>
     */
    public function fetchPopupNotifications(User $user, int $limit = 15): array
    {
        $this->ensureSeededForUser($user);

        return UserNotification::with('actor:id,name,username')
            ->where('user_id', $user->id)
            ->where('is_popup_hidden', false)
            ->latest('id')
            ->limit($limit)
            ->get(self::COLUMNS)
            ->map(fn (UserNotification $notification) => $notification->toPayload($this->logService))
            ->values()
            ->all();
    }

    /**
     * Fetch incremental notifications after a given cursor ID for SSE streaming.
     *
     * @return Collection<int, UserNotification>
     */
    public function fetchStreamNotifications(int $userId, int $afterId, int $limit = 15): Collection
    {
        return UserNotification::with('actor:id,name,username')
            ->where('user_id', $userId)
            ->where('is_popup_hidden', false)
            ->where('id', '>', $afterId)
            ->orderBy('id')
            ->limit($limit)
            ->get(self::COLUMNS);
    }
}
