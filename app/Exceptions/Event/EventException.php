<?php

namespace App\Exceptions\Event;

use App\Exceptions\ApiException;

/**
 * Single exception class for every domain error in the Event module.
 *
 * Each named constructor documents one failure case. Add a new one here
 * instead of creating a new exception class.
 */
class EventException extends ApiException
{
    public static function notFound(): self
    {
        return new self('Event not found', 404);
    }

    public static function unauthenticated(): self
    {
        return new self('Unauthorized', 401);
    }

    public static function forbidden(): self
    {
        return new self('Unauthorized. You do not own this event.', 403);
    }
}
