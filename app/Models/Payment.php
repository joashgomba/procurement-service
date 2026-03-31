<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

final class Payment extends Model
{
    use BelongsToCompany;
    use SoftDeletes;

    protected $fillable = [
        'company_id',
        'number',
        'vendor_id',
        'purchase_order_id',
        'invoice_number',
        'payment_type',
        'payment_method',
        'beneficiary_name',
        'beneficiary_account',
        'beneficiary_bank',
        'beneficiary_bank_branch',
        'status',
        'approval_status',
        'requested_by',
        'approved_by',
        'invoice_date',
        'invoice_received_date',
        'due_date',
        'payment_date',
        'approved_at',
        'invoice_amount',
        'tax_amount',
        'withholding_tax_amount',
        'discount_amount',
        'net_amount',
        'paid_amount',
        'balance_amount',
        'currency',
        'matching_status',
        'external_system',
        'integration_status',
        'integration_reference',
        'integration_payload',
        'integration_error',
        'pushed_at',
        'documents',
        'notes',
        'meta',
    ];

    protected $casts = [
        'invoice_date' => 'date',
        'invoice_received_date' => 'date',
        'due_date' => 'date',
        'payment_date' => 'date',
        'approved_at' => 'datetime',
        'pushed_at' => 'datetime',
        'meta' => 'array',
        'documents' => 'array',
        'integration_payload' => 'array',
    ];

    public function vendor()
    {
        return $this->belongsTo(Vendor::class);
    }

    public function purchaseOrder()
    {
        return $this->belongsTo(PurchaseOrder::class);
    }
}
