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
        $total = 0;
        $ok = 0;
        $rej = 0;
        $score = 0;
        $recentResults = [];

        try {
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
        } catch (\Throwable $e) {
            $total = 0;
            $ok = 0;
            $rej = 0;
            $score = 0;
        }

        try {
            $recentSql = "SELECT iqr.*, ii.ITEM_CODE, ii.ITEM_DESC,
                                 dv.VALUE_SET_VALUE AS MACHINE_NAME,
                                 d.DEPT_DESC AS DEPARTMENT_NAME
                          FROM INLINE_ITEM_QA_RESULTS iqr
                          LEFT JOIN inv_items ii ON iqr.ITEM_ID = ii.ITEM_ID
                          LEFT JOIN data_values dv ON iqr.MACHINE_ID = dv.VALUE_ID AND dv.VALUE_SET_ID = 132
                          LEFT JOIN DEPARTMENTS d ON iqr.DEPT_ID = d.DEPT_ID
                          ORDER BY iqr.QUALITY_DATE DESC";
            $recentResults = $this->oracle->select($recentSql);
        } catch (\Throwable $e) {
            $recentResults = [];
        }

        $stats = [
            'total_checks' => $total,
            'ok_count'     => $ok,
            'rej_count'    => $rej,
        ];

        return view('quality.index', compact('stats', 'score', 'recentResults'));
    }

    public function parameters()
    {
        try {
            $sql = "SELECT qp.*, ii.ITEM_CODE, ii.ITEM_DESC
                    FROM QR_PARAMES qp
                    LEFT JOIN inv_items ii ON qp.ITEM_ID = ii.ITEM_ID
                    ORDER BY qp.PARAME_ID DESC";
            $parameters = $this->oracle->select($sql);
        } catch (\Throwable $e) {
            $parameters = [];
        }

        try {
            $itemsSql = "SELECT * FROM (SELECT ITEM_ID, ITEM_CODE, ITEM_DESC FROM inv_items ORDER BY ITEM_ID) WHERE ROWNUM <= 200";
            $items = $this->oracle->select($itemsSql);
        } catch (\Throwable $e) {
            $items = [];
        }

        return view('quality.parameters', compact('parameters', 'items'));
    }

    public function reports()
    {
        try {
            $sql = "SELECT TRUNC(QUALITY_DATE) AS REPORT_DATE,
                           COUNT(*) AS TOTAL,
                           SUM(CASE WHEN PARAM_RESULT = 'OK' THEN 1 ELSE 0 END) AS OK_COUNT,
                           SUM(CASE WHEN PARAM_RESULT != 'OK' THEN 1 ELSE 0 END) AS REJ_COUNT
                    FROM INLINE_ITEM_QA_RESULTS
                    WHERE QUALITY_DATE >= TRUNC(SYSDATE) - 30
                    GROUP BY TRUNC(QUALITY_DATE)
                    ORDER BY TRUNC(QUALITY_DATE) DESC";
            $reports = $this->oracle->select($sql);
        } catch (\Throwable $e) {
            $reports = [];
        }

        return view('quality.reports', compact('reports'));
    }

    public function orderReport()
    {
        $poNum = request('po_num');
        $results = [];
        if ($poNum) {
            try {
                $sql = "SELECT iqr.*, ii.ITEM_CODE, ii.ITEM_DESC FROM INLINE_ITEM_QA_RESULTS iqr LEFT JOIN inv_items ii ON iqr.ITEM_ID = ii.ITEM_ID WHERE iqr.PO_ID = :po ORDER BY iqr.QUALITY_DATE DESC";
                $results = $this->oracle->select($sql, [':po' => $poNum]);
            } catch (\Throwable $e) {
                $results = [];
            }
        }
        return view('quality.order-report', compact('results', 'poNum'));
    }

    public function dateReport()
    {
        $date = request('date', date('Y-m-d'));
        $results = [];
        $summary = [];

        try {
            $sql = "SELECT iqr.*, ii.ITEM_CODE, ii.ITEM_DESC FROM INLINE_ITEM_QA_RESULTS iqr LEFT JOIN inv_items ii ON iqr.ITEM_ID = ii.ITEM_ID WHERE TRUNC(iqr.QUALITY_DATE) = TO_DATE(:dt, 'YYYY-MM-DD') ORDER BY iqr.QUALITY_DATE DESC";
            $results = $this->oracle->select($sql, [':dt' => $date]);
            $summary = $this->oracle->select("SELECT USER_NAME, SUM(REJ_QTY) AS REJ_QTY, SUM(OK_QTY) AS OK_QTY FROM INLINE_ITEM_QA_RESULTS WHERE TRUNC(QUALITY_DATE) = TO_DATE(:dt, 'YYYY-MM-DD') GROUP BY USER_NAME", [':dt' => $date]);
        } catch (\Throwable $e) {
            $results = [];
            $summary = [];
        }

        return view('quality.date-report', compact('results', 'summary', 'date'));
    }

    public function qcItems()
    {
        try {
            $sql = "SELECT * FROM (SELECT ITEM_ID, ITEM_CODE, ITEM_DESC FROM inv_items WHERE SALEABLE = 'Y' OR IS_SEMI_FINISHED = 'Y' OR FINISHED_PRODUCT = 'Y' ORDER BY ITEM_ID) WHERE ROWNUM <= 200";
            $items = $this->oracle->select($sql);
        } catch (\Throwable $e) {
            $items = [];
        }
        return view('quality.qc-items', compact('items'));
    }
}
