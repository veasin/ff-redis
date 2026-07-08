<?php
include __DIR__ . "/../vendor/autoload.php";

use function ff\{container, test};
use function ff\cache\redis;

// 真实 Redis CRUD 测试
container('#redis.default', ['host' => '127.0.0.1', 'port' => 6379]);

$pfx = 'ff_test_' . getmypid() . ':';

test('写入并读取', function() use ($pfx){
	redis($pfx . 'k1', 'hello');
	return redis($pfx . 'k1');
}, 'hello');

test('写入并读取整数', function() use ($pfx){
	redis($pfx . 'k2', 42);
	return redis($pfx . 'k2');
}, 42);

test('写入并读取数组', function() use ($pfx){
	redis($pfx . 'k3', ['a' => 1, 'b' => 2]);
	return redis($pfx . 'k3');
}, ['a' => 1, 'b' => 2]);

test('删除', function() use ($pfx){
	redis($pfx . 'k_del', 'to_delete');
	redis($pfx . 'k_del', null);
	return redis($pfx . 'k_del');
}, null);

test('批量读', function() use ($pfx){
	redis($pfx . 'b1', 'v1');
	redis($pfx . 'b2', 'v2');
	return redis([$pfx . 'b1', $pfx . 'b2']);
}, [$pfx . 'b1' => 'v1', $pfx . 'b2' => 'v2']);

test('批量写', function() use ($pfx){
	redis([$pfx . 'bw1' => 'x', $pfx . 'bw2' => 'y']);
	return redis([$pfx . 'bw1', $pfx . 'bw2']);
}, [$pfx . 'bw1' => 'x', $pfx . 'bw2' => 'y']);

test('无参返回 null', function(){
	return redis();
}, null);

test('不存在key返回 null', function() use ($pfx){
	return redis($pfx . 'nonexistent_' . uniqid());
}, null);

test();

// 清理
$clean = new \Redis();
$clean->connect('127.0.0.1', 6379);
$keys = $clean->keys($pfx . '*');
foreach($keys ?? [] as $k) $clean->del($k);
