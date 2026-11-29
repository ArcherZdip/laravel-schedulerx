<?php

namespace Archerzdip\Schedulerx\Support;

use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;

class NonceStore
{
    /**
     * 首次见到该 nonce 返回 true；重复（重放）返回 false。
     *
     * @param string $appId
     * @param string $nonce
     * @param int    $ttl 秒
     * @return bool
     */
    public function remember($appId, $nonce, $ttl)
    {
        if ($ttl <= 0) {
            return true;
        }

        // 传 DateTimeInterface 而非整数：5.4 的 Cache TTL 单位是分钟，5.8+ 是秒
        return Cache::add(
            'schedulerx:nonce:' . $appId . ':' . $nonce,
            1,
            Carbon::now()->addSeconds($ttl)
        );
    }
}