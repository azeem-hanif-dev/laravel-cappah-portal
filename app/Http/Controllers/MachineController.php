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

        try {
            // Machines come from data_values (VALUE_SET_ID=132)
            // joined with machines_association and DEPARTMENTS.
            // KEY FIX: machines_association.MACHINE_ID references data_values.VALUE_SET_VALUE,
            //          NOT data_values.VALUE_ID (which is a separate PK).
            $sql = "SELECT ma.ASSOCIATION_ID, ma.MACHINE_ID, ma.MACHINE_CAPACITY,
                           ma.DESCRIPTION, ma.DEPTT_ID,
                           dv.VALUE_ID, dv.VALUE_SET_VALUE, dv.VALUE_SET_DESCRIPTION,
                           dv.STATUS, dv.SEGMENT1,
                           d.DEPT_DESC AS DEPARTMENT_NAME
                    FROM machines_association ma
                    JOIN data_values dv ON ma.MACHINE_ID = dv.VALUE_SET_VALUE
                    JOIN DEPARTMENTS d ON ma.DEPTT_ID = d.DEPT_ID
                    WHERE dv.VALUE_SET_ID = 132
                    ORDER BY ma.ASSOCIATION_ID DESC";
            $machines = $this->oracle->select($sql);
        } catch (\Throwable $e) {
            $machines = [];
        }

        $stats = [
            'total'       => count($machines),
            'running'     => count(array_filter($machines, fn($m) => ($m['status'] ?? '') === 'A')),
            'maintenance' => count(array_filter($machines, fn($m) => ($m['status'] ?? '') === 'M')),
            'offline'     => count(array_filter($machines, fn($m) => ($m['status'] ?? '') === 'I')),
        ];

        try {
            $departments = $this->oracle->select("SELECT DEPT_ID, DEPT_DESC FROM DEPARTMENTS ORDER BY DEPT_ID");
        } catch (\Throwable $e) {
            $departments = [];
        }

        return view('machines.index', compact('machines', 'stats', 'departments'));
    }

    // ─── Show Single Machine ──────────────────────────
    public function show($id)
    {
        try {
            $sql = "SELECT dv.*, d.DEPT_DESC AS DEPARTMENT_NAME
                    FROM data_values dv
                    LEFT JOIN machines_association ma ON dv.VALUE_SET_VALUE = ma.MACHINE_ID
                    LEFT JOIN DEPARTMENTS d ON ma.DEPTT_ID = d.DEPT_ID
                    WHERE dv.VALUE_ID = :id AND dv.VALUE_SET_ID = 132";
            $machine = $this->oracle->selectOne($sql, [':id' => $id]);
        } catch (\Throwable $e) {
            $machine = null;
        }

        if (!$machine) {
            return redirect()->route('machines.index')->with('error', 'Machine not found.');
        }

        try {
            $qrSql = "SELECT qmi.*, ii.ITEM_CODE, ii.ITEM_DESC
                      FROM QR_MOLD_ITEMS qmi
                      LEFT JOIN inv_items ii ON qmi.ITEM_ID = ii.ITEM_ID
                      WHERE qmi.MACHINE_ID = :mid";
            $qrItems = $this->oracle->select($qrSql, [':mid' => $id]);
        } catch (\Throwable $e) {
            $qrItems = [];
        }

        return view('machines.show', compact('machine', 'qrItems'));
    }

    // ─── Create Machine Form ──────────────────────────
    public function create()
    {
        try {
            $departments = $this->oracle->select("SELECT DEPT_ID, DEPT_DESC FROM DEPARTMENTS ORDER BY DEPT_ID");
        } catch (\Throwable $e) {
            $departments = [];
        }
        return view('machines.create', compact('departments'));
    }

    // ─── Store New Machine ────────────────────────────
    public function store(Request $request)
    {
        try {
            $nextId = $this->oracle->nextSeq('DATA_VALUES_Machines_S');
            if (!$nextId) {
                return back()->with('error', 'Failed to generate machine ID.')->withInput();
            }

            $sql = "INSERT INTO data_values (VALUE_ID, VALUE_SET_ID, VALUE_SET_VALUE, VALUE_SET_DESCRIPTION, STATUS, SEGMENT1)
                    VALUES (:id, 132, :name, :desc, 'A', :dept)";
            $result = $this->oracle->execute($sql, [
                ':id'   => $nextId,
                ':name' => $request->input('name'),
                ':desc' => $request->input('description', ''),
                ':dept' => $request->input('department_id', ''),
            ]);

            if ($result) {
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
        } catch (\Throwable $e) {
            // fall through to error
        }

        return back()->with('error', 'Failed to create machine.')->withInput();
    }

    // ─── Machine Overview (Dashboard) ─────────────────
    public function overview()
    {
        $departId = AuthService::departId();

        try {
            $sql = "SELECT d.DEPT_DESC, COUNT(ma.MACHINE_ID) AS MACHINE_COUNT
                    FROM DEPARTMENTS d
                    LEFT JOIN machines_association ma ON d.DEPT_ID = ma.DEPTT_ID
                    GROUP BY d.DEPT_ID, d.DEPT_DESC
                    ORDER BY d.DEPT_ID";
            $deptMachines = $this->oracle->select($sql);
        } catch (\Throwable $e) {
            $deptMachines = [];
        }

        try {
            $effSql = "SELECT dv.VALUE_SET_VALUE AS MACHINE_NAME,
                              COUNT(*) AS TOTAL_CHECKS,
                              SUM(CASE WHEN iqr.PARAM_RESULT = 'OK' THEN 1 ELSE 0 END) AS OK_COUNT
                       FROM INLINE_ITEM_QA_RESULTS iqr
                       JOIN data_values dv ON iqr.MACHINE_ID = dv.VALUE_ID AND dv.VALUE_SET_ID = 132
                       GROUP BY dv.VALUE_SET_VALUE
                       ORDER BY dv.VALUE_SET_VALUE";
            $machineEfficiency = $this->oracle->select($effSql);
        } catch (\Throwable $e) {
            $machineEfficiency = [];
        }

        return view('machines.overview', compact('deptMachines', 'machineEfficiency'));
    }

    // ─── Maintenance Records ──────────────────────────
    public function maintenance()
    {
        try {
            $sql = "SELECT ma.ASSOCIATION_ID, ma.MACHINE_ID, ma.MACHINE_CAPACITY,
                           ma.DESCRIPTION,
                           dv.VALUE_ID, dv.VALUE_SET_VALUE, dv.VALUE_SET_DESCRIPTION,
                           dv.STATUS, d.DEPT_DESC AS DEPARTMENT_NAME
                    FROM machines_association ma
                    JOIN data_values dv ON ma.MACHINE_ID = dv.VALUE_SET_VALUE
                    JOIN DEPARTMENTS d ON ma.DEPTT_ID = d.DEPT_ID
                    WHERE dv.VALUE_SET_ID = 132
                    ORDER BY ma.ASSOCIATION_ID DESC";
            $machines = $this->oracle->select($sql);
        } catch (\Throwable $e) {
            $machines = [];
        }

        return view('machines.maintenance', compact('machines'));
    }

    // ─── Department-Machine Association ──────────────
    public function association()
    {
        $departId = AuthService::departId();

        try {
            $sql = "SELECT ma.*, dv.VALUE_SET_VALUE AS MACHINE_NAME, dv.VALUE_SET_DESCRIPTION,
                           d.DEPT_DESC AS DEPARTMENT_NAME
                    FROM machines_association ma
                    JOIN data_values dv ON ma.MACHINE_ID = dv.VALUE_SET_VALUE AND dv.VALUE_SET_ID = 132
                    JOIN DEPARTMENTS d ON ma.DEPTT_ID = d.DEPT_ID
                    ORDER BY ma.ASSOCIATION_ID DESC";
            $associations = $this->oracle->select($sql);
        } catch (\Throwable $e) {
            $associations = [];
        }

        try {
            $departments = $this->oracle->select("SELECT DEPT_ID, DEPT_DESC FROM DEPARTMENTS ORDER BY DEPT_ID");
        } catch (\Throwable $e) {
            $departments = [];
        }

        try {
            $machines = $this->oracle->select("SELECT VALUE_ID, VALUE_SET_VALUE FROM data_values WHERE VALUE_SET_ID = 132");
        } catch (\Throwable $e) {
            $machines = [];
        }

        try {
            $total = $this->oracle->scalar("SELECT COUNT(*) FROM machines_association") ?? 0;
        } catch (\Throwable $e) {
            $total = 0;
        }

        return view('machines.association', compact('associations', 'departments', 'machines', 'total'));
    }

    public function storeAssociation(Request $request)
    {
        try {
            $nextId = $this->oracle->nextSeq('machines_association_s');
            $sql = "INSERT INTO machines_association (ASSOCIATION_ID, DEPTT_ID, MACHINE_ID, MACHINE_CAPACITY, DESCRIPTION)
                    VALUES (:id, :dept, :machine, :capacity, :desc)";
            $result = $this->oracle->execute($sql, [
                ':id' => $nextId, ':dept' => $request->input('department'),
                ':machine' => $request->input('machine'), ':capacity' => $request->input('capacity', 0),
                ':desc' => $request->input('description', ''),
            ]);
            if ($result) { $this->oracle->commit(); return back()->with('success', 'Association created.'); }
        } catch (\Throwable $e) {
        }
        return back()->with('error', 'Failed to create association.');
    }

    public function faultReport()
    {
        try {
            $departments = $this->oracle->select("SELECT DEPT_ID, DEPT_DESC FROM DEPARTMENTS ORDER BY DEPT_ID");
        } catch (\Throwable $e) {
            $departments = [];
        }
        return view('machines.fault-report', compact('departments'));
    }

    public function storeMaintenance(Request $request)
    {
        try {
            $nextId = $this->oracle->nextSeq('MACHINE_MAINT_LOG_S');
            $sql = "INSERT INTO MACHINE_MAINT_LOG (MAINT_LOG_ID, MACHINE_ID, DEPART_ID, MAINTAINANCE_BY, MAINTAINANCE_AMOUNT, PARTS_CHANGE, MAINTAINANCE_DATE, REMARKS)
                    VALUES (:id, :mid, :depart, :by, :amount, :parts, TO_DATE(:mdate,'YYYY-MM-DD'), :remarks)";
            $result = $this->oracle->execute($sql, [
                ':id' => $nextId, ':mid' => $request->input('machine_id'), ':depart' => $request->input('department_id'),
                ':by' => $request->input('maintained_by', ''), ':amount' => $request->input('amount', 0),
                ':parts' => $request->input('parts_changed', ''), ':mdate' => $request->input('maintenance_date', date('Y-m-d')),
                ':remarks' => $request->input('remarks', ''),
            ]);
            if ($result) { $this->oracle->commit(); return back()->with('success', 'Maintenance recorded.'); }
        } catch (\Throwable $e) {
        }
        return back()->with('error', 'Failed to record maintenance.');
    }

    public function machineDetail($id)
    {
        try {
            $sql = "SELECT ma.*, dv.VALUE_SET_VALUE AS MACHINE_NAME, dv.VALUE_SET_DESCRIPTION,
                           d.DEPT_DESC AS DEPARTMENT_NAME
                    FROM machines_association ma
                    JOIN data_values dv ON ma.MACHINE_ID = dv.VALUE_SET_VALUE AND dv.VALUE_SET_ID = 132
                    JOIN DEPARTMENTS d ON ma.DEPTT_ID = d.DEPT_ID
                    WHERE ma.ASSOCIATION_ID = :id";
            $machine = $this->oracle->selectOne($sql, [':id' => $id]);
        } catch (\Throwable $e) {
            $machine = null;
        }

        if (!$machine) {
            return redirect()->route('machines.index')->with('error', 'Machine not found.');
        }
        return view('machines.detail', compact('machine'));
    }

    public function machineUpdate($id)
    {
        try {
            $machine = $this->oracle->selectOne("SELECT * FROM machines_association WHERE ASSOCIATION_ID = :id", [':id' => $id]);
        } catch (\Throwable $e) {
            $machine = null;
        }

        try {
            $departments = $this->oracle->select("SELECT DEPT_ID, DEPT_DESC FROM DEPARTMENTS");
        } catch (\Throwable $e) {
            $departments = [];
        }

        try {
            $machines = $this->oracle->select("SELECT VALUE_ID, VALUE_SET_VALUE FROM data_values WHERE VALUE_SET_ID = 132");
        } catch (\Throwable $e) {
            $machines = [];
        }

        return view('machines.update', compact('machine', 'departments', 'machines'));
    }

    public function updateMachine(Request $request, $id)
    {
        try {
            $sql = "UPDATE machines_association SET DEPTT_ID = :dept, MACHINE_ID = :mid, MACHINE_CAPACITY = :cap, DESCRIPTION = :desc WHERE ASSOCIATION_ID = :id";
            $result = $this->oracle->execute($sql, [
                ':dept' => $request->input('department'), ':mid' => $request->input('machine'),
                ':cap' => $request->input('capacity', 0), ':desc' => $request->input('description', ''), ':id' => $id,
            ]);
            if ($result) { $this->oracle->commit(); return redirect()->route('machines.detail', $id)->with('success', 'Machine updated.'); }
        } catch (\Throwable $e) {
        }
        return back()->with('error', 'Failed to update.');
    }

    public function machineMold($id)
    {
        try {
            $machine = $this->oracle->selectOne(
                "SELECT ma.*, dv.VALUE_SET_VALUE AS MACHINE_NAME
                 FROM machines_association ma
                 JOIN data_values dv ON ma.MACHINE_ID = dv.VALUE_SET_VALUE AND dv.VALUE_SET_ID = 132
                 WHERE ma.ASSOCIATION_ID = :id",
                [':id' => $id]
            );
        } catch (\Throwable $e) {
            $machine = null;
        }

        try {
            $molds = $this->oracle->select("SELECT MOLD_ID FROM MOLD_ASSOCIATION WHERE MACHINE_ID = :mid", [':mid' => $machine['machine_id'] ?? $id]);
        } catch (\Throwable $e) {
            $molds = [];
        }

        return view('machines.mold', compact('machine', 'molds'));
    }

    public function storeMachineMold(Request $request, $id)
    {
        try {
            $nextId = $this->oracle->nextSeq('mold_association_s');
            $result = $this->oracle->execute("INSERT INTO mold_association (ID, MOLD_ID, MACHINE_ID) VALUES (:id, :mold, :mid)", [':id' => $nextId, ':mold' => $request->input('mold_id'), ':mid' => $request->input('machine_id')]);
            if ($result) { $this->oracle->commit(); return back()->with('success', 'Mold associated.'); }
        } catch (\Throwable $e) {
        }
        return back()->with('error', 'Failed.');
    }

    public function machineProducts($id)
    {
        try {
            $products = $this->oracle->select(
                "SELECT p.*, ii.ITEM_CODE, ii.ITEM_DESC
                 FROM PRODUCTS p
                 LEFT JOIN inv_items ii ON p.ITEM_ID = ii.ITEM_ID
                 WHERE p.PRODUCT_ID IN (
                     SELECT pm.PRODUCT_ID FROM PRODUCT_MOLDS pm
                     WHERE pm.MOLD_ID IN (
                         SELECT MOLD_ID FROM MOLD_ASSOCIATION WHERE MACHINE_ID = :mid
                     )
                 )",
                [':mid' => $id]
            );
        } catch (\Throwable $e) {
            try {
                $products = $this->oracle->select("SELECT p.*, ii.ITEM_CODE, ii.ITEM_DESC FROM PRODUCTS p LEFT JOIN inv_items ii ON p.ITEM_ID = ii.ITEM_ID WHERE ROWNUM <= 10");
            } catch (\Throwable $e2) {
                $products = [];
            }
        }
        return view('machines.products', compact('products'));
    }
}
