@extends('layouts.contentNavbarLayout')

@section('title', __($title))

@section('content')
    @php
        $sources = collect([$rows ?? []]);
        foreach ($sections ?? [] as $section) {
            $sources->push($section['rows'] ?? []);
            if (! empty($section['timetable'])) {
                $sources->push(\App\School\WeekTimetable::binds($section['timetable']));
            }
        }
        if (! empty($timetable)) {
            $sources->push(\App\School\WeekTimetable::binds($timetable));
        }
        $ui = \App\School\Ui::present($forms ?? [], $sources);
    @endphp

    <x-page-header
        :title="$title"
        :role="$role ?? null"
        :lead="$lead ?? null"
        :note="$note ?? null"
        :export-url="$exportUrl ?? null"
        :actions="$ui['pageForms']"
    />

    @if (! empty($stats))
        <x-stat-cards :stats="$stats" />
    @endif

    @if (! empty($workspaces))
        <x-workspace-cards :items="$workspaces" />
    @endif

    <x-filter-bar :forms="$ui['filters']" />

    @if (! empty($timetable))
        <x-timetable-grid :timetable="$timetable" :forms="$ui['rowForms']" />
    @endif

    @if (! empty($headers))
        <x-data-table :headers="$headers" :rows="$rows" :forms="\App\School\Ui::present($forms ?? [], [$rows ?? []])['rowForms']" />
    @endif

    @foreach ($sections ?? [] as $section)
        @if (! empty($section['timetable']))
            <x-timetable-grid
                :timetable="$section['timetable']"
                :title="$section['title']"
                :note="$section['note'] ?? null"
                :forms="$ui['rowForms']"
            />
        @elseif (! empty($section['headers']))
            <x-data-table
                :title="$section['title']"
                :note="$section['note'] ?? null"
                :headers="$section['headers']"
                :rows="$section['rows']"
                :forms="\App\School\Ui::present($forms ?? [], [$section['rows'] ?? []])['rowForms']"
            />
        @endif
    @endforeach

    @if (! empty($report))
        <x-report-card :report="$report" />
    @endif

    <x-modal-forms :forms="$ui['writes']" />
@endsection
