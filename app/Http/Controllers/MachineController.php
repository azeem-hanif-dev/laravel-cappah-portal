<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\OracleService;
use App\Services\AuthService;

class MachineController extends Controller
{
    private OracleService $oracle;

    public function __construct()
    {
        $this->oracle = OracleService::instance();
    }

    // ─── List All Machines ────────────────────────────
    public function index()
    {
        $departId = AuthService::departId();

        // Get machines from data_values where value_set_id = 132
        $sql = "SELECT dv.VALUE_ID, dv.VALUE_SET_VALUE, dv.VALUE_SET_DESCRIPTION,
                       dv.STATUS, dv.SEGMENT1,
                       d.DEPT_DESC AS DEPARTMENT_NAME
                FROM data_values dv
                LEFT JOIN machines_association ma ON dv.VALUE_ID = ma.MACHINE_ID
                LEFT JOIN DEPARTMENTS d ON ma.DEPTT_ID = d.DEPT_ID
                WHERE dv.VALUE_SET_ID = 132
                ORDER BY dv.VALUE_ID";

        $machines = $this->oracle->select($sql);

        $stats = [
            'total'       => count($machines),
            'running'     => count(array_filter($machines, fn($m) => ($m['status'] ?? '') === 'A')),
            'maintenance' => count(array_filter($machines, fn($m) => ($m['status'] ?? '') === 'M')),
            'offline'     => count(array_filter($machines, fn($m) => ($m['status'] ?? '') === 'I')),
        ];

        // Get departments for filter
        $departments = $this->oracle->select("SELECT DEPT_ID, DEPT_DESC FROM DEPARTMENTS ORDER BY DEPT_ID");

        return view('machines.index', compact('machines', 'stats', 'departments'));
    }

    // ─── Show Single Machine ──────────────────────────
    public function show($id)
    {
        $sql = "SELECT dv.*, d.DEPT_DESC AS DEPARTMENT_NAME
                FROM data_values dv
                LEFT JOIN machines_association ma ON dv.VALUE_ID = ma.MACHINE_ID
                LEFT JOIN DEPARTMENTS d ON ma.DEPTT_ID = d.DEPT_ID
                WHERE dv.VALUE_ID = :id AND dv.VALUE_SET_ID = 132";

        $machine = $this->oracle->selectOne($sql, [':id' => $id]);

        if (!$machine) {
            return redirect()->route('machines.index')->with('error', 'Machine not found.');
        }

        // Get associated items for this machine (QR)
        $qrSql = "SELECT qmi.*, ii.ITEM_CODE, ii.ITEM_DESC
                  FROM QR_MOLD_ITEMS qmi
                  LEFT JOIN inv_items ii ON qmi.ITEM_ID = ii.ITEM_ID
                  WHERE qmi.MACHINE_ID = :mid";
        $qrItems = $this->oracle->select($qrSql, [':mid' => $id]);

        return view('machines.show', compact('machine', 'qrItems'));
    }

    // ─── Create Machine Form ──────────────────────────
    public function create()
    {
        $departments = $this->oracle->select("SELECT DEPT_ID, DEPT_DESC FROM DEPARTMENTS ORDER BY DEPT_ID");
        return view('machines.create', compact('departments'));
    }

    // ─── Store New Machine ────────────────────────────
    public function store(Request $request)
    {
        $nextId = $this->oracle->nextSeq('DATA_VALUES_Machines_S');

        $sql = "INSERT INTO data_values (VALUE_ID, VALUE_SET_ID, VALUE_SET_VALUE, VALUE_SET_DESCRIPTION, STATUS, SEGMENT1)
                VALUES (:id, 132, :name, :desc, 'A', :dept)";

        $result = $this->oracle->execute($sql, [
            ':id'   => $nextId,
            ':name' => $request->input('name'),
            ':desc' => $request->input('description', ''),
            ':dept' => $request->input('department_id', ''),
        ]);

        if ($result) {
            // Associate with department if specified
            $deptId = $request->input('department_id');
            if ($deptId) {
                $this->oracle->execute(
                    "INSERT INTO machines_association (DEPTT_ID, MACHINE_ID) VALUES (:dept, :mid)",
                    [':dept' => $deptId, ':mid' => $nextId]
                );
            }

            $this->oracle->commit();
            return redirect()->route('machines.show', $nextId)
                ->with('success', 'Machine created successfully.');
        }

        return back()->with('error', 'Failed to create machine.')->withInput();
    }

    // ─── Machine Overview (Dashboard) ─────────────────
    public function overview()
    {
        $departId = AuthService::departId();

        // Department-wise machine counts
        $sql = "SELECT d.DEPT_DESC, COUNT(ma.MACHINE_ID) AS MACHINE_COUNT
                FROM DEPARTMENTS d
                LEFT JOIN machines_association ma ON d.DEPT_ID = ma.DEPTT_ID
                GROUP BY d.DEPT_ID, d.DEPT_DESC
                ORDER BY d.DEPT_ID";
        $deptMachines = $this->oracle->select($sql);

        // Machine efficiency from QA results
        $effSql = "SELECT dv.VALUE_SET_VALUE AS MACHINE_NAME,
                          COUNT(*) AS TOTAL_CHECKS,
                          SUM(CASE WHEN iqr.PARAM_RESULT = 'OK' THEN 1 ELSE 0 END) AS OK_COUNT
                   FROM INLINE_ITEM_QA_RESULTS iqr
                   JOIN data_values dv ON iqr.MACHINE_ID = dv.VALUE_ID AND dv.VALUE_SET_ID = 132
                   GROUP BY dv.VALUE_SET_VALUE
                   ORDER BY dv.VALUE_SET_VALUE";
        $machineEfficiency = $this->oracle->select($effSql);

        return view('machines.overview', compact('deptMachines', 'machineEfficiency'));
    }

    // ─── Maintenance Records ──────────────────────────
    public function maintenance()
    {
        // Maintenance data would typically come from a dedicated table
        // For now, get machines and show their maintenance status
        $sql = "SELECT dv.VALUE_ID, dv.VALUE_SET_VALUE, dv.VALUE_SET_DESCRIPTION,
                       dv.STATUS, d.DEPT_DESC AS DEPARTMENT_NAME
                FROM data_values dv
                LEFT JOIN machines_association ma ON dv.VALUE_ID = ma.MACHINE_ID
                LEFT JOIN DEPARTMENTS d ON ma.DEPTT_ID = d.DEPT_ID
                WHERE dv.VALUE_SET_ID = 132
                ORDER BY dv.VALUE_ID";
        $machines = $this->oracle->select($sql);

        return view('machines.maintenance', compact('machines'));
    }
}
