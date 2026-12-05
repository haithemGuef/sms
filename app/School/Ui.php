<?php

namespace App\School;

use Illuminate\Support\Collection;

class Ui
{
    public static function modalId(array $form): string
    {
        return 'modal-'.substr(md5($form['action'].'|'.$form['title']), 0, 12);
    }

    /**
     * @param  iterable<int, array<string, mixed>>  $forms
     * @param  iterable<mixed>  $rows
     * @return array{filters: Collection, writes: Collection, rowForms: Collection, pageForms: Collection}
     */
    public static function present(iterable $forms, iterable $rows = []): array
    {
        $forms = collect($forms);
        $binds = collect($rows)->flatMap(function ($row) {
            if ($row instanceof Collection) {
                return $row->flatMap(fn ($item) => self::bindKeys($item));
            }

            return self::bindKeys($row);
        })->unique();

        $filters = $forms->filter(fn ($form) => ($form['method'] ?? 'post') === 'get')->values();
        $writes = $forms->filter(fn ($form) => ($form['method'] ?? 'post') !== 'get')->values();
        $rowForms = $writes
            ->filter(fn ($form) => ! empty($form['bind']) && $binds->contains($form['bind']))
            ->values();
        $used = $rowForms->map(fn ($form) => $form['action'].'|'.$form['title']);
        $pageForms = $writes
            ->reject(fn ($form) => $used->contains($form['action'].'|'.$form['title']))
            ->values();

        return compact('filters', 'writes', 'rowForms', 'pageForms');
    }

    private static function bindKeys(mixed $row): array
    {
        return is_array($row) && isset($row['bind']) && is_array($row['bind'])
            ? array_keys($row['bind'])
            : [];
    }
}
