<?php

namespace App\Console\Commands;

use App\Services\Edge\EdgeState;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;

#[Signature('edge:backup')]
#[Description('Cadangkan database PC cabang ke storage/app/edge-backups (dijalankan scheduler tiap malam, 7 terakhir disimpan).')]
class EdgeBackup extends Command
{
    public const KEEP = 7;

    public function handle(): int
    {
        $connection = config('database.connections.'.config('database.default'));
        $directory = storage_path('app/edge-backups');
        File::ensureDirectoryExists($directory);
        $dump = $directory.'/clinicos-'.now()->format('Ymd-His').'.sql';

        $result = Process::timeout(1800)
            ->env(['MYSQL_PWD' => (string) ($connection['password'] ?? '')])
            ->run([
                config('edge.mysqldump'), '--host='.$connection['host'], '--port='.$connection['port'], '--user='.$connection['username'],
                '--single-transaction', '--routines', '--result-file='.$dump, $connection['database'],
            ]);

        if (! $result->successful() || ! is_file($dump)) {
            File::delete($dump);
            EdgeState::put('backup_error', trim($result->errorOutput()) ?: 'mysqldump gagal.');
            $this->error('Cadangan gagal: '.trim($result->errorOutput()));

            return self::FAILURE;
        }

        $this->compress($dump);
        $this->prune($directory);
        EdgeState::put('last_backup_at', now()->toIso8601String());
        EdgeState::put('backup_error', null);
        $this->info("Cadangan tersimpan: {$dump}.gz");

        return self::SUCCESS;
    }

    /** Streams in chunks, so a large clinic database never has to fit in memory. */
    private function compress(string $path): void
    {
        $in = fopen($path, 'rb');
        $out = gzopen($path.'.gz', 'wb6');

        while (! feof($in)) {
            gzwrite($out, (string) fread($in, 1024 * 1024));
        }

        fclose($in);
        gzclose($out);
        File::delete($path);
    }

    private function prune(string $directory): void
    {
        collect(File::glob($directory.'/clinicos-*.sql.gz'))->sortDesc()->slice(self::KEEP)->each(fn (string $old) => File::delete($old));
    }
}
