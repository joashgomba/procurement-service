<?php

#use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\V1\Procurement\BidController;
use App\Http\Controllers\Api\V1\Procurement\BidEvaluationController;
use App\Http\Controllers\Api\V1\Procurement\BudgetController;
use App\Http\Controllers\Api\V1\Procurement\ContractController;
use App\Http\Controllers\Api\V1\Procurement\GoodsReceiptController;
use App\Http\Controllers\Api\V1\Procurement\PaymentController;
use App\Http\Controllers\Api\V1\Procurement\PurchaseOrderController;
use App\Http\Controllers\Api\V1\Procurement\RequisitionController;
use App\Http\Controllers\Api\V1\Procurement\RfqController;
use App\Http\Controllers\Api\V1\Procurement\VendorController;
use App\Http\Controllers\Api\V1\Procurement\WarehouseController;
use App\Http\Controllers\Api\V1\Procurement\RfqManagementController;
use App\Http\Controllers\Api\V1\Procurement\BidManagementController;
use App\Http\Controllers\Api\V1\Procurement\BidEvaluationWorkbenchController;
use App\Http\Controllers\Api\V1\Procurement\InventoryController;
use App\Http\Controllers\Api\V1\Procurement\ApprovalController;
use App\Http\Controllers\Api\V1\Procurement\ProcurementAccessController;
use Illuminate\Support\Facades\Route;



Route::prefix('v1')->middleware(['auth.ctx', 'tenant'])->group(function () {
    Route::get('/me', function (\Illuminate\Http\Request $request) {
        return response()->json([
            'user_id' => (int) ($request->attributes->get('user_id') ?? 0),
            'company_id' => (int) ($request->attributes->get('company_id') ?? 0),
        ]);
    });

    Route::get('/dashboard', [DashboardController::class, 'show']);

    #------------------------------------
    //Approvals and workflows
    #------------------------------------
    Route::get('procurement-access/me', [ProcurementAccessController::class, 'me']);
    Route::get('procurement-access/roles', [ProcurementAccessController::class, 'roles']);
    Route::get('procurement-access/permissions', [ProcurementAccessController::class, 'permissions']);
    Route::post('procurement-access/roles', [ProcurementAccessController::class, 'storeRole']);
    Route::put('procurement-access/roles/{role}', [ProcurementAccessController::class, 'updateRole']);
    Route::post('procurement-access/assign-user-roles', [ProcurementAccessController::class, 'assignUserRoles']);

    Route::get('approvals/inbox', [ApprovalController::class, 'inbox']);
    Route::get('approvals/workflows', [ApprovalController::class, 'workflows']);
    Route::post('approvals/workflows', [ApprovalController::class, 'storeWorkflow']);
    Route::post('approvals/submit', [ApprovalController::class, 'submit']);
    Route::post('approvals/{approvalRequest}/approve', [ApprovalController::class, 'approve']);
    Route::post('approvals/{approvalRequest}/reject', [ApprovalController::class, 'reject']);

        #---------------------------
        //VENDORS
        #-------------------------
        Route::get('vendors/summary', [VendorController::class, 'summary']);
        Route::apiResource('vendors', VendorController::class);

        #---------------------------
        //REQUISITIONS
        #-------------------------
        
        Route::get('requisitions/summary', [RequisitionController::class, 'summary']);
        Route::apiResource('requisitions', RequisitionController::class);


        #---------------------------
        //RFQ AND BID MANAGEMENT
        #-------------------------
        
        Route::apiResource('rfqs', RfqController::class);
        Route::apiResource('bids', BidController::class)->only(['index', 'show', 'store', 'update']);

        // RFQ: documents / questions / evaluation setup
        Route::post('rfqs/{rfq}/documents', [RfqManagementController::class, 'uploadDocument']);
        Route::get('rfqs/{rfq}/questions', [RfqManagementController::class, 'getQuestions']);
        Route::put('rfqs/{rfq}/questions', [RfqManagementController::class, 'saveQuestions']);
        Route::get('rfqs/{rfq}/evaluation', [RfqManagementController::class, 'getEvaluation']);
        Route::put('rfqs/{rfq}/evaluation', [RfqManagementController::class, 'saveEvaluation']);

        // Bid: documents + answers
        Route::post('bids/{bid}/documents', [BidManagementController::class, 'uploadDocument']);
        Route::put('bids/{bid}/answers', [BidManagementController::class, 'saveAnswers']);
        Route::post('bids/{bid}/answers/file', [BidManagementController::class, 'uploadAnswerFile']);
        Route::get('bids/{bid}/answers', [BidManagementController::class, 'getAnswers']);
        Route::get('bids/{bid}/documents', [BidManagementController::class, 'getDocuments']);

        #---------------------------
        //BID EVALUATIONS
        #-------------------------

        Route::get('rfqs/{rfq}/evaluation-workbench', [BidEvaluationWorkbenchController::class, 'showWorkbench']);

        // Opening register
        Route::post('rfqs/{rfq}/opening-register', [BidEvaluationWorkbenchController::class, 'createOrUpdateOpeningRegister']);
        Route::post('rfqs/{rfq}/opening-register/lock', [BidEvaluationWorkbenchController::class, 'lockOpeningRegister']);
        Route::post('rfqs/{rfq}/opening-register/document', [BidEvaluationWorkbenchController::class, 'uploadOpeningDocument']);

        // Evaluation
        Route::post('rfqs/{rfq}/evaluation', [BidEvaluationWorkbenchController::class, 'createOrUpdateEvaluation']);
        Route::post('rfqs/{rfq}/evaluation/members', [BidEvaluationWorkbenchController::class, 'saveEvaluationMembers']);

        // Opening register
         Route::post('rfqs/{rfq}/opening-register', [BidEvaluationWorkbenchController::class, 'saveOpeningRegister']);
 

        // Compliance checklist master data (per RFQ)
        Route::put('rfqs/{rfq}/required-docs', [BidEvaluationWorkbenchController::class, 'saveRequiredDocs']);

        // Technical scoring + chair override
        Route::post('rfqs/{rfq}/evaluation/scores', [BidEvaluationWorkbenchController::class, 'saveMemberScores']);
        Route::post('rfqs/{rfq}/evaluation/overrides', [BidEvaluationWorkbenchController::class, 'saveOverrides']);

        // Compute ranking + persist + award recommendation
        Route::post('rfqs/{rfq}/evaluation/compute', [BidEvaluationWorkbenchController::class, 'computeRanking']);

        // Finalize/lock
        Route::post('rfqs/{rfq}/evaluation/finalize', [BidEvaluationWorkbenchController::class, 'finalizeEvaluation']);

        // Award decision
        Route::post('rfqs/{rfq}/award', [BidEvaluationWorkbenchController::class, 'saveAwardDecision']);
    
         // KPI tiles for Evaluations.vue
        Route::get('bid-evaluations/summary', [BidEvaluationSummaryController::class, 'summary']);

        // Workbench
        Route::get('rfqs/{rfq}/evaluation-workbench', [BidEvaluationWorkbenchController::class, 'showWorkbench']);

        // Opening register
        Route::post('rfqs/{rfq}/opening-register', [BidEvaluationWorkbenchController::class, 'saveOpeningRegister']);
        Route::post('rfqs/{rfq}/opening-register/lock', [BidEvaluationWorkbenchController::class, 'lockOpeningRegister']);


        Route::apiResource('bid-evaluations', BidEvaluationController::class)->only(['index', 'show', 'store', 'update']);

        #---------------------------
        //PURCHASE ORDER
        #-------------------------

        Route::get('purchase-orders/summary', [PurchaseOrderController::class, 'summary']);
        Route::post('purchase-orders/{purchase_order}/documents', [PurchaseOrderController::class, 'uploadDocument']);
        Route::get('purchase-orders/{purchase_order}/pdf', [PurchaseOrderController::class, 'pdf']);


        Route::apiResource('purchase-orders', PurchaseOrderController::class);

        #---------------------------
        //GOODS RECEIPT
        #-------------------------

        Route::get('goods-receipts/summary', [GoodsReceiptController::class, 'summary']);
        Route::get('goods-receipts/{goods_receipt}/pdf', [GoodsReceiptController::class, 'pdf']);
        Route::apiResource('goods-receipts', GoodsReceiptController::class);


        #---------------------------
        //PAYMENTS
        #-------------------------

        Route::get('payments/summary', [PaymentController::class, 'summary']);
        Route::post('payments/{payment}/documents', [PaymentController::class, 'uploadDocument']);
        Route::post('payments/{payment}/push-to-fms', [PaymentController::class, 'pushToFms']);


        Route::apiResource('payments', PaymentController::class);

        #---------------------------
        //CONTRACTS
        #-------------------------

        Route::get('contracts/summary', [ContractController::class, 'summary']);
        Route::post('contracts/{contract}/documents', [ContractController::class, 'uploadDocument']);

        Route::apiResource('contracts', ContractController::class);

        #---------------------------
        //WAREHOUSES
        #-------------------------
        Route::get('warehouses/summary', [WarehouseController::class, 'summary']);
        Route::apiResource('warehouses', WarehouseController::class);

        #---------------------------
        //BUDGETS
        #-------------------------
        Route::get('budgets/summary', [BudgetController::class, 'summary']);
        Route::apiResource('budgets', BudgetController::class);

        #---------------------------
        //INVENTORY
        #-------------------------
        Route::get('inventory/summary', [InventoryController::class, 'summary']);
        Route::get('inventory/stock', [InventoryController::class, 'stock']);
        Route::get('inventory/movements', [InventoryController::class, 'movements']);
        Route::post('inventory/items', [InventoryController::class, 'items']);
        Route::post('inventory/receive', [InventoryController::class, 'receive']);
        Route::post('inventory/issue', [InventoryController::class, 'issue']);
        Route::post('inventory/transfer', [InventoryController::class, 'transfer']);


});
