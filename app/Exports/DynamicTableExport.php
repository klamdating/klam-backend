<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class DynamicTableExport implements FromCollection, WithHeadings
{
    protected $table;
    protected $fields = [];

    public function __construct($table)
    {
        $this->table = $table;
        $this->fields = Schema::getColumnListing($table);
    }

    public function collection()
    {
        $rows = DB::table($this->table)->get();
        return $rows->map(function ($row) {
            $row = (array) $row;
            return collect($this->fields)->mapWithKeys(function($key) use ($row) {
                return [$key => $row[$key] ?? ''];
            })->toArray();
        });
    }

    public function headings(): array
    {
        return array_map(function($field) {
            return ucwords(str_replace(['_', '-'], ' ', $field));
        }, $this->fields);
    }
}