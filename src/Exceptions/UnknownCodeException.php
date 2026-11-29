<?php

namespace Archerzdip\Schedulerx\Exceptions;

use RuntimeException;

class UnknownCodeException extends RuntimeException
{
    public function render($request)
    {
        return response()->json([
            'success' => false,
            'error'   => $this->getMessage(),
            'reason'  => 'unknown_code',
        ], 404);
    }
}