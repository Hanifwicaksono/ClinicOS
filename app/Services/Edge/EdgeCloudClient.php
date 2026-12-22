<?php

namespace App\Services\Edge;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Signed JSON requests from an Edge Node to the cloud, verified there by VerifyEdgeSignature.
 */
class EdgeCloudClient
{
    /**
     * Version of the sync format. Raise it when what travels changes incompatibly (a synced table, column or
     * endpoint); a node on another version is refused until it is updated, and keeps its changes meanwhile.
     */
    public const PROTOCOL = 1;

    /** @param array<string, mixed> $payload */
    public function post(string $path, array $payload): Response
    {
        $body = json_encode($payload, JSON_THROW_ON_ERROR);
        $timestamp = now()->getTimestamp();

        return Http::timeout(config('edge.http_timeout'))
            ->withHeaders([
                'Accept' => 'application/json',
                'X-Edge-Node' => (string) config('edge.node_key'),
                'X-Edge-Timestamp' => (string) $timestamp,
                'X-Edge-Signature' => EdgeSignature::sign((string) config('edge.node_secret'), $timestamp, $body),
                'X-Edge-Protocol' => (string) self::PROTOCOL,
            ])
            ->withBody($body, 'application/json')
            ->post(config('edge.cloud_url').$path);
    }
}
