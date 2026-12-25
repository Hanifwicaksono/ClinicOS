<?php

namespace App\Services\Edge;

use App\Models\EdgeNode;
use App\Models\User;

/**
 * Cloud side: is this staff member sitting on the WiFi of a branch that has its own PC?
 * Same public IP as the branch PC's last report means the same internet connection.
 */
class BranchPcFinder
{
    /** @return array{branch: string, url: string}|null */
    public function forStaff(?User $user, string $ip): ?array
    {
        if (config('edge.enabled') || $user?->clinic_id === null || ! $user->hasAnyRole(['Clinic Admin', 'Receptionist', 'Doctor'])) {
            return null;
        }

        $node = EdgeNode::query()->with('branch')
            ->where('clinic_id', $user->clinic_id)
            ->where('is_active', true)
            ->where('public_ip', $ip)
            ->where('last_seen_at', '>=', now()->subMinutes(BranchOfflineStatus::QUIET_MINUTES))
            ->get()
            ->first(fn (EdgeNode $node): bool => $user->worksAtBranch($node->clinic_branch_id) && filled($node->status['lan_urls'] ?? []));

        return $node === null ? null : ['branch' => $node->branch->name, 'url' => $node->status['lan_urls'][0]];
    }
}
