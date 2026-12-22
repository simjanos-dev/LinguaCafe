<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Dictionary extends Model
{
    use HasFactory;

    protected $table = 'dictionaries';

    protected $fillable = [
        'name',
        'api_host',
        'source_language',
        'target_language',
        'color',
        'enabled',
    ];

    public function casts(): array
    {
        return [
            'enabled' => 'bool',
        ];
    }

    public function loadRecordCount(): void
    {
        if ($this->database_table_name == 'API') {
            $this->records = '-';
        } else {
            $records = DB::table($this->database_table_name)
                ->selectRaw('count(*) as record_count')
                ->get();

            $this->records = $records[0]->record_count;
        }
    }
}
