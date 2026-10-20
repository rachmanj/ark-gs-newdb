<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Grpo extends Model
{
    use HasFactory;

    protected $fillable = [
        'po_no',
        'po_date',
        'po_delivery_date',
        'po_delivery_status',
        'grpo_no',
        'line_num',
        'grpo_date',
        'vendor_code',
        'item_code',
        'description',
        'uom',
        'qty',
        'unit_no',
        'project_code',
        'dept_code',
        'grpo_currency',
        'unit_price',
        'item_amount',
        'remarks',
        'batch',
    ];

    protected $casts = [
        'line_num' => 'integer',
    ];
}
