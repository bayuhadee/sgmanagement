<?php

namespace App\Http\Controllers;

use App\Filament\Resources\OperationalProblems\OperationalProblemResource;
use App\Filament\Resources\PurchaseRequisitions\PurchaseRequisitionResource;
use App\Filament\Resources\WorkOrders\WorkOrderResource;
use App\Models\OperationalProblem;
use App\Models\PurchaseRequisition;
use App\Models\WorkOrder;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Halaman cetak A4 (simpan sebagai PDF dari browser). Tanpa foto. */
class PrintController extends Controller
{
    public function workOrder(Request $request, WorkOrder $wo): View
    {
        abort_unless($request->user()->canAccessBranch($wo->branch_id), 403);
        $wo->load(['branch', 'creator', 'managerUser', 'ownerUser']);

        return view('wo.print', ['doc' => $wo, 'docLabel' => 'WORK ORDER',
            'back' => WorkOrderResource::getUrl('view', ['record' => $wo])]);
    }

    public function purchaseRequisition(Request $request, PurchaseRequisition $pr): View
    {
        abort_unless($request->user()->canAccessBranch($pr->branch_id), 403);
        $pr->load(['branch', 'items', 'creator', 'managerUser', 'ownerUser']);

        return view('pr.print', ['doc' => $pr, 'docLabel' => 'PURCHASE REQUISITION',
            'back' => PurchaseRequisitionResource::getUrl('view', ['record' => $pr])]);
    }

    public function operationalProblem(Request $request, OperationalProblem $op): View
    {
        abort_unless($op->canView($request->user()), 403);
        $op->load(['branch', 'creator', 'managerUser', 'ownerUser']);

        return view('op.print', ['doc' => $op, 'docLabel' => 'OPERATIONAL PROBLEM',
            'back' => OperationalProblemResource::getUrl('view', ['record' => $op])]);
    }
}
