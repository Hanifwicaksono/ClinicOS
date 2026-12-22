<?php

namespace App\Console\Commands;

use App\Models\Clinic;
use App\Models\ClinicBranch;
use App\Services\Edge\EdgeNodeRegistrar;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;

#[Signature('edge:node-create {clinic : ID atau slug klinik} {name : Nama Edge Node, mis. "PC Resepsionis"} {--branch= : Kode (C1), slug, atau ID cabang; boleh kosong bila klinik hanya punya satu cabang}')]
#[Description('Daftarkan Edge Node untuk satu cabang di cloud dan tampilkan kredensial untuk .env Edge Node.')]
class EdgeNodeCreate extends Command
{
    public function handle(EdgeNodeRegistrar $registrar): int
    {
        $clinicArgument = (string) $this->argument('clinic');
        $clinic = Clinic::query()->where('slug', $clinicArgument)
            ->when(ctype_digit($clinicArgument), fn ($query) => $query->orWhere('id', (int) $clinicArgument))
            ->first();

        if ($clinic === null) {
            $this->error('Klinik tidak ditemukan.');

            return self::FAILURE;
        }

        $branch = $this->resolveBranch($clinic);

        if ($branch === null) {
            $this->error('Cabang tidak ditemukan. Pilih dengan --branch=KODE, mis. --branch=C1.');

            return self::FAILURE;
        }

        try {
            ['node' => $node, 'secret' => $secret] = $registrar->register($branch, (string) $this->argument('name'));
        } catch (ValidationException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info("Edge Node \"{$node->name}\" terdaftar untuk {$clinic->name}, {$branch->name} ({$branch->code}).");
        $this->line('Salin ke .env di mesin Edge Node (secret hanya ditampilkan sekali):');
        $this->line('EDGE_MODE=true');
        $this->line('EDGE_NODE_NAME="'.$node->name.'"');
        $this->line('EDGE_NODE_KEY='.$node->node_key);
        $this->line('EDGE_NODE_SECRET='.$secret);
        $this->line('EDGE_BRANCH_CODE='.$branch->code);
        $this->line('EDGE_CLOUD_URL='.config('app.url'));

        return self::SUCCESS;
    }

    private function resolveBranch(Clinic $clinic): ?ClinicBranch
    {
        $branches = ClinicBranch::query()->where('clinic_id', $clinic->id)->get();
        $option = $this->option('branch');

        if (blank($option)) {
            return $branches->count() === 1 ? $branches->first() : null;
        }

        return $branches->first(fn (ClinicBranch $branch): bool => strcasecmp($branch->code, $option) === 0
            || $branch->slug === $option
            || (string) $branch->id === $option);
    }
}
