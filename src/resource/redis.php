<?php
declare(strict_types=1);
namespace ff\resource;

use function ff\container;

function redis(?string $name = 'default'): ?\Redis{
    static $pool = [];
    static $failed = [];
    static $lastUsed = [];
    static $ttl = null;
    if($name === null){
        $pool = []; $failed = []; $lastUsed = [];
        return null;
    }
    $ttl ??= container('#resource.redis.ttl') ?? 0;
    if(isset($failed[$name]) && time() - $failed[$name] < 1) return null;
    if(isset($pool[$name])){
        if($ttl <= 0 || time() - ($lastUsed[$name] ?? 0) < $ttl) return $pool[$name];
        try{ $pool[$name]->ping(); $lastUsed[$name] = time(); return $pool[$name]; }
        catch(\Exception $e){ unset($pool[$name]); }
    }
    $config = container("#redis.{$name}") ?? [];
    if(empty($config)) $config = ['host' => '127.0.0.1', 'port' => 6379];
    try{
        $factory = container('#resource/redis:');
        if($factory){ $pool[$name] = $factory($config); }
        else{
            $c = new \Redis();
            $c->connect($config['host'], $config['port'] ?? 6379, $config['timeout'] ?? 0.0);
            if(isset($config['password'])) $c->auth($config['password']);
            if(isset($config['database'])) $c->select((int)$config['database']);
            $pool[$name] = $c;
        }
        $lastUsed[$name] = time();
        unset($failed[$name]);
        return $pool[$name];
    }catch(\Exception $e){
        $failed[$name] = time();
        return null;
    }
}
