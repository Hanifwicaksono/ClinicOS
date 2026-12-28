<?php

namespace App\Http\Controllers\Edge;

use App\Http\Controllers\Controller;
use App\Services\Edge\EdgeEnvironment;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Edge side: "Hubungkan PC ini". The owner's login goes straight to the cloud and is never stored here;
 * only the cloud's short-lived token and branch list are kept in the session until a branch is picked.
 */
class EdgeConnectPageController extends Controller
{
    private const SESSION_KEY = 'edge_connect';

    public function show(Request $request): View|RedirectResponse
    {
        $this->ensureUnconnectedEdge();

        return view('edge.connect', ['cloudUrl' => config('edge.cloud_url'), 'pending' => $request->session()->get(self::SESSION_KEY)]);
    }

    public function login(Request $request): RedirectResponse
    {
        $this->ensureUnconnectedEdge();
        $credentials = $request->validate(['email' => ['required', 'string', 'email', 'max:255'], 'password' => ['required', 'string', 'max:255']]);
        $response = $this->cloud('/edge-sync/connect/branches', $credentials, 'email');
        $request->session()->put(self::SESSION_KEY, $response->json());

        return redirect()->route('edge.connect.show');
    }

    public function connect(Request $request): RedirectResponse
    {
        $this->ensureUnconnectedEdge();
        $pending = $request->session()->get(self::SESSION_KEY);
        abort_if($pending === null, 419);
        $validated = $request->validate(['branch_id' => ['required', 'integer'], 'replace' => ['sometimes', 'boolean']]);

        $response = $this->cloud('/edge-sync/connect', [
            'token' => $pending['token'],
            'branch_id' => (int) $validated['branch_id'],
            'name' => gethostname() ?: 'PC cabang',
            'replace' => (bool) ($validated['replace'] ?? false),
        ], 'branch_id');

        EdgeEnvironment::connect($response->json(), config('edge.cloud_url'));
        $request->session()->forget(self::SESSION_KEY);

        return redirect()->route('admin.login')->with('status', 'PC ini terhubung sebagai PC cabang '.$response->json('branch_name').'. Data klinik mulai disalin; biarkan PC menyala.');
    }

    public function cancel(Request $request): RedirectResponse
    {
        $request->session()->forget(self::SESSION_KEY);

        return redirect()->route('edge.connect.show');
    }

    /** Only a branch PC without an identity has a cloud to connect to; a connected PC or the cloud itself gets no page. */
    private function ensureUnconnectedEdge(): void
    {
        abort_unless(config('edge.enabled') && blank(config('edge.node_key')), 404);
    }

    /** @param  array<string, mixed>  $payload */
    private function cloud(string $path, array $payload, string $errorField): Response
    {
        $cloud = (string) config('edge.cloud_url');
        $host = parse_url($cloud, PHP_URL_HOST);

        // The owner's password must not cross the internet unencrypted; plain http only for a cloud on this machine (local testing).
        if (! str_starts_with($cloud, 'https://') && ! in_array($host, ['localhost', '127.0.0.1'], true)) {
            throw ValidationException::withMessages([$errorField => 'Alamat cloud di PC ini belum benar (harus https). Jalankan ulang installer.']);
        }

        try {
            $response = Http::timeout(30)->acceptJson()->post($cloud.$path, $payload);
        } catch (ConnectionException $exception) {
            report($exception);

            throw ValidationException::withMessages([$errorField => 'Tidak bisa menghubungi cloud. Pastikan PC ini tersambung ke internet lalu coba lagi.']);
        }

        if ($response->status() === 409) {
            throw ValidationException::withMessages(['replace' => $response->json('message')]);
        }

        if (! $response->successful()) {
            throw ValidationException::withMessages([$errorField => $response->json('message') ?? 'Cloud menolak permintaan (HTTP '.$response->status().').']);
        }

        return $response;
    }
}
