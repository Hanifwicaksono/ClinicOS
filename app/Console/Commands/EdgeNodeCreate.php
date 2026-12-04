<?php

namespace App\Console\Commands;

use App\Models\Clinic;
use App\Models\EdgeNode;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

#[Signature('edge:node-create {clinic : ID atau slug klinik} {name : Nama Edge Node, mis. "PC Resepsionis"}')]
#[Description('Daftarkan Edge Node di cloud dan tampilkan kredensial untuk .env Edge Node.')]
class EdgeNodeCreate extends Command
{
    public function handle(): int
    {
        $clinicArgument = (string) $this->argument('clinic');
        $clinic = Clinic::query()->where('slug', $clinicArgument)
            ->when(ctype_digit($clinicArgument), fn ($query) => $query->orWhere('id', (int) $clinicArgument))
            ->first();

        if ($clinic === null) {
            $this->error('Klinik tidak ditemukan.');

            return self::FAILURE;
        }

        $secret = Str::random(64);
        $node = EdgeNode::query()->create([
            'clinic_id' => $clinic->id,
            'name' => (string) $this->argument('name'),
            'node_key' => 'edge_'.Str::lower(Str::random(24)),
            'secret' => $secret,
        ]);

        $this->info("Edge Node \"{$node->name}\" terdaftar untuk {$clinic->name}.");
        $this->line('Salin ke .env di mesin Edge Node (secret hanya ditampilkan sekali):');
        $this->line('EDGE_MODE=true');
        $this->line('EDGE_NODE_NAME="'.$node->name.'"');
        $this->line('EDGE_NODE_KEY='.$node->node_key);
        $this->line('EDGE_NODE_SECRET='.$secret);
        $this->line('EDGE_CLOUD_URL='.config('app.url'));

        return self::SUCCESS;
    }
}
