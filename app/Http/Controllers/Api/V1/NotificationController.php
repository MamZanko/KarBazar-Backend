<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Notification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends ApiController
{
    /**
     * GET /notifications — list notifications for authenticated user
     */
    public function index(Request $request): JsonResponse
    {
        $query = Notification::where('user_id', $request->user()->id);

        // Filter unread only
        if ($request->boolean('unread_only')) {
            $query->unread();
        }

        $notifications = $query->latest()->paginate(20);

        $notifications->getCollection()->transform(fn ($n) => [
            'id'         => $n->id,
            'type'       => $n->type,
            'title'      => $n->title,
            'message'    => $n->message,
            'data'       => $n->data,
            'is_read'    => (bool) $n->is_read,
            'created_at' => $n->created_at?->toISOString(),
        ]);

        return $this->paginated($notifications, 'Notifications retrieved');
    }

    /**
     * PUT /notifications/{id}/read — mark a notification as read
     */
    public function markRead(string $id, Request $request): JsonResponse
    {
        $notification = Notification::where('user_id', $request->user()->id)->findOrFail($id);
        $notification->update(['is_read' => true]);

        return $this->success(null, 'Notification marked as read');
    }

    /**
     * PUT /notifications/read-all — mark all notifications as read
     */
    public function markAllRead(Request $request): JsonResponse
    {
        Notification::where('user_id', $request->user()->id)
            ->where('is_read', false)
            ->update(['is_read' => true]);

        return $this->success(null, 'All notifications marked as read');
    }

    /**
     * GET /notifications/unread-count — unread count
     */
    public function unreadCount(Request $request): JsonResponse
    {
        $count = Notification::where('user_id', $request->user()->id)
            ->where('is_read', false)
            ->count();

        return $this->success(['unread_count' => $count]);
    }

    /**
     * DELETE /notifications/{id}
     */
    public function destroy(string $id, Request $request): JsonResponse
    {
        $notification = Notification::where('user_id', $request->user()->id)->findOrFail($id);
        $notification->delete();

        return $this->success(null, 'Notification deleted');
    }

    /**
     * Helper: Create a notification (used internally by other controllers/events)
     */
    public static function createNotification(string $userId, string $type, string $title, string $message, array $data = []): Notification
    {
        return Notification::create([
            'user_id' => $userId,
            'type'    => $type,
            'title'   => $title,
            'message' => $message,
            'data'    => $data,
        ]);
    }
}
