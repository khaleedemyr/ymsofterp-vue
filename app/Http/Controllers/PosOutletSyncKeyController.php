<?php

namespace App\Http\Controllers;

use App\Models\Outlet;
use App\Models\PosOutletSyncKey;
use Illuminate\Http\Request;
use Inertia\Inertia;

class PosOutletSyncKeyController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->input('search', ''));

        $outlets = Outlet::query()
            ->select(['id_outlet', 'nama_outlet', 'qr_code', 'status', 'lokasi'])
            ->where('status', 'A')
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($inner) use ($search) {
                    $inner->where('nama_outlet', 'like', "%{$search}%")
                        ->orWhere('qr_code', 'like', "%{$search}%")
                        ->orWhere('lokasi', 'like', "%{$search}%");
                });
            })
            ->orderBy('nama_outlet')
            ->get();

        $keys = PosOutletSyncKey::query()
            ->get()
            ->keyBy(fn (PosOutletSyncKey $row) => PosOutletSyncKey::normalizeKodeOutlet($row->kode_outlet));

        $rows = $outlets->map(function (Outlet $outlet) use ($keys) {
            $kode = PosOutletSyncKey::normalizeKodeOutlet($outlet->qr_code);
            $key = $kode !== '' ? ($keys->get($kode) ?: null) : null;

            return [
                'id_outlet' => $outlet->id_outlet,
                'nama_outlet' => $outlet->nama_outlet,
                'kode_outlet' => $kode,
                'lokasi' => $outlet->lokasi,
                'status' => $outlet->status,
                'enabled' => (bool) ($key?->enabled ?? false),
                'key_hint' => $key?->key_hint,
                'has_key' => ! empty($key?->api_key_hash),
                'generated_at' => $key?->generated_at?->toIso8601String(),
            ];
        })->filter(fn ($row) => $row['kode_outlet'] !== '')->values();

        return Inertia::render('PosOutletSyncKeys/Index', [
            'rows' => $rows,
            'filters' => [
                'search' => $search,
            ],
            'flash_plain_key' => $request->session()->pull('pos_sync_plain_key'),
            'flash_plain_kode' => $request->session()->pull('pos_sync_plain_kode'),
            'flash_action' => $request->session()->pull('pos_sync_flash_action'),
        ]);
    }

    public function generate(Request $request)
    {
        $data = $request->validate([
            'kode_outlet' => 'required|string|max:32',
            'enable' => 'sometimes|boolean',
        ]);

        $kode = PosOutletSyncKey::normalizeKodeOutlet($data['kode_outlet']);
        if ($kode === '') {
            return back()->withErrors(['kode_outlet' => 'kode_outlet tidak valid']);
        }

        $outletExists = Outlet::query()
            ->whereRaw('UPPER(TRIM(qr_code)) = ?', [$kode])
            ->exists();

        if (! $outletExists) {
            return back()->withErrors(['kode_outlet' => 'Outlet tidak ditemukan']);
        }

        $generated = PosOutletSyncKey::generatePlainKey();

        $row = PosOutletSyncKey::query()->firstOrNew(['kode_outlet' => $kode]);
        $row->setPlainKey($generated['plain']);
        $row->updated_by = $request->user()?->id;
        if ($request->has('enable')) {
            $row->enabled = $request->boolean('enable');
        } elseif (! $row->exists) {
            $row->enabled = false;
        }
        $row->save();

        $pending = $request->session()->get('pos_sync_pending_plains', []);
        $pending[$kode] = $generated['plain'];
        $request->session()->put('pos_sync_pending_plains', $pending);

        return redirect()
            ->route('pos-outlet-sync-keys.index')
            ->with('pos_sync_plain_key', $generated['plain'])
            ->with('pos_sync_plain_kode', $kode)
            ->with('pos_sync_flash_action', 'generated')
            ->with('success', "API key untuk {$kode} digenerate. Salin sekarang — tidak ditampilkan ulang.");
    }

    public function toggle(Request $request)
    {
        $data = $request->validate([
            'kode_outlet' => 'required|string|max:32',
            'enabled' => 'required|boolean',
        ]);

        $kode = PosOutletSyncKey::normalizeKodeOutlet($data['kode_outlet']);
        $row = PosOutletSyncKey::query()->where('kode_outlet', $kode)->first();

        if (! $row || empty($row->api_key_hash)) {
            return back()->withErrors([
                'enabled' => 'Generate key dulu sebelum mengaktifkan outlet ini.',
            ]);
        }

        $row->enabled = (bool) $data['enabled'];
        $row->updated_by = $request->user()?->id;
        $row->save();

        if ($row->enabled) {
            $pending = $request->session()->get('pos_sync_pending_plains', []);
            $plain = $pending[$kode] ?? null;
            if ($plain) {
                unset($pending[$kode]);
                $request->session()->put('pos_sync_pending_plains', $pending);

                return redirect()
                    ->route('pos-outlet-sync-keys.index')
                    ->with('pos_sync_plain_key', $plain)
                    ->with('pos_sync_plain_kode', $kode)
                    ->with('pos_sync_flash_action', 'activated')
                    ->with('success', "Key outlet {$kode} diaktifkan.");
            }

            return redirect()
                ->route('pos-outlet-sync-keys.index')
                ->with('success', "Key outlet {$kode} diaktifkan. Plaintext key tidak tersedia lagi — Rotate jika belum tersimpan di POS.");
        }

        return redirect()
            ->route('pos-outlet-sync-keys.index')
            ->with('success', "Key outlet {$kode} dinonaktifkan.");
    }
}
