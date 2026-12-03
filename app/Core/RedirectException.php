<?php
declare(strict_types=1);

namespace App\Core;

use RuntimeException;

/** Thrown by middleware to short-circuit with a redirect. */
final class RedirectException extends RuntimeException
{
    public string $to;

    public function __construct(string $to)
    {
        $this->to = $to;
        parent::__construct('redirect');
    }
}
