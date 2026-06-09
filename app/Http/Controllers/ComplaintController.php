<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\OracleService;
use App\Services\AuthService;

class ComplaintController extends Controller
{
    private OracleService $oracle;

    public function __construct()
    {
        $this->oracle = OracleService::instance();
    }

    public function index(Request $request)
    {
        $departId = AuthService::departId();

        $whereClause = "WHERE 1=1";
        $binds = [];

        $selectedStatus = $request->input('status', '');
        $selectedDepartment = $request->input('department', '');

        if ($selectedStatus !== '') {
            $whereClause .= " AND c.COMPLAINT_STATUS = :status";
            $binds[':status'] = $selectedStatus;
        }

        if ($selectedDepartment !== '') {
            $whereClause .= " AND c.DEPARTMENT_ID = :depart";
            $binds[':depart'] = $selectedDepartment;
        } elseif ($departId) {
            $whereClause .= " AND c.DEPARTMENT_ID = :depart";
            $binds[':depart'] = $departId;
        }

        $sql = "SELECT c.*, sau.FULL_NAME AS COMPLAINT_BY_NAME, ct.TYPES_DESC AS COMPLAINT_TYPE_NAME
                FROM COMPLAINTS c
                LEFT JOIN SYS_APP_USERS sau ON c.COMPLAINT_BY = sau.USER_ID
                LEFT JOIN COMPLAINT_TYPES ct ON c.COMPLAINT_TYPE = ct.TYPES_ID
                {$whereClause}
                ORDER BY c.COMPLAINT_ID DESC";

        $complaints = $this->oracle->select($sql, $binds);

        $stats = [
            'total'   => count($complaints),
            'open'    => count(array_filter($complaints, fn($c) => ($c['complaint_status'] ?? '') === 'CREATED')),
            'resolved' => count(array_filter($complaints, fn($c) => ($c['complaint_status'] ?? '') === 'CLOSED')),
        ];

        $departments = [];
        try {
            $departments = $this->oracle->select("SELECT DEPT_ID, DEPT_DESC FROM DEPARTMENTS ORDER BY DEPT_ID");
        } catch (\Exception $e) {
        }

        return view('complaints.index', compact('complaints', 'stats', 'departments'));
    }

    public function show($id)
    {
        $sql = "SELECT c.*, sau.FULL_NAME AS COMPLAINT_BY_NAME, ct.TYPES_DESC AS COMPLAINT_TYPE_NAME
                FROM COMPLAINTS c
                LEFT JOIN SYS_APP_USERS sau ON c.COMPLAINT_BY = sau.USER_ID
                LEFT JOIN COMPLAINT_TYPES ct ON c.COMPLAINT_TYPE = ct.TYPES_ID
                WHERE c.COMPLAINT_ID = :id";
        $complaint = $this->oracle->selectOne($sql, [':id' => $id]);

        if (!$complaint) {
            return redirect()->route('complaints.index')->with('error', 'Complaint not found.');
        }

        return view('complaints.show', compact('complaint'));
    }

    public function create()
    {
        // Get complaint types
        $typesSql = "SELECT TYPES_ID, TYPES_DESC FROM COMPLAINT_TYPES ORDER BY TYPES_ID";
        $types = $this->oracle->select($typesSql);

        // Get employees for complaint_by dropdowns
        $usersSql = "SELECT EMP_ID, FIRST_NAME || ' ' || LAST_NAME AS FULL_NAME FROM HR_EMPLOYEES ORDER BY FIRST_NAME";
        $users = $this->oracle->select($usersSql);

        // Get projects
        $projectsSql = "SELECT * FROM (SELECT PROJECT_ID, SUB_ACC_ID FROM PROJECTS ORDER BY PROJECT_ID DESC) WHERE ROWNUM <= 50";
        $projects = $this->oracle->select($projectsSql);

        $departments = $this->oracle->select("SELECT DEPT_ID, DEPT_DESC FROM DEPARTMENTS ORDER BY DEPT_ID");

        return view('complaints.create', compact('types', 'users', 'projects', 'departments'));
    }

    public function store(Request $request)
    {
        $userId = AuthService::userId();
        $nextId = $this->oracle->nextSeq('COMPLAINTS_S');

        $sql = "INSERT INTO COMPLAINTS (
                    COMPLAINT_ID, COMPLAINT_BY, COMPLAINT_TO, COMPLAINT_DATE,
                    COMPLAINT_STATUS, COMPLAINT_TYPE, PROJECT_ID, DEPARTMENT_ID,
                    COMPLAINT_DESC
                ) VALUES (
                    :id, :by, :to, SYSDATE, 'CREATED', :type, :projectId, :deptId, :desc
                )";

        $result = $this->oracle->execute($sql, [
            ':id'        => $nextId,
            ':by'        => $userId,
            ':to'        => $request->input('complaint_to'),
            ':type'      => $request->input('complaint_type'),
            ':projectId' => $request->input('project_id', ''),
            ':deptId'    => $request->input('department_id', AuthService::departId()),
            ':desc'      => $request->input('complaint_desc', ''),
        ]);

        if ($result) {
            // Handle image upload
            if ($request->hasFile('complaint_image')) {
                $file = $request->file('complaint_image');
                $imageData = file_get_contents($file->getRealPath());
                $imageSql = "UPDATE COMPLAINTS SET COMPLAINT_IMAGE = :img WHERE COMPLAINT_ID = :id";
                $this->oracle->execute($imageSql, [
                    ':img' => $imageData,
                    ':id'  => $nextId,
                ]);
            }

            $this->oracle->commit();
            return redirect()->route('complaints.show', $nextId)
                ->with('success', 'Complaint #' . $nextId . ' registered successfully.');
        }

        return back()->with('error', 'Failed to register complaint.')->withInput();
    }

    public function updateStatus(Request $request, $id)
    {
        $status = $request->input('status');
        $remarks = $request->input('remarks', '');
        $allowed = ['CREATED', 'APPROVED', 'CANCELED', 'CLOSED'];

        if (!in_array($status, $allowed)) {
            return back()->with('error', 'Invalid status.');
        }

        $sql = "UPDATE COMPLAINTS SET COMPLAINT_STATUS = :status, COMLAINT_REMARKS = :remarks WHERE COMPLAINT_ID = :id";
        $result = $this->oracle->execute($sql, [
            ':status'  => $status,
            ':remarks' => $remarks,
            ':id'      => $id,
        ]);

        if ($result) {
            $this->oracle->commit();
            return back()->with('success', 'Complaint status updated.');
        }

        return back()->with('error', 'Failed to update status.');
    }

    public function approveComplaint(Request $request, $id)
    {
        $sql = "UPDATE COMPLAINTS SET COMPLAINT_STATUS = 'APPROVED', COMLAINT_REMARKS = :remarks WHERE COMPLAINT_ID = :id";
        $result = $this->oracle->execute($sql, [
            ':remarks' => $request->input('remarks', ''),
            ':id'      => $id,
        ]);

        if ($result) {
            $this->oracle->commit();
            return back()->with('success', 'Complaint approved successfully.');
        }

        return back()->with('error', 'Failed to approve complaint.');
    }

    public function cancelComplaint(Request $request, $id)
    {
        $sql = "UPDATE COMPLAINTS SET COMPLAINT_STATUS = 'CANCELED', COMLAINT_REMARKS = :remarks WHERE COMPLAINT_ID = :id";
        $result = $this->oracle->execute($sql, [
            ':remarks' => $request->input('remarks', ''),
            ':id'      => $id,
        ]);

        if ($result) {
            $this->oracle->commit();
            return back()->with('success', 'Complaint canceled successfully.');
        }

        return back()->with('error', 'Failed to cancel complaint.');
    }

    public function closeComplaint(Request $request, $id)
    {
        $sql = "UPDATE COMPLAINTS SET COMPLAINT_STATUS = 'CLOSED', COMLAINT_CLOSING_REMARKS = :remarks WHERE COMPLAINT_ID = :id";
        $result = $this->oracle->execute($sql, [
            ':remarks' => $request->input('closing_remarks', ''),
            ':id'      => $id,
        ]);

        if ($result) {
            $this->oracle->commit();
            return back()->with('success', 'Complaint closed successfully.');
        }

        return back()->with('error', 'Failed to close complaint.');
    }

    public function types()
    {
        try { $types = $this->oracle->select("SELECT TYPES_ID, TYPES_DESC FROM COMPLAINT_TYPES ORDER BY TYPES_ID"); }
        catch (\Throwable $e) { $types = []; }
        return view('complaints.types', compact('types'));
    }

    public function storeType(Request $request)
    {
        $nextId = $this->oracle->nextSeq('COMPLAINT_TYPES_S');
        $result = $this->oracle->execute("INSERT INTO COMPLAINT_TYPES (TYPES_ID, TYPES_DESC) VALUES (:id, :desc)", [':id' => $nextId, ':desc' => $request->input('type_name')]);
        if ($result) { $this->oracle->commit(); return back()->with('success', 'Type added.'); }
        return back()->with('error', 'Failed.');
    }
}
