<?php

namespace App\School;

use App\Models\Account;
use App\Models\AuditEvent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Auditor
{
    public static function write(string $action, string $targetType, ?string $targetId, string $outcome): void
    {
        AuditEvent::query()->create([
            'event_id' => (string) Str::uuid(),
            'occurred_at' => now(),
            'actor_account_id' => self::account()->account_id,
            'action_code' => $action,
            'target_type' => $targetType,
            'target_id' => $targetId,
            'outcome' => $outcome,
        ]);
    }

    public static function account(): Account
    {
        return request()->attributes->get('smsAccount');
    }

    public static function endSessions(string $accountId): void
    {
        if (config('session.driver') !== 'database') {
            return;
        }

        $table = config('session.table', 'sessions');
        foreach (DB::table($table)->select('id', 'payload')->get() as $row) {
            $decoded = base64_decode((string) $row->payload, true);
            if ($decoded !== false && str_contains($decoded, $accountId)) {
                DB::table($table)->where('id', $row->id)->delete();
            }
        }
    }
}
