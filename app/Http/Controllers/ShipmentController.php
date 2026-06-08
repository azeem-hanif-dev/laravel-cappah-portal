<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\OracleService;
use App\Services\AuthService;

class ShipmentController extends Controller
{
    private OracleService $oracle;

    public function __construct()
    {
        $this->oracle = OracleService::instance();
    }

    public function index()
    {
        $branchId = AuthService::branchId();

        // Get FTN (finished goods) data
        $sql = "SELECT ftn.*, 
                       (SELECT COUNT(*) FROM inv_ftn_items WHERE FTN_ID = ftn.FTN_ID) AS ITEM_COUNT
                FROM inv_ftns ftn
                WHERE ftn.BRANCH_ID = :branch
                ORDER BY ftn.FTN_ID DESC";
        $shipments = $this->oracle->select($sql, [':branch' => $branchId]);

        $stats = [
            'total'    => count($shipments),
            'approved' => count(array_filter($shipments, fn($s) => ($s['ftn_status'] ?? '') === 'QA_APPROVED')),
        ];

        return view('shipment.index', compact('shipments', 'stats'));
    }

    public function reports()
    {
        $branchId = AuthService::branchId();

        // Shipment reports with item details
        $sql = "SELECT ftn.FTN_NO, ftn.FTN_STATUS, ftni.ITEM_ID, ftni.DEPT_QTY, 
                       ftni.REJECTED_QTY, ii.ITEM_CODE, ii.ITEM_DESC
                FROM inv_ftns ftn
                JOIN inv_ftn_items ftni ON ftn.FTN_ID = ftni.FTN_ID
                LEFT JOIN inv_items ii ON ftni.ITEM_ID = ii.ITEM_ID
                WHERE ftn.BRANCH_ID = :branch
                ORDER BY ftn.FTN_ID DESC";
        $reports = $this->oracle->select($sql, [':branch' => $branchId]);

        return view('shipment.reports', compact('reports'));
    }

    public function shipmentDetail($orderNo)
    {
        try {
            $sql = "SELECT ftn.*, ftni.*, ii.ITEM_CODE, ii.ITEM_DESC FROM inv_ftns ftn JOIN inv_ftn_items ftni ON ftn.FTN_ID = ftni.FTN_ID LEFT JOIN inv_items ii ON ftni.ITEM_ID = ii.ITEM_ID WHERE ftn.FTN_NO = :no ORDER BY ftn.FTN_ID";
            $details = $this->oracle->select($sql, [':no' => $orderNo]);
        } catch (\Throwable $e) { $details = []; }
        return view('shipment.detail', compact('details', 'orderNo'));
    }

    public function deptShipmentDetail($orderNo, $deptId)
    {
        try {
            $sql = "SELECT ftn.*, ftni.*, ii.ITEM_CODE, ii.ITEM_DESC, d.DEPT_DESC FROM inv_ftns ftn JOIN inv_ftn_items ftni ON ftn.FTN_ID = ftni.FTN_ID LEFT JOIN inv_items ii ON ftni.ITEM_ID = ii.ITEM_ID LEFT JOIN DEPARTMENTS d ON :dept = d.DEPT_ID WHERE ftn.FTN_NO = :no ORDER BY ftn.FTN_ID";
            $details = $this->oracle->select($sql, [':no' => $orderNo, ':dept' => $deptId]);
            $dept = $this->oracle->selectOne("SELECT DEPT_DESC FROM DEPARTMENTS WHERE DEPT_ID = :id", [':id' => $deptId]);
        } catch (\Throwable $e) { $details = []; $dept = null; }
        return view('shipment.dept-detail', compact('details', 'orderNo', 'dept', 'deptId'));
    }
}
