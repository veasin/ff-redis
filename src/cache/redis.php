<?php
declare(strict_types=1);
namespace ff\cache;

use function ff\container;

function redis(string|array|null $key = null, mixed $value = null, string|int|array $set = [], bool|int|string|array $middleware = false): mixed{
    if(!is_bool($middleware)) [$middleware, $set] = [true, $middleware];
    if(is_int($set)) $set = ['ttl' => $set];
    if(is_string($set)) $set = ['config' => $set];
    if(isset($set['config'])) $set = [...(container("#redis.{$set['config']}") ?? []), ...$set];
    if($middleware) return function($next) use ($key, $set, $value){
        if(!is_string($key)) return $next();
        $prefix = $set['prefix'] ?? '';
        $k = $prefix . $key;
        $v = redis($k);
        if(null !== $v) return $v;
        $v = $next() ?? $value;
        if(null !== $v) redis($k, $v, $set);
        return $v;
    };
    $configName = $set['config'] ?? 'default';
    $conn = \ff\resource\redis($configName);
    if(!$conn) return null;
    $prefix = $set['prefix'] ?? '';
    return match (func_num_args()) {
        0 => null,
        1 => match (true) {
            null === $key => $conn->flushAll(),
            is_string($key) => ($v = $conn->get($prefix . $key)) !== false ? unserialize($v) : null,
            array_is_list($key) => array_combine($key, array_map(fn($k) => ($v = $conn->get($prefix . $k)) !== false ? unserialize($v) : null, $key)),
            default => (array_walk($key, fn($v, $k) => $conn->set($prefix . $k, serialize($v))) ? null : null),
        },
        2 => null === $value ? $conn->del($prefix . $key) : $conn->set($prefix . $key, serialize($value)),
        default => $conn->setex($prefix . $key, $set['ttl'] ?? 0, serialize($value)),
    };
}
