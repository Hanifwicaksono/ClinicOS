<?php

namespace App\Http\Controllers\Edge;

use App\Http\Controllers\Controller;
use App\Services\Edge\EdgeNodeRegistrar;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Endpoint cloud tempat installer PC cabang menukar kode aktivasi dengan identitas Edge Node. */
class EdgeActivationController extends Controller
{
    public function __invoke(Request $request, EdgeNodeRegistrar $registrar): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:20'],
            'name' => ['required', 'string', 'max:100'],
        ]);

        $registered = $registrar->activate($validated['code'], $validated['name']);

        if ($registered === null) {
            return response()->json(['message' => 'Kode aktivasi salah, sudah dipakai, atau kedaluwarsa. Minta kode baru dari admin klinik.'], 422);
        }

        return response()->json(EdgeNodeRegistrar::identity($registered));
    }
}
