<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use App\Services\OracleService;
use App\Services\AuthService;

/**
 * API Controller for Mobile App Compatibility
 * 
 * Mirrors the liveapp/ endpoints from the legacy cappah_management_portal.
 * All endpoints return JSON for mobile app consumption.
 */
class ApiController extends Controller
{
    private OracleService $oracle;
    private AuthService $auth;

    public function __construct()
    {
        $this->oracle = OracleService::instance();
        $this->auth = new AuthService();
    }

    // ─── Authentication ──────────────────────────────

    /**
     * Mobile login - returns user data with profile image
     */
    public function login(Request $request)
    {
        $email = $request->input('email');
        $password = $request->input('password');

        if (!$email || !$password) {
            return response()->json(['error' => 'Email and password required.'], 400);
        }

        $sql = "SELECT SAU.USER_ID, SAU.USER_NAME, SAU.PWD, SAU.PROFILE_IMG,
                       UT.TYPES_DESC, SAU.BLOCKED
                FROM SYS_APP_USERS SAU
                LEFT JOIN USER_TYPES UT ON SAU.USER_TYPE = UT.TYPES_ID
                WHERE UPPER(SAU.USER_NAME) = UPPER(:email)";

        $user = $this->oracle->selectOne($sql, [':email' => $email]);

        if (!$user) {
            return response()->json(['error' => 'Invalid credentials.'], 401);
        }

        // Check BLOCKED status (same as web login)
        if (!empty($user['blocked']) && $user['blocked'] == 1) {
            return response()->json(['error' => 'Account blocked. Contact administrator.'], 403);
        }

        // Verify password (bcrypt or legacy plaintext)
        $passwordValid = false;
        $storedPwd = $user['pwd'] ?? '';

        if (!empty($storedPwd) && str_starts_with($storedPwd, '$2y$')) {
            $passwordValid = Hash::check($password, $storedPwd);
        } elseif (!empty($storedPwd) && $storedPwd === $password) {
            $passwordValid = true;
        }

        if (!$passwordValid) {
            return response()->json(['error' => 'Invalid credentials.'], 401);
        }

        // Convert BLOB profile image to base64 if exists
        // Oracle OCI8 returns BLOBs as OCI-Lob objects, not PHP resources
        $profileImg = null;
        if (!empty($user['profile_img']) && is_object($user['profile_img'])) {
            $profileImg = base64_encode($user['profile_img']->load());
        }

        return response()->json([
            'success'    => true,
            'user_id'    => $user['user_id'],
            'user_name'  => $user['user_name'],
            'user_type'  => $user['types_desc'] ?? 'User',
            'profile_img' => $profileImg,
        ]);
    }

    // ─── Projects API ────────────────────────────────

    /**
     * Get all GL project codes (for dropdowns)
     */
    public function projectCodes()
    {
        $sql = "SELECT SUB_ACCOUNT_CODE_ID, SUB_ACCOUNT_CODE_DESC 
                FROM GL_SUB_ACCOUNT_CODES 
                ORDER BY SUB_ACCOUNT_CODE_ID";
        $rows = $this->oracle->select($sql);

        // Return as delimited text format (for mobile compatibility)
        $output = '';
        foreach ($rows as $row) {
            $output .= $row['sub_account_code_id'] . '_' . $row['sub_account_code_desc'] . '<@nextitem>';
        }
        return response(rtrim($output, '<@nextitem>'), 200)
            ->header('Content-Type', 'text/plain');
    }

    /**
     * Get all projects (for mobile app)
     */
    public function projects(Request $request)
    {
        $branchId = $request->input('branch', AuthService::branchId());
        $status = $request->input('status', '');

        $whereClause = "WHERE BRANCH_ID = :branch";
        $binds = [':branch' => $branchId];

        if ($status) {
            $whereClause .= " AND STATUS = :status";
            $binds[':status'] = $status;
        }

        $sql = "SELECT PROJECT_ID, SUB_ACC_ID, STATUS, START_DATE, DUE_DATE,
                       DEPART_ID, TARGET_HOURS, REMARKS
                FROM PROJECTS {$whereClause}
                ORDER BY PROJECT_ID DESC";
        $projects = $this->oracle->select($sql, $binds);

        return response()->json(['success' => true, 'data' => $projects]);
    }

    // ─── Departments API ──────────────────────────────

    /**
     * Get all departments (for mobile dropdowns)
     */
    public function departments()
    {
        $sql = "SELECT DEPT_ID, DEPT_DESC FROM DEPARTMENTS ORDER BY DEPT_ID";
        $rows = $this->oracle->select($sql);

        $output = '';
        foreach ($rows as $row) {
            $output .= $row['dept_id'] . '_' . $row['dept_desc'] . '<@nextitem>';
        }
        return response(rtrim($output, '<@nextitem>'), 200)
            ->header('Content-Type', 'text/plain');
    }

    // ─── Machines API ─────────────────────────────────

    /**
     * Get machines for a department
     */
    public function machines(Request $request)
    {
        $depId = $request->input('dep_id');

        $sql = "SELECT dv.VALUE_ID, dv.VALUE_SET_VALUE, dv.VALUE_SET_DESCRIPTION
                FROM data_values dv
                JOIN machines_association ma ON dv.VALUE_ID = ma.MACHINE_ID
                WHERE dv.VALUE_SET_ID = 132";
        $binds = [];

        if ($depId) {
            $sql .= " AND ma.DEPTT_ID = :depId";
            $binds[':depId'] = $depId;
        }

        $rows = $this->oracle->select($sql, $binds);

        $output = '';
        foreach ($rows as $row) {
            $output .= $row['value_id'] . '_' . $row['value_set_value'] . '<@nextitem>';
        }
        return response(rtrim($output, '<@nextitem>'), 200)
            ->header('Content-Type', 'text/plain');
    }

    // ─── Production Orders API ────────────────────────

    /**
     * Get production orders
     */
    public function productionOrders(Request $request)
    {
        $branchId = $request->input('branch', AuthService::branchId());
        $depId = $request->input('dep');

        $sql = "SELECT PRODUCTION_ORDER_ID, PRODUCTION_ORDER_NO, STATUS
                FROM sm_production_orders
                WHERE STATUS = 'APPROVED'";
        $binds = [];

        if ($branchId) {
            $sql .= " AND BRANCH_ID = :branch";
            $binds[':branch'] = $branchId;
        }

        $rows = $this->oracle->select($sql, $binds);

        $output = '';
        foreach ($rows as $row) {
            $output .= $row['production_order_id'] . '_' . $row['production_order_no'] . '<@nextitem>';
        }
        return response(rtrim($output, '<@nextitem>'), 200)
            ->header('Content-Type', 'text/plain');
    }

    // ─── Items API ────────────────────────────────────

    /**
     * Get items against a production order
     */
    public function items(Request $request)
    {
        $poNum = $request->input('PONum');
        if (!$poNum) {
            return response()->json(['error' => 'PONum required.'], 400);
        }

        $sql = "SELECT soi.PRODUCTION_ORDER_ITEM_ID, soi.ITEM_ID, soi.PO_QTY,
                       ii.ITEM_CODE, ii.ITEM_DESC
                FROM sm_production_order_items soi
                JOIN sm_production_orders so ON soi.PRODUCTION_ORDER_ID = so.PRODUCTION_ORDER_ID
                LEFT JOIN inv_items ii ON soi.ITEM_ID = ii.ITEM_ID
                WHERE so.PRODUCTION_ORDER_NO = :ponum";
        $rows = $this->oracle->select($sql, [':ponum' => $poNum]);

        return response()->json(['success' => true, 'data' => $rows]);
    }

    // ─── QR Code API ──────────────────────────────────

    /**
     * Get QR item data for mobile
     */
    public function qrItem(Request $request)
    {
        $itemCode = $request->input('itemCode');
        if (!$itemCode) {
            return response()->json(['error' => 'itemCode required.'], 400);
        }

        $sql = "SELECT ITEM_ID, ITEM_CODE, ITEM_DESC FROM inv_items WHERE ITEM_CODE = :code";
        $item = $this->oracle->selectOne($sql, [':code' => $itemCode]);

        if (!$item) {
            return response()->json(['error' => 'Item not found.'], 404);
        }

        // Get QR machines
        $machSql = "SELECT qmi.MACHINE_ID, dv.VALUE_SET_VALUE AS MACHINE_NAME
                    FROM QR_MOLD_ITEMS qmi
                    LEFT JOIN data_values dv ON qmi.MACHINE_ID = dv.VALUE_ID AND dv.VALUE_SET_ID = 132
                    WHERE qmi.ITEM_ID = :itemId";
        $machines = $this->oracle->select($machSql, [':itemId' => $item['item_id']]);

        // Get QR parameters
        $paramSql = "SELECT PARAME_ID, QR_PARAME, PARAME_DESC FROM QR_PARAMES WHERE ITEM_ID = :itemId";
        $parameters = $this->oracle->select($paramSql, [':itemId' => $item['item_id']]);

        return response()->json([
            'success'    => true,
            'item'       => $item,
            'machines'   => $machines,
            'parameters' => $parameters,
        ]);
    }

    // ─── Quality API ──────────────────────────────────

    /**
     * Insert quality check result (mobile)
     */
    public function insertQualityResult(Request $request)
    {
        $itemId = $request->input('item_id');
        $depId = $request->input('dep_id');
        $machineId = $request->input('machine_id');
        $poId = $request->input('po_id');
        $rejQty = $request->input('rej_qty', 0);
        $okQty = $request->input('ok_qty', 0);
        $remarks = $request->input('remarks', '');
        $paramResult = $request->input('param_result', '');

        if (!$itemId || !$depId) {
            return response()->json(['error' => 'item_id and dep_id required.'], 400);
        }

        // Determine result status: if rej_qty > 0, mark as 'REJ', otherwise 'OK'
        if (empty($paramResult)) {
            $paramResult = ((int)$rejQty > 0) ? 'REJ' : 'OK';
        }

        $nextId = $this->oracle->nextSeq('inline_item_qa_results_S');

        $sql = "INSERT INTO INLINE_ITEM_QA_RESULTS (
                    RESULT_ID, ITEM_ID, DEPT_ID, MACHINE_ID, PO_ID,
                    REJ_QTY, OK_QTY, REMARKS, QUALITY_DATE, PARAM_RESULT
                ) VALUES (
                    :id, :itemId, :depId, :machineId, :poId,
                    :rejQty, :okQty, :remarks, SYSDATE, :paramResult
                )";

        $result = $this->oracle->execute($sql, [
            ':id'          => $nextId,
            ':itemId'      => $itemId,
            ':depId'       => $depId,
            ':machineId'   => $machineId,
            ':poId'        => $poId,
            ':rejQty'      => $rejQty,
            ':okQty'       => $okQty,
            ':remarks'     => $remarks,
            ':paramResult' => $paramResult,
        ]);

        if ($result) {
            $this->oracle->commit();
            return response()->json(['success' => true, 'result_id' => $nextId]);
        }

        return response()->json(['error' => 'Failed to insert result.'], 500);
    }

    // ─── Complaints API ───────────────────────────────

    /**
     * Get complaints for mobile
     */
    public function complaints(Request $request)
    {
        $branchId = $request->input('branch', AuthService::branchId());
        $status = $request->input('status', '');

        $sql = "SELECT c.*, ct.TYPES_DESC
                FROM COMPLAINTS c
                LEFT JOIN COMPLAINT_TYPES ct ON c.COMPLAINT_TYPE = ct.TYPES_ID
                WHERE c.BRANCH_ID = :branch";
        $binds = [':branch' => $branchId];

        if ($status) {
            $sql .= " AND c.COMPLAINT_STATUS = :status";
            $binds[':status'] = $status;
        }

        $sql .= " ORDER BY c.COMPLAINT_ID DESC";
        $complaints = $this->oracle->select($sql, $binds);

        // Format as delimited for mobile compatibility
        $output = '';
        foreach ($complaints as $c) {
            $output .= ($c['complaint_id'] ?? '') . '_' 
                    . ($c['complaint_desc'] ?? '') . '_' 
                    . ($c['complaint_status'] ?? '') . '_'
                    . ($c['complaint_date'] ?? '') . '<@nextitem>';
        }
        return response(rtrim($output, '<@nextitem>'), 200)
            ->header('Content-Type', 'text/plain');
    }

    // ─── Notifications API ────────────────────────────

    /**
     * Get pending notifications for mobile
     */
    public function notifications(Request $request)
    {
        $email = $request->input('email');
        $userId = AuthService::userId();

        $sql = "SELECT ID, TITLE, MSG, READ_STATUS, CREATE_DATE
                FROM NOTIFICATIONS 
                WHERE USER_ID = :uid AND DELIVERED_STATUS = 0
                ORDER BY CREATE_DATE DESC";
        $notifications = $this->oracle->select($sql, [':uid' => $userId]);

        // Mark as delivered
        if (!empty($notifications)) {
            $this->oracle->execute(
                "UPDATE NOTIFICATIONS SET DELIVERED_STATUS = 1 WHERE USER_ID = :uid AND DELIVERED_STATUS = 0",
                [':uid' => $userId]
            );
            $this->oracle->commit();
        }

        return response()->json(['success' => true, 'data' => $notifications]);
    }

    // ─── Suggestions API ──────────────────────────────

    /**
     * Create suggestion from mobile
     */
    public function addSuggestion(Request $request)
    {
        $userId = AuthService::userId();
        $title = $request->input('Title');
        $description = $request->input('Description');

        if (!$title || !$description) {
            return response()->json(['error' => 'Title and Description required.'], 400);
        }

        $nextId = $this->oracle->nextSeq('Suggestion_S');

        $sql = "INSERT INTO SUGGESTION (SUGGESTION_ID, SUGGESTION_TITLE, SUGGESTION_DESC, CREATED_BY)
                VALUES (:id, :title, :desc, :userId)";

        $result = $this->oracle->execute($sql, [
            ':id'     => $nextId,
            ':title'  => $title,
            ':desc'   => $description,
            ':userId' => $userId,
        ]);

        if ($result) {
            $this->oracle->commit();
            return response()->json(['success' => true, 'suggestion_id' => $nextId]);
        }

        return response()->json(['error' => 'Failed to create suggestion.'], 500);
    }
}
