<?php

namespace App\Http\Controllers\Api\Review;

use App\Exceptions\Review\ReviewException;
use App\Http\Controllers\Controller;
use App\Http\Requests\ReviewRequest;
use App\Http\Resources\ReviewResource;
use App\Models\Booking;
use App\Models\Event;
use App\Models\Review;
use App\Notifications\NewReviewNotification;
use App\Traits\ApiResponseTrait;
use Illuminate\Support\Facades\Auth as FacadesAuth;

/**
 * @group Reviews
 *
 * Endpoints for creating, listing, updating, and deleting event reviews.
 */
class ReviewController extends Controller
{
    use ApiResponseTrait;

    /**
     * List reviews for an event
     *
     * @urlParam eventId integer required The event ID. Example: 5
     */
    public function index($eventId)
    {
        $event = Event::find($eventId);

        if (! $event) {
            throw ReviewException::eventNotFound();
        }

        $reviews = Review::with('user')->where('event_id', $eventId)->latest()->get();

        return $this->success([
            'reviews' => ReviewResource::collection($reviews),
            'average_rating' => $reviews->count() ? round($reviews->avg('rating'), 1) : 0,
            'total_reviews' => $reviews->count(),
        ]);
    }

    /**
     * Submit a review for an event
     *
     * @authenticated
     *
     * @urlParam eventId integer required The event ID being reviewed. Example: 5
     * @bodyParam rating integer required Rating from 1 to 5. Example: 5
     * @bodyParam comment string The review comment. Example: Great event!
     */
    public function store(ReviewRequest $request, $eventId)
    {
        $request->validated();

        $userId = FacadesAuth::id();

        $event = Event::find($eventId);

        if (! $event) {
            throw ReviewException::eventNotFound();
        }

        // لازم يكون عنده Booking على الـ Event عشان يقدر يقيّمه
        $hasBooking = Booking::where('user_id', $userId)->where('event_id', $eventId)->exists();

        if (! $hasBooking) {
            throw ReviewException::notBooked();
        }

        $alreadyReviewed = Review::where('user_id', $userId)->where('event_id', $eventId)->exists();

        if ($alreadyReviewed) {
            throw ReviewException::alreadyReviewed();
        }

        $review = Review::create([
            'user_id' => $userId,
            'event_id' => $eventId,
            'rating' => $request->rating,
            'comment' => $request->comment,
        ]);

        $review->load('user');

        // إشعار صاحب الـ Event بتقييم جديد (لو الـ Event له صاحب)
        if ($event->user) {
            $event->user->notify(new NewReviewNotification($review));
        }

        return $this->created(new ReviewResource($review), 'Review submitted successfully');
    }

    /**
     * Update my review
     *
     * @authenticated
     *
     * @urlParam id integer required The review ID. Example: 1
     * @bodyParam rating integer Rating from 1 to 5. Example: 4
     * @bodyParam comment string The review comment. Example: Updated comment
     */
    public function update(ReviewRequest $request, $id)
    {
        $request->validated();

        $userId = FacadesAuth::id();

        $review = Review::where('id', $id)->where('user_id', $userId)->first();

        if (! $review) {
            throw ReviewException::notFound();
        }

        $review->update([
            'rating' => $request->rating ?? $review->rating,
            'comment' => $request->comment ?? $review->comment,
        ]);

        $review->load('user');

        return $this->success(new ReviewResource($review), 'Review updated successfully');
    }

    /**
     * Delete a review
     *
     * Owner of the review or an Admin can delete it.
     *
     * @authenticated
     *
     * @urlParam id integer required The review ID. Example: 1
     */
    public function destroy($id)
    {
        $user = FacadesAuth::user();

        $review = Review::find($id);

        if (! $review) {
            throw ReviewException::notFound();
        }

        // صاحب الـ Review أو الـ Admin بس اللي يقدروا يحذفوا
        if ($review->user_id !== $user->id && strtolower($user->role) !== 'admin') {
            throw ReviewException::unauthorized();
        }

        $review->delete();

        return $this->success(message: 'Review deleted successfully');
    }
}
