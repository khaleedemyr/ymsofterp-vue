<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;

class PosOutletSyncKey extends Model
{
    protected $table = 'pos_outlet_sync_keys';

    protected $fillable = [
        'kode_outlet',
        'api_key_hash',
        'key_hint',
        'enabled',
        'generated_at',
        'updated_by',
    ];

    protected $casts = [
        'enabled' => 'boolean',
        'generated_at' => 'datetime',
    ];

    public static function normalizeKodeOutlet(?string $kode): string
    {
        return strtoupper(trim((string) $kode));
    }

    /**
     * @return array{plain: string, hint: string}
     */
    public static function generatePlainKey(): array
    {
        $plain = bin2hex(random_bytes(24));

        return [
            'plain' => $plain,
            'hint' => substr($plain, -4),
        ];
    }

    public function setPlainKey(string $plainKey): void
    {
        $this->api_key_hash = Hash::make($plainKey);
        $this->key_hint = substr($plainKey, -4);
        $this->generated_at = now();
    }

    public function matchesKey(?string $provided): bool
    {
        if ($provided === null || $provided === '' || empty($this->api_key_hash)) {
            return false;
        }

        return Hash::check($provided, $this->api_key_hash);
    }
}
