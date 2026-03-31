<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

final class Contract extends Model
{
    use BelongsToCompany;
    use SoftDeletes;

    protected $fillable = [
        'company_id', 'number', 'vendor_id', 'title', 'contact_name', 'contact_email', 'contact_phone',
        'contract_type', 'start_date', 'end_date', 'signed_date', 'contract_value', 'currency',
        'status', 'summary', 'description', 'auto_renew', 'renewal_term_months', 'renewal_notice_days',
        'next_renewal_date', 'expiry_alert_date', 'owner', 'department', 'counterparty_reference',
        'signed_contract_path', 'supporting_documents', 'milestones', 'clauses', 'terms',
        'amount_paid', 'amount_remaining', 'meta',
    ];

    protected $casts = [
        'meta' => 'array',
        'supporting_documents' => 'array',
        'milestones' => 'array',
        'clauses' => 'array',
        'terms' => 'array',
        'auto_renew' => 'boolean',
        'start_date' => 'date',
        'end_date' => 'date',
        'signed_date' => 'date',
        'next_renewal_date' => 'date',
        'expiry_alert_date' => 'date',
    ];

    public function vendor()
    {
        return $this->belongsTo(Vendor::class);
    }
}