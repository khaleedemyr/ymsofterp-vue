<?php

namespace App\Http\Middleware;

use App\Models\PosOutletSyncKey;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Protect POS → ERP mutate endpoints with per-outlet API keys.
 *
 * - No row / enabled=false → allow without key (gradual rollout).
 * - enabled=true → X-POS-API-KEY (or Bearer) must match that outlet's hash.
 * - Optional env POS_SYNC_API_KEY acts as master fallback when outlet key is required.
 * - Query-string api_key is NOT accepted (avoids access-log leaks).
 */
class PosSyncApiKey
{
    public function handle(Request $request, Closure $next): Response
    {
        $kodeOutlet = $this->resolveKodeOutlet($request);
        $provided = (string) (
            $request->header('X-POS-API-KEY')
            ?: $request->bearerToken()
            ?: ''
        );

        if ($kodeOutlet === '') {
            // Before any outlet is locked, keep old POS clients working.
            // Once at least one outlet is enabled, kode_outlet is mandatory (no omit-bypass).
            $anyEnabled = PosOutletSyncKey::query()->where('enabled', true)->exists();
            if ($anyEnabled) {
                \Log::warning('POS sync rejected: missing kode_outlet', [
                    'ip' => $request->ip(),
                    'path' => $request->path(),
                ]);

                return response()->json([
                    'success' => false,
                    'message' => 'kode_outlet is required',
                ], 400);
            }

            \Log::warning('POS sync without kode_outlet (pre-rollout allow)', [
                'ip' => $request->ip(),
                'path' => $request->path(),
            ]);

            return $next($request);
        }

        $row = PosOutletSyncKey::query()
            ->where('kode_outlet', $kodeOutlet)
            ->first();

        // Not enrolled or not enabled → open (rollout mode)
        if (! $row || ! $row->enabled) {
            return $next($request);
        }

        if ($provided === '') {
            \Log::warning('POS sync rejected: key required but missing', [
                'ip' => $request->ip(),
                'path' => $request->path(),
                'kode_outlet' => $kodeOutlet,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Unauthorized POS sync',
            ], 401);
        }

        $outletOk = $row->matchesKey($provided);
        $master = (string) config('services.pos_sync.api_key', '');
        $masterOk = $master !== '' && hash_equals($master, $provided);

        if (! $outletOk && ! $masterOk) {
            \Log::warning('POS sync rejected: invalid API key', [
                'ip' => $request->ip(),
                'path' => $request->path(),
                'kode_outlet' => $kodeOutlet,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Unauthorized POS sync',
            ], 401);
        }

        return $next($request);
    }

    private function resolveKodeOutlet(Request $request): string
    {
        $candidates = [
            $request->input('kode_outlet'),
            $request->input('outlet_code'),
            $request->input('KodeOutlet'),
            $request->query('kode_outlet'),
            $request->query('outlet_code'),
            data_get($request->input('order'), 'kode_outlet'),
        ];

        foreach ($candidates as $value) {
            $normalized = PosOutletSyncKey::normalizeKodeOutlet(
                is_scalar($value) ? (string) $value : null
            );
            if ($normalized !== '') {
                return $normalized;
            }
        }

        return '';
    }
}
