<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\OracleService;
use App\Services\AuthService;

class ProductionController extends Controller
{
    private OracleService $oracle;

    public function __construct()
    {
        $this->oracle = OracleService::instance();
    }

    public function index()
    {
        $departId = AuthService::departId();
        $branchId = AuthService::branchId();

        $productionData = [];
        $orders = [];

        try {
            $binds = [':branch' => $branchId];
            $whereClause = "WHERE BRANCH_ID = :branch";
            if ($departId) {
                $whereClause .= " AND DEPT_ID = :depart";
                $binds[':depart'] = $departId;
            }

            $sql = "SELECT * FROM dept_wise_production_v {$whereClause} ORDER BY RECEIVED_DATE DESC";
            $productionData = $this->oracle->select($sql, $binds);
        } catch (\Throwable $e) {
            $productionData = [];
        }

        try {
            $poSql = "SELECT PRODUCTION_ORDER_ID, PRODUCTION_ORDER_NO, STATUS, BRANCH_ID
                      FROM sm_production_orders
                      WHERE BRANCH_ID = :branch
                      ORDER BY PRODUCTION_ORDER_ID DESC";
            $orders = $this->oracle->select($poSql, [':branch' => $branchId]);
        } catch (\Throwable $e) {
            $orders = [];
        }

        $stats = [
            'total_orders'    => count($orders),
            'active_orders'   => count(array_filter($orders, fn($o) => ($o['status'] ?? '') === 'APPROVED')),
            'total_production' => count($productionData),
        ];

        $departments = [];
        try {
            $departments = $this->oracle->select("SELECT DEPT_ID, DEPT_DESC FROM DEPARTMENTS ORDER BY DEPT_ID");
        } catch (\Exception $e) {
        }

        return view('production.index', compact('productionData', 'orders', 'stats', 'departments'));
    }

    public function activity()
    {
        $departId = AuthService::departId();

        try {
            $sql = "SELECT ad.*, p.SUB_ACC_ID AS PROJECT_NAME, d.DEPT_DESC AS DEPARTMENT_NAME
                    FROM ACTIVITY_DAILY ad
                    LEFT JOIN PROJECTS p ON ad.PROJECT_ID = p.PROJECT_ID
                    LEFT JOIN DEPARTMENTS d ON ad.DEPART_ID = d.DEPT_ID
                    WHERE ad.DEPART_ID = :depart OR :depart IS NULL
                    ORDER BY ad.ACTIVITY_DATE DESC, ad.ACTIVITY_ID DESC";
            $activities = $this->oracle->select($sql, [':depart' => $departId]);
        } catch (\Throwable $e) {
            $activities = [];
        }

        return view('production.activity', compact('activities'));
    }

    public function completion(Request $request)
    {
        $departId = AuthService::departId();
        $branchId = AuthService::branchId();

        $fromDate = $request->input('from_date', '');
        $toDate = $request->input('to_date', '');

        $completions = [];
        $totalQty = 0;

        try {
            $binds = [':branch' => $branchId];
            $whereClause = "WHERE BRANCH_ID = :branch";

            if ($fromDate !== '') {
                $whereClause .= " AND RECEIVED_DATE >= TO_DATE(:from_date, 'YYYY-MM-DD')";
                $binds[':from_date'] = $fromDate;
            }
            if ($toDate !== '') {
                $whereClause .= " AND RECEIVED_DATE <= TO_DATE(:to_date, 'YYYY-MM-DD')";
                $binds[':to_date'] = $toDate;
            }

            $sql = "SELECT * FROM dept_wise_production_v {$whereClause} ORDER BY RECEIVED_DATE DESC";
            $completions = $this->oracle->select($sql, $binds);

            foreach ($completions as $c) {
                $totalQty += floatval($c['qty'] ?? $c['quantity'] ?? $c['total_qty'] ?? 0);
            }
        } catch (\Throwable $e) {
            $completions = [];
            $totalQty = 0;
        }

        return view('production.completion', compact('completions', 'fromDate', 'toDate', 'totalQty'));
    }

    public function machineActivity($machineId)
    {
        try {
            $sql = "SELECT poi.*, ii.ITEM_CODE, ii.ITEM_DESC, ia.*, po.PRODUCTION_ORDER_NO
                    FROM PO_ITEMS_MACHINE_ASSOC ia
                    JOIN sm_production_order_items poi ON ia.PO_ITEM_ID = poi.PRODUCTION_ORDER_ITEM_ID
                    JOIN sm_production_orders po ON poi.PRODUCTION_ORDER_ID = po.PRODUCTION_ORDER_ID
                    LEFT JOIN inv_items ii ON poi.ITEM_ID = ii.ITEM_ID
                    WHERE ia.MACHINE_ID = :mid AND po.STATUS = 'APPROVED'";
            $items = $this->oracle->select($sql, [':mid' => $machineId]);
        } catch (\Throwable $e) {
            $items = [];
        }

        try {
            $machine = $this->oracle->selectOne("SELECT dv.* FROM data_values dv WHERE dv.VALUE_ID = :id AND dv.VALUE_SET_ID = 132", [':id' => $machineId]);
        } catch (\Throwable $e) {
            $machine = null;
        }

        return view('production.machine-activity', compact('items', 'machine'));
    }

    public function planning()
    {
        $departId = AuthService::departId();

        try {
            $sql = "SELECT po.*, d.DEPT_DESC FROM sm_production_orders po LEFT JOIN DEPARTMENTS d ON po.DEPT_ID = d.DEPT_ID WHERE po.STATUS = 'APPROVED' ORDER BY po.PRODUCTION_ORDER_ID DESC";
            $orders = $this->oracle->select($sql);
        } catch (\Throwable $e) {
            $orders = [];
        }

        try {
            $departments = $this->oracle->select("SELECT DEPT_ID, DEPT_DESC FROM DEPARTMENTS");
        } catch (\Throwable $e) {
            $departments = [];
        }

        return view('production.planning', compact('orders', 'departments'));
    }

    public function stockList()
    {
        try {
            $sql = "SELECT * FROM (SELECT ii.ITEM_ID, ii.ITEM_CODE, ii.ITEM_DESC, ii.UOM, NVL((SELECT SUM(QTY) FROM inv_stock_ledger WHERE ITEM_ID = ii.ITEM_ID), 0) AS STOCK FROM inv_items ii WHERE ii.IS_ACTIVE = 'Y' ORDER BY ii.ITEM_ID) WHERE ROWNUM <= 500";
            $items = $this->oracle->select($sql);
        } catch (\Throwable $e) {
            $items = [];
        }
        return view('stock.index', compact('items'));
    }
}
