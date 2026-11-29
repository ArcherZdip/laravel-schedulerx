<?php

namespace Archerzdip\Schedulerx\Data;

use Illuminate\Http\Request;
use Carbon\Carbon;

class DispatchPayload
{
    /** @var string */
    private $code;
    /** @var array */
    private $params;
    /** @var Carbon */
    private $triggeredAt;
    /** @var string */
    private $traceId;
    /** @var string */
    private $schedulerxInstanceId;
    /** @var string */
    private $appId;
    /** @var array */
    private $headers;
    /** @var string */
    private $rawBody;
    /** @var array */
    private $schedulerx;
    /** @var string */
    private $channel;

    public function __construct(
        $code,
        array $params,
        Carbon $triggeredAt,
        $traceId,
        $schedulerxInstanceId,
        $appId,
        array $headers,
        $rawBody,
        array $schedulerx = [],
        $channel = ''
    ) {
        $this->code = (string) $code;
        $this->params = $params;
        $this->triggeredAt = $triggeredAt;
        $this->traceId = (string) $traceId;
        $this->schedulerxInstanceId = (string) $schedulerxInstanceId;
        $this->appId = (string) $appId;
        $this->headers = $headers;
        $this->rawBody = (string) $rawBody;
        $this->schedulerx = $schedulerx;
        $this->channel = (string) $channel;
    }

    public static function fromRequest(Request $request)
    {
        $raw = (string) $request->getContent();
        $data = json_decode($raw, true);
        if (!is_array($data)) {
            $data = [];
        }

        $params = isset($data['params']) && is_array($data['params']) ? $data['params'] : [];

        $triggeredAt = Carbon::now();
        if (!empty($data['triggered_at'])) {
            try {
                $triggeredAt = Carbon::parse($data['triggered_at']);
            } catch (\Exception $e) {
                // 非法时间格式保持当前时间
            }
        }

        $headers = [];
        foreach ($request->headers->all() as $name => $values) {
            $headers[strtolower($name)] = is_array($values)
                ? (isset($values[0]) ? $values[0] : '')
                : (string) $values;
        }

        return new self(
            isset($data['code']) ? $data['code'] : '',
            $params,
            $triggeredAt,
            isset($data['trace_id']) ? $data['trace_id'] : $request->header('X-Trace-Id', ''),
            isset($data['schedulerx_instance_id']) ? $data['schedulerx_instance_id'] : '',
            $request->header('X-App-Id', ''),
            $headers,
            $raw,
            isset($data['schedulerx']) && is_array($data['schedulerx']) ? $data['schedulerx'] : [],
            isset($data['channel']) ? $data['channel'] : ''
        );
    }

    public function code()
    {
        return $this->code;
    }

    public function params()
    {
        return $this->params;
    }

    public function param($key, $default = null)
    {
        return array_key_exists($key, $this->params) ? $this->params[$key] : $default;
    }

    /**
     * @return Carbon
     */
    public function triggeredAt()
    {
        return $this->triggeredAt;
    }

    public function traceId()
    {
        return $this->traceId;
    }

    public function schedulerxInstanceId()
    {
        return $this->schedulerxInstanceId;
    }

    public function appId()
    {
        return $this->appId;
    }

    public function header($name, $default = null)
    {
        $key = strtolower((string) $name);

        return array_key_exists($key, $this->headers) ? $this->headers[$key] : $default;
    }

    public function rawBody()
    {
        return $this->rawBody;
    }

    public function schedulerx()
    {
        return $this->schedulerx;
    }

    public function channel()
    {
        return $this->channel;
    }
}