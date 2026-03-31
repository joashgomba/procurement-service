<?php

namespace Database\Seeders;

use App\Models\Bid;
use App\Models\BidItem;
use App\Models\Budget;
use App\Models\GoodsReceipt;
use App\Models\GoodsReceiptItem;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Requisition;
use App\Models\RequisitionItem;
use App\Models\Rfq;
use App\Models\RfqItem;
use App\Models\Vendor;
use Illuminate\Database\Seeder;

final class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $companyId = 1;

        $vendors = collect([
            ['code' => 'VND-001', 'name' => 'TechNova Supplies Ltd', 'email' => 'sales@technova.test', 'phone' => '+254700000001'],
            ['code' => 'VND-002', 'name' => 'OfficeSphere Kenya', 'email' => 'info@officesphere.test', 'phone' => '+254700000002'],
            ['code' => 'VND-003', 'name' => 'BuildRight Engineering', 'email' => 'rfq@buildright.test', 'phone' => '+254700000003'],
        ])->map(fn ($v) => Vendor::create(array_merge(['company_id' => $companyId, 'status' => 'active'], $v)));

        Budget::create(['company_id' => $companyId,'fiscal_year' => '2026','budget_line' => 'IT-CAPEX','department' => 'IT','allocated' => 5000000,'committed' => 1200000,'spent' => 800000]);
        Budget::create(['company_id' => $companyId,'fiscal_year' => '2026','budget_line' => 'OPS-OPEX','department' => 'Operations','allocated' => 3000000,'committed' => 600000,'spent' => 950000]);

        $pr = Requisition::create([
            'company_id' => $companyId,
            'number' => 'PR-2026-045',
            'title' => 'Server Hardware Upgrade - Q1 2026',
            'department' => 'IT',
            'required_date' => '2026-03-20',
            'priority' => 'high',
            'status' => 'submitted',
            'currency' => 'USD',
            'gl_account' => 'CAP-001 - Capital Assets',
            'description' => 'Upgrade core data center servers and storage for performance and redundancy.',
            'requested_by' => 1,
            'total_amount' => 28500,
        ]);

        $items = [
            ['item_code' => 'SRV-01', 'item_name' => 'Dell PowerEdge R760', 'uom' => 'EA', 'quantity' => 2, 'unit_price' => 9500, 'specification' => '2x CPU, 256GB RAM, RAID', 'budget_line' => 'IT-CAPEX'],
            ['item_code' => 'STO-02', 'item_name' => 'Enterprise SSD 3.84TB', 'uom' => 'EA', 'quantity' => 4, 'unit_price' => 1200, 'specification' => 'NVMe, 1DWPD', 'budget_line' => 'IT-CAPEX'],
        ];

        foreach ($items as $it) {
            RequisitionItem::create(array_merge(['company_id' => $companyId,'requisition_id' => $pr->id,'line_total' => $it['quantity']*$it['unit_price']], $it));
        }

        $rfq = Rfq::create([
            'company_id' => $companyId,
            'number' => 'RFQ-2026-012',
            'requisition_id' => $pr->id,
            'title' => 'RFQ - Server Hardware Upgrade',
            'issue_date' => '2026-03-01',
            'closing_date' => '2026-03-10',
            'status' => 'published',
            'currency' => 'USD',
            'notes' => 'Submit commercial and technical proposals with delivery schedules.',
        ]);

        foreach ($items as $it) {
            RfqItem::create([
                'company_id' => $companyId,
                'rfq_id' => $rfq->id,
                'item_code' => $it['item_code'],
                'item_name' => $it['item_name'],
                'uom' => $it['uom'],
                'quantity' => $it['quantity'],
                'specification' => $it['specification'],
            ]);
        }

        $bid1 = Bid::create([
            'company_id' => $companyId,
            'rfq_id' => $rfq->id,
            'vendor_id' => $vendors[0]->id,
            'status' => 'submitted',
            'total_amount' => 28000,
            'commercial' => ['payment_terms' => '30 days', 'delivery' => '14 days'],
        ]);

        BidItem::create(['company_id' => $companyId,'bid_id' => $bid1->id,'item_name' => 'Dell PowerEdge R760','quantity' => 2,'unit_price' => 9400,'line_total' => 18800,'delivery_lead_time' => '14 days']);
        BidItem::create(['company_id' => $companyId,'bid_id' => $bid1->id,'item_name' => 'Enterprise SSD 3.84TB','quantity' => 4,'unit_price' => 2300,'line_total' => 9200,'delivery_lead_time' => '10 days']);

        $po = PurchaseOrder::create([
            'company_id' => $companyId,
            'number' => 'PO-2026-020',
            'vendor_id' => $vendors[0]->id,
            'rfq_id' => $rfq->id,
            'bid_id' => $bid1->id,
            'status' => 'issued',
            'issue_date' => '2026-03-12',
            'expected_delivery_date' => '2026-03-26',
            'currency' => 'USD',
            'total_amount' => 28000,
            'terms' => ['payment_terms' => '30 days', 'incoterms' => 'DAP'],
        ]);

        PurchaseOrderItem::create(['company_id' => $companyId,'purchase_order_id' => $po->id,'item_name' => 'Dell PowerEdge R760','uom' => 'EA','quantity' => 2,'unit_price' => 9400,'line_total' => 18800,'received_qty' => 0]);
        PurchaseOrderItem::create(['company_id' => $companyId,'purchase_order_id' => $po->id,'item_name' => 'Enterprise SSD 3.84TB','uom' => 'EA','quantity' => 4,'unit_price' => 2300,'line_total' => 9200,'received_qty' => 0]);

        $grn = GoodsReceipt::create([
            'company_id' => $companyId,
            'number' => 'GRN-2026-006',
            'purchase_order_id' => $po->id,
            'receipt_date' => '2026-03-25',
            'status' => 'qc_pending',
            'warehouse' => 'Main Warehouse',
            'notes' => 'Initial receipt pending QC checks.',
        ]);

        GoodsReceiptItem::create(['company_id' => $companyId,'goods_receipt_id' => $grn->id,'item_name' => 'Dell PowerEdge R760','received_qty' => 2,'accepted_qty' => 0,'rejected_qty' => 0,'qc_notes' => '']);
        GoodsReceiptItem::create(['company_id' => $companyId,'goods_receipt_id' => $grn->id,'item_name' => 'Enterprise SSD 3.84TB','received_qty' => 4,'accepted_qty' => 0,'rejected_qty' => 0,'qc_notes' => '']);
    }
}
