<?php

namespace App\Services;

use Illuminate\Support\Facades\Redis;

class QueueService
{
    public function __construct(protected string $queueName = 'order_processing')
    {
    }

    public function push(array $data): int
    {
        return Redis::rpush($this->queueName, json_encode($data, JSON_THROW_ON_ERROR));
    }

    public function pop(): ?array
    {
        $data = Redis::lpop($this->queueName);

        return $data ? json_decode($data, true, 512, JSON_THROW_ON_ERROR) : null;
    }

    public function size(): int
    {
        return Redis::llen($this->queueName);
    }
}
