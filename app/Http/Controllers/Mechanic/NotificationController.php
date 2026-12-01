<?php

namespace App\Http\Controllers\Mechanic;

use App\Http\Controllers\Concerns\HandlesNotifications;
use App\Http\Controllers\Controller;
use App\Models\ServiceBooking;
use App\Support\StaffNotificationScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;

/**
 * Notifikasi mekanik: pekerjaan servis yang ditugaskan (MechanicJobAssigned).
 */
class NotificationController extends Controller
{
    use HandlesNotifications;

    public const PER_PAGE = 20;

    public function index(Request $request): View
    {
        StaffNotificationScope::pruneInvalidFor($request->user());

        $notifications = $request->user()->notifications()->paginate(self::PER_PAGE);

        return view('admin.notifications.index', [
            'notifications' => $notifications,
            'badges' => $this->statusBadges($notifications),
            'hasUnread' => $request->user()->unreadNotifications()->exists(),
            'routePrefix' => 'mechanic.notifications',
            'intro' => 'Pekerjaan servis yang ditugaskan kepada Anda atau telah selesai dikerjakan.',
            'emptyMessage' => 'Notifikasi muncul saat ada booking servis yang ditugaskan atau telah diselesaikan.',
        ]);
    }

    public function open(Request $request, string $notification): RedirectResponse
    {
        return $this->openNotification($request, $notification, 'mechanic.notifications.index');
    }

    public function markAllAsRead(Request $request): RedirectResponse
    {
        return $this->markAllNotificationsAsRead($request, 'mechanic.notifications.index');
    }

    /**
     * Badge status terkini dari data ServiceBooking terkait; fallback ke status tersimpan bila terhapus.
     *
     * @return array<string, list<array{status: string, label: ?string}>>
     */
    private function statusBadges(LengthAwarePaginator $notifications): array
    {
        $bookingIds = $notifications->getCollection()
            ->map(fn ($notification) => $notification->data['params'][0] ?? null)
            ->filter(fn ($id) => is_numeric($id))
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->all();

        $statuses = $bookingIds === []
            ? []
            : ServiceBooking::query()->whereKey($bookingIds)->pluck('status', 'id')->all();

        $badges = [];

        foreach ($notifications as $notification) {
            $data = $notification->data ?? [];
            $bookingId = $data['params'][0] ?? null;
            $status = (is_numeric($bookingId) ? ($statuses[(int) $bookingId] ?? null) : null)
                ?? ($data['status'] ?? null);

            $badges[$notification->id] = is_string($status)
                ? [['status' => $status, 'label' => null]]
                : [];
        }

        return $badges;
    }
}
