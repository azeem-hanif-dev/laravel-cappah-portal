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

    // ─── Department-Machine Association ──────────────
    public function association()
    {
        $departId = AuthService::departId();
        $sql = "SELECT ma.*, dv.VALUE_SET_VALUE AS MACHINE_NAME, dv.VALUE_SET_DESCRIPTION,
                       d.DEPT_DESC AS DEPARTMENT_NAME
                FROM machines_association ma
                LEFT JOIN data_values dv ON ma.MACHINE_ID = dv.VALUE_ID AND dv.VALUE_SET_ID = 132
                LEFT JOIN DEPARTMENTS d ON ma.DEPTT_ID = d.DEPT_ID
                ORDER BY ma.ASSOCIATION_ID DESC";
        $associations = $this->oracle->select($sql);
        $departments = $this->oracle->select("SELECT DEPT_ID, DEPT_DESC FROM DEPARTMENTS ORDER BY DEPT_ID");
        $machines = $this->oracle->select("SELECT VALUE_ID, VALUE_SET_VALUE FROM data_values WHERE VALUE_SET_ID = 132");
        $total = $this->oracle->scalar("SELECT COUNT(*) FROM machines_association") ?? 0;
        return view('machines.association', compact('associations', 'departments', 'machines', 'total'));
    }

    public function storeAssociation(Request $request)
    {
        $nextId = $this->oracle->nextSeq('machines_association_s');
        $sql = "INSERT INTO machines_association (ASSOCIATION_ID, DEPTT_ID, MACHINE_ID, MACHINE_CAPACITY, DESCRIPTION)
                VALUES (:id, :dept, :machine, :capacity, :desc)";
        $result = $this->oracle->execute($sql, [
            ':id' => $nextId, ':dept' => $request->input('department'),
            ':machine' => $request->input('machine'), ':capacity' => $request->input('capacity', 0),
            ':desc' => $request->input('description', ''),
        ]);
        if ($result) { $this->oracle->commit(); return back()->with('success', 'Association created.'); }
        return back()->with('error', 'Failed to create association.');
    }

    public function faultReport()
    {
        $departments = $this->oracle->select("SELECT DEPT_ID, DEPT_DESC FROM DEPARTMENTS ORDER BY DEPT_ID");
        return view('machines.fault-report', compact('departments'));
    }

    public function storeMaintenance(Request $request)
    {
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
        return back()->with('error', 'Failed to record maintenance.');
    }

    public function machineDetail($id)
    {
        $sql = "SELECT ma.*, dv.VALUE_SET_VALUE AS MACHINE_NAME, dv.VALUE_SET_DESCRIPTION,
                       d.DEPT_DESC AS DEPARTMENT_NAME
                FROM machines_association ma
                LEFT JOIN data_values dv ON ma.MACHINE_ID = dv.VALUE_ID AND dv.VALUE_SET_ID = 132
                LEFT JOIN DEPARTMENTS d ON ma.DEPTT_ID = d.DEPT_ID
                WHERE ma.ASSOCIATION_ID = :id";
        $machine = $this->oracle->selectOne($sql, [':id' => $id]);
        if (!$machine) return redirect()->route('machines.index')->with('error', 'Machine not found.');
        return view('machines.detail', compact('machine'));
    }

    public function machineUpdate($id)
    {
        $machine = $this->oracle->selectOne("SELECT * FROM machines_association WHERE ASSOCIATION_ID = :id", [':id' => $id]);
        $departments = $this->oracle->select("SELECT DEPT_ID, DEPT_DESC FROM DEPARTMENTS");
        $machines = $this->oracle->select("SELECT VALUE_ID, VALUE_SET_VALUE FROM data_values WHERE VALUE_SET_ID = 132");
        return view('machines.update', compact('machine', 'departments', 'machines'));
    }

    public function updateMachine(Request $request, $id)
    {
        $sql = "UPDATE machines_association SET DEPTT_ID = :dept, MACHINE_ID = :mid, MACHINE_CAPACITY = :cap, DESCRIPTION = :desc WHERE ASSOCIATION_ID = :id";
        $result = $this->oracle->execute($sql, [
            ':dept' => $request->input('department'), ':mid' => $request->input('machine'),
            ':cap' => $request->input('capacity', 0), ':desc' => $request->input('description', ''), ':id' => $id,
        ]);
        if ($result) { $this->oracle->commit(); return redirect()->route('machines.detail', $id)->with('success', 'Machine updated.'); }
        return back()->with('error', 'Failed to update.');
    }

    public function machineMold($id)
    {
        $machine = $this->oracle->selectOne("SELECT ma.*, dv.VALUE_SET_VALUE AS MACHINE_NAME FROM machines_association ma LEFT JOIN data_values dv ON ma.MACHINE_ID = dv.VALUE_ID AND dv.VALUE_SET_ID = 132 WHERE ma.ASSOCIATION_ID = :id", [':id' => $id]);
        $molds = $this->oracle->select("SELECT MOLD_ID FROM MOLD_ASSOCIATION WHERE MACHINE_ID = :mid", [':mid' => $machine['machine_id'] ?? $id]);
        return view('machines.mold', compact('machine', 'molds'));
    }

    public function storeMachineMold(Request $request, $id)
    {
        $nextId = $this->oracle->nextSeq('mold_association_s');
        $result = $this->oracle->execute("INSERT INTO mold_association (ID, MOLD_ID, MACHINE_ID) VALUES (:id, :mold, :mid)", [':id' => $nextId, ':mold' => $request->input('mold_id'), ':mid' => $request->input('machine_id')]);
        if ($result) { $this->oracle->commit(); return back()->with('success', 'Mold associated.'); }
        return back()->with('error', 'Failed.');
    }

    public function machineProducts($id)
    {
        try { $products = $this->oracle->select("SELECT p.*, ii.ITEM_CODE, ii.ITEM_DESC FROM PRODUCTS p LEFT JOIN inv_items ii ON p.ITEM_ID = ii.ITEM_ID WHERE p.PRODUCT_ID IN (SELECT pm.PRODUCT_ID FROM PRODUCT_MOLDS pm WHERE pm.MOLD_ID IN (SELECT MOLD_ID FROM MOLD_ASSOCIATION WHERE MACHINE_ID = :mid))", [':mid' => $id]); }
        catch (\Throwable $e) { $products = $this->oracle->select("SELECT p.*, ii.ITEM_CODE, ii.ITEM_DESC FROM PRODUCTS p LEFT JOIN inv_items ii ON p.ITEM_ID = ii.ITEM_ID WHERE ROWNUM <= 10"); }
        return view('machines.products', compact('products'));
    }
}
