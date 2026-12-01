<?php

namespace App\Support;

use App\Models\PurchaseRequest;
use App\Models\ServiceBooking;
use App\Models\TestDrive;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\DatabaseNotification;

/**
 * Menjaga agar notifikasi tugas untuk Sales dan Mekanik selalu selaras dengan
 * penugasan terkini (menghapus notifikasi usang saat tugas dialihkan ke staf lain).
 */
final class StaffNotificationScope
{
    /** @var array<string, array{class: class-string<Model>, column: string, role: string}> */
    private const ROUTE_TARGET_MAP = [
        'admin.purchase-requests.show' => ['class' => PurchaseRequest::class, 'column' => 'sales_id', 'role' => User::ROLE_SALES],
        'admin.test-drives.show' => ['class' => TestDrive::class, 'column' => 'sales_id', 'role' => User::ROLE_SALES],
        'mechanic.jobs.show' => ['class' => ServiceBooking::class, 'column' => 'mechanic_id', 'role' => User::ROLE_MECHANIC],
    ];

    /** @var array<string, array{class: class-string<Model>, column: string, role: string}> */
    private const RECORD_TYPE_MAP = [
        'PurchaseRequest' => ['class' => PurchaseRequest::class, 'column' => 'sales_id', 'role' => User::ROLE_SALES],
        'TestDrive' => ['class' => TestDrive::class, 'column' => 'sales_id', 'role' => User::ROLE_SALES],
        'ServiceBooking' => ['class' => ServiceBooking::class, 'column' => 'mechanic_id', 'role' => User::ROLE_MECHANIC],
    ];

    /**
     * Hapus notifikasi terkait suatu tiket dari staf yang sebelumnya ditugaskan
     * ketika penugasan dipindahkan ke staf lain.
     */
    public static function revokeForPreviousAssignee(?int $previousUserId, Model $record): void
    {
        if ($previousUserId === null) {
            return;
        }

        $recordClass = $record::class;
        $recordId = (int) $record->getKey();

        $staleIds = DatabaseNotification::query()
            ->where('notifiable_type', User::class)
            ->where('notifiable_id', $previousUserId)
            ->get(['id', 'data'])
            ->filter(function (DatabaseNotification $notification) use ($recordClass, $recordId): bool {
                $target = self::extractTarget($notification->data ?? []);

                return $target !== null
                    && $target['class'] === $recordClass
                    && $target['id'] === $recordId;
            })
            ->pluck('id')
            ->all();

        if ($staleIds !== []) {
            DatabaseNotification::whereKey($staleIds)->delete();
        }
    }

    /**
     * Sinkronkan daftar notifikasi milik Sales/Mekanik: buang notifikasi tiket yang
     * tidak (atau sudah tidak lagi) ditugaskan kepadanya agar tidak memicu 404.
     */
    public static function pruneInvalidFor(User $user): void
    {
        if (! $user->isSales() && ! $user->isMechanic()) {
            return;
        }

        $notifications = $user->notifications()->get(['id', 'data']);

        if ($notifications->isEmpty()) {
            return;
        }

        $scoped = [];

        foreach ($notifications as $notification) {
            $target = self::extractTarget($notification->data ?? []);

            if ($target !== null && $target['role'] === $user->role) {
                $scoped[$notification->id] = $target;
            }
        }

        if ($scoped === []) {
            return;
        }

        $ownersByClass = [];

        foreach (collect($scoped)->groupBy('class') as $modelClass => $items) {
            $column = $items->first()['column'];
            $ownersByClass[$modelClass] = $modelClass::query()
                ->whereKey($items->pluck('id')->unique()->all())
                ->pluck($column, 'id')
                ->all();
        }

        $staleIds = [];

        foreach ($scoped as $notificationId => $target) {
            $assignedId = $ownersByClass[$target['class']][$target['id']] ?? null;

            if ($assignedId === null || (int) $assignedId !== $user->id) {
                $staleIds[] = $notificationId;
            }
        }

        if ($staleIds !== []) {
            DatabaseNotification::whereKey($staleIds)->delete();
        }
    }

    /**
     * Pastikan notifikasi penugasan masih valid dibuka oleh Sales/Mekanik saat ini.
     */
    public static function isNotificationAccessibleBy(User $user, DatabaseNotification $notification): bool
    {
        if (! $user->isSales() && ! $user->isMechanic()) {
            return true;
        }

        $target = self::extractTarget($notification->data ?? []);

        if ($target === null || $target['role'] !== $user->role) {
            return true;
        }

        $modelClass = $target['class'];
        $column = $target['column'];
        $assignedId = $modelClass::query()->whereKey($target['id'])->value($column);

        return $assignedId !== null && (int) $assignedId === $user->id;
    }

    /**
     * Hitung notifikasi belum dibaca setelah menyinkronkan notifikasi penugasan.
     */
    public static function unreadCountFor(User $user): int
    {
        self::pruneInvalidFor($user);

        return $user->unreadNotifications()->count();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{class: class-string<Model>, column: string, role: string, id: int}|null
     */
    private static function extractTarget(array $data): ?array
    {
        $recordType = is_array($data['record'] ?? null) ? ($data['record']['type'] ?? null) : null;
        $route = $data['route'] ?? null;
        $spec = (is_string($recordType) ? (self::RECORD_TYPE_MAP[$recordType] ?? null) : null)
            ?? (is_string($route) ? (self::ROUTE_TARGET_MAP[$route] ?? null) : null);

        if ($spec === null) {
            return null;
        }

        $id = is_array($data['record'] ?? null)
            ? ($data['record']['id'] ?? null)
            : ($data['params'][0] ?? null);

        if (! is_numeric($id)) {
            return null;
        }

        return [
            ...$spec,
            'id' => (int) $id,
        ];
    }
}
