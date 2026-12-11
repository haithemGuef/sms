<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\Expense;
use App\Models\FinancialCorrectionRequest;
use App\Models\PayrollApproval;
use App\Models\PayrollPayment;
use App\Models\PayrollRecord;
use App\Models\Revenue;
use App\Models\SchoolBudget;
use App\Models\StudentFee;
use App\Models\StudentPayment;
use App\School\Auditor;
use App\School\Forms;
use App\School\Save;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class FinanceController extends Controller
{
    public function storeBudget(Request $request)
    {
        $data = $request->validate([
            'period' => ['required', 'string', 'max:64'],
            'amount' => ['required', 'numeric', 'min:0'],
        ]);

        SchoolBudget::query()->create([
            'budget_id' => (string) Str::uuid(),
            'period' => $data['period'],
            'amount' => $data['amount'],
        ]);

        return back()->with('status', $this->payrollNote('Budget recorded.'));
    }

    public function storeRevenue(Request $request)
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0'],
            'occurred_at' => ['required', 'date'],
            'category' => ['nullable', 'string', 'max:128'],
        ]);

        Revenue::query()->create([
            'revenue_id' => (string) Str::uuid(),
            'amount' => $data['amount'],
            'occurred_at' => $data['occurred_at'],
            'category' => $data['category'] ?: null,
        ]);

        return back()->with('status', 'Revenue recorded.');
    }

    public function storeExpense(Request $request)
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0'],
            'occurred_at' => ['required', 'date'],
            'category' => ['nullable', 'string', 'max:128'],
        ]);

        Expense::query()->create([
            'expense_id' => (string) Str::uuid(),
            'amount' => $data['amount'],
            'occurred_at' => $data['occurred_at'],
            'category' => $data['category'] ?: null,
        ]);

        return back()->with('status', 'Expense recorded.');
    }

    public function storeFee(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'gt:0'],
        ]);

        StudentFee::query()->create([
            'fee_id' => (string) Str::uuid(),
            'name' => $data['name'],
            'amount' => $data['amount'],
        ]);

        return back()->with('status', 'Fee configured. A payment can use only a configured fee.');
    }

    public function storePayment(Request $request)
    {
        $data = $request->validate([
            'student_id' => ['required', 'exists:student,profile_id'],
            'fee_id' => ['required', 'exists:student_fee,fee_id'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'method' => ['required', 'in:cash,bank_transfer'],
            'bank_reference' => ['nullable', 'string', 'max:128'],
            'occurred_at' => ['required', 'date'],
        ]);

        if ($data['method'] === 'bank_transfer' && empty($data['bank_reference'])) {
            throw ValidationException::withMessages(['form' => 'A bank transfer needs a bank reference. No payment gateway is used.']);
        }

        Save::run(fn () => StudentPayment::query()->create([
            'payment_id' => (string) Str::uuid(),
            'student_id' => $data['student_id'],
            'fee_id' => $data['fee_id'],
            'amount' => $data['amount'],
            'method' => $data['method'],
            'bank_reference' => $data['bank_reference'] ?: null,
            'occurred_at' => $data['occurred_at'],
            'recorded_by_account_id' => Auditor::account()->account_id,
        ]));

        return back()->with('status', 'Payment recorded as '.$data['method'].'.');
    }

    public function requestCorrection(Request $request)
    {
        $data = $request->validate([
            'student_payment_id' => ['required', 'exists:student_payment,payment_id'],
            'proposed_value' => ['required', 'numeric'],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $payment = StudentPayment::query()->findOrFail($data['student_payment_id']);

        Save::run(fn () => FinancialCorrectionRequest::query()->create([
            'request_id' => (string) Str::uuid(),
            'student_payment_id' => $payment->payment_id,
            'old_value' => $payment->amount,
            'proposed_value' => $data['proposed_value'],
            'reason' => $data['reason'],
            'requested_by_account_id' => Auditor::account()->account_id,
            'requested_at' => now(),
            'approval_state' => 'pending',
        ]));

        return back()->with('status', 'Correction requested. The original amount stays unchanged.');
    }

    public function decideCorrection(Request $request)
    {
        $data = $request->validate([
            'request_id' => ['required', 'exists:financial_correction_request,request_id'],
            'decision' => ['required', 'in:approved,rejected'],
        ]);

        $correction = FinancialCorrectionRequest::query()->findOrFail($data['request_id']);
        if ($correction->approval_state !== 'pending') {
            throw ValidationException::withMessages(['form' => 'That correction was already decided.']);
        }
        if ($data['decision'] === 'approved' && ! $this->proposedAmountFits($correction)) {
            throw ValidationException::withMessages(['form' => 'The proposed amount is not valid for that transaction.']);
        }

        Save::run(function () use ($correction, $data) {
            $locked = FinancialCorrectionRequest::query()->where('request_id', $correction->request_id)->lockForUpdate()->first();
            if ($locked->approval_state !== 'pending') {
                throw ValidationException::withMessages(['form' => 'That correction was already decided.']);
            }
            if ($data['decision'] === 'approved') {
                $this->applyCorrectionAmount($locked);
                $locked->update([
                    'approval_state' => 'approved',
                    'approved_by_account_id' => Auditor::account()->account_id,
                    'approved_at' => now(),
                ]);
            } else {
                $locked->update(['approval_state' => 'rejected']);
            }
            Auditor::write('finance.correction', 'financial_correction_request', $locked->request_id, $data['decision']);
        });

        $message = $data['decision'] === 'approved'
            ? 'Correction approved. The original amount was updated once.'
            : 'Correction rejected. The original amount was not changed.';

        return back()->with('status', $message);
    }

    public function storePayroll(Request $request)
    {
        $data = $request->validate([
            'staff_profile_id' => ['required', 'exists:school_staff,profile_id'],
            'period' => ['required', 'string', 'max:64'],
            'base_salary' => ['required', 'numeric', 'min:0'],
            'bonus_total' => ['required', 'numeric', 'min:0'],
            'deduction_total' => ['required', 'numeric', 'min:0'],
        ]);

        Save::run(function () use ($data) {
            $payroll = PayrollRecord::query()->create([
                'payroll_id' => (string) Str::uuid(),
                'staff_profile_id' => $data['staff_profile_id'],
                'period' => $data['period'],
                'base_salary' => $data['base_salary'],
                'bonus_total' => $data['bonus_total'],
                'deduction_total' => $data['deduction_total'],
                'state' => 'pending_approval',
            ]);
            PayrollApproval::query()->create([
                'approval_id' => (string) Str::uuid(),
                'payroll_id' => $payroll->payroll_id,
                'status' => 'pending_approval',
            ]);
        });

        return back()->with('status', $this->payrollNote('Payroll prepared from base, allowances, and deductions. Net pay is calculated by the database.'));
    }

    public function decidePayroll(Request $request)
    {
        $data = $request->validate([
            'payroll_id' => ['required', 'exists:payroll_record,payroll_id'],
            'decision' => ['required', 'in:approved,rejected'],
        ]);

        $payroll = PayrollRecord::query()->with('approval')->findOrFail($data['payroll_id']);
        $payroll->update(['state' => $data['decision']]);
        $payload = ['status' => $data['decision']];
        if ($data['decision'] === 'approved') {
            $payload['approved_by_account_id'] = Auditor::account()->account_id;
            $payload['approved_at'] = now();
        }
        $payroll->approval->update($payload);

        return back()->with('status', 'Payroll '.$data['decision'].'.');
    }

    public function storeSalaryPayment(Request $request)
    {
        $data = $request->validate([
            'payroll_id' => ['required', 'exists:payroll_record,payroll_id'],
            'amount' => ['required', 'numeric', 'gt:0'],
        ]);

        $payroll = PayrollRecord::query()->with('approval')->findOrFail($data['payroll_id']);
        if ($payroll->approval === null || $payroll->approval->status !== 'approved') {
            throw ValidationException::withMessages([
                'form' => 'Salary payment stays blocked until the principal has approved this payroll.',
            ]);
        }

        if (PayrollPayment::query()->where('payroll_id', $payroll->payroll_id)->exists()) {
            throw ValidationException::withMessages(['form' => 'Salary payment is already recorded for this payroll.']);
        }

        Save::run(function () use ($data, $payroll) {
            $approval = PayrollApproval::query()->where('payroll_id', $payroll->payroll_id)->lockForUpdate()->first();
            if ($approval === null || $approval->status !== 'approved') {
                throw ValidationException::withMessages([
                    'form' => 'Salary payment stays blocked until the principal has approved this payroll.',
                ]);
            }
            if (PayrollPayment::query()->where('payroll_id', $payroll->payroll_id)->lockForUpdate()->exists()) {
                throw ValidationException::withMessages(['form' => 'Salary payment is already recorded for this payroll.']);
            }
            PayrollPayment::query()->create([
                'payment_id' => (string) Str::uuid(),
                'payroll_id' => $payroll->payroll_id,
                'approval_id' => $approval->approval_id,
                'amount' => $data['amount'],
                'recorded_at' => now(),
                'recorded_by_account_id' => Auditor::account()->account_id,
            ]);
        });

        return back()->with('status', 'Salary payment recorded after approval.');
    }

    public function storeAnnouncement(Request $request)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'audience' => ['required', 'string', function (string $attribute, mixed $value, \Closure $fail) {
                if (! is_string($value) || ! Forms::allowedAudience($value)) {
                    $fail('Choose an authorized audience.');
                }
            }],
            'body' => ['required', 'string'],
            'publish' => ['nullable', 'boolean'],
        ]);

        $published = $request->boolean('publish');
        Announcement::query()->create([
            'announcement_id' => (string) Str::uuid(),
            'title' => $data['title'],
            'audience' => $data['audience'],
            'body' => $data['body'],
            'published' => $published ? 1 : 0,
            'publisher_account_id' => $published ? Auditor::account()->account_id : null,
            'published_at' => $published ? now() : null,
        ]);

        return back()->with('status', $published ? 'Announcement published.' : 'Announcement draft saved.');
    }

    public function publishAnnouncement(Request $request)
    {
        $data = $request->validate([
            'announcement_id' => ['required', 'exists:announcement,announcement_id'],
        ]);

        $announcement = Announcement::query()->findOrFail($data['announcement_id']);
        if ($announcement->published) {
            return back()->with('status', 'Announcement is already published.');
        }

        $announcement->update([
            'published' => 1,
            'publisher_account_id' => Auditor::account()->account_id,
            'published_at' => now(),
        ]);

        return back()->with('status', 'Announcement published.');
    }

    private function proposedAmountFits(FinancialCorrectionRequest $correction): bool
    {
        $amount = (float) $correction->proposed_value;
        if ($correction->student_payment_id !== null) {
            return $amount > 0;
        }

        return $amount >= 0;
    }

    private function applyCorrectionAmount(FinancialCorrectionRequest $correction): void
    {
        $amount = $correction->proposed_value;
        if ($correction->student_payment_id !== null) {
            StudentPayment::query()->where('payment_id', $correction->student_payment_id)->lockForUpdate()->update(['amount' => $amount]);
        } elseif ($correction->revenue_id !== null) {
            Revenue::query()->where('revenue_id', $correction->revenue_id)->lockForUpdate()->update(['amount' => $amount]);
        } elseif ($correction->expense_id !== null) {
            Expense::query()->where('expense_id', $correction->expense_id)->lockForUpdate()->update(['amount' => $amount]);
        }
    }

    private function payrollNote(string $message): string
    {
        if (config('sms.official_payroll')) {
            return $message;
        }

        return $message.' Sample payroll figures are not school policy.';
    }
}
