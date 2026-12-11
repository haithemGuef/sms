<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\DataRetentionRule;
use App\Models\Person;
use App\Models\Role;
use App\Models\UserRole;
use App\School\Auditor;
use App\School\Save;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AccountController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'preferred_name' => ['required', 'string', 'max:255'],
            'login_name' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:8'],
            'account_status' => ['required', 'in:pending,active,disabled'],
            'role_id' => ['nullable', 'exists:role,role_id'],
        ]);

        Save::run(function () use ($data) {
            $person = Person::query()->create([
                'person_id' => (string) Str::uuid(),
                'preferred_name' => $data['preferred_name'],
            ]);
            $account = Account::query()->create([
                'account_id' => (string) Str::uuid(),
                'person_id' => $person->person_id,
                'login_name' => strtolower($data['login_name']),
                'credential_reference' => Hash::make($data['password']),
                'account_status' => $data['account_status'],
            ]);
            if (! empty($data['role_id'])) {
                $this->assign($account, $data['role_id']);
            }
        });

        return back()->with('status', 'Account created. The password is stored as a secret and is not shown again.');
    }

    public function status(Request $request)
    {
        $data = $request->validate([
            'account_id' => ['required', 'exists:account,account_id'],
            'account_status' => ['required', 'in:pending,active,disabled'],
        ]);

        $account = Account::query()->findOrFail($data['account_id']);
        $payload = ['account_status' => $data['account_status']];
        if ($data['account_status'] !== 'active') {
            $payload['session_generation'] = (int) $account->session_generation + 1;
        }
        $account->update($payload);
        Auditor::write('iam.account.manage', 'account', $account->account_id, $data['account_status']);

        if ($data['account_status'] !== 'active') {
            Auditor::endSessions($account->account_id);
        }

        return back()->with('status', 'Account status saved. A deactivated account loses its session on the next request.');
    }

    public function assignRole(Request $request)
    {
        $data = $request->validate([
            'account_id' => ['required', 'exists:account,account_id'],
            'role_id' => ['required', 'exists:role,role_id'],
        ]);

        Save::run(function () use ($data) {
            $this->assign(Account::query()->findOrFail($data['account_id']), $data['role_id']);
        });

        return back()->with('status', 'Role assigned. One account can hold more than one role.');
    }

    public function removeRole(Request $request)
    {
        $data = $request->validate([
            'account_id' => ['required', 'exists:account,account_id'],
            'role_id' => ['required', 'exists:role,role_id'],
        ]);

        $updated = UserRole::query()
            ->where('account_id', $data['account_id'])
            ->where('role_id', $data['role_id'])
            ->whereNull('revoked_at')
            ->update(['revoked_at' => now()]);

        if ($updated === 0) {
            throw ValidationException::withMessages(['form' => 'That role is not currently assigned.']);
        }

        Auditor::write('iam.role.assign', 'account', $data['account_id'], 'revoked '.Role::query()->find($data['role_id'])->role_name);

        return back()->with('status', 'Role removed.');
    }

    public function saveRetention(Request $request)
    {
        $data = $request->validate([
            'rule_id' => ['required', 'exists:data_retention_rule,rule_id'],
            'retention_period' => ['nullable', 'string', 'max:64'],
            'policy_reference' => ['nullable', 'string', 'max:255'],
            'effective_from' => ['nullable', 'date'],
            'expiry_action' => ['nullable', 'in:archive,delete'],
            'legal_hold' => ['nullable', 'boolean'],
            'status' => ['required', 'in:draft,active'],
        ]);

        if ($data['status'] === 'active' && (empty($data['policy_reference']) || empty($data['effective_from']))) {
            throw ValidationException::withMessages([
                'form' => 'An active retention rule needs a policy reference and an effective date.',
            ]);
        }

        DataRetentionRule::query()->findOrFail($data['rule_id'])->update([
            'retention_period' => $data['retention_period'] ?: null,
            'policy_reference' => $data['policy_reference'] ?: null,
            'effective_from' => $data['effective_from'] ?: null,
            'expiry_action' => $data['expiry_action'] ?: null,
            'legal_hold' => $request->boolean('legal_hold'),
            'status' => $data['status'],
        ]);

        $note = config('sms.official_retention')
            ? 'Retention rule saved.'
            : 'Retention rule saved. Sample periods are not legal durations.';

        return back()->with('status', $note);
    }

    private function assign(Account $account, string $roleId): void
    {
        UserRole::query()->create([
            'user_role_id' => (string) Str::uuid(),
            'account_id' => $account->account_id,
            'role_id' => $roleId,
            'assigned_at' => now(),
        ]);
        Auditor::write('iam.role.assign', 'account', $account->account_id, 'assigned '.Role::query()->find($roleId)->role_name);
    }
}
