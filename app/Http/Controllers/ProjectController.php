<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\OracleService;
use App\Services\AuthService;

class ProjectController extends Controller
{
    private OracleService $oracle;

    public function __construct()
    {
        $this->oracle = OracleService::instance();
    }

    // ─── List All Projects ────────────────────────────
    public function index()
    {
        $departId = AuthService::departId();
        $branchId = AuthService::branchId();

        $whereClause = "WHERE p.MAIN_PROJECT_ID IS NULL OR p.MAIN_PROJECT_ID = 0";
        $binds = [];

        if ($departId) {
            $whereClause .= " AND p.DEPART_ID = :depart";
            $binds[':depart'] = $departId;
        }

        $sql = "SELECT p.PROJECT_ID, p.SUB_ACC_ID, p.STATUS, p.START_DATE, p.DUE_DATE,
                       p.DEPART_ID, p.TARGET_HOURS, p.REMARKS, p.PERFORMANCE,
                       g.SUB_ACCOUNT_CODE_DESC AS CLIENT_NAME
                FROM PROJECTS p
                LEFT JOIN GL_SUB_ACCOUNT_CODES g ON p.SUB_ACC_ID = g.SUB_ACCOUNT_CODE_ID
                {$whereClause}
                ORDER BY p.PROJECT_ID DESC";

        $projects = $this->oracle->select($sql, $binds);

        // Statistics
        $stats = [
            'total'      => count($projects),
            'inprogress' => count(array_filter($projects, fn($p) => ($p['status'] ?? '') === 'INPROCESS')),
            'completed'  => count(array_filter($projects, fn($p) => ($p['status'] ?? '') === 'COMPLETED')),
            'canceled'   => count(array_filter($projects, fn($p) => ($p['status'] ?? '') === 'CANCELED')),
        ];

        return view('projects.index', compact('projects', 'stats'));
    }

    // ─── Show Single Project ──────────────────────────
    public function show($id)
    {
        $sql = "SELECT p.*, g.SUB_ACCOUNT_CODE_DESC AS CLIENT_NAME
                FROM PROJECTS p
                LEFT JOIN GL_SUB_ACCOUNT_CODES g ON p.SUB_ACC_ID = g.SUB_ACCOUNT_CODE_ID
                WHERE p.PROJECT_ID = :id";
        
        $project = $this->oracle->selectOne($sql, [':id' => $id]);

        if (!$project) {
            return redirect()->route('projects.index')->with('error', 'Project not found.');
        }

        // Get sub-projects
        $subSql = "SELECT * FROM PROJECTS WHERE MAIN_PROJECT_ID = :pid ORDER BY PROJECT_ID";
        $subProjects = $this->oracle->select($subSql, [':pid' => $id]);

        // Get project comments
        $commentSql = "SELECT pc.*, sau.FULL_NAME AS USER_NAME
                       FROM PRO_COMMENTS pc
                       LEFT JOIN SYS_APP_USERS sau ON pc.USER_ID = sau.USER_ID
                       WHERE pc.PROJECT_ID = :pid
                       ORDER BY pc.CREATION_DATE ASC";
        $comments = $this->oracle->select($commentSql, [':pid' => $id]);

        // Get project calculations
        $calcSql = "SELECT * FROM Calculation WHERE PROJECT_ID = :pid ORDER BY CAL_DATE DESC";
        $calculations = $this->oracle->select($calcSql, [':pid' => $id]);

        return view('projects.show', compact('project', 'subProjects', 'comments', 'calculations'));
    }

    // ─── Create Project Form ──────────────────────────
    public function create()
    {
        // Get project codes from ERP
        $codesSql = "SELECT * FROM (
                        SELECT SUB_ACCOUNT_CODE_ID, SUB_ACCOUNT_CODE_DESC 
                        FROM GL_SUB_ACCOUNT_CODES 
                        ORDER BY SUB_ACCOUNT_CODE_ID
                     ) WHERE ROWNUM <= 100";
        $projectCodes = $this->oracle->select($codesSql);

        // Get departments
        $deptSql = "SELECT DEPT_ID, DEPT_DESC FROM DEPARTMENTS ORDER BY DEPT_ID";
        $departments = $this->oracle->select($deptSql);

        return view('projects.create', compact('projectCodes', 'departments'));
    }

    // ─── Store New Project ────────────────────────────
    public function store(Request $request)
    {
        $userId = AuthService::userId();
        $branchId = AuthService::branchId();

        $nextId = $this->oracle->nextSeq('PROJECTS_S');
        if (!$nextId) {
            return back()->with('error', 'Failed to generate project ID.')->withInput();
        }

        $sql = "INSERT INTO PROJECTS (
                    PROJECT_ID, SUB_ACC_ID, STATUS, START_DATE, DUE_DATE,
                    DEPART_ID, TARGET_HOURS, REMARKS, TYPE, CREATED_BY,
                    BRANCH_ID, PRO_SUPERVISOR_ID
                ) VALUES (
                    :pid, :subAccId, 'CREATED', TO_DATE(:startDate, 'YYYY-MM-DD'),
                    TO_DATE(:dueDate, 'YYYY-MM-DD'), :departId, :targetHours,
                    :remarks, :type, :createdBy, :branchId, :supervisorId
                )";

        $result = $this->oracle->execute($sql, [
            ':pid'          => $nextId,
            ':subAccId'     => $request->input('sub_acc_id'),
            ':startDate'    => $request->input('start_date') ?: date('Y-m-d'),
            ':dueDate'      => $request->input('due_date') ?: date('Y-m-d'),
            ':departId'     => $request->input('depart_id', AuthService::departId()),
            ':targetHours'  => $request->input('target_hours', 0),
            ':remarks'      => $request->input('remarks', ''),
            ':type'         => $request->input('type', 'MAIN'),
            ':createdBy'    => $userId,
            ':branchId'     => $branchId,
            ':supervisorId' => $request->input('supervisor_id', $userId),
        ]);

        if ($result) {
            $this->oracle->commit();
            return redirect()->route('projects.show', $nextId)
                ->with('success', 'Project #' . $nextId . ' created successfully.');
        }

        return back()->with('error', 'Failed to create project.')->withInput();
    }

    // ─── Edit Project Form ────────────────────────────
    public function edit($id)
    {
        $project = $this->oracle->selectOne(
            "SELECT * FROM PROJECTS WHERE PROJECT_ID = :id",
            [':id' => $id]
        );

        if (!$project) {
            return redirect()->route('projects.index')->with('error', 'Project not found.');
        }

        $projectCodes = $this->oracle->select(
            "SELECT * FROM (SELECT SUB_ACCOUNT_CODE_ID, SUB_ACCOUNT_CODE_DESC FROM GL_SUB_ACCOUNT_CODES ORDER BY SUB_ACCOUNT_CODE_ID) WHERE ROWNUM <= 100"
        );
        $departments = $this->oracle->select("SELECT DEPT_ID, DEPT_DESC FROM DEPARTMENTS");

        return view('projects.edit', compact('project', 'projectCodes', 'departments'));
    }

    // ─── Update Project ───────────────────────────────
    public function update(Request $request, $id)
    {
        $userId = AuthService::userId();

        $sql = "UPDATE PROJECTS SET 
                    SUB_ACC_ID = :subAccId,
                    START_DATE = TO_DATE(:startDate, 'YYYY-MM-DD'),
                    DUE_DATE = TO_DATE(:dueDate, 'YYYY-MM-DD'),
                    DEPART_ID = :departId,
                    TARGET_HOURS = :targetHours,
                    REMARKS = :remarks,
                    UPDATED_BY = :updatedBy
                WHERE PROJECT_ID = :id";

        $result = $this->oracle->execute($sql, [
            ':subAccId'    => $request->input('sub_acc_id'),
            ':startDate'   => $request->input('start_date'),
            ':dueDate'     => $request->input('due_date'),
            ':departId'    => $request->input('depart_id'),
            ':targetHours' => $request->input('target_hours', 0),
            ':remarks'     => $request->input('remarks', ''),
            ':updatedBy'   => $userId,
            ':id'          => $id,
        ]);

        if ($result) {
            $this->oracle->commit();
            return redirect()->route('projects.show', $id)
                ->with('success', 'Project updated successfully.');
        }

        return back()->with('error', 'Failed to update project.')->withInput();
    }

    // ─── Update Project Status ────────────────────────
    public function updateStatus(Request $request, $id)
    {
        $status = $request->input('status');
        $allowed = ['CREATED', 'INPROCESS', 'COMPLETED', 'CANCELED'];

        if (!in_array($status, $allowed)) {
            return back()->with('error', 'Invalid status.');
        }

        $sql = "UPDATE PROJECTS SET STATUS = :status WHERE PROJECT_ID = :id";
        $result = $this->oracle->execute($sql, [':status' => $status, ':id' => $id]);

        if ($result) {
            $this->oracle->commit();
            return back()->with('success', 'Project status updated to ' . $status . '.');
        }

        return back()->with('error', 'Failed to update status.');
    }

    // ─── Project Overview ─────────────────────────────
    public function overview()
    {
        $departId = AuthService::departId();

        $binds = [];
        $whereClause = "WHERE 1=1";
        if ($departId) {
            $whereClause .= " AND DEPART_ID = :depart";
            $binds[':depart'] = $departId;
        }

        $sql = "SELECT STATUS, COUNT(*) AS CNT
                FROM PROJECTS {$whereClause}
                GROUP BY STATUS";

        $statusData = $this->oracle->select($sql, $binds);
        
        $chartData = [
            'inprogress' => 0,
            'completed'  => 0,
            'created'    => 0,
            'canceled'   => 0,
        ];

        foreach ($statusData as $row) {
            $status = strtolower($row['status'] ?? '');
            $cnt = (int)($row['cnt'] ?? 0);
            if (isset($chartData[$status])) {
                $chartData[$status] = $cnt;
            }
        }

        $totalProjects = array_sum($chartData);

        return view('projects.overview', compact('chartData', 'totalProjects'));
    }

    // ─── Project Planning ─────────────────────────────
    public function planning()
    {
        $departId = AuthService::departId();
        $sql = "SELECT pp.*, g.SUB_ACCOUNT_CODE_DESC
                FROM PROJECTPLANNING pp
                LEFT JOIN GL_SUB_ACCOUNT_CODES g ON pp.SUB_ACC_ID = g.SUB_ACCOUNT_CODE_ID
                WHERE pp.DEPART_ID = :depart OR :depart IS NULL
                ORDER BY pp.PLANING_ID DESC";
        $plannings = $this->oracle->select($sql, [':depart' => $departId]);

        return view('projects.planning', compact('plannings'));
    }

    // ─── Work Orders ──────────────────────────────────
    public function workorders()
    {
        $sql = "SELECT wo.*, sau.FULL_NAME AS ASSIGNED_TO
                FROM WORK_ORDER wo
                LEFT JOIN SYS_APP_USERS sau ON wo.WORK_ORDER_TO = sau.USER_ID
                ORDER BY wo.WORK_ORDER_ID DESC";
        $workOrders = $this->oracle->select($sql);

        return view('projects.workorders', compact('workOrders'));
    }

    // ─── Add Comment (AJAX) ───────────────────────────
    public function addComment(Request $request, $id)
    {
        $userId = AuthService::userId();
        $commentId = $this->oracle->nextSeq('PRO_COMMENTS_S');

        $sql = "INSERT INTO PRO_COMMENTS (COMMENT_ID, PROJECT_ID, USER_ID, COMMENT_TEXT, CREATION_DATE)
                VALUES (:cid, :pid, :uid, :text, SYSDATE)";

        $result = $this->oracle->execute($sql, [
            ':cid'  => $commentId,
            ':pid'  => $id,
            ':uid'  => $userId,
            ':text' => $request->input('comment_text', ''),
        ]);

        if ($result) {
            $this->oracle->commit();
            return response()->json(['success' => true, 'comment_id' => $commentId]);
        }

        return response()->json(['success' => false, 'message' => 'Failed to add comment.'], 500);
    }
}
