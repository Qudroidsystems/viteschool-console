<?php

namespace App\Services;

/** A portal that could not be used, with a sentence to show and whether it answered at all. */
class PortalException extends \RuntimeException
{
    public function __construct(string $message, public bool $reached = true)
    {
        parent::__construct($message);
    }
}
