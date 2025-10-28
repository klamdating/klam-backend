<?php

namespace App\Exports;

use App\Models\Nationality;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class NationalityExport implements FromCollection, WithHeadings
{
    protected $relatedFields = [
        // 'profile' => ['address', 'city'],
        // 'roles' => ['name'],
    ];
    protected $fields = [];

    public function __construct()
    {
        // Get all columns from the users table
        $this->fields = \Schema::getColumnListing((new Nationality)->getTable());
        // Optionally, add related fields here if needed
        foreach ($this->relatedFields as $relation => $fields) {
            foreach ($fields as $field) {
                $this->fields[] = $relation . '_' . $field;
            }
        }
    }

    public function collection()
    {
        $users = Nationality::with(array_keys($this->relatedFields))->get();

        $data = $users->map(function ($user) {
            $row = $user->toArray();
            foreach ($this->relatedFields as $relation => $fields) {
                if (isset($user->$relation)) {
                    foreach ($fields as $field) {
                        if (is_iterable($user->$relation) && !isset($user->$relation->$field)) {
                            $row[$relation . '_' . $field] = collect($user->$relation)->pluck($field)->implode(', ');
                        } else {
                            $row[$relation . '_' . $field] = $user->$relation->$field ?? '';
                        }
                    }
                }
            }
            // Only return the fields in $this->fields
            return collect($this->fields)->mapWithKeys(function($key) use ($row) {
                return [$key => $row[$key] ?? ''];
            })->toArray();
        });

        return $data;
    }

    public function headings(): array
    {
        return array_map(function($field) {
            return ucwords(str_replace(['_', '-'], ' ', $field));
        }, $this->fields);
    }
}