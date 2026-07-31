<?php

namespace App\Http\Controllers\Api\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Category;
use App\Models\Event;
use App\Models\Payment;
use App\Models\Review;
use App\Models\User;
use App\Traits\ApiResponseTrait;

class DashboardController extends Controller
{
    use ApiResponseTrait;

    public function stats()
    {
        $totalUsers = User::count();
        $totalEvents = Event::count();
        $totalCategories = Category::count();
        $totalBookings = Booking::count();
        $totalAvailableSeats = Event::sum('available_seats');
        $totalReviews = Review::count();
        $totalPayments = Payment::where('status', Payment::STATUS_SUCCEEDED)->count();

        $bookingsByStatus = Booking::selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $topEvents = Event::withCount('bookings')
            ->orderByDesc('bookings_count')
            ->take(5)
            ->get(['id', 'title', 'available_seats']);

        $latestBookings = Booking::with(['user:id,name,email', 'event:id,title'])
            ->latest()
            ->take(5)
            ->get();

        $latestEvents = Event::latest()
            ->take(5)
            ->get(['id', 'title', 'price', 'available_seats', 'created_at']);

        $latestReviews = Review::with(['user:id,name', 'event:id,title'])
            ->latest()
            ->take(5)
            ->get();

        return $this->success([
            'totals' => [
                'users' => $totalUsers,
                'events' => $totalEvents,
                'categories' => $totalCategories,
                'bookings' => $totalBookings,
                'available_seats' => $totalAvailableSeats,
                'reviews' => $totalReviews,
                'payments' => $totalPayments,
            ],
            'bookings_by_status' => $bookingsByStatus,
            'top_events' => $topEvents,
            'latest_bookings' => $latestBookings,
            'latest_events' => $latestEvents,
            'latest_reviews' => $latestReviews,
        ]);
    }
}
