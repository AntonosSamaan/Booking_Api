<?php

namespace App\Exceptions\Category;

use App\Exceptions\ApiException;

/**
 * Single exception class for every domain error in the Category module.
 */
class CategoryException extends ApiException
{
    public static function notFound(): self
    {
        return new self('Category not found', 404);
    }
}
