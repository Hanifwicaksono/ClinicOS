<?php

namespace App\Services\Edge;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Process;

/**
 * Edge side: stores the node identity the cloud handed out in this PC's .env.
 */
class EdgeEnvironment
{
    /**
     * Turn the cloud's reply (activation code or owner login) into the PC's identity.
     *
     * @param  array{node_key: string, node_secret: string, node_name: string, branch_code: string}  $identity
     */
    public static function connect(array $identity, string $cloudUrl): void
    {
        self::write([
            'EDGE_MODE' => 'true',
            'EDGE_NODE_NAME' => $identity['node_name'],
            'EDGE_NODE_KEY' => $identity['node_key'],
            'EDGE_NODE_SECRET' => $identity['node_secret'],
            'EDGE_BRANCH_CODE' => $identity['branch_code'],
            'EDGE_CLOUD_URL' => rtrim($cloudUrl, '/'),
        ]);
        Artisan::call('config:clear');

        // The scheduler, queue and Reverb keep the environment they started with and hand it to every command
        // they spawn (dotenv never overrides it), so they would keep signing with the old, empty node identity.
        if (PHP_OS_FAMILY === 'Windows') {
            Process::timeout(60)->run(['powershell', '-NoProfile', '-Command', 'Restart-Service ClinicOS-Scheduler, ClinicOS-Queue, ClinicOS-Reverb']);
        }
    }

    /**
     * Set keys in .env, replacing existing lines and appending missing ones.
     *
     * @param  array<string, string>  $values
     */
    public static function write(array $values): void
    {
        $path = app()->environmentFilePath();
        $content = is_file($path) ? (string) file_get_contents($path) : '';

        foreach ($values as $key => $value) {
            $line = $key.'='.(preg_match('/[\s#"]/', $value) ? '"'.str_replace('"', '\"', $value).'"' : $value);
            $pattern = '/^'.preg_quote($key, '/').'=.*$/m';
            $content = preg_match($pattern, $content) ? preg_replace_callback($pattern, fn (): string => $line, $content) : rtrim($content, "\n")."\n".$line."\n";
        }

        file_put_contents($path, $content);
    }
}
