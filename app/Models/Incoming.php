<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Incoming extends Model
{
    use HasFactory;

    protected $fillable = [
        'posting_date',
        'doc_type',
        'doc_no',
        'line_num',
        'project_code',
        'dept_code',
        'item_code',
        'qty',
        'uom',
        'batch',
    ];

    protected $casts = [
        'line_num' => 'integer',
    ];
}
