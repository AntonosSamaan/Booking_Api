<?php

namespace App\Http\Controllers\Api\Payment;

use App\Exceptions\Payment\PaymentException;
use App\Http\Controllers\Controller;
use App\Http\Resources\PaymentResource;
use App\Models\Booking;
use App\Models\Payment;
use App\Notifications\PaymentSucceededNotification;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth as FacadesAuth;
use Illuminate\Support\Facades\Log;
use Stripe\Checkout\Session;
use Stripe\Exception\ApiErrorException;
use Stripe\Stripe;
use Stripe\Webhook;

/**
 * @group Payments
 *
 * Endpoints for paying for a booking via Stripe Checkout.
 */
class PaymentController extends Controller
{
    use ApiResponseTrait;

    public function __construct()
    {
        Stripe::setApiKey(config('services.stripe.secret'));
    }

    /**
     * Start checkout for a booking
     *
     * Creates a Stripe Checkout session for the booking's event price. If the
     * event is free (price 0), the booking is confirmed immediately without
     * going through Stripe.
     *
     * @authenticated
     *
     * @urlParam bookingId integer required The booking ID to pay for. Example: 3
     *
     * @response 200 {
     *   "success": true,
     *   "data": {
     *     "checkout_url": "https://checkout.stripe.com/c/pay/cs_test_...",
     *     "session_id": "cs_test_..."
     *   }
     * }
     * @response 400 {
     *   "success": false,
     *   "message": "This booking has already been paid"
     * }
     */
    public function checkout($bookingId)
    {
        $userId = FacadesAuth::id();

        $booking = Booking::with('event')->where('id', $bookingId)->where('user_id', $userId)->first();

        if (! $booking) {
            throw PaymentException::bookingNotFound();
        }

        if (! $booking->event) {
            throw PaymentException::eventNotFound();
        }

        $alreadyPaid = Payment::where('booking_id', $booking->id)
            ->where('status', Payment::STATUS_SUCCEEDED)
            ->exists();

        if ($alreadyPaid) {
            throw PaymentException::alreadyPaid();
        }

        $amount = $booking->event->price;

        // الـ Event مجاني، نأكد الحجز على طول من غير Stripe
        if ($amount <= 0) {
            $booking->update(['status' => 'confirmed']);

            Payment::updateOrCreate(
                ['booking_id' => $booking->id],
                [
                    'user_id' => $userId,
                    'amount' => 0,
                    'currency' => 'usd',
                    'gateway' => Payment::GATEWAY_FREE,
                    'status' => Payment::STATUS_SUCCEEDED,
                    'paid_at' => now(),
                ]
            );

            return $this->success(message: 'This event is free, booking confirmed without payment.');
        }

        try {
            $session = Session::create([
                'payment_method_types' => ['card'],
                'line_items' => [[
                    'price_data' => [
                        'currency' => 'usd',
                        'product_data' => [
                            'name' => $booking->event->title,
                        ],
                        // round() before casting to int avoids floating-point truncation
                        // (e.g. 19.99 * 100 can evaluate to 1998.999999... in PHP floats)
                        'unit_amount' => (int) round($amount * 100),
                    ],
                    'quantity' => 1,
                ]],
                'mode' => 'payment',
                'success_url' => config('app.frontend_url') . '/payment/success?booking_id=' . $booking->id,
                'cancel_url' => config('app.frontend_url') . '/payment/cancel?booking_id=' . $booking->id,
                'metadata' => [
                    'booking_id' => $booking->id,
                    'user_id' => $userId,
                ],
            ]);
        } catch (ApiErrorException $e) {
            Log::error('Stripe checkout session creation failed: ' . $e->getMessage());

            throw PaymentException::checkoutFailed();
        }

        Payment::updateOrCreate(
            ['booking_id' => $booking->id],
            [
                'user_id' => $userId,
                'amount' => $amount,
                'currency' => 'usd',
                'gateway' => Payment::GATEWAY_STRIPE,
                'transaction_id' => $session->id,
                'status' => Payment::STATUS_PENDING,
            ]
        );

        return $this->success([
            'checkout_url' => $session->url,
            'session_id' => $session->id,
        ]);
    }

    /**
     * Stripe webhook
     *
     * Receives payment confirmation events from Stripe and confirms the
     * related booking. This endpoint is called by Stripe's servers directly,
     * not by API clients, so it intentionally returns raw responses instead
     * of using PaymentException — Stripe only inspects the status code.
     *
     * @hideFromAPIDocumentation
     */
    public function webhook(Request $request)
    {
        $payload = $request->getContent();
        $sigHeader = $request->header('Stripe-Signature');
        $webhookSecret = config('services.stripe.webhook_secret');

        try {
            $event = Webhook::constructEvent($payload, $sigHeader, $webhookSecret);
        } catch (\Exception $e) {
            Log::error('Stripe webhook error: ' . $e->getMessage());
            return response()->json(['success' => false], 400);
        }

        if ($event->type === 'checkout.session.completed') {
            $session = $event->data->object;

            $payment = Payment::where('transaction_id', $session->id)->first();

            if ($payment) {
                $payment->update([
                    'status' => Payment::STATUS_SUCCEEDED,
                    'paid_at' => now(),
                ]);

                $payment->booking()->update([
                    'status' => 'confirmed',
                ]);

                $payment->user->notify(new PaymentSucceededNotification($payment));
            }
        }

        // Stripe fires this when a customer abandons checkout or the session times out
        if ($event->type === 'checkout.session.expired') {
            $session = $event->data->object;

            $payment = Payment::where('transaction_id', $session->id)->first();

            if ($payment && $payment->status === Payment::STATUS_PENDING) {
                $payment->update([
                    'status' => Payment::STATUS_FAILED,
                ]);
            }
        }

        return response()->json(['success' => true], 200);
    }

    /**
     * Get payment status for a booking
     *
     * @authenticated
     *
     * @urlParam bookingId integer required The booking ID. Example: 3
     */
    public function show($bookingId)
    {
        $userId = FacadesAuth::id();

        $payment = Payment::where('booking_id', $bookingId)->where('user_id', $userId)->first();

        if (! $payment) {
            throw PaymentException::notFound();
        }

        return $this->success(new PaymentResource($payment));
    }
}

