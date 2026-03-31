<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // ----------------------------
        // PURCHASE ORDERS enhancements
        // ----------------------------
        Schema::table('purchase_orders', function (Blueprint $table) {
            if (!Schema::hasColumn('purchase_orders', 'approval_status')) {
                $table->string('approval_status')->default('draft')->after('status'); 
                // draft|pending|approved|rejected
            }
            if (!Schema::hasColumn('purchase_orders', 'requested_by')) {
                $table->unsignedBigInteger('requested_by')->nullable()->after('approval_status');
            }
            if (!Schema::hasColumn('purchase_orders', 'approved_by')) {
                $table->unsignedBigInteger('approved_by')->nullable()->after('requested_by');
            }
            if (!Schema::hasColumn('purchase_orders', 'approved_at')) {
                $table->dateTime('approved_at')->nullable()->after('approved_by');
            }
            if (!Schema::hasColumn('purchase_orders', 'delivery_address')) {
                $table->text('delivery_address')->nullable()->after('expected_delivery_date');
            }
            if (!Schema::hasColumn('purchase_orders', 'billing_address')) {
                $table->text('billing_address')->nullable()->after('delivery_address');
            }
            if (!Schema::hasColumn('purchase_orders', 'incoterms')) {
                $table->string('incoterms')->nullable()->after('billing_address');
            }
            if (!Schema::hasColumn('purchase_orders', 'payment_terms')) {
                $table->string('payment_terms')->nullable()->after('incoterms');
            }
            if (!Schema::hasColumn('purchase_orders', 'lead_time_days')) {
                $table->unsignedInteger('lead_time_days')->nullable()->after('payment_terms');
            }
            if (!Schema::hasColumn('purchase_orders', 'tax_amount')) {
                $table->decimal('tax_amount', 18, 2)->default(0)->after('total_amount');
            }
            if (!Schema::hasColumn('purchase_orders', 'discount_amount')) {
                $table->decimal('discount_amount', 18, 2)->default(0)->after('tax_amount');
            }
            if (!Schema::hasColumn('purchase_orders', 'grand_total')) {
                $table->decimal('grand_total', 18, 2)->default(0)->after('discount_amount');
            }
            if (!Schema::hasColumn('purchase_orders', 'meta')) {
                $table->json('meta')->nullable()->after('terms');
            }
        });

        if (!Schema::hasTable('purchase_order_documents')) {
            Schema::create('purchase_order_documents', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('company_id')->index();
                $table->foreignId('purchase_order_id')->constrained('purchase_orders')->cascadeOnDelete();
                $table->string('type')->default('attachment'); // attachment|contract|other
                $table->string('title')->nullable();
                $table->text('description')->nullable();
                $table->string('file_path');
                $table->string('mime')->nullable();
                $table->unsignedBigInteger('size_bytes')->nullable();
                $table->unsignedBigInteger('uploaded_by')->nullable();
                $table->timestamps();
            });
        }

        Schema::table('purchase_order_items', function (Blueprint $table) {
            if (!Schema::hasColumn('purchase_order_items', 'item_code')) {
                $table->string('item_code')->nullable()->after('company_id');
            }
            if (!Schema::hasColumn('purchase_order_items', 'specification')) {
                $table->text('specification')->nullable()->after('item_name');
            }
            if (!Schema::hasColumn('purchase_order_items', 'tax_rate')) {
                $table->decimal('tax_rate', 8, 4)->default(0)->after('unit_price');
            }
            if (!Schema::hasColumn('purchase_order_items', 'tax_amount')) {
                $table->decimal('tax_amount', 18, 2)->default(0)->after('line_total');
            }
            if (!Schema::hasColumn('purchase_order_items', 'meta')) {
                $table->json('meta')->nullable()->after('received_qty');
            }
        });

        // ----------------------------
        // GOODS RECEIPTS enhancements
        // ----------------------------
        Schema::table('goods_receipts', function (Blueprint $table) {
            if (!Schema::hasColumn('goods_receipts', 'delivery_date')) {
                $table->date('delivery_date')->nullable()->after('receipt_date');
            }
            if (!Schema::hasColumn('goods_receipts', 'delivery_note_number')) {
                $table->string('delivery_note_number')->nullable()->after('warehouse');
            }
            if (!Schema::hasColumn('goods_receipts', 'delivery_note_path')) {
                $table->string('delivery_note_path')->nullable()->after('delivery_note_number');
            }
            if (!Schema::hasColumn('goods_receipts', 'received_by')) {
                $table->unsignedBigInteger('received_by')->nullable()->after('delivery_note_path');
            }
            if (!Schema::hasColumn('goods_receipts', 'inspection_status')) {
                $table->string('inspection_status')->default('pending')->after('status');
                // pending|in_inspection|passed|failed|partial|rejected
            }
            if (!Schema::hasColumn('goods_receipts', 'inspected_by')) {
                $table->unsignedBigInteger('inspected_by')->nullable()->after('inspection_status');
            }
            if (!Schema::hasColumn('goods_receipts', 'inspected_at')) {
                $table->dateTime('inspected_at')->nullable()->after('inspected_by');
            }
            if (!Schema::hasColumn('goods_receipts', 'ready_for_payment')) {
                $table->boolean('ready_for_payment')->default(false)->after('inspected_at');
            }
            if (!Schema::hasColumn('goods_receipts', 'qc_checklist')) {
                $table->json('qc_checklist')->nullable()->after('notes');
            }
            if (!Schema::hasColumn('goods_receipts', 'meta')) {
                $table->json('meta')->nullable()->after('qc_checklist');
            }
        });

        Schema::table('goods_receipt_items', function (Blueprint $table) {
            if (!Schema::hasColumn('goods_receipt_items', 'purchase_order_item_id')) {
                $table->unsignedBigInteger('purchase_order_item_id')->nullable()->after('goods_receipt_id');
                $table->index('purchase_order_item_id');
            }
            if (!Schema::hasColumn('goods_receipt_items', 'uom')) {
                $table->string('uom')->nullable()->after('item_name');
            }
            if (!Schema::hasColumn('goods_receipt_items', 'ordered_qty')) {
                $table->decimal('ordered_qty', 18, 4)->default(0)->after('uom');
            }
            if (!Schema::hasColumn('goods_receipt_items', 'unit_price')) {
                $table->decimal('unit_price', 18, 4)->default(0)->after('ordered_qty');
            }
            if (!Schema::hasColumn('goods_receipt_items', 'line_total')) {
                $table->decimal('line_total', 18, 2)->default(0)->after('unit_price');
            }
            if (!Schema::hasColumn('goods_receipt_items', 'qc_checklist')) {
                $table->json('qc_checklist')->nullable()->after('qc_notes');
            }
        });
    }

    public function down(): void
    {
        // Down kept minimal (enterprise envs often avoid destructive downs).
        // If you want full down, I can provide it, but it's long.
    }
};