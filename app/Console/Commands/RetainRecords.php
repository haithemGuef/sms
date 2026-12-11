<?php

namespace App\Console\Commands;

use App\Models\AuditEvent;
use App\Models\DataRetentionRule;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class RetainRecords extends Command
{
    protected $signature = 'sms:retain';

    protected $description = 'Archive or delete rows for active retention rules, skipping legal holds and sample periods';

    public function handle(): int
    {
        if (! config('sms.official_retention')) {
            $this->warn('Retention periods are still samples. No rows were archived or deleted.');

            return self::SUCCESS;
        }

        $rules = DataRetentionRule::query()->where('status', 'active')->get();
        foreach ($rules as $rule) {
            if ($rule->status !== 'active') {
                $this->line($rule->category.': skipped, the rule is not active.');
                continue;
            }
            if ($rule->legal_hold) {
                $this->line($rule->category.': skipped, legal hold.');
                continue;
            }
            if ($rule->effective_from === null || $rule->effective_from > now()->toDateString()) {
                $this->line($rule->category.': skipped, the effective date has not arrived.');
                continue;
            }
            if (! in_array($rule->category, ['attendance', 'finance', 'audit'], true)) {
                $this->line($rule->category.': skipped, no safe archive boundary is defined for this category.');
                continue;
            }
            if ($rule->retention_period === null || str_starts_with($rule->retention_period, 'sample:')) {
                $this->line($rule->category.': skipped, the period is not a legal duration.');
                continue;
            }
            if (! in_array($rule->expiry_action, ['archive', 'delete'], true)) {
                $this->line($rule->category.': skipped, no archive or delete action.');
                continue;
            }

            $cutoff = $this->cutoff($rule->retention_period);
            if ($cutoff === null) {
                $this->line($rule->category.': skipped, the period could not be read.');
                continue;
            }

            $rows = $this->rows($rule->category, $cutoff);
            if ($rule->expiry_action === 'archive') {
                $archive = 'retention-archive/'.$rule->category.'-'.now()->format('YmdHis').'.json';
                $written = Storage::put($archive, json_encode($rows));
                if ($written !== true || ! Storage::exists($archive) || Storage::size($archive) < 2) {
                    $this->error($rule->category.': archive failed. Source rows were left in place.');
                    continue;
                }
            }
            $this->remove($rule->category, $cutoff);
            AuditEvent::query()->create([
                'event_id' => (string) Str::uuid(),
                'occurred_at' => now(),
                'actor_account_id' => null,
                'action_code' => 'retention.'.$rule->expiry_action,
                'target_type' => 'data_retention_rule',
                'target_id' => $rule->rule_id,
                'outcome' => count($rows).' '.$rule->category.' rows',
            ]);
            $this->line($rule->category.': '.$rule->expiry_action.' '.count($rows).' rows.');
        }

        return self::SUCCESS;
    }

    private function cutoff(string $period): ?string
    {
        if (! preg_match('/(\d+)\s*-?\s*(year|month|day)/i', $period, $match)) {
            return null;
        }

        return now()->sub($match[2].'s', (int) $match[1])->toDateTimeString();
    }

    private function rows(string $category, string $cutoff): array
    {
        return match ($category) {
            'attendance' => DB::table('attendance_record')->where('lesson_start_snapshot', '<', $cutoff)->get()->all(),
            'finance' => DB::table('student_payment')->where('occurred_at', '<', substr($cutoff, 0, 10))->get()->all(),
            'audit' => DB::table('audit_event')->where('occurred_at', '<', $cutoff)->get()->all(),
            default => [],
        };
    }

    private function remove(string $category, string $cutoff): void
    {
        if ($category === 'attendance') {
            $ids = DB::table('attendance_record')->where('lesson_start_snapshot', '<', $cutoff)->pluck('record_id');
            DB::table('notification')->whereIn('attendance_record_id', $ids)->delete();
            DB::table('attendance_correction')->whereIn('record_id', $ids)->delete();
            DB::table('attendance_record')->whereIn('record_id', $ids)->delete();
            DB::table('school_entry_event')->where('occurred_at', '<', $cutoff)->delete();
        }
        if ($category === 'finance') {
            DB::table('student_payment')->where('occurred_at', '<', substr($cutoff, 0, 10))->delete();
        }
        if ($category === 'audit') {
            DB::table('audit_event')->where('occurred_at', '<', $cutoff)->where('action_code', 'not like', 'retention.%')->delete();
        }
    }
}
