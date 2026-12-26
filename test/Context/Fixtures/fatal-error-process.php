<?php declare(strict_types=1);

use Amp\Sync\Channel;

return function (Channel $channel): string {
    $channel->send('before');

    ini_set('display_errors', '0');
    ini_set('log_errors', '0');
    ini_set('memory_limit', '64M');

    return str_repeat('x', 128 * 1024 * 1024);
};
