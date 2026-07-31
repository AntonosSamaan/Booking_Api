<?php
namespace App\Http\Controllers\Api\Report;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Event;
use App\Models\Payment;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

/**
 * @group Reports
 *
 * Admin-only reporting endpoints, with JSON, CSV, and PDF exports.
 */
class ReportController extends Controller
{
    //
    /**
     * Events report (JSON)
     *
     * Bookings count, revenue, and occupancy rate per event.
     *
     * @authenticated
     */
    public function events(Request $request)
    {
        $events = Event::with('category')
            ->withCount([
                'bookings as total_bookings',
                'bookings as confirmed_bookings' => function ($q) {
                    $q->where('status', 'confirmed');
                },
                'bookings as pending_bookings' => function ($q) {
                    $q->where('status', 'pending');
                },
            ])
            ->get();

        $events->each(function ($event) {
            $revenue = Payment::where('status', 'succeeded')
                ->whereHas('booking', function ($q) use ($event) {
                    $q->where('event_id', $event->id);
                })
                ->sum('amount');

            $event->revenue = $revenue;
            $event->occupancy_rate = $event->total_bookings > 0
                ? round(($event->confirmed_bookings / $event->total_bookings) * 100, 1)
                : 0;
        });

        return response()->json([
            'success' => true,
            'data' => $events,
        ], 200);
    }

    /**
     * Revenue report (JSON)
     *
     * @authenticated
     *
     * @queryParam date_from date Only payments made on or after this date. Example: 2026-01-01
     * @queryParam date_to date Only payments made on or before this date. Example: 2026-12-31
     */
    public function revenue(Request $request)
    {
        $query = Payment::where('payments.status', 'succeeded');

        if ($request->filled('date_from')) {
            $query->whereDate('paid_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('paid_at', '<=', $request->date_to);
        }

        $totalRevenue = (clone $query)->sum('amount');

        $revenueByDay = (clone $query)
            ->selectRaw('DATE(paid_at) as date, SUM(amount) as total')
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        $revenueByEvent = (clone $query)
            ->join('bookings', 'payments.booking_id', '=', 'bookings.id')
            ->join('events', 'bookings.event_id', '=', 'events.id')
            ->selectRaw('events.id as event_id, events.title, SUM(payments.amount) as total')
            ->groupBy('events.id', 'events.title')
            ->orderByDesc('total')
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'total_revenue' => $totalRevenue,
                'revenue_by_day' => $revenueByDay,
                'revenue_by_event' => $revenueByEvent,
            ]
        ], 200);
    }

    /**
     * Bookings report (JSON)
     *
     * @authenticated
     *
     * @queryParam date_from date Example: 2026-01-01
     * @queryParam date_to date Example: 2026-12-31
     */
    public function bookings(Request $request)
    {
        $query = Booking::query();

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $totalBookings = (clone $query)->count();

        $byStatus = (clone $query)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $byDay = (clone $query)
            ->selectRaw('DATE(created_at) as date, COUNT(*) as total')
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'total_bookings' => $totalBookings,
                'bookings_by_status' => $byStatus,
                'bookings_by_day' => $byDay,
            ]
        ], 200);
    }

    /**
     * Export events report as CSV
     *
     * @authenticated
     */
    public function exportEventsCsv()
    {
        $events = Event::with('category')
            ->withCount([
                'bookings as total_bookings',
                'bookings as confirmed_bookings' => function ($q) {
                    $q->where('status', 'confirmed');
                },
            ])
            ->get();

        $fileName = 'events_report_' . now()->format('Y_m_d_His') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
        ];

        $callback = function () use ($events) {
            $file = fopen('php://output', 'w');

            fputcsv($file, ['ID', 'Title', 'Category', 'Available Seats', 'Price', 'Total Bookings', 'Confirmed Bookings']);

            foreach ($events as $event) {
                fputcsv($file, [
                    $event->id,
                    $event->title,
                    $event->category->title ?? '-',
                    $event->available_seats,
                    $event->price,
                    $event->total_bookings,
                    $event->confirmed_bookings,
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Export revenue report as PDF
     *
     * @authenticated
     *
     * @queryParam date_from date Example: 2026-01-01
     * @queryParam date_to date Example: 2026-12-31
     */
    public function exportRevenuePdf(Request $request)
    {
        $query = Payment::where('payments.status', 'succeeded');

        if ($request->filled('date_from')) {
            $query->whereDate('paid_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('paid_at', '<=', $request->date_to);
        }

        $totalRevenue = (clone $query)->sum('amount');

        $revenueByEvent = (clone $query)
            ->join('bookings', 'payments.booking_id', '=', 'bookings.id')
            ->join('events', 'bookings.event_id', '=', 'events.id')
            ->selectRaw('events.title, SUM(payments.amount) as total')
            ->groupBy('events.title')
            ->orderByDesc('total')
            ->get();

        $pdf = Pdf::loadView('reports.revenue', [
            'totalRevenue' => $totalRevenue,
            'revenueByEvent' => $revenueByEvent,
            'dateFrom' => $request->date_from,
            'dateTo' => $request->date_to,
        ]);

        return $pdf->download('revenue_report_' . now()->format('Y_m_d_His') . '.pdf');
    }
}
