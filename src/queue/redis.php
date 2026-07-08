<?php
declare(strict_types=1);
namespace ff\queue;

use function ff\container;

function redis(string $_queue, mixed $message, ?array $config = null): mixed{
    $defaults = container('#queue/redis') ?? [];
    $config = array_merge($defaults, $config ?? []);
    $name = $config['config'] ?? 'default';
    $conn = \ff\resource\redis($name);
    if(!$conn) return null;
    $prefix = $config['prefix'] ?? '';
    if($message instanceof \Closure){
        $timeout = $config['timeout'] ?? 0;
        $result = $conn->brPop($prefix . $_queue, $timeout);
        if(!$result) return false;
        [$q, $raw] = $result;
        $msg = unserialize($raw);
        $ret = $message($msg);
        if($ret === true);
        elseif($ret === false) $conn->lPush($prefix . $_queue, $raw);
        elseif($ret === null);
        elseif(is_int($ret) && $ret > 0){ sleep($ret); $conn->lPush($prefix . $_queue, $raw); }
        return true;
    }
    return $conn->lPush($prefix . $_queue, serialize($message));
}
