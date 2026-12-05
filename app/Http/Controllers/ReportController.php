<?php

namespace App\Http\Controllers;

use App\Models\AttendanceRecord;
use App\Models\Enrollment;
use App\Models\Grade;
use App\Models\SchoolStaff;
use App\Models\StudentPayment;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function show(Request $request): View
    {
        $report = $this->build($request);

        $roleIds = \App\School\Auditor::account()->roles->pluck('role_id');
        $canExport = \Illuminate\Support\Facades\DB::table('role_permission')
            ->join('permission', 'permission.permission_id', '=', 'role_permission.permission_id')
            ->whereIn('role_permission.role_id', $roleIds)
            ->where('permission.action_code', 'report.export')
            ->exists();

        return view('pages.show', [
            'role' => 'Authorized reporting role',
            'title' => 'Reports and exports',
            'lead' => 'Generate a report from the school records. Export uses a separate permission.',
            'note' => $report['header'],
            'headers' => $report['headers'],
            'rows' => $report['rows'],
            'forms' => \App\School\Forms::for('reports'),
            'exportUrl' => $canExport ? route('reports.export', $request->query()) : null,
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $report = $this->build($request);
        $filename = $report['type'].'-'.$report['from'].'-'.$report['to'].'.csv';

        return response()->streamDownload(function () use ($report) {
            $out = fopen('php://output', 'w');
            fputcsv($out, [$report['header']]);
            fputcsv($out, $report['headers']);
            foreach ($report['rows'] as $row) {
                fputcsv($out, $row);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    /**
     * @return array{type: string, from: string, to: string, header: string, headers: list<string>, rows: \Illuminate\Support\Collection}
     */
    private function build(Request $request): array
    {
        $type = $request->string('type')->toString() ?: 'enrollment';
        $from = $request->string('from')->toString() ?: now()->startOfMonth()->toDateString();
        $to = $request->string('to')->toString() ?: now()->endOfMonth()->toDateString();
        $classId = $request->string('class_id')->toString();

        $rows = match ($type) {
            'academic' => Grade::query()->with(['student.profile.person', 'assessment', 'release'])
                ->whereHas('release', fn ($query) => $query->where('status', 'released')->whereBetween('released_at', [$from.' 00:00:00', $to.' 23:59:59']))
                ->when($classId !== '', fn ($query) => $query->whereHas('assessment.assignment', fn ($inner) => $inner->where('class_id', $classId)))
                ->get()->map(fn (Grade $row) => [
                    $row->student->profile->person->preferred_name,
                    $row->assessment->name,
                    $row->value,
                    'Released',
                ]),
            'attendance' => AttendanceRecord::query()->with(['student.profile.person', 'lesson.assignment'])
                ->where('validation_state', 'finalized')
                ->whereBetween('lesson_start_snapshot', [$from.' 00:00:00', $to.' 23:59:59'])
                ->when($classId !== '', fn ($query) => $query->whereHas('lesson.assignment', fn ($inner) => $inner->where('class_id', $classId)))
                ->get()->map(fn (AttendanceRecord $row) => [
                    $row->student->profile->person->preferred_name,
                    $row->lesson_start_snapshot,
                    ucfirst($row->status),
                ]),
            'finance' => StudentPayment::query()->with(['student.profile.person', 'fee'])
                ->whereBetween('occurred_at', [$from, $to])
                ->get()->map(fn (StudentPayment $row) => [
                    $row->student->profile->person->preferred_name,
                    $row->fee->name,
                    $row->amount,
                    $row->method,
                    $row->bank_reference ?? '—',
                ]),
            'staff' => SchoolStaff::query()->with('profile.person')
                ->get()->map(fn (SchoolStaff $row) => [
                    $row->profile->person->preferred_name,
                    $row->staff_number,
                    $row->profile->profile_kind,
                    $row->employment_status,
                ]),
            default => Enrollment::query()->with(['student.profile.person', 'schoolClass'])
                ->where('start_date', '<=', $to)
                ->where(fn ($query) => $query->whereNull('end_date')->orWhere('end_date', '>=', $from))
                ->when($classId !== '', fn ($query) => $query->where('class_id', $classId))
                ->get()->map(fn (Enrollment $row) => [
                    $row->student->profile->person->preferred_name,
                    $row->student->student_number,
                    $row->schoolClass->class_name,
                    $row->status,
                    $row->start_date,
                    $row->end_date ?? '—',
                ]),
        };

        $headers = match ($type) {
            'academic' => ['Student', 'Assessment', 'Grade / 20', 'State'],
            'attendance' => ['Student', 'Lesson start', 'Status'],
            'finance' => ['Student', 'Fee', 'Amount', 'Method', 'Bank reference'],
            'staff' => ['Name', 'Staff ID', 'Profile', 'Employment'],
            default => ['Student', 'Student ID', 'Class', 'Status', 'Start', 'End'],
        };

        return [
            'type' => $type,
            'from' => $from,
            'to' => $to,
            'header' => 'Period '.$from.' to '.$to,
            'headers' => $headers,
            'rows' => $rows,
        ];
    }
}
