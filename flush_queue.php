<?php
// flush_queue.php
require_once 'config.php';

if (!file_exists(TELEGRAM_QUEUE_FILE)) {
    exit(0);
}

$fp = fopen(TELEGRAM_QUEUE_FILE, 'c+');
if (!$fp) {
    exit(1);
}

if (!flock($fp, LOCK_EX)) {
    fclose($fp);
    exit(1);
}

$remaining = [];
while (($line = fgets($fp)) !== false) {
    $item = json_decode(trim($line), true);
    if (!is_array($item) || empty($item['message'])) {
        continue;
    }

    if (sendToTelegram($item['message'])) {
        usleep(350000); // ~2.8 messages/sec pacing
    } else {
        $remaining[] = $line;
    }
}

ftruncate($fp, 0);
rewind($fp);
if (!empty($remaining)) {
    fwrite($fp, implode('', $remaining));
}

fflush($fp);
flock($fp, LOCK_UN);
fclose($fp);
