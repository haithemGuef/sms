@extends('layouts.contentNavbarLayout')

@section('title', __($title))

@section('content')
    @php
        $sources = collect([$rows ?? []]);
        foreach ($sections ?? [] as $section) {
            $sources->push($section['rows'] ?? []);
        }
        $ui = \App\School\Ui::present($forms ?? [], $sources);
    @endphp

    <x-page-header
        :title="$title"
        :role="$role ?? null"
        :lead="$lead"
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

    @if (! empty($headers))
        <x-data-table :headers="$headers" :rows="$rows" :forms="\App\School\Ui::present($forms ?? [], [$rows ?? []])['rowForms']" />
    @endif

    @foreach ($sections ?? [] as $section)
        <x-data-table
            :title="$section['title']"
            :note="$section['note'] ?? null"
            :headers="$section['headers']"
            :rows="$section['rows']"
            :forms="\App\School\Ui::present($forms ?? [], [$section['rows'] ?? []])['rowForms']"
        />
    @endforeach

    <x-modal-forms :forms="$ui['writes']" />
@endsection
