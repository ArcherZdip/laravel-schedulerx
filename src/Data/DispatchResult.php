<?php

namespace Archerzdip\Schedulerx\Data;

class DispatchResult
{
    /** @var bool */
    private $success;
    /** @var string */
    private $message;
    /** @var mixed */
    private $data;

    public function __construct($success, $message = '', $data = null)
    {
        $this->success = (bool) $success;
        $this->message = (string) $message;
        $this->data = $data;
    }

    public static function ok($data = null, $message = 'ok')
    {
        return new self(true, $message, $data);
    }

    public static function fail($message, $data = null)
    {
        return new self(false, $message, $data);
    }

    public function success()
    {
        return $this->success;
    }

    public function message()
    {
        return $this->message;
    }

    public function data()
    {
        return $this->data;
    }
}