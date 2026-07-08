<?php
include __DIR__ . "/../vendor/autoload.php";

use function ff\{container, test};
use function ff\queue\redis;

test('queue驱动函数存在', fn() => function_exists('ff\queue\redis'), true);

$pfx = 'ff_test_' . getmypid() . ':';
container('#redis.default', ['host' => '127.0.0.1', 'port' => 6379, 'prefix' => $pfx]);

// ========== 生产 ==========
test('Redis生产-字符串', function() use ($pfx){
	return is_int(redis('q1', 'hello'));
}, true);
test('Redis生产-数组', function() use ($pfx){
	return is_int(redis('q2', [1, 2, 3]));
}, true);

// ========== 生产 + 消费 ack ==========
test('Redis消费-ack', function() use ($pfx){
	redis('q3', 'msg-ack');
	$got = null;
	$r = redis('q3', function($m) use (&$got){ $got = $m; return true; });
	return $r === true && $got === 'msg-ack';
}, true);

// ========== 生产 + 消费 nack ==========
test('Redis消费-nack requeue', function() use ($pfx){
	redis('q4', 'nack-val');
	$r1 = redis('q4', fn($m) => false);
	$r2 = redis('q4', fn($m) => $m === 'nack-val');
	return $r1 === true && $r2 === true;
}, true);

// ========== 生产 + 消费 discard ==========
test('Redis消费-discard', function() use ($pfx){
	redis('q5', 'discard');
	$r1 = redis('q5', fn($m) => null);
	return $r1 === true;
}, true);

// ========== 生产 + 消费 retry ==========
test('Redis消费-retry', function() use ($pfx){
	redis('q6', 'retry');
	$r1 = redis('q6', fn($m) => 1);
	sleep(1);
	$r2 = redis('q6', fn($m) => $m === 'retry');
	return $r1 === true && $r2 === true;
}, true);

// ========== 空队列（未写过的队列） ==========
test('Redis空队列', function() use ($pfx){
	return redis('q_empty', fn($m) => true, ['timeout' => 1]);
}, false);

// ========== 清理 ==========
$clean = new \Redis();
$clean->connect('127.0.0.1', 6379);
$keys = $clean->keys($pfx . '*');
foreach($keys ?? [] as $k) $clean->del($k);

test();
