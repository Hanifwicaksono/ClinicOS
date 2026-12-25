<?php

namespace App\Services\Edge;

use App\Models\ClinicBranch;
use App\Models\EdgeNode;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Cloud side of setting up a branch PC: one active node per branch, registered either by a technician on the
 * command line or by the installer trading a one-time activation code.
 */
class EdgeNodeRegistrar
{
    public const CODE_TTL_HOURS = 24;

    /** Letters and digits that cannot be mistaken for one another when read aloud or typed. */
    private const CODE_ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    /**
     * @return array{node: EdgeNode, secret: string}
     */
    public function register(ClinicBranch $branch, string $name): array
    {
        if (EdgeNode::query()->where('clinic_branch_id', $branch->id)->where('is_active', true)->exists()) {
            throw ValidationException::withMessages(['edge' => "Cabang {$branch->name} sudah punya PC cabang aktif. Cabut dulu PC yang lama."]);
        }

        $secret = Str::random(64);
        $node = EdgeNode::query()->create([
            'clinic_id' => $branch->clinic_id,
            'clinic_branch_id' => $branch->id,
            'name' => $name,
            'node_key' => 'edge_'.Str::lower(Str::random(24)),
            'secret' => $secret,
        ]);

        return ['node' => $node, 'secret' => $secret];
    }

    /** A new code replaces any unused one of the branch, so only the latest code handed out works. */
    public function issueCode(ClinicBranch $branch, User $actor): string
    {
        if (EdgeNode::query()->where('clinic_branch_id', $branch->id)->where('is_active', true)->exists()) {
            throw ValidationException::withMessages(['edge' => "Cabang {$branch->name} sudah punya PC cabang aktif. Cabut dulu PC yang lama."]);
        }

        $code = collect(range(1, 8))->map(fn (): string => self::CODE_ALPHABET[random_int(0, strlen(self::CODE_ALPHABET) - 1)])->implode('');
        $code = substr($code, 0, 4).'-'.substr($code, 4);

        DB::transaction(function () use ($branch, $actor, $code): void {
            DB::table('edge_activation_codes')->where('clinic_branch_id', $branch->id)->whereNull('used_at')->delete();
            DB::table('edge_activation_codes')->insert([
                'clinic_id' => $branch->clinic_id,
                'clinic_branch_id' => $branch->id,
                'code_hash' => self::hash($code),
                'expires_at' => now()->addHours(self::CODE_TTL_HOURS),
                'created_by_user_id' => $actor->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        return $code;
    }

    /**
     * Trade an unused, unexpired code for a new node; null when the code is not valid.
     *
     * @return array{node: EdgeNode, secret: string}|null
     */
    public function activate(string $code, string $name): ?array
    {
        return DB::transaction(function () use ($code, $name): ?array {
            $activation = DB::table('edge_activation_codes')->where('code_hash', self::hash($code))->lockForUpdate()->first();

            if ($activation === null || $activation->used_at !== null || now()->greaterThan($activation->expires_at)) {
                return null;
            }

            $registered = $this->register(ClinicBranch::query()->findOrFail($activation->clinic_branch_id), $name);
            DB::table('edge_activation_codes')->where('id', $activation->id)->update(['used_at' => now(), 'edge_node_id' => $registered['node']->id, 'updated_at' => now()]);

            return $registered;
        });
    }

    /**
     * What the cloud hands a newly registered PC; the secret is shown this once.
     *
     * @param  array{node: EdgeNode, secret: string}  $registered
     * @return array{node_key: string, node_secret: string, node_name: string, branch_code: string, branch_name: string, cloud_url: string}
     */
    public static function identity(array $registered): array
    {
        $node = $registered['node']->load('branch');

        return [
            'node_key' => $node->node_key,
            'node_secret' => $registered['secret'],
            'node_name' => $node->name,
            'branch_code' => $node->branch->code,
            'branch_name' => $node->branch->name,
            'cloud_url' => config('app.url'),
        ];
    }

    /** The PC can no longer push or pull; its local data stays on the PC until someone wipes it. */
    public function revoke(ClinicBranch $branch): int
    {
        return EdgeNode::query()->where('clinic_branch_id', $branch->id)->where('is_active', true)->update(['is_active' => false]);
    }

    private static function hash(string $code): string
    {
        return hash('sha256', strtoupper(str_replace(['-', ' '], '', $code)));
    }
}
