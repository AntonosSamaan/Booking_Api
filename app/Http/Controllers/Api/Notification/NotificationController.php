<?php

namespace App\Http\Controllers\Api\Notification;

use App\Exceptions\Notification\NotificationException;
use App\Http\Controllers\Controller;
use App\Traits\ApiResponseTrait;
use Illuminate\Support\Facades\Auth as FacadesAuth;

/**
 * @group Notifications
 *
 * Endpoints for listing and managing the authenticated user's notifications.
 */
class NotificationController extends Controller
{
    use ApiResponseTrait;

    /**
     * List my notifications
     *
     * @authenticated
     */
    public function index()
    {
        $notifications = FacadesAuth::user()->notifications()->latest()->get();

        return $this->success([
            'notifications' => $notifications,
            'unread_count' => FacadesAuth::user()->unreadNotifications()->count(),
        ]);
    }

    /**
     * List my unread notifications
     *
     * @authenticated
     */
    public function unread()
    {
        $notifications = FacadesAuth::user()->unreadNotifications()->latest()->get();

        return $this->success($notifications);
    }

    /**
     * Mark a notification as read
     *
     * @authenticated
     *
     * @urlParam id string required The notification ID.
     */
    public function markAsRead($id)
    {
        $notification = FacadesAuth::user()->notifications()->where('id', $id)->first();

        if (! $notification) {
            throw NotificationException::notFound();
        }

        $notification->markAsRead();

        return $this->success(message: 'Notification marked as read');
    }

    /**
     * Mark all my notifications as read
     *
     * @authenticated
     */
    public function markAllAsRead()
    {
        FacadesAuth::user()->unreadNotifications->markAsRead();

        return $this->success(message: 'All notifications marked as read');
    }

    /**
     * Delete a notification
     *
     * @authenticated
     *
     * @urlParam id string required The notification ID.
     */
    public function destroy($id)
    {
        $notification = FacadesAuth::user()->notifications()->where('id', $id)->first();

        if (! $notification) {
            throw NotificationException::notFound();
        }

        $notification->delete();

        return $this->success(message: 'Notification deleted successfully');
    }
}
