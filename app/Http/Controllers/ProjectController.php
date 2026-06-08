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

    // ================================================================
    // NEW METHODS
    // ================================================================

    // ─── Project Detail Dashboard ─────────────────────
    public function projectDetail($id)
    {
        try {
            $sql = "SELECT p.*, g.SUB_ACCOUNT_CODE_DESC AS CLIENT_NAME,
                           d.DEPT_DESC AS DEPARTMENT_NAME,
                           s.FULL_NAME AS SUPERVISOR_NAME
                    FROM PROJECTS p
                    LEFT JOIN GL_SUB_ACCOUNT_CODES g ON p.SUB_ACC_ID = g.SUB_ACCOUNT_CODE_ID
                    LEFT JOIN DEPARTMENTS d ON p.DEPART_ID = d.DEPT_ID
                    LEFT JOIN SYS_APP_USERS s ON p.PRO_SUPERVISOR_ID = s.USER_ID
                    WHERE p.PROJECT_ID = :id";
            $project = $this->oracle->selectOne($sql, [':id' => $id]);
        } catch (\Exception $e) {
            $project = null;
        }

        if (!$project) {
            return redirect()->route('projects.index')->with('error', 'Project not found.');
        }

        $departId = $project['depart_id'] ?? '';
        $subAccId = $project['sub_acc_id'] ?? '';

        // Department total hours across all projects
        $deptHours = 0;
        try {
            $deptHours = $this->oracle->scalar(
                "SELECT NVL(SUM(TARGET_HOURS), 0) FROM PROJECTS WHERE DEPART_ID = :dept",
                [':dept' => $departId]
            ) ?? 0;
        } catch (\Exception $e) {
        }

        // Today's available hours from HR_ATTENDANCES
        $todayHours = 0;
        try {
            $todayHours = $this->oracle->scalar(
                "SELECT NVL(SUM(NVL(TOTAL_HOURS, 0)), 0)
                 FROM HR_ATTENDANCES
                 WHERE TRUNC(ATTENDANCE_DATE) = TRUNC(SYSDATE)
                   AND DEPART_ID = :dept",
                [':dept' => $departId]
            ) ?? 0;
        } catch (\Exception $e) {
        }

        // Today's consumed hours for this project
        $consumedHours = 0;
        try {
            $consumedHours = $this->oracle->scalar(
                "SELECT NVL(SUM(NVL(TOTAL_HOURS, 0)), 0)
                 FROM PROJECT_SUB_ITEMS
                 WHERE PROJECT_ID = :pid
                   AND TRUNC(CREATION_DATE) = TRUNC(SYSDATE)",
                [':pid' => $id]
            ) ?? 0;
        } catch (\Exception $e) {
        }

        // Labor cost: CURRENT_PAY / 30 / 8 * TOTAL_HOURS per employee
        $laborCost = 0;
        try {
            $laborCost = $this->oracle->scalar(
                "SELECT NVL(SUM(
                    NVL(e.CURRENT_PAY, 0) / 30 / 8 * NVL(psi.TOTAL_HOURS, 0)
                ), 0)
                FROM PROJECT_SUB_ITEMS psi
                LEFT JOIN EMPLOYEES e ON psi.EMP_ID = e.EMP_ID
                WHERE psi.PROJECT_ID = :pid",
                [':pid' => $id]
            ) ?? 0;
        } catch (\Exception $e) {
        }

        // Sub-projects
        $subProjects = [];
        try {
            $subProjects = $this->oracle->select(
                "SELECT * FROM PROJECTS WHERE MAIN_PROJECT_ID = :pid ORDER BY PROJECT_ID",
                [':pid' => $id]
            );
        } catch (\Exception $e) {
        }

        return view('projects.detail', compact(
            'project', 'deptHours', 'todayHours', 'consumedHours',
            'laborCost', 'subProjects'
        ));
    }

    // ─── Project Sub-Items ────────────────────────────
    public function subItems($id)
    {
        $project = null;
        $subItems = [];
        $totalHours = 0;
        $laborCost = 0;

        try {
            $project = $this->oracle->selectOne(
                "SELECT p.*, g.SUB_ACCOUNT_CODE_DESC AS CLIENT_NAME
                 FROM PROJECTS p
                 LEFT JOIN GL_SUB_ACCOUNT_CODES g ON p.SUB_ACC_ID = g.SUB_ACCOUNT_CODE_ID
                 WHERE p.PROJECT_ID = :id",
                [':id' => $id]
            );
        } catch (\Exception $e) {
        }

        if (!$project) {
            return redirect()->route('projects.index')->with('error', 'Project not found.');
        }

        try {
            $subItems = $this->oracle->select(
                "SELECT psi.*, e.FIRST_NAME || ' ' || e.LAST_NAME AS EMPLOYEE_NAME,
                        e.CURRENT_PAY
                 FROM PROJECT_SUB_ITEMS psi
                 LEFT JOIN EMPLOYEES e ON psi.EMP_ID = e.EMP_ID
                 WHERE psi.PROJECT_ID = :pid
                 ORDER BY psi.ITEM_ID DESC",
                [':pid' => $id]
            );
        } catch (\Exception $e) {
        }

        // Total hours
        $totalHours = array_sum(array_map(fn($i) => floatval($i['total_hours'] ?? 0), $subItems));

        // Per-employee labor cost
        foreach ($subItems as &$item) {
            $pay = floatval($item['current_pay'] ?? 0);
            $hrs = floatval($item['total_hours'] ?? 0);
            $item['labor_cost'] = $pay > 0 ? ($pay / 30 / 8 * $hrs) : 0;
        }
        unset($item);

        // Fetch employees and machines for the add form
        $employees = [];
        $machines = [];
        try {
            $employees = $this->oracle->select("SELECT EMP_ID, FIRST_NAME, LAST_NAME FROM EMPLOYEES ORDER BY FIRST_NAME");
            $machines = $this->oracle->select("SELECT MACHINE_ID, MACHINE_NAME FROM MACHINES ORDER BY MACHINE_NAME");
        } catch (\Exception $e) {
        }

        return view('projects.sub-items', compact(
            'project', 'subItems', 'totalHours', 'laborCost', 'employees', 'machines'
        ));
    }

    // ─── Store Sub-Item ───────────────────────────────
    public function storeSubItem(Request $request, $id)
    {
        $itemId = $this->oracle->nextSeq('project_sub_items_S');
        if (!$itemId) {
            return back()->with('error', 'Failed to generate item ID.')->withInput();
        }

        $sql = "INSERT INTO PROJECT_SUB_ITEMS (
                    PROJECT_ID, ITEM_ID, START_TIME, END_TIME, REMARKS,
                    MACHINE_ID, EMP_ID, TOTAL_HOURS, CREATION_DATE
                ) VALUES (
                    :pid, :iid, :stime, :etime, :remarks,
                    :mid, :eid, :hours, SYSDATE
                )";

        $result = $this->oracle->execute($sql, [
            ':pid'     => $id,
            ':iid'     => $itemId,
            ':stime'   => $request->input('start_time', ''),
            ':etime'   => $request->input('end_time', ''),
            ':remarks' => $request->input('remarks', ''),
            ':mid'     => $request->input('machine_id', ''),
            ':eid'     => $request->input('emp_id', ''),
            ':hours'   => $request->input('total_hours', 0),
        ]);

        if ($result) {
            $this->oracle->commit();
            return redirect()->route('projects.sub-items', $id)
                ->with('success', 'Sub-item added successfully.');
        }

        return back()->with('error', 'Failed to add sub-item.')->withInput();
    }

    // ─── Project Comments ─────────────────────────────
    public function comments($id)
    {
        $project = null;
        $comments = [];

        try {
            $project = $this->oracle->selectOne(
                "SELECT p.*, g.SUB_ACCOUNT_CODE_DESC AS CLIENT_NAME
                 FROM PROJECTS p
                 LEFT JOIN GL_SUB_ACCOUNT_CODES g ON p.SUB_ACC_ID = g.SUB_ACCOUNT_CODE_ID
                 WHERE p.PROJECT_ID = :id",
                [':id' => $id]
            );
        } catch (\Exception $e) {
        }

        if (!$project) {
            return redirect()->route('projects.index')->with('error', 'Project not found.');
        }

        try {
            $comments = $this->oracle->select(
                "SELECT pc.*, sau.FULL_NAME AS AUTHOR_NAME
                 FROM PRO_COMMENTS pc
                 LEFT JOIN SYS_APP_USERS sau ON pc.USER_ID = sau.USER_ID
                 WHERE pc.PROJECT_ID = :pid
                 ORDER BY pc.CREATION_DATE DESC",
                [':pid' => $id]
            );
        } catch (\Exception $e) {
        }

        return view('projects.comments', compact('project', 'comments'));
    }

    // ─── Project Calculations ─────────────────────────
    public function calculations($id)
    {
        $project = null;
        $calculations = [];

        try {
            $project = $this->oracle->selectOne(
                "SELECT p.*, g.SUB_ACCOUNT_CODE_DESC AS CLIENT_NAME
                 FROM PROJECTS p
                 LEFT JOIN GL_SUB_ACCOUNT_CODES g ON p.SUB_ACC_ID = g.SUB_ACCOUNT_CODE_ID
                 WHERE p.PROJECT_ID = :id",
                [':id' => $id]
            );
        } catch (\Exception $e) {
        }

        if (!$project) {
            return redirect()->route('projects.index')->with('error', 'Project not found.');
        }

        try {
            $calculations = $this->oracle->select(
                "SELECT CAL_ID, PROJECT_ID, DISCRIPTION, AMOUNT, CAL_DATE
                 FROM Calculation
                 WHERE PROJECT_ID = :pid
                 ORDER BY CAL_DATE DESC",
                [':pid' => $id]
            );
        } catch (\Exception $e) {
        }

        return view('projects.calculations', compact('project', 'calculations'));
    }

    // ─── Store Calculation ────────────────────────────
    public function storeCalculation(Request $request, $id)
    {
        $calId = $this->oracle->nextSeq('CALCULATION_S');
        if (!$calId) {
            return back()->with('error', 'Failed to generate calculation ID.')->withInput();
        }

        $sql = "INSERT INTO Calculation (CAL_ID, PROJECT_ID, DISCRIPTION, AMOUNT, CAL_DATE)
                VALUES (:cid, :pid, :desc, :amt, TO_DATE(:calDate, 'YYYY-MM-DD'))";

        $result = $this->oracle->execute($sql, [
            ':cid'     => $calId,
            ':pid'     => $id,
            ':desc'    => $request->input('discription', ''),
            ':amt'     => $request->input('amount', 0),
            ':calDate' => $request->input('cal_date', date('Y-m-d')),
        ]);

        if ($result) {
            $this->oracle->commit();
            return redirect()->route('projects.calculations', $id)
                ->with('success', 'Calculation added successfully.');
        }

        return back()->with('error', 'Failed to add calculation.')->withInput();
    }

    // ─── Project Material Consumption ─────────────────
    public function material($id)
    {
        $project = null;
        $materials = [];
        $invItems = [];

        try {
            $project = $this->oracle->selectOne(
                "SELECT p.*, g.SUB_ACCOUNT_CODE_DESC AS CLIENT_NAME
                 FROM PROJECTS p
                 LEFT JOIN GL_SUB_ACCOUNT_CODES g ON p.SUB_ACC_ID = g.SUB_ACCOUNT_CODE_ID
                 WHERE p.PROJECT_ID = :id",
                [':id' => $id]
            );
        } catch (\Exception $e) {
        }

        if (!$project) {
            return redirect()->route('projects.index')->with('error', 'Project not found.');
        }

        $subAccId = $project['sub_acc_id'] ?? '';

        try {
            $materials = $this->oracle->select(
                "SELECT sm.*, ii.ITEM_DESC
                 FROM INV_SIN_MIRS sm
                 LEFT JOIN inv_items ii ON sm.ITEM_ID = ii.ITEM_ID
                 WHERE sm.SUB_ACC_ID = :subAcc
                 ORDER BY sm.MIR_DATE DESC",
                [':subAcc' => $subAccId]
            );
        } catch (\Exception $e) {
        }

        try {
            $invItems = $this->oracle->select(
                "SELECT ITEM_ID, ITEM_DESC FROM inv_items ORDER BY ITEM_DESC"
            );
        } catch (\Exception $e) {
        }

        return view('projects.material', compact('project', 'materials', 'invItems'));
    }

    // ─── Project Purchase Indents ─────────────────────
    public function purchase($id)
    {
        $project = null;
        $indents = [];

        try {
            $project = $this->oracle->selectOne(
                "SELECT p.*, g.SUB_ACCOUNT_CODE_DESC AS CLIENT_NAME
                 FROM PROJECTS p
                 LEFT JOIN GL_SUB_ACCOUNT_CODES g ON p.SUB_ACC_ID = g.SUB_ACCOUNT_CODE_ID
                 WHERE p.PROJECT_ID = :id",
                [':id' => $id]
            );
        } catch (\Exception $e) {
        }

        if (!$project) {
            return redirect()->route('projects.index')->with('error', 'Project not found.');
        }

        $subAccId = $project['sub_acc_id'] ?? '';

        try {
            $indents = $this->oracle->select(
                "SELECT * FROM inv_indents
                 WHERE SUB_ACC_ID = :subAcc
                 ORDER BY INDENT_DATE DESC",
                [':subAcc' => $subAccId]
            );
        } catch (\Exception $e) {
        }

        return view('projects.purchase', compact('project', 'indents'));
    }

    // ─── Project-Scoped Complaints ────────────────────
    public function projectComplaints($id)
    {
        $project = null;
        $complaints = [];

        try {
            $project = $this->oracle->selectOne(
                "SELECT p.*, g.SUB_ACCOUNT_CODE_DESC AS CLIENT_NAME
                 FROM PROJECTS p
                 LEFT JOIN GL_SUB_ACCOUNT_CODES g ON p.SUB_ACC_ID = g.SUB_ACCOUNT_CODE_ID
                 WHERE p.PROJECT_ID = :id",
                [':id' => $id]
            );
        } catch (\Exception $e) {
        }

        if (!$project) {
            return redirect()->route('projects.index')->with('error', 'Project not found.');
        }

        try {
            $complaints = $this->oracle->select(
                "SELECT c.*, sau.FULL_NAME AS REPORTED_BY_NAME
                 FROM COMPLAINTS c
                 LEFT JOIN SYS_APP_USERS sau ON c.REPORTED_BY = sau.USER_ID
                 WHERE c.PROJECT_ID = :pid
                 ORDER BY c.CREATED_AT DESC",
                [':pid' => $id]
            );
        } catch (\Exception $e) {
        }

        return view('projects.complaints', compact('project', 'complaints'));
    }

    // ─── Project-Scoped Work Orders ───────────────────
    public function projectWorkOrders($id)
    {
        $project = null;
        $workOrders = [];

        try {
            $project = $this->oracle->selectOne(
                "SELECT p.*, g.SUB_ACCOUNT_CODE_DESC AS CLIENT_NAME
                 FROM PROJECTS p
                 LEFT JOIN GL_SUB_ACCOUNT_CODES g ON p.SUB_ACC_ID = g.SUB_ACCOUNT_CODE_ID
                 WHERE p.PROJECT_ID = :id",
                [':id' => $id]
            );
        } catch (\Exception $e) {
        }

        if (!$project) {
            return redirect()->route('projects.index')->with('error', 'Project not found.');
        }

        try {
            $workOrders = $this->oracle->select(
                "SELECT wo.*, sau.FULL_NAME AS ASSIGNED_TO_NAME
                 FROM WORK_ORDER wo
                 LEFT JOIN SYS_APP_USERS sau ON wo.WORK_ORDER_TO = sau.USER_ID
                 WHERE wo.PROJECT_ID = :pid
                 ORDER BY wo.WORK_ORDER_ID DESC",
                [':pid' => $id]
            );
        } catch (\Exception $e) {
        }

        return view('projects.project-workorders', compact('project', 'workOrders'));
    }

    // ─── Project Files ────────────────────────────────
    public function files($id)
    {
        $project = null;
        $files = [];

        try {
            $project = $this->oracle->selectOne(
                "SELECT p.*, g.SUB_ACCOUNT_CODE_DESC AS CLIENT_NAME
                 FROM PROJECTS p
                 LEFT JOIN GL_SUB_ACCOUNT_CODES g ON p.SUB_ACC_ID = g.SUB_ACCOUNT_CODE_ID
                 WHERE p.PROJECT_ID = :id",
                [':id' => $id]
            );
        } catch (\Exception $e) {
        }

        if (!$project) {
            return redirect()->route('projects.index')->with('error', 'Project not found.');
        }

        try {
            $files = $this->oracle->select(
                "SELECT * FROM PROJECT_FILES
                 WHERE PROJECT_ID = :pid
                 ORDER BY UPLOAD_DATE DESC",
                [':pid' => $id]
            );
        } catch (\Exception $e) {
        }

        return view('projects.files', compact('project', 'files'));
    }

    // ─── Project Status Management ────────────────────
    public function projectStatus($id)
    {
        $project = null;

        try {
            $project = $this->oracle->selectOne(
                "SELECT p.*, g.SUB_ACCOUNT_CODE_DESC AS CLIENT_NAME,
                        s.FULL_NAME AS SUPERVISOR_NAME
                 FROM PROJECTS p
                 LEFT JOIN GL_SUB_ACCOUNT_CODES g ON p.SUB_ACC_ID = g.SUB_ACCOUNT_CODE_ID
                 LEFT JOIN SYS_APP_USERS s ON p.PRO_SUPERVISOR_ID = s.USER_ID
                 WHERE p.PROJECT_ID = :id",
                [':id' => $id]
            );
        } catch (\Exception $e) {
        }

        if (!$project) {
            return redirect()->route('projects.index')->with('error', 'Project not found.');
        }

        $statuses = ['CREATED', 'INPROCESS', 'COMPLETED', 'CANCELED'];

        return view('projects.status', compact('project', 'statuses'));
    }

    // ─── Department Project Summary Report ────────────
    public function projectReport()
    {
        $departId = AuthService::departId();

        $mainProjects = [];
        $subProjects = [];

        try {
            $sql = "SELECT p.*, g.SUB_ACCOUNT_CODE_DESC AS CLIENT_NAME,
                           d.DEPT_DESC AS DEPARTMENT_NAME
                    FROM PROJECTS p
                    LEFT JOIN GL_SUB_ACCOUNT_CODES g ON p.SUB_ACC_ID = g.SUB_ACCOUNT_CODE_ID
                    LEFT JOIN DEPARTMENTS d ON p.DEPART_ID = d.DEPT_ID
                    WHERE (p.MAIN_PROJECT_ID IS NULL OR p.MAIN_PROJECT_ID = 0)";
            $binds = [];

            if ($departId) {
                $sql .= " AND p.DEPART_ID = :dept";
                $binds[':dept'] = $departId;
            }

            $sql .= " ORDER BY p.DEPART_ID, p.PROJECT_ID DESC";
            $mainProjects = $this->oracle->select($sql, $binds);
        } catch (\Exception $e) {
        }

        try {
            $sql = "SELECT p.*, g.SUB_ACCOUNT_CODE_DESC AS CLIENT_NAME,
                           d.DEPT_DESC AS DEPARTMENT_NAME
                    FROM PROJECTS p
                    LEFT JOIN GL_SUB_ACCOUNT_CODES g ON p.SUB_ACC_ID = g.SUB_ACCOUNT_CODE_ID
                    LEFT JOIN DEPARTMENTS d ON p.DEPART_ID = d.DEPT_ID
                    WHERE p.MAIN_PROJECT_ID IS NOT NULL AND p.MAIN_PROJECT_ID != 0";
            $binds = [];

            if ($departId) {
                $sql .= " AND p.DEPART_ID = :dept";
                $binds[':dept'] = $departId;
            }

            $sql .= " ORDER BY p.DEPART_ID, p.MAIN_PROJECT_ID, p.PROJECT_ID";
            $subProjects = $this->oracle->select($sql, $binds);
        } catch (\Exception $e) {
        }

        // Group main projects by department
        $grouped = [];
        foreach ($mainProjects as $mp) {
            $dept = $mp['depart_id'] ?? 'Unknown';
            if (!isset($grouped[$dept])) {
                $grouped[$dept] = [
                    'name'     => $mp['department_name'] ?? 'N/A',
                    'main'     => [],
                    'sub'      => [],
                ];
            }
            $grouped[$dept]['main'][] = $mp;
        }

        foreach ($subProjects as $sp) {
            $dept = $sp['depart_id'] ?? 'Unknown';
            if (!isset($grouped[$dept])) {
                $grouped[$dept] = [
                    'name'     => $sp['department_name'] ?? 'N/A',
                    'main'     => [],
                    'sub'      => [],
                ];
            }
            $grouped[$dept]['sub'][] = $sp;
        }

        return view('projects.report', compact('grouped', 'departId'));
    }

    // ─── Planning Detail Overview ─────────────────────
    public function planningOverview($id)
    {
        $planning = null;
        $plannedItems = [];

        try {
            $planning = $this->oracle->selectOne(
                "SELECT pp.*, g.SUB_ACCOUNT_CODE_DESC,
                        d.DEPT_DESC AS DEPARTMENT_NAME
                 FROM PROJECTPLANNING pp
                 LEFT JOIN GL_SUB_ACCOUNT_CODES g ON pp.SUB_ACC_ID = g.SUB_ACCOUNT_CODE_ID
                 LEFT JOIN DEPARTMENTS d ON pp.DEPART_ID = d.DEPT_ID
                 WHERE pp.PLANING_ID = :id",
                [':id' => $id]
            );
        } catch (\Exception $e) {
        }

        if (!$planning) {
            return redirect()->route('projects.planning')->with('error', 'Planning not found.');
        }

        try {
            $plannedItems = $this->oracle->select(
                "SELECT * FROM PLANNING_ITEMS
                 WHERE PLANING_ID = :pid
                 ORDER BY ITEM_ID",
                [':pid' => $id]
            );
        } catch (\Exception $e) {
        }

        // Calculate total planned hours
        $totalPlannedHours = array_sum(array_map(fn($i) => floatval($i['planned_hours'] ?? $i['total_hours'] ?? 0), $plannedItems));

        return view('projects.planning-overview', compact('planning', 'plannedItems', 'totalPlannedHours'));
    }

    // ─── Update Planned Items ─────────────────────────
    public function updatePlannedItems(Request $request, $id)
    {
        $items = $request->input('items', []);

        if (empty($items)) {
            return back()->with('error', 'No items to update.');
        }

        try {
            // Delete existing items for this planning
            $this->oracle->execute(
                "DELETE FROM PLANNING_ITEMS WHERE PLANING_ID = :pid",
                [':pid' => $id]
            );

            // Re-insert items
            foreach ($items as $item) {
                $nextItemId = $this->oracle->nextSeq('PLANNING_ITEMS_S');
                $sql = "INSERT INTO PLANNING_ITEMS (
                            ITEM_ID, PLANING_ID, ITEM_DESC, PLANNED_HOURS, START_DATE, END_DATE, REMARKS
                        ) VALUES (
                            :iid, :pid, :desc, :hours,
                            TO_DATE(:sdate, 'YYYY-MM-DD'),
                            TO_DATE(:edate, 'YYYY-MM-DD'),
                            :remarks
                        )";
                $this->oracle->execute($sql, [
                    ':iid'     => $nextItemId,
                    ':pid'     => $id,
                    ':desc'    => $item['item_desc'] ?? '',
                    ':hours'   => $item['planned_hours'] ?? 0,
                    ':sdate'   => $item['start_date'] ?? date('Y-m-d'),
                    ':edate'   => $item['end_date'] ?? date('Y-m-d'),
                    ':remarks' => $item['remarks'] ?? '',
                ]);
            }

            $this->oracle->commit();
            return redirect()->route('projects.planning-overview', $id)
                ->with('success', 'Planned items updated successfully.');
        } catch (\Exception $e) {
            return back()->with('error', 'Failed to update planned items.')->withInput();
        }
    }

    // ─── Single Work Order Detail ─────────────────────
    public function workOrderDetail($id)
    {
        $workOrder = null;

        try {
            $workOrder = $this->oracle->selectOne(
                "SELECT wo.*, sau.FULL_NAME AS ASSIGNED_TO_NAME,
                        p.SUB_ACC_ID, p.REMARKS AS PROJECT_REMARKS,
                        g.SUB_ACCOUNT_CODE_DESC AS CLIENT_NAME
                 FROM WORK_ORDER wo
                 LEFT JOIN SYS_APP_USERS sau ON wo.WORK_ORDER_TO = sau.USER_ID
                 LEFT JOIN PROJECTS p ON wo.PROJECT_ID = p.PROJECT_ID
                 LEFT JOIN GL_SUB_ACCOUNT_CODES g ON p.SUB_ACC_ID = g.SUB_ACCOUNT_CODE_ID
                 WHERE wo.WORK_ORDER_ID = :id",
                [':id' => $id]
            );
        } catch (\Exception $e) {
        }

        if (!$workOrder) {
            return redirect()->route('projects.workorders')->with('error', 'Work order not found.');
        }

        return view('projects.workorder-detail', compact('workOrder'));
    }
}
