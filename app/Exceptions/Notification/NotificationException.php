<?php

namespace App\Exceptions\Notification;

use App\Exceptions\ApiException;

/**
 * Single exception class for every domain error in the Notification module.
 *
 * Each named constructor documents one failure case. Add a new one here
 * instead of creating a new exception class — this class is the module's
 * complete error vocabulary.
 */
class NotificationException extends ApiException
{
    public static function notFound(): self
    {
        return new self('Notification not found', 404);
    }
}
