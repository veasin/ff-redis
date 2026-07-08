<?php
// bootstrap.php — ff-redis ext 自注册
use function ff\container;

container('^#ext.queue.redis', \ff\queue\redis(...));
container('^#ext.cache.redis', \ff\cache\redis(...));
