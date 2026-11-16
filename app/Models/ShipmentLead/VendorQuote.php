<?php

namespace App\Models\ShipmentLead;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VendorQuote extends Model
{
    use HasFactory;

    protected $table = 'bi_vendor_quotes';

    protected $fillable = [
        'lead_id',
        'vendor_name',
        'vendor_email',
        'unit_price',
        'total_price',
        'currency',
        'lead_time',
        'incoterms',
        'delivery_cost',
        'payment_terms',
        'warranty',
        'certificate_of_conformity',
        'is_selected',
        'notes',
    ];

    protected $casts = [
        'certificate_of_conformity' => 'boolean',
        'is_selected' => 'boolean',
    ];

    public function lead()
    {
        return $this->belongsTo(Lead::class, 'lead_id');
    }
}
