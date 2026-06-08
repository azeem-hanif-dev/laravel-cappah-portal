<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\OracleService;
use App\Services\AuthService;

class QualityController extends Controller
{
    private OracleService $oracle;

    public function __construct()
    {
        $this->oracle = OracleService::instance();
    }

    public function index()
    {
        // Quality check statistics
        $statsSql = "SELECT 
                        COUNT(*) AS TOTAL_CHECKS,
                        SUM(CASE WHEN PARAM_RESULT = 'OK' THEN 1 ELSE 0 END) AS OK_COUNT,
                        SUM(CASE WHEN PARAM_RESULT != 'OK' THEN 1 ELSE 0 END) AS REJ_COUNT
                     FROM INLINE_ITEM_QA_RESULTS
                     WHERE TRUNC(QUALITY_DATE) >= TRUNC(SYSDATE) - 30";
        $stats = $this->oracle->selectOne($statsSql);

        $total = (int)($stats['total_checks'] ?? 0);
        $ok = (int)($stats['ok_count'] ?? 0);
        $rej = (int)($stats['rej_count'] ?? 0);

        $score = $total > 0 ? round(($ok / $total) * 100, 1) : 0;

        // Recent QA results
        $recentSql = "SELECT iqr.*, ii.ITEM_CODE, ii.ITEM_DESC, 
                             dv.VALUE_SET_VALUE AS MACHINE_NAME,
                             d.DEPT_DESC AS DEPARTMENT_NAME
                      FROM INLINE_ITEM_QA_RESULTS iqr
                      LEFT JOIN inv_items ii ON iqr.ITEM_ID = ii.ITEM_ID
                      LEFT JOIN data_values dv ON iqr.MACHINE_ID = dv.VALUE_ID AND dv.VALUE_SET_ID = 132
                      LEFT JOIN DEPARTMENTS d ON iqr.DEPT_ID = d.DEPT_ID
                      ORDER BY iqr.QUALITY_DATE DESC";
        $recentResults = $this->oracle->select($recentSql);

        return view('quality.index', compact('stats', 'score', 'recentResults'));
    }

    public function parameters()
    {
        // Get QR parameters
        $sql = "SELECT qp.*, ii.ITEM_CODE, ii.ITEM_DESC
                FROM QR_PARAMES qp
                LEFT JOIN inv_items ii ON qp.ITEM_ID = ii.ITEM_ID
                ORDER BY qp.PARAME_ID DESC";
        $parameters = $this->oracle->select($sql);

        // Get items for dropdown
        $itemsSql = "SELECT * FROM (SELECT ITEM_ID, ITEM_CODE, ITEM_DESC FROM inv_items ORDER BY ITEM_ID) WHERE ROWNUM <= 200";
        $items = $this->oracle->select($itemsSql);

        return view('quality.parameters', compact('parameters', 'items'));
    }

    public function reports()
    {
        // Quality reports by date
        $sql = "SELECT TRUNC(QUALITY_DATE) AS REPORT_DATE,
                       COUNT(*) AS TOTAL,
                       SUM(CASE WHEN PARAM_RESULT = 'OK' THEN 1 ELSE 0 END) AS OK_COUNT,
                       SUM(CASE WHEN PARAM_RESULT != 'OK' THEN 1 ELSE 0 END) AS REJ_COUNT
                FROM INLINE_ITEM_QA_RESULTS
                WHERE QUALITY_DATE >= TRUNC(SYSDATE) - 30
                GROUP BY TRUNC(QUALITY_DATE)
                ORDER BY TRUNC(QUALITY_DATE) DESC";
        $reports = $this->oracle->select($sql);

        return view('quality.reports', compact('reports'));
    }
}
