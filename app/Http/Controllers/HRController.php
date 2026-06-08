<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\OracleService;
use App\Services\AuthService;

class HRController extends Controller
{
    private OracleService $oracle;

    public function __construct()
    {
        $this->oracle = OracleService::instance();
    }

    public function index()
    {
        // Employee stats
        $empSql = "SELECT COUNT(*) AS TOTAL FROM HR_EMPLOYEES";
        $totalEmp = (int)($this->oracle->scalar($empSql) ?? 0);

        // Attendance stats for today
        $attSql = "SELECT COUNT(DISTINCT EMP_ID) AS CNT 
                   FROM HR_ATT_LOG 
                   WHERE TRUNC(ATTENDANCE_DATE) = TRUNC(SYSDATE)";
        $presentToday = (int)($this->oracle->scalar($attSql) ?? 0);

        // Department-wise employee counts
        $deptSql = "SELECT DEPT_DESC, COUNT(*) AS EMP_COUNT
                    FROM HR_EMPLOYEES he
                    JOIN DEPARTMENTS d ON he.DEPT_ID = d.DEPT_ID
                    GROUP BY DEPT_DESC
                    ORDER BY DEPT_DESC";
        $deptEmployees = $this->oracle->select($deptSql);

        $stats = [
            'total'         => $totalEmp,
            'present_today' => $presentToday,
            'on_leave'      => (int)($totalEmp * 0.10), // Estimated
        ];

        return view('hr.index', compact('stats', 'deptEmployees'));
    }

    public function employees()
    {
        $sql = "SELECT he.*, d.DEPT_DESC AS DEPARTMENT_NAME
                FROM HR_EMPLOYEES he
                LEFT JOIN DEPARTMENTS d ON he.DEPT_ID = d.DEPT_ID
                ORDER BY he.EMP_ID";
        $employees = $this->oracle->select($sql);

        return view('hr.employees', compact('employees'));
    }

    public function attendance()
    {
        $sql = "SELECT hal.*, he.EMP_NAME, he.EMP_NO
                FROM HR_ATT_LOG hal
                LEFT JOIN HR_EMPLOYEES he ON hal.EMP_ID = he.EMP_ID
                WHERE TRUNC(hal.ATTENDANCE_DATE) >= TRUNC(SYSDATE) - 30
                ORDER BY hal.ATTENDANCE_DATE DESC, hal.TRAN_TIME DESC";
        $attendance = $this->oracle->select($sql);

        return view('hr.attendance', compact('attendance'));
    }

    public function leaves()
    {
        // Employee leaves data
        $sql = "SELECT * FROM (SELECT * FROM HR_EMPLOYEES ORDER BY EMP_ID) WHERE ROWNUM <= 50";
        $employees = $this->oracle->select($sql);

        return view('hr.leaves', compact('employees'));
    }

    public function recruitment()
    {
        return view('hr.recruitment');
    }
}
