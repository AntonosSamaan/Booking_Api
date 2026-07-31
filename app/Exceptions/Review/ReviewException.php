<?php

namespace App\Exceptions\Review;

use App\Exceptions\ApiException;

/**
 * Single exception class for every domain error in the Review module.
 *
 * Each named constructor documents one failure case. Add a new one here
 * instead of creating a new exception class — this class is the module's
 * complete error vocabulary.
 */
class ReviewException extends ApiException
{
    public static function eventNotFound(): self
    {
        return new self('Event not found', 404);
    }

    public static function notBooked(): self
    {
        return new self('You can only review events you have booked', 403);
    }

    public static function alreadyReviewed(): self
    {
        return new self('You have already reviewed this event', 400);
    }

    public static function notFound(): self
    {
        return new self('Review not found', 404);
    }

    public static function unauthorized(): self
    {
        return new self('Unauthorized', 403);
    }
}
