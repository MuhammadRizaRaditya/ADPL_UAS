<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class AuditService
{
    public static function log_audit(string $aksi, Model $record, array $nilaiLama = [], array $nilaiBaru = []): AuditLog
    {
        return AuditLog::create([
            'user_id' => Auth::id(),
            'action' => $aksi,
            'auditable_type' => $record->getTable(),
            'auditable_id' => $record->getKey(),
            'old_values' => $nilaiLama,
            'new_values' => $nilaiBaru,
            'ip_address' => request()->ip(),
        ]);
    }
}
