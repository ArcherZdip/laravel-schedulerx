<?php

namespace Archerzdip\Schedulerx\Exceptions;

use RuntimeException;

class InvalidSignatureException extends RuntimeException
{
    /** @var string */
    private $reason;

    public function __construct($message, $reason = 'invalid_signature')
    {
        parent::__construct($message);
        $this->reason = (string) $reason;
    }

    public function reason()
    {
        return $this->reason;
    }

    public function render($request)
    {
        return response()->json([
            'success' => false,
            'error'   => $this->getMessage(),
            'reason'  => $this->reason,
        ], 401);
    }
}