<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

final class Vendor extends Model
{
    use BelongsToCompany;
    use SoftDeletes;

    protected $fillable = [
        'company_id',
        'code',
        'name',
        'tax_pin',
        'email',
        'phone',
        'country',
        'city',
        'address',
        'status',
        'meta',

        // world-class fields
        'category',
        'service_description',
        'risk_tier',
        'board_rag',
        'business_owner',
        'vendor_manager',

        'handles_systems_data',
        'handles_personal_data',
        'cross_border',
        'systems_data_notes',

        'contract_start_at',
        'contract_end_at',
        'sla',
        'has_security_clauses',
        'last_due_diligence_at',
        'next_review_at',
        'incident_history',
        'exit_plan',

        'payment_terms',
        'currency',
        'bank_name',
        'bank_branch',
        'bank_account_name',
        'bank_account_number',
        'swift_code',
        'iban',

        'onboarding_status',
        'performance_score',
        'incidents_count',
        'overdue_flag',

        'contacts',
        'documents',
        'tags',
        'comments',
    ];

    protected $casts = [
        'meta' => 'array',
        'contacts' => 'array',
        'documents' => 'array',
        'tags' => 'array',

        'handles_systems_data' => 'boolean',
        'handles_personal_data' => 'boolean',
        'cross_border' => 'boolean',
        'has_security_clauses' => 'boolean',
        'overdue_flag' => 'boolean',

        'contract_start_at' => 'date',
        'contract_end_at' => 'date',
        'last_due_diligence_at' => 'date',
        'next_review_at' => 'date',

        'performance_score' => 'decimal:2',
    ];
}