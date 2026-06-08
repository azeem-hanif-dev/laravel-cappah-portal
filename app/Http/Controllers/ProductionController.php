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

        $binds = [':branch' => $branchId];
        $whereClause = "WHERE BRANCH_ID = :branch";
        if ($departId) {
            $whereClause .= " AND DEPT_ID = :depart";
            $binds[':depart'] = $departId;
        }

        $sql = "SELECT * FROM dept_wise_production_v {$whereClause} ORDER BY RECEIVED_DATE DESC";
        $productionData = $this->oracle->select($sql, $binds);

        // Get production orders
        $poSql = "SELECT PRODUCTION_ORDER_ID, PRODUCTION_ORDER_NO, STATUS, BRANCH_ID
                  FROM sm_production_orders
                  WHERE BRANCH_ID = :branch
                  ORDER BY PRODUCTION_ORDER_ID DESC";
        $orders = $this->oracle->select($poSql, [':branch' => $branchId]);

        $stats = [
            'total_orders'    => count($orders),
            'active_orders'   => count(array_filter($orders, fn($o) => ($o['status'] ?? '') === 'APPROVED')),
            'total_production' => count($productionData),
        ];

        return view('production.index', compact('productionData', 'orders', 'stats'));
    }

    public function activity()
    {
        $departId = AuthService::departId();

        $sql = "SELECT ad.*, p.SUB_ACC_ID AS PROJECT_NAME, d.DEPT_DESC AS DEPARTMENT_NAME
                FROM ACTIVITY_DAILY ad
                LEFT JOIN PROJECTS p ON ad.PROJECT_ID = p.PROJECT_ID
                LEFT JOIN DEPARTMENTS d ON ad.DEPART_ID = d.DEPT_ID
                WHERE ad.DEPART_ID = :depart OR :depart IS NULL
                ORDER BY ad.ACTIVITY_DATE DESC, ad.ACTIVITY_ID DESC";
        $activities = $this->oracle->select($sql, [':depart' => $departId]);

        return view('production.activity', compact('activities'));
    }

    public function completion()
    {
        $departId = AuthService::departId();
        $branchId = AuthService::branchId();

        $sql = "SELECT * FROM dept_wise_production_v
                WHERE BRANCH_ID = :branch
                ORDER BY RECEIVED_DATE DESC";
        $completions = $this->oracle->select($sql, [':branch' => $branchId]);

        return view('production.completion', compact('completions'));
    }
}
