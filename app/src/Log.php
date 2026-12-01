<?php
declare(strict_types=1);

namespace App;

final class Log
{
    public static function error(string $message): void
    {
        self::write('ERROR', $message);
    }

    public static function info(string $message): void
    {
        self::write('INFO', $message);
    }

    private static function write(string $level, string $message): void
    {
        $dir = ERTOSQL_ROOT . '/storage/logs';
        if (!is_dir($dir) || !is_writable($dir)) {
            error_log('[ERtoSQL] ' . $level . ' ' . $message);
            return;
        }
        $file = $dir . '/app-' . date('Y-m') . '.log';
        @file_put_contents($file, '[' . date('Y-m-d H:i:s') . '] ' . $level . ' ' . $message . PHP_EOL, FILE_APPEND | LOCK_EX);
    }
}
