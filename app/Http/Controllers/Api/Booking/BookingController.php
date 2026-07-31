<?php

namespace App\Http\Controllers\Api\Booking;

use App\Exceptions\Booking\BookingException;
use App\Http\Controllers\Controller;
use App\Http\Requests\BookingRequest;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use App\Models\Event;
use App\Notifications\BookingConfirmedNotification;
use App\Traits\ApiResponseTrait;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;
use Endroid\QrCode\Writer\SvgWriter;
use Illuminate\Support\Facades\Auth as FacadesAuth;
use Illuminate\Support\Facades\DB;

/**
 * @group Bookings
 *
 * Endpoints for creating and managing event bookings, QR codes, and check-in.
 */
class BookingController extends Controller
{
    use ApiResponseTrait;

    /**
     * List my bookings
     *
     * @authenticated
     */
    public function index()
    {
        $userId = FacadesAuth::id();

        $bookings = Booking::with('event')
            ->where('user_id', $userId)
            ->get();

        return $this->success(BookingResource::collection($bookings));
    }

    /**
     * List all bookings with full event & user data
     *
     * @authenticated
     */
    public function allWData()
    {
        $bookings = Booking::with('event.category', 'user')->get();

        return $this->success(BookingResource::collection($bookings));
    }

    /**
     * Get one of my bookings
     *
     * @authenticated
     *
     * @urlParam id integer required The booking ID. Example: 1
     */
    public function show($id)
    {
        $userId = FacadesAuth::id();

        $booking = Booking::with('event')
            ->where('user_id', $userId)
            ->where('id', $id)
            ->first();

        if (! $booking) {
            throw BookingException::notFound();
        }

        return $this->success(new BookingResource($booking));
    }

    /**
     * Get a booking with full event & user data
     *
     * @authenticated
     *
     * @urlParam id integer required The booking ID. Example: 1
     */
    public function showWithData($id)
    {
        $booking = Booking::with('event.category', 'user')
            ->where('id', $id)
            ->first();

        if (! $booking) {
            throw BookingException::notFound();
        }

        return $this->success(new BookingResource($booking));
    }

    /**
     * Cancel (delete) my booking
     *
     * @authenticated
     *
     * @urlParam id integer required The booking ID. Example: 1
     */
    public function destroy($id)
    {
        $userId = FacadesAuth::id();

        $booking = Booking::where('user_id', $userId)->where('id', $id)->first();

        if (! $booking) {
            throw BookingException::notFound();
        }

        $booking->delete();

        return $this->success(message: 'Booking deleted successfully');
    }

    /**
     * Create a booking
     *
     * @authenticated
     *
     * @urlParam eventId integer required The event ID to book. Example: 5
     * @bodyParam status string The initial booking status. Defaults to "pending". Example: pending
     */
    public function create(BookingRequest $request, $eventId)
    {
        $userId = FacadesAuth::id();

        $booking = DB::transaction(function () use ($eventId, $userId, $request) {
            $event = Event::lockForUpdate()->find($eventId);

            if (! $event) {
                throw BookingException::eventNotFound();
            }

            if ($event->available_seats <= 0) {
                throw BookingException::seatsUnavailable();
            }

            $bookingExists = Booking::where('user_id', $userId)
                ->where('event_id', $eventId)
                ->exists();

            if ($bookingExists) {
                throw BookingException::alreadyBooked();
            }

            $event->decrement('available_seats');

            $booking = Booking::create([
                'user_id' => $userId,
                'event_id' => $eventId,
                'status' => $request->status ?? 'pending',
            ]);

            $booking->load(['user', 'event.category']);

            $booking->user->notify(new BookingConfirmedNotification($booking));

            return $booking;
        });

        return $this->created(new BookingResource($booking), 'Event booked successfully');
    }

    /**
     * Update my booking's status
     *
     * @authenticated
     *
     * @urlParam id integer required The booking ID. Example: 1
     * @bodyParam status string Example: cancelled
     */
    public function update(BookingRequest $request, $id)
    {
        $userId = FacadesAuth::id();

        $booking = Booking::where('user_id', $userId)->where('id', $id)->first();

        if (! $booking) {
            throw BookingException::notFound();
        }

        $booking->update([
            'status' => $request->status ?? $booking->status,
        ]);

        return $this->success(new BookingResource($booking), 'Booking updated successfully');
    }

    /**
     * Get my booking's QR code
     *
     * @authenticated
     *
     * @urlParam id integer required The booking ID. Example: 1
     */
    public function qrCode($id)
    {
        $userId = FacadesAuth::id();

        $booking = Booking::where('user_id', $userId)->where('id', $id)->first();

        if (! $booking) {
            throw BookingException::notFound();
        }

        $qrCode = new QrCode(
            data: $booking->qr_code,
            size: 300,
            margin: 10,
        );

        $writer = new SvgWriter();
        $result = $writer->write($qrCode);
        $qrSvg = $result->getString();

        return $this->success([
            'qr_code' => $booking->qr_code,
            'qr_image_base64' => 'data:image/svg+xml;base64,' . base64_encode($qrSvg),
        ]);
    }

    /**
     * Verify & check-in a booking via its QR code
     *
     * @authenticated
     *
     * @urlParam qrCode string required The booking's unique QR token.
     */
    public function verify($qrCode)
    {
        $booking = Booking::with(['event', 'user'])->where('qr_code', $qrCode)->first();

        if (! $booking) {
            throw BookingException::invalidQrCode();
        }

        if ($booking->checked_in_at) {
            throw BookingException::alreadyCheckedIn($booking);
        }

        $booking->update([
            'checked_in_at' => now(),
        ]);

        return $this->success(new BookingResource($booking), 'Booking checked in successfully');
    }

    /**
     * Get a booking's QR code as a real image (PNG, falls back to SVG)
     *
     * Admins can access any booking's QR image; regular users can only
     * access the QR image of a booking they own.
     *
     * @authenticated
     *
     * @urlParam booking integer required The booking ID. Example: 1
     */
    public function qrImage($id)
    {
        $user = FacadesAuth::user();

        $booking = Booking::find($id);

        if (! $booking) {
            throw BookingException::notFound();
        }

        $isAdmin = strtolower($user->role) === 'admin';
        $isOwner = $booking->user_id === $user->id;

        if (! $isAdmin && ! $isOwner) {
            throw BookingException::forbidden();
        }

        $qrCode = new QrCode(
            data: $booking->qr_code,
            size: 300,
            margin: 10,
        );

        if (extension_loaded('gd')) {
            $writer = new PngWriter();
            $contentType = 'image/png';
        } else {
            $writer = new SvgWriter();
            $contentType = 'image/svg+xml';
        }

        $result = $writer->write($qrCode);

        return response($result->getString(), 200, [
            'Content-Type' => $contentType,
        ]);
    }
}
