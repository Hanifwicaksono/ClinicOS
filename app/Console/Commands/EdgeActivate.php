<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;

#[Signature('edge:activate {code : Kode pasang PC dari halaman Cabang di cloud, mis. ABCD-2345} {--cloud= : Alamat cloud, mis. https://clinicos.id} {--name=PC Cabang : Nama PC ini}')]
#[Description('Hubungkan PC ini sebagai PC cabang: tukar kode aktivasi dengan identitas Edge Node dan tulis ke .env.')]
class EdgeActivate extends Command
{
    public function handle(): int
    {
        $cloud = rtrim((string) ($this->option('cloud') ?: config('edge.cloud_url')), '/');

        if (! preg_match('#^https?://#', $cloud)) {
            $this->error('Isi alamat cloud dengan --cloud=https://...');

            return self::FAILURE;
        }

        try {
            $response = Http::timeout(30)->acceptJson()->post($cloud.'/edge-sync/activate', [
                'code' => (string) $this->argument('code'),
                'name' => (string) $this->option('name'),
            ]);
        } catch (ConnectionException) {
            $this->error("Tidak bisa menghubungi {$cloud}. Periksa internet PC ini lalu coba lagi.");

            return self::FAILURE;
        }

        if (! $response->successful()) {
            $this->error($response->json('message') ?? "Cloud membalas HTTP {$response->status()}.");

            return self::FAILURE;
        }

        $this->writeEnvironment([
            'EDGE_MODE' => 'true',
            'EDGE_NODE_NAME' => $response->json('node_name'),
            'EDGE_NODE_KEY' => $response->json('node_key'),
            'EDGE_NODE_SECRET' => $response->json('node_secret'),
            'EDGE_BRANCH_CODE' => $response->json('branch_code'),
            'EDGE_CLOUD_URL' => $cloud,
        ]);
        Artisan::call('config:clear');

        $this->info("PC ini terhubung sebagai PC cabang {$response->json('branch_name')} ({$response->json('branch_code')}). Data klinik mulai disalin pada sinkron berikutnya.");

        return self::SUCCESS;
    }

    /**
     * Set keys in .env, replacing existing lines and appending missing ones.
     *
     * @param  array<string, string>  $values
     */
    private function writeEnvironment(array $values): void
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
