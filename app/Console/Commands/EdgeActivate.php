<?php

namespace App\Console\Commands;

use App\Services\Edge\EdgeEnvironment;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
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

        EdgeEnvironment::connect($response->json(), $cloud);

        $this->info("PC ini terhubung sebagai PC cabang {$response->json('branch_name')} ({$response->json('branch_code')}). Data klinik mulai disalin pada sinkron berikutnya.");

        return self::SUCCESS;
    }
}
