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
    public function index(Request $request)
    {
        $departId = AuthService::departId();
        $branchId = AuthService::branchId();

        $selectedDepartment = $request->query('department', null);
        $selectedStatus = $request->query('status', '');

        $whereClause = "WHERE (p.MAIN_PROJECT_ID IS NULL OR p.MAIN_PROJECT_ID = 0)";
        $binds = [];

        // Department filter: if parameter is null (not in URL), use user's department.
        // If parameter is present (even empty), use the value (empty = all depts).
        if ($selectedDepartment === null) {
            // No department param in URL - fall back to user's department
            if ($departId) {
                $whereClause .= " AND p.DEPART_ID = :depart";
                $binds[':depart'] = $departId;
            }
        } elseif ($selectedDepartment !== '') {
            // Specific department selected
            $whereClause .= " AND p.DEPART_ID = :depart";
            $binds[':depart'] = $selectedDepartment;
        }
        // else: $selectedDepartment === '' means "All Departments" - no filter

        if ($selectedStatus !== '') {
            $whereClause .= " AND p.STATUS = :status";
            $binds[':status'] = $selectedStatus;
        }

        $projects = [];
        try {
            $sql = "SELECT p.PROJECT_ID, p.SUB_ACC_ID, p.STATUS, p.START_DATE, p.DUE_DATE,
                           p.DEPART_ID, p.TARGET_HOURS, p.REMARKS, p.PERFORMANCE,
                           g.SUB_ACCOUNT_CODE_DESC AS CLIENT_NAME
                    FROM PROJECTS p
                    LEFT JOIN GL_SUB_ACCOUNT_CODES g ON p.SUB_ACC_ID = g.SUB_ACCOUNT_CODE_ID
                    {$whereClause}
                    ORDER BY p.PROJECT_ID DESC";
            $projects = $this->oracle->select($sql, $binds);
        } catch (\Throwable $e) {
            $projects = [];
        }

        // Departments for dropdown
        $departments = [];
        try {
            $departments = $this->oracle->select("SELECT DEPT_ID, DEPT_DESC FROM DEPARTMENTS ORDER BY DEPT_ID");
        } catch (\Throwable $e) {
        }

        // Statistics
        $stats = [
            'total'      => count($projects),
            'inprogress' => count(array_filter($projects, fn($p) => ($p['status'] ?? '') === 'INPROCESS')),
            'completed'  => count(array_filter($projects, fn($p) => ($p['status'] ?? '') === 'COMPLETED')),
            'canceled'   => count(array_filter($projects, fn($p) => ($p['status'] ?? '') === 'CANCELED')),
        ];

        return view('projects.index', compact('projects', 'stats', 'departments', 'selectedDepartment', 'selectedStatus'));
    }

    // ─── Show Single Project ──────────────────────────
    public function show($id)
    {
        $branchId = AuthService::branchId();
        $departId = AuthService::departId();

        // ── Project main data with department info ──
        try {
            $sql = "SELECT g.SUB_ACCOUNT_CODE_DESC, p.*, d.DEPT_DESC,
                           (SELECT COUNT(*) FROM hr_employees WHERE ORG_ID = d.DEPT_ID AND resign_date IS NULL AND branch_id = :br) AS DEPT_HRS
                    FROM projects p
                    JOIN GL_SUB_ACCOUNT_CODES g ON p.SUB_ACC_ID = g.SUB_ACCOUNT_CODE_ID
                    JOIN DEPARTMENTS d ON p.DEPART_ID = d.DEPT_ID
                    WHERE p.PROJECT_ID = :id AND p.branch_id = :br2";
            $project = $this->oracle->selectOne($sql, [':id' => $id, ':br' => $branchId, ':br2' => $branchId]);
            if (!$project) return redirect()->route('projects.index')->with('error', 'Project not found.');

            // Convert BLOB image to base64 string for Blade rendering
            if (!empty($project['img']) && is_object($project['img'])) {
                try { $project['img'] = base64_encode($project['img']->load()); }
                catch (\Throwable $e) { $project['img'] = ''; }
            } else {
                $project['img'] = '';
            }
        } catch (\Throwable $e) { return redirect()->route('projects.index')->with('error', 'Project not found.'); }

        $projDepId = $project['depart_id'] ?? '';
        $deptHours = (int)($project['dept_hrs'] ?? 0) * 8;

        // ── Labor cost (UNION: main + sub-projects) ──
        $laborCost = 0;
        try {
            $labSql = "SELECT ROUND(((HE.CURRENT_PAY / 30) / 8) * PSI.TOTAL_HOURS, 2) AS LABOR_COST
                FROM projects p, hr_employees he, PROJECT_SUB_ITEMS psi
                WHERE p.MAIN_PROJECT_ID = :id AND Psi.EMP_ID = HE.EMP_ID AND p.PROJECT_ID = psi.project_id
                UNION ALL
                SELECT ROUND(((HE.CURRENT_PAY / 30) / 8) * PSI.TOTAL_HOURS, 2) AS LABOR_COST
                FROM projects p, hr_employees he, PROJECT_SUB_ITEMS psi
                WHERE p.PROJECT_ID = :id2 AND Psi.EMP_ID = HE.EMP_ID AND p.project_id = psi.project_id";
            $labRows = $this->oracle->select($labSql, [':id' => $id, ':id2' => $id]);
            foreach ($labRows as $lr) { $laborCost += (float)($lr['labor_cost'] ?? 0); }
        } catch (\Throwable $e) {}

        // ── Per-hour labor rate ($fin) ──
        $finRate = 0;
        $labourCost = 0;
        try {
            $msgUser = $project['msg_user'] ?? '';
            $supervisorId = $project['pro_supervisor_id'] ?? '';
            $userIds = array_unique(array_filter(array_merge(explode(' ', $msgUser), [$supervisorId])));
            foreach ($userIds as $uid) {
                if (empty($uid)) continue;
                $emp = $this->oracle->selectOne(
                    "SELECT he.* FROM hr_employees he, sys_app_users sa WHERE he.EMP_ID = sa.EMP_ID AND sa.USER_ID = :uid",
                    [':uid' => $uid]
                );
                if ($emp) $labourCost += (float)($emp['current_pay'] ?? 0);
            }
            $pct = 20 / 100;
            $sto = (($labourCost / 25) / 8) * $pct;
            $finRate = $sto + (($labourCost / 25) / 8);
        } catch (\Throwable $e) {}

        // ── Department employees ──
        $deptEmployees = 0;
        try {
            $deptEmployees = (int)($this->oracle->scalar(
                "SELECT COUNT(*) FROM hr_employees WHERE ORG_ID = :dep AND resign_date IS NULL AND branch_id = :br",
                [':dep' => $projDepId, ':br' => $branchId]
            ) ?? 0);
        } catch (\Throwable $e) {}

        // ── Today's attendance ──
        $todayPresent = 0; $todayAvailableHours = 0;
        try {
            $todayStr = date('d-M-y');
            $todayPresent = (int)($this->oracle->scalar(
                "SELECT COUNT(*) FROM hr_employees JOIN HR_ATTENDANCES ON hr_employees.EMP_ID = HR_ATTENDANCES.EMP_ID
                 WHERE HR_ATTENDANCES.ATTENDANCE_DATE = :td AND IN_TIME IS NOT NULL AND hr_employees.ORG_ID = :dep AND hr_employees.resign_date IS NULL AND branch_id = :br",
                [':td' => $todayStr, ':dep' => $projDepId, ':br' => $branchId]
            ) ?? 0);
            $todayAvailableHours = $todayPresent * 8;
        } catch (\Throwable $e) {}

        // ── Today consumed hours ──
        $todayConsumedHours = 0;
        try {
            $todayYmd = date('Y/m/d');
            $todayConsumedHours = (int)($this->oracle->scalar(
                "SELECT NVL(SUM(project_sub_items.TOTAL_HOURS), 0) FROM project_sub_items
                 LEFT JOIN PROJECTS ON project_sub_items.PROJECT_ID = PROJECTS.PROJECT_ID
                 WHERE PROJECTS.DEPART_ID = :dep AND project_sub_items.CREATION_DATE = :td",
                [':dep' => $projDepId, ':td' => $todayYmd]
            ) ?? 0);
        } catch (\Throwable $e) {}

        // ── Spent hours ──
        $spentHours = 0;
        try {
            $spentHours = (int)($this->oracle->scalar(
                "SELECT NVL(SUM(TOTAL_HOURS), 0) FROM project_sub_items WHERE PROJECT_ID = :id", [':id' => $id]
            ) ?? 0);
        } catch (\Throwable $e) {}

        // ── Material cost ──
        $totalMaterialCost = 0;
        try {
            $totalMaterialCost = (float)($this->oracle->scalar(
                "SELECT NVL(SUM(Value), 0) FROM projects pr, GL_SUB_ACCOUNT_CODES su, INV_SIN_MIRS sin, inv_items ii, DEPARTMENTS dept, inv_mirs mir
                 WHERE su.SUB_ACCOUNT_CODE_ID = pr.SUB_ACC_ID AND sin.ITEM_ID = ii.item_id AND sin.SUB_ACCOUNT_ID = su.SUB_ACCOUNT_CODE_ID
                 AND dept.DEPT_ID = pr.DEPART_ID AND pr.DEPART_ID = mir.ORG_ID AND mir.MIR_ID = sin.MIR_ID AND pr.project_id = :id",
                [':id' => $id]
            ) ?? 0);
        } catch (\Throwable $e) {}

        // ── Total spent labor cost ──
        $totalSpentLaborCost = $finRate * $spentHours;
        $totalProjectCost = $totalMaterialCost + $totalSpentLaborCost;

        // ── Sub-projects data ──
        $subProjectCount = 0; $subTargetHours = 0; $subSpentHours = 0; $subProjectCost = 0;
        try {
            $subProjectCount = (int)($this->oracle->scalar(
                "SELECT COUNT(*) FROM projects WHERE branch_id = :br AND MAIN_PROJECT_ID = :id",
                [':br' => $branchId, ':id' => $id]
            ) ?? 0);
            $subTargetHours = (int)($this->oracle->scalar(
                "SELECT NVL(SUM(TARGET_HOURS), 0) FROM PROJECTS WHERE MAIN_PROJECT_ID = :id", [':id' => $id]
            ) ?? 0);
            $subSpentHours = (int)($this->oracle->scalar(
                "SELECT NVL(SUM(TOTAL_HOURS), 0) FROM PROJECTS INNER JOIN project_sub_items ON PROJECTS.PROJECT_ID = PROJECT_SUB_ITEMS.PROJECT_ID WHERE PROJECTS.MAIN_PROJECT_ID = :id",
                [':id' => $id]
            ) ?? 0);

            // Sub-project costs with material
            $subProSql = "SELECT P.PROJECT_ID,
                (SELECT NVL(SUM(PSI.TOTAL_HOURS), 0) FROM PROJECT_SUB_ITEMS PSI WHERE PSI.PROJECT_ID = P.PROJECT_ID) AS SPENTHRS,
                (SELECT NVL(SUM(Value), 0) FROM projects pr2, GL_SUB_ACCOUNT_CODES su, INV_SIN_MIRS sin, inv_items ii, DEPARTMENTS dept, inv_mirs mir
                 WHERE su.SUB_ACCOUNT_CODE_ID = pr2.SUB_ACC_ID AND sin.ITEM_ID = ii.item_id AND sin.SUB_ACCOUNT_ID = su.SUB_ACCOUNT_CODE_ID
                 AND dept.DEPT_ID = pr2.DEPART_ID AND pr2.DEPART_ID = mir.ORG_ID AND mir.MIR_ID = sin.MIR_ID AND pr2.project_id = P.PROJECT_ID) AS MCOST
                FROM projects P WHERE P.branch_id = :br AND P.MAIN_PROJECT_ID = :id";
            $subRows = $this->oracle->select($subProSql, [':br' => $branchId, ':id' => $id]);
            foreach ($subRows as $sr) {
                $subProjectCost += (float)($sr['mcost'] ?? 0);
                // Per-sub-project labor cost
                $msg = $sr['msg_user'] ?? '';
                $sup = $sr['pro_supervisor_id'] ?? '';
                $spEmps = array_unique(array_filter(array_merge(explode(' ', $msg), [$sup])));
                $spLabCost = 0;
                foreach ($spEmps as $eid) {
                    if (empty($eid)) continue;
                    $emp = $this->oracle->selectOne("SELECT he.* FROM hr_employees he, sys_app_users sa WHERE he.EMP_ID = sa.EMP_ID AND sa.USER_ID = :uid", [':uid' => $eid]);
                    if ($emp) $spLabCost += (float)($emp['current_pay'] ?? 0);
                }
                $spPct = 20 / 100;
                $spSto = (($spLabCost / 25) / 8) * $spPct;
                $spFin = $spSto + (($spLabCost / 25) / 8);
                $spHrs = (int)($sr['spenthrs'] ?? 0);
                $subProjectCost += $spFin * $spHrs;
            }
        } catch (\Throwable $e) {}

        // ── Total project hours ──
        $totalProjectHours = $spentHours + $subSpentHours;

        // ── Project age ──
        $projectAge = ['type' => '', 'label' => '', 'days' => 0];
        try {
            $projStatus = $project['status'] ?? '';
            $dueDate = $project['due_date'] ?? '';
            $updatedDate = $project['updated_date'] ?? '';
            if ($projStatus !== 'COMPLETED') {
                $duetime = strtotime($dueDate);
                $today = time();
                $diff = $today - $duetime;
                $days = round($diff / 86400);
                if ($days > 0) { $projectAge = ['type' => 'late', 'label' => 'Late Days', 'days' => $days]; }
                else { $projectAge = ['type' => 'remaining', 'label' => 'Remaining Days', 'days' => abs($days)]; }
            } else {
                $duetime = strtotime($dueDate);
                $uptime = strtotime($updatedDate);
                $diff = $uptime - $duetime;
                $days = round($diff / 86400);
                if ($days > 0) { $projectAge = ['type' => 'completed_late', 'label' => 'Late Days', 'days' => $days]; }
                else { $projectAge = ['type' => 'completed_before', 'label' => 'Before Days', 'days' => abs($days)]; }
            }
        } catch (\Throwable $e) {}

        // ── Main project name (for SUB projects) ──
        $mainProjectName = '';
        $projectType = $project['type'] ?? 'MAIN';
        if ($projectType === 'SUB' && !empty($project['main_project_id'])) {
            try {
                $mainPro = $this->oracle->selectOne(
                    "SELECT g.SUB_ACCOUNT_CODE_DESC FROM GL_SUB_ACCOUNT_CODES g JOIN projects p ON p.SUB_ACC_ID = g.SUB_ACCOUNT_CODE_ID WHERE p.PROJECT_ID = :pid",
                    [':pid' => $project['main_project_id']]
                );
                $mainProjectName = $mainPro['sub_account_code_desc'] ?? '';
            } catch (\Throwable $e) {}
        }

        // ── Counts for tabs ──
        $subItemCount = 0; $commentCount = 0; $calcCount = 0; $materialCount = 0; $purchaseCount = 0;
        try {
            $subItemCount = (int)($this->oracle->scalar("SELECT COUNT(*) FROM project_sub_items WHERE PROJECT_ID = :id", [':id' => $id]) ?? 0);
            $commentCount = (int)($this->oracle->scalar("SELECT COUNT(*) FROM PRO_COMMENTS WHERE PROJECT_ID = :id", [':id' => $id]) ?? 0);
            $calcCount = (int)($this->oracle->scalar("SELECT COUNT(*) FROM Calculation WHERE PROJECT_ID = :id", [':id' => $id]) ?? 0);
        } catch (\Throwable $e) {}
        try {
            $subAccId = $project['sub_acc_id'] ?? '';
            $materialCount = (int)($this->oracle->scalar(
                "SELECT COUNT(*) FROM INV_SIN_MIRS sin, inv_items ii WHERE SUB_ACC_CODE = :code AND ii.item_id = sin.item_id",
                [':code' => $subAccId]
            ) ?? 0);
            $purchaseCount = (int)($this->oracle->scalar(
                "SELECT COUNT(*) FROM inv_indents ind, inv_items ii WHERE ii.item_id = ind.item_id AND ind.SUB_ACC_ID = :code",
                [':code' => $subAccId]
            ) ?? 0);
        } catch (\Throwable $e) {}

        return view('projects.detail', compact(
            'id', 'project', 'projectType', 'mainProjectName',
            'deptHours', 'deptEmployees', 'todayPresent', 'todayAvailableHours', 'todayConsumedHours',
            'laborCost', 'spentHours', 'totalProjectHours',
            'totalMaterialCost', 'totalSpentLaborCost', 'finRate', 'totalProjectCost',
            'subProjectCount', 'subTargetHours', 'subSpentHours', 'subProjectCost',
            'projectAge',
            'subItemCount', 'commentCount', 'calcCount', 'materialCount', 'purchaseCount'
        ));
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
        // Redirect to project listing — individual project detail is at projects/{id}
        return redirect()->route('projects.index');
    }

    // ─── Project Planning ─────────────────────────────
    public function planning(Request $request)
    {
        $departId = AuthService::departId();
        $selectedDepartment = $request->input('department', '');

        $sql = "SELECT pp.*, g.SUB_ACCOUNT_CODE_DESC, d.DEPT_DESC
                FROM PROJECTPLANNING pp
                LEFT JOIN GL_SUB_ACCOUNT_CODES g ON pp.SUB_ACC_ID = g.SUB_ACCOUNT_CODE_ID
                LEFT JOIN DEPARTMENTS d ON pp.DEPART_ID = d.DEPT_ID";

        $binds = [];
        if ($selectedDepartment !== '') {
            $sql .= " WHERE pp.DEPART_ID = :depart";
            $binds[':depart'] = $selectedDepartment;
        } elseif ($departId) {
            $sql .= " WHERE pp.DEPART_ID = :depart";
            $binds[':depart'] = $departId;
        }

        $sql .= " ORDER BY pp.PLANING_ID DESC";
        $plannings = $this->oracle->select($sql, $binds);

        $departments = [];
        try {
            $departments = $this->oracle->select("SELECT DEPT_ID, DEPT_DESC FROM DEPARTMENTS ORDER BY DEPT_ID");
        } catch (\Exception $e) {
        }

        // Get department name for breadcrumb
        $deptName = '';
        if ($selectedDepartment !== '') {
            foreach ($departments as $d) {
                if (($d['dept_id'] ?? '') === $selectedDepartment) {
                    $deptName = $d['dept_desc'] ?? '';
                    break;
                }
            }
        } elseif ($departId) {
            foreach ($departments as $d) {
                if (($d['dept_id'] ?? '') === $departId) {
                    $deptName = $d['dept_desc'] ?? '';
                    break;
                }
            }
        }

        return view('projects.planning', compact('plannings', 'departments', 'selectedDepartment', 'deptName'));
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
        $commentText = trim($request->input('comment_text', ''));

        if (empty($commentText)) {
            return response()->json(['success' => false, 'message' => 'Comment text is required.'], 400);
        }

        // Try sequence first, fall back to MAX+1
        $commentId = $this->oracle->nextSeq('PRO_COMMENTS_S');
        if (empty($commentId)) {
            try {
                $commentId = ((int)$this->oracle->scalar("SELECT NVL(MAX(COMMENT_ID), 0) + 1 FROM PRO_COMMENTS")) ?: 1;
            } catch (\Throwable $e) { $commentId = 1; }
        }

        // Escape single quotes for Oracle safety
        $safeText = str_replace("'", "''", $commentText);

        try {
            $sql = "INSERT INTO PRO_COMMENTS (COMMENT_ID, PROJECT_ID, USER_ID, COMMENT_TEXT, CREATION_DATE)
                    VALUES ($commentId, $id, $userId, '$safeText', SYSDATE)";

            $conn = $this->oracle->getConnection();
            if (!$conn) {
                return response()->json(['success' => false, 'message' => 'Database connection failed.'], 500);
            }

            $stmt = oci_parse($conn, $sql);
            if (!$stmt) {
                $err = oci_error($conn);
                return response()->json(['success' => false, 'message' => 'SQL parse error: ' . ($err['message'] ?? 'unknown')], 500);
            }

            $exec = @oci_execute($stmt, OCI_COMMIT_ON_SUCCESS);
            if (!$exec) {
                $err = oci_error($stmt);
                oci_free_statement($stmt);
                return response()->json(['success' => false, 'message' => 'Insert failed: ' . ($err['message'] ?? 'unknown')], 500);
            }

            oci_free_statement($stmt);
            return response()->json(['success' => true, 'comment_id' => $commentId]);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // ================================================================
    // NEW METHODS
    // ================================================================

    // ─── Project Detail Dashboard (Full Overview) ─────
    public function projectDetail($id)
    {
        return $this->show($id);
    }

    // ─── Create Planning Form ──────────────────────────
    public function createPlanning()
    {
        try {
            $departments = $this->oracle->select("SELECT DEPT_ID, DEPT_DESC FROM DEPARTMENTS ORDER BY DEPT_ID");
        } catch (\Throwable $e) { $departments = []; }
        try {
            $projects = $this->oracle->select(
                "SELECT * FROM (SELECT SUB_ACCOUNT_CODE_ID, SUB_ACCOUNT_CODE_DESC FROM GL_SUB_ACCOUNT_CODES ORDER BY SUB_ACCOUNT_CODE_ID DESC) WHERE ROWNUM <= 100"
            );
        } catch (\Throwable $e) { $projects = []; }
        try {
            $users = $this->oracle->select("SELECT USER_ID, FULL_NAME FROM SYS_APP_USERS WHERE BLOCKED = 0 ORDER BY FULL_NAME");
        } catch (\Throwable $e) { $users = []; }
        try {
            $processes = $this->oracle->select("SELECT VALUE_ID, VALUE_SET_DESCRIPTION FROM data_values WHERE VALUE_SET_ID = 313 ORDER BY VALUE_SET_DESCRIPTION");
        } catch (\Throwable $e) { $processes = []; }
        try {
            $items = $this->oracle->select(
                "SELECT * FROM (SELECT ITEM_ID, ITEM_CODE, ITEM_DESC FROM inv_items WHERE IS_PURCHASABLE = 'Y' ORDER BY ITEM_DESC) WHERE ROWNUM <= 500"
            );
        } catch (\Throwable $e) { $items = []; }

        return view('projects.planning-create', compact('departments', 'projects', 'users', 'processes', 'items'));
    }

    // ─── Store Planning ─────────────────────────────────
    public function storePlanning(Request $request)
    {
        $userId   = AuthService::userId();
        $branchId = AuthService::branchId();

        $planningId = $this->oracle->nextSeq('PROJECTPLANNING_ID_S');
        if (!$planningId) {
            return back()->with('error', 'Failed to generate planning ID.')->withInput();
        }

        $result = $this->oracle->execute(
            "INSERT INTO PROJECTPLANNING (
                PLANING_ID, STATUS, START_DATE, DUE_DATE, DEPART_ID,
                TARGET_HOURS, SUB_ACC_ID, REMARKS, TYPE, MAIN_PLANING_ID,
                PLANING_SUPERVISOR_ID, MSG_USER, CREATED_BY, BRANCH_ID
            ) VALUES (
                :pid, 'CREATED', TO_DATE(:startDate, 'YYYY-MM-DD'),
                TO_DATE(:dueDate, 'YYYY-MM-DD'), :departId,
                :targetHours, :subAccId, :remarks, :type, :mainPlanningId,
                :supervisorId, :msgUser, :createdBy, :branchId
            )",
            [
                ':pid'            => $planningId,
                ':startDate'      => $request->input('start_date') ?: date('Y-m-d'),
                ':dueDate'        => $request->input('due_date') ?: date('Y-m-d'),
                ':departId'       => $request->input('depart_id', AuthService::departId()),
                ':targetHours'    => $request->input('target_hours', 0),
                ':subAccId'       => $request->input('sub_acc_id'),
                ':remarks'        => $request->input('remarks', ''),
                ':type'           => $request->input('type', ''),
                ':mainPlanningId' => $request->input('main_planing_id', ''),
                ':supervisorId'   => $request->input('planing_supervisor_id', $userId),
                ':msgUser'        => $request->input('msg_user', ''),
                ':createdBy'      => $userId,
                ':branchId'       => $branchId,
            ]
        );

        if (!$result) {
            return back()->with('error', 'Failed to create planning.')->withInput();
        }

        // Optional BLOB image
        if ($request->hasFile('img')) {
            try {
                $imageContent = file_get_contents($request->file('img')->getRealPath());
                $this->oracle->saveBlob('PROJECTPLANNING', 'IMG', $imageContent, 'PLANING_ID = :pid', [':pid' => $planningId]);
            } catch (\Exception $e) {
            }
        }

        // Insert planned items
        $items = $request->input('items', []);
        foreach ($items as $item) {
            $itemId = $this->oracle->nextSeq('PLANNED_ITEMS_S');
            if (!$itemId) {
                continue;
            }
            $this->oracle->execute(
                "INSERT INTO PLANNED_ITEMS (ITEM_ID, QUANTITY, TIME, RATE, TOTAL, PROCCESS, PLANING_ID)
                 VALUES (:iid, :qty, :time, :rate, :total, :process, :pid)",
                [
                    ':iid'     => $itemId,
                    ':qty'     => $item['quantity'] ?? 0,
                    ':time'    => $item['time'] ?? 0,
                    ':rate'    => $item['rate'] ?? 0,
                    ':total'   => $item['total'] ?? 0,
                    ':process' => $item['process'] ?? '',
                    ':pid'     => $planningId,
                ]
            );
        }

        $this->oracle->commit();
        return redirect()->route('projects.planning-overview', $planningId)
            ->with('success', 'Planning created successfully.');
    }

    // ─── Edit Planning Form ────────────────────────────
    public function editPlanning($id)
    {
        try {
            $planning = $this->oracle->selectOne(
                "SELECT pp.*, g.SUB_ACCOUNT_CODE_DESC,
                        d.DEPT_DESC AS DEPARTMENT_NAME,
                        sau.FULL_NAME AS SUPERVISOR_NAME
                 FROM PROJECTPLANNING pp
                 LEFT JOIN GL_SUB_ACCOUNT_CODES g ON pp.SUB_ACC_ID = g.SUB_ACCOUNT_CODE_ID
                 LEFT JOIN DEPARTMENTS d ON pp.DEPART_ID = d.DEPT_ID
                 LEFT JOIN SYS_APP_USERS sau ON pp.PLANING_SUPERVISOR_ID = sau.USER_ID
                 WHERE pp.PLANING_ID = :id",
                [':id' => $id]
            );
        } catch (\Exception $e) {
            $planning = null;
        }

        if (!$planning) {
            return redirect()->route('projects.planning')->with('error', 'Planning not found.');
        }

        $departments  = [];
        $subAccounts  = [];
        $users        = [];
        $plannedItems = [];

        try {
            $departments = $this->oracle->select("SELECT DEPT_ID, DEPT_DESC FROM DEPARTMENTS ORDER BY DEPT_ID");
        } catch (\Exception $e) {
        }
        try {
            $subAccounts = $this->oracle->select("SELECT SUB_ACCOUNT_CODE_ID, SUB_ACCOUNT_CODE_DESC FROM GL_SUB_ACCOUNT_CODES ORDER BY SUB_ACCOUNT_CODE_ID");
        } catch (\Exception $e) {
        }
        try {
            $users = $this->oracle->select("SELECT USER_ID, FULL_NAME FROM SYS_APP_USERS ORDER BY FULL_NAME");
        } catch (\Exception $e) {
        }
        try {
            $plannedItems = $this->oracle->select(
                "SELECT * FROM PLANNED_ITEMS WHERE PLANING_ID = :pid ORDER BY ITEM_ID",
                [':pid' => $id]
            );
        } catch (\Exception $e) {
        }

        return view('projects.planning-edit', compact('planning', 'departments', 'subAccounts', 'users', 'plannedItems'));
    }

    // ─── Update Planning ───────────────────────────────
    public function updatePlanning(Request $request, $id)
    {
        $userId = AuthService::userId();

        $result = $this->oracle->execute(
            "UPDATE PROJECTPLANNING SET
                TARGET_HOURS = :targetHours,
                START_DATE = TO_DATE(:startDate, 'YYYY-MM-DD'),
                DUE_DATE = TO_DATE(:dueDate, 'YYYY-MM-DD'),
                REMARKS = :remarks,
                PLANING_SUPERVISOR_ID = :supervisorId,
                MSG_USER = :msgUser,
                DEPART_ID = :departId,
                UPDATED_DATE = SYSDATE,
                UPDATED_BY = :updatedBy
             WHERE PLANING_ID = :id",
            [
                ':targetHours'  => $request->input('target_hours', 0),
                ':startDate'    => $request->input('start_date'),
                ':dueDate'      => $request->input('due_date'),
                ':remarks'      => $request->input('remarks', ''),
                ':supervisorId' => $request->input('planing_supervisor_id', $userId),
                ':msgUser'      => $request->input('msg_user', ''),
                ':departId'     => $request->input('depart_id'),
                ':updatedBy'    => $userId,
                ':id'           => $id,
            ]
        );

        if (!$result) {
            return back()->with('error', 'Failed to update planning.')->withInput();
        }

        // Delete old planned items and re-insert
        try {
            $this->oracle->execute("DELETE FROM PLANNED_ITEMS WHERE PLANING_ID = :pid", [':pid' => $id]);

            $items = $request->input('items', []);
            foreach ($items as $item) {
                $itemId = $this->oracle->nextSeq('PLANNED_ITEMS_S');
                if (!$itemId) {
                    continue;
                }
                $this->oracle->execute(
                    "INSERT INTO PLANNED_ITEMS (ITEM_ID, QUANTITY, TIME, RATE, TOTAL, PROCCESS, PLANING_ID)
                     VALUES (:iid, :qty, :time, :rate, :total, :process, :pid)",
                    [
                        ':iid'     => $itemId,
                        ':qty'     => $item['quantity'] ?? 0,
                        ':time'    => $item['time'] ?? 0,
                        ':rate'    => $item['rate'] ?? 0,
                        ':total'   => $item['total'] ?? 0,
                        ':process' => $item['process'] ?? '',
                        ':pid'     => $id,
                    ]
                );
            }
        } catch (\Exception $e) {
            return back()->with('error', 'Failed to update planned items.')->withInput();
        }

        $this->oracle->commit();
        return redirect()->route('projects.planning-overview', $id)
            ->with('success', 'Planning updated successfully.');
    }

    // ─── Delete Planning ───────────────────────────────
    public function deletePlanning($id)
    {
        try {
            $this->oracle->execute("DELETE FROM PROJECTPLANNING WHERE PLANING_ID = :id", [':id' => $id]);
            $this->oracle->commit();
            return redirect()->route('projects.planning')->with('success', 'Planning deleted successfully.');
        } catch (\Exception $e) {
            return back()->with('error', 'Failed to delete planning.');
        }
    }

    // ─── AJAX: Planning Items Dropdown ─────────────────
    public function ajaxPlanningItems(Request $request)
    {
        try {
            $items = $this->oracle->select(
                "SELECT ITEM_ID, ITEM_DESC FROM inv_items WHERE IS_PURCHASABLE = 'Y' ORDER BY ITEM_DESC"
            );
            return response()->json($items);
        } catch (\Exception $e) {
            return response()->json([]);
        }
    }

    // ─── AJAX: Planning Processes Dropdown ─────────────
    public function ajaxPlanningProcesses(Request $request)
    {
        try {
            $processes = $this->oracle->select(
                "SELECT VALUE_SET_ID, VALUE_SET_DESCRIPTION FROM data_values WHERE VALUE_SET_ID = 313 ORDER BY VALUE_SET_DESCRIPTION"
            );
            return response()->json($processes);
        } catch (\Exception $e) {
            return response()->json([]);
        }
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

    public function approveWorkOrder(Request $request, $id)
    {
        $sql = "UPDATE WORK_ORDER SET WORK_ORDER_STATUS = 'APPROVED', WORK_ORDER_REMARKS = :remarks WHERE WORK_ORDER_ID = :id";
        $result = $this->oracle->execute($sql, [
            ':remarks' => $request->input('remarks', ''),
            ':id'      => $id,
        ]);

        if ($result) {
            $this->oracle->commit();
            return back()->with('success', 'Work order approved successfully.');
        }

        return back()->with('error', 'Failed to approve work order.');
    }

    public function cancelWorkOrder(Request $request, $id)
    {
        $sql = "UPDATE WORK_ORDER SET WORK_ORDER_STATUS = 'CANCELED', WORK_ORDER_REMARKS = :remarks WHERE WORK_ORDER_ID = :id";
        $result = $this->oracle->execute($sql, [
            ':remarks' => $request->input('remarks', ''),
            ':id'      => $id,
        ]);

        if ($result) {
            $this->oracle->commit();
            return back()->with('success', 'Work order canceled successfully.');
        }

        return back()->with('error', 'Failed to cancel work order.');
    }

    public function closeWorkOrder(Request $request, $id)
    {
        $sql = "UPDATE WORK_ORDER SET WORK_ORDER_STATUS = 'CLOSED', WORK_ORDER_CLOSING_REMARKS = :remarks WHERE WORK_ORDER_ID = :id";
        $result = $this->oracle->execute($sql, [
            ':remarks' => $request->input('closing_remarks', ''),
            ':id'      => $id,
        ]);

        if ($result) {
            $this->oracle->commit();
            return back()->with('success', 'Work order closed successfully.');
        }

        return back()->with('error', 'Failed to close work order.');
    }
}
