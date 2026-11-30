<?php
declare(strict_types=1);

namespace App\Core;

use RuntimeException;

/** An error that maps to an HTTP status and a stable JSON error code. */
class HttpException extends RuntimeException
{
    /** @param array<string,string|array> $fields */
    public function __construct(
        public readonly int $status,
        public readonly string $errorCode,
        string $message,
        public readonly array $fields = []
    ) {
        parent::__construct($message, $status);
    }

    public static function badRequest(string $m = 'Malformed request.'): self { return new self(400, 'bad_request', $m); }
    public static function unauthenticated(string $m = 'Please sign in to continue.'): self { return new self(401, 'unauthenticated', $m); }
    public static function forbidden(string $m = 'You do not have permission to perform this action.'): self { return new self(403, 'forbidden', $m); }
    public static function notFound(string $m = 'The requested resource is not available.'): self { return new self(404, 'not_found', $m); }
    public static function conflict(string $m): self { return new self(409, 'conflict', $m); }
    public static function invalid(array $fields, string $m = 'Some fields are invalid.'): self { return new self(422, 'invalid_input', $m, $fields); }
}
