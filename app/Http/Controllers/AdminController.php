<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\OracleService;
use App\Services\AuthService;
use Illuminate\Support\Facades\Hash;

class AdminController extends Controller
{
    private OracleService $oracle;

    public function __construct()
    {
        $this->oracle = OracleService::instance();
    }

    // ──────────────────────────────────────────────
    // User Management
    // ──────────────────────────────────────────────

    public function users()
    {
        try {
            $userSql = "SELECT sau.*, ut.TYPES_DESC AS USER_TYPE_NAME, d.DEPT_DESC AS DEPARTMENT_NAME
                        FROM SYS_APP_USERS sau
                        LEFT JOIN USER_TYPES ut ON sau.USER_TYPE = ut.TYPES_ID
                        LEFT JOIN DEPARTMENTS d ON sau.DEPART_ID = d.DEPT_ID
                        ORDER BY sau.USER_ID";
            $users = $this->oracle->select($userSql);

            $deptSql = "SELECT DEPT_ID, DEPT_DESC FROM DEPARTMENTS ORDER BY DEPT_DESC";
            $departments = $this->oracle->select($deptSql);

            $typeSql = "SELECT TYPES_ID, TYPES_DESC FROM USER_TYPES ORDER BY TYPES_ID";
            $userTypes = $this->oracle->select($typeSql);

            return view('admin.users', compact('users', 'departments', 'userTypes'));
        } catch (\Throwable $e) {
            return back()->with('error', 'Failed to load users: ' . $e->getMessage());
        }
    }

    public function storeUser(Request $request)
    {
        $request->validate([
            'full_name'   => 'required|string|max:255',
            'user_name'   => 'required|string|max:100|unique:SYS_APP_USERS,USER_NAME',
            'email'       => 'required|email|max:255',
            'password'    => 'required|string|min:6',
            'user_type'   => 'required|integer',
            'emp_id'      => 'nullable|string|max:50',
            'depart_id'   => 'nullable|string|max:50',
            'erp_user_id' => 'nullable|string|max:50',
            'phone'       => 'nullable|string|max:20',
        ]);

        try {
            $userId = $this->oracle->nextSeq('SYS_APP_USERS_S');
            $pwd = Hash::make($request->input('password'));
            $phone = $request->input('phone', '');
            // Convert Pakistan mobile numbers: 03xx → 923xx
            if (!empty($phone) && preg_match('/^03\d{9}$/', $phone)) {
                $phone = '92' . substr($phone, 1);
            }

            $sql = "INSERT INTO SYS_APP_USERS (USER_ID, FULL_NAME, USER_NAME, EMAIL, PWD, USER_TYPE, EMP_ID, DEPART_ID, ERP_USER_ID, PHONE) 
                    VALUES (:uid, :fname, :uname, :email, :pwd, :utype, :empid, :deptid, :erpuid, :phone)";
            $result = $this->oracle->execute($sql, [
                ':uid'    => $userId,
                ':fname'  => $request->input('full_name'),
                ':uname'  => $request->input('user_name'),
                ':email'  => $request->input('email'),
                ':pwd'    => $pwd,
                ':utype'  => $request->input('user_type'),
                ':empid'  => $request->input('emp_id', ''),
                ':deptid' => $request->input('depart_id', ''),
                ':erpuid' => $request->input('erp_user_id', ''),
                ':phone'  => $phone,
            ]);

            if ($result) {
                $this->oracle->commit();
                return back()->with('success', 'User created successfully.');
            }
            return back()->with('error', 'Failed to create user.')->withInput();
        } catch (\Throwable $e) {
            return back()->with('error', 'Failed to create user: ' . $e->getMessage())->withInput();
        }
    }

    // ──────────────────────────────────────────────
    // Edit / Update User
    // ──────────────────────────────────────────────

    public function editUser($userId)
    {
        try {
            $userSql = "SELECT * FROM SYS_APP_USERS WHERE USER_ID = :uid";
            $user = $this->oracle->selectOne($userSql, [':uid' => $userId]);

            if (!$user) {
                return back()->with('error', 'User not found.');
            }

            $deptSql = "SELECT DEPT_ID, DEPT_DESC FROM DEPARTMENTS ORDER BY DEPT_DESC";
            $departments = $this->oracle->select($deptSql);

            $typeSql = "SELECT TYPES_ID, TYPES_DESC FROM USER_TYPES ORDER BY TYPES_ID";
            $userTypes = $this->oracle->select($typeSql);

            return view('admin.edit-user', compact('user', 'departments', 'userTypes'));
        } catch (\Throwable $e) {
            return back()->with('error', 'Failed to load user: ' . $e->getMessage());
        }
    }

    public function updateUser(Request $request, $userId)
    {
        $request->validate([
            'full_name'   => 'required|string|max:255',
            'user_name'   => 'required|string|max:100',
            'email'       => 'required|email|max:255',
            'user_type'   => 'required|integer',
            'emp_id'      => 'nullable|string|max:50',
            'depart_id'   => 'nullable|string|max:50',
            'erp_user_id' => 'nullable|string|max:50',
            'phone'       => 'nullable|string|max:20',
            'blocked'     => 'nullable|integer',
        ]);

        try {
            $sql = "UPDATE SYS_APP_USERS SET 
                        FULL_NAME = :fname,
                        USER_NAME = :uname,
                        EMAIL = :email,
                        USER_TYPE = :utype,
                        EMP_ID = :empid,
                        DEPART_ID = :deptid,
                        ERP_USER_ID = :erpuid,
                        PHONE = :phone,
                        BLOCKED = :blocked
                    WHERE USER_ID = :uid";

            $result = $this->oracle->execute($sql, [
                ':fname'   => $request->input('full_name'),
                ':uname'   => $request->input('user_name'),
                ':email'   => $request->input('email'),
                ':utype'   => $request->input('user_type'),
                ':empid'   => $request->input('emp_id', ''),
                ':deptid'  => $request->input('depart_id', ''),
                ':erpuid'  => $request->input('erp_user_id', ''),
                ':phone'   => $request->input('phone', ''),
                ':blocked' => $request->input('blocked', 0),
                ':uid'     => $userId,
            ]);

            if ($result) {
                $this->oracle->commit();
                return redirect()->route('admin.users')->with('success', 'User updated successfully.');
            }
            return back()->with('error', 'Failed to update user.')->withInput();
        } catch (\Throwable $e) {
            return back()->with('error', 'Failed to update user: ' . $e->getMessage())->withInput();
        }
    }

    // ──────────────────────────────────────────────
    // User Portal Route Permissions
    // ──────────────────────────────────────────────

    public function userRoles($userId)
    {
        try {
            $userSql = "SELECT USER_ID, FULL_NAME, USER_NAME FROM SYS_APP_USERS WHERE USER_ID = :uid";
            $userInfo = $this->oracle->selectOne($userSql, [':uid' => $userId]);

            if (!$userInfo) {
                return back()->with('error', 'User not found.');
            }

            $routeSql = "SELECT PR.ROUTE_ID, PR.ROUTE_NAME, PR.ROUTE_ADDRESS, PR.ROUTE_TYPE,
                                NVL(UR.ROLE_STATUS, 'BLOCK') AS ROLE_STATUS
                         FROM PORTAL_ROUTES PR
                         LEFT JOIN USERS_ROLES UR ON PR.ROUTE_ID = UR.ROUTE_ID AND UR.USER_ID = :uid
                         WHERE PR.ROUTE_STATUS = 'NOT_BLOCK'
                         ORDER BY PR.PERIORITY";
            $routes = $this->oracle->select($routeSql, [':uid' => $userId]);

            return view('admin.user-roles', compact('userInfo', 'routes', 'userId'));
        } catch (\Throwable $e) {
            return back()->with('error', 'Failed to load user roles: ' . $e->getMessage());
        }
    }

    public function updateUserRoles(Request $request, $userId)
    {
        try {
            $routes = $request->input('routes', []);

            foreach ($routes as $routeId => $status) {
                $checkSql = "SELECT COUNT(*) AS CNT FROM USERS_ROLES WHERE USER_ID = :uid AND ROUTE_ID = :rid";
                $exists = (int)($this->oracle->scalar($checkSql, [':uid' => $userId, ':rid' => $routeId]) ?? 0);

                if ($exists > 0) {
                    $this->oracle->execute(
                        "UPDATE USERS_ROLES SET ROLE_STATUS = :status WHERE USER_ID = :uid AND ROUTE_ID = :rid",
                        [':status' => strtoupper($status), ':uid' => $userId, ':rid' => $routeId]
                    );
                } else {
                    $this->oracle->execute(
                        "INSERT INTO USERS_ROLES (USER_ID, ROUTE_ID, ROLE_STATUS) VALUES (:uid, :rid, :status)",
                        [':uid' => $userId, ':rid' => $routeId, ':status' => strtoupper($status)]
                    );
                }
            }

            $this->oracle->commit();
            return back()->with('success', 'User permissions updated successfully.');
        } catch (\Throwable $e) {
            return back()->with('error', 'Failed to update permissions: ' . $e->getMessage());
        }
    }

    // ──────────────────────────────────────────────
    // Department-Level Role Assignments
    // ──────────────────────────────────────────────

    public function departmentRoles($userId)
    {
        try {
            $userSql = "SELECT USER_ID, FULL_NAME, USER_NAME FROM SYS_APP_USERS WHERE USER_ID = :uid";
            $userInfo = $this->oracle->selectOne($userSql, [':uid' => $userId]);

            if (!$userInfo) {
                return back()->with('error', 'User not found.');
            }

            $deptSql = "SELECT d.DEPT_ID, d.DEPT_DESC,
                                NVL(du.ROLE_STATUS, 'BLOCK') AS ROLE_STATUS
                         FROM DEPARTMENTS d
                         LEFT JOIN DEPARTMENT_USERS_ROLES du ON d.DEPT_ID = du.DEPT_ID AND du.USER_ID = :uid
                         ORDER BY d.DEPT_DESC";
            $departments = $this->oracle->select($deptSql, [':uid' => $userId]);

            return view('admin.department-roles', compact('userInfo', 'departments', 'userId'));
        } catch (\Throwable $e) {
            return back()->with('error', 'Failed to load department roles: ' . $e->getMessage());
        }
    }

    public function updateDepartmentRoles(Request $request, $userId)
    {
        try {
            $departments = $request->input('departments', []);

            foreach ($departments as $deptId => $status) {
                $checkSql = "SELECT COUNT(*) AS CNT FROM DEPARTMENT_USERS_ROLES WHERE USER_ID = :uid AND DEPT_ID = :did";
                $exists = (int)($this->oracle->scalar($checkSql, [':uid' => $userId, ':did' => $deptId]) ?? 0);

                if ($exists > 0) {
                    $this->oracle->execute(
                        "UPDATE DEPARTMENT_USERS_ROLES SET ROLE_STATUS = :status WHERE USER_ID = :uid AND DEPT_ID = :did",
                        [':status' => strtoupper($status), ':uid' => $userId, ':did' => $deptId]
                    );
                } else {
                    $this->oracle->execute(
                        "INSERT INTO DEPARTMENT_USERS_ROLES (USER_ID, DEPT_ID, ROLE_STATUS) VALUES (:uid, :did, :status)",
                        [':uid' => $userId, ':did' => $deptId, ':status' => strtoupper($status)]
                    );
                }
            }

            $this->oracle->commit();
            return back()->with('success', 'Department permissions updated successfully.');
        } catch (\Throwable $e) {
            return back()->with('error', 'Failed to update department permissions: ' . $e->getMessage());
        }
    }

    // ──────────────────────────────────────────────
    // User Types CRUD
    // ──────────────────────────────────────────────

    public function userTypes()
    {
        try {
            $sql = "SELECT * FROM USER_TYPES ORDER BY TYPES_ID";
            $userTypes = $this->oracle->select($sql);

            return view('admin.user-types', compact('userTypes'));
        } catch (\Throwable $e) {
            return back()->with('error', 'Failed to load user types: ' . $e->getMessage());
        }
    }

    public function storeUserType(Request $request)
    {
        $request->validate([
            'types_desc' => 'required|string|max:255',
        ]);

        try {
            $typeId = $this->oracle->nextSeq('USER_TYPES_S');

            $sql = "INSERT INTO USER_TYPES (TYPES_ID, TYPES_DESC) VALUES (:tid, :tdesc)";
            $result = $this->oracle->execute($sql, [
                ':tid'   => $typeId,
                ':tdesc' => $request->input('types_desc'),
            ]);

            if ($result) {
                $this->oracle->commit();
                return back()->with('success', 'User type created successfully.');
            }
            return back()->with('error', 'Failed to create user type.');
        } catch (\Throwable $e) {
            return back()->with('error', 'Failed to create user type: ' . $e->getMessage());
        }
    }

    // ──────────────────────────────────────────────
    // Suggestions
    // ──────────────────────────────────────────────

    public function suggestions()
    {
        try {
            $user = AuthService::user();
            $userType = $user['user_type'] ?? 0;
            $userId = AuthService::userId();

            // User type 1 = Admin (sees all), others see own suggestions
            if ($userType == 1) {
                $sql = "SELECT s.*, sau.FULL_NAME AS SUBMITTED_BY_NAME
                        FROM SUGGESTION s
                        LEFT JOIN SYS_APP_USERS sau ON s.USER_ID = sau.USER_ID
                        ORDER BY s.SUGGESTION_DATE DESC";
                $suggestions = $this->oracle->select($sql);
            } else {
                $sql = "SELECT s.*, sau.FULL_NAME AS SUBMITTED_BY_NAME
                        FROM SUGGESTION s
                        LEFT JOIN SYS_APP_USERS sau ON s.USER_ID = sau.USER_ID
                        WHERE s.USER_ID = :uid
                        ORDER BY s.SUGGESTION_DATE DESC";
                $suggestions = $this->oracle->select($sql, [':uid' => $userId]);
            }

            return view('admin.suggestions', compact('suggestions'));
        } catch (\Throwable $e) {
            return back()->with('error', 'Failed to load suggestions: ' . $e->getMessage());
        }
    }

    public function storeSuggestion(Request $request)
    {
        $request->validate([
            'suggestion_title' => 'required|string|max:255',
            'suggestion_text'  => 'required|string|max:4000',
        ]);

        try {
            $userId = AuthService::userId();
            $suggDate = date('Y-m-d H:i:s');
            $nextId = $this->oracle->nextSeq('Suggestion_S');

            $sql = "INSERT INTO SUGGESTION (SUGGESTION_ID, SUGGESTION_TITLE, SUGGESTION_DESC, CREATED_BY, CREATION_DATE) 
                    VALUES (:id, :title, :stext, :uid, TO_DATE(:sdate, 'YYYY-MM-DD HH24:MI:SS'))";
            $result = $this->oracle->execute($sql, [
                ':id'    => $nextId,
                ':title' => $request->input('suggestion_title'),
                ':stext' => $request->input('suggestion_text'),
                ':uid'   => $userId,
                ':sdate' => $suggDate,
            ]);

            // Handle file upload if present
            if ($request->hasFile('attachment') && $request->file('attachment')->isValid()) {
                $file = $request->file('attachment');
                $content = file_get_contents($file->getRealPath());
                if ($content) {
                    $this->oracle->saveBlob('SUGGESTION', 'IMG', $content, 'SUGGESTION_ID = :id', [':id' => $nextId]);
                }
            }

            if ($result) {
                $this->oracle->commit();
                return back()->with('success', 'Suggestion submitted successfully.');
            }
            return back()->with('error', 'Failed to submit suggestion.');
        } catch (\Throwable $e) {
            return back()->with('error', 'Failed to submit suggestion: ' . $e->getMessage());
        }
    }

    public function deleteSuggestion($id)
    {
        try {
            $userId = AuthService::userId();
            $userType = AuthService::user()['user_type'] ?? 0;
            // Only admin (type 1) or the creator can delete
            if ($userType != 1) {
                $owner = $this->oracle->scalar("SELECT CREATED_BY FROM SUGGESTION WHERE SUGGESTION_ID = :id", [':id' => $id]);
                if ($owner != $userId) {
                    return back()->with('error', 'You can only delete your own suggestions.');
                }
            }
            $this->oracle->execute("DELETE FROM SUGGESTION WHERE SUGGESTION_ID = :id", [':id' => $id]);
            $this->oracle->commit();
            return back()->with('success', 'Suggestion deleted.');
        } catch (\Throwable $e) {
            return back()->with('error', 'Failed to delete.');
        }
    }

    // ──────────────────────────────────────────────
    // Company News
    // ──────────────────────────────────────────────

    public function news()
    {
        try {
            $sql = "SELECT n.*, sau.FULL_NAME AS POSTED_BY_NAME
                    FROM NEWSES n
                    LEFT JOIN SYS_APP_USERS sau ON n.USER_ID = sau.USER_ID
                    ORDER BY n.NEWS_DATE DESC";
            $news = $this->oracle->select($sql);

            return view('admin.news', compact('news'));
        } catch (\Throwable $e) {
            return back()->with('error', 'Failed to load news: ' . $e->getMessage());
        }
    }

    public function storeNews(Request $request)
    {
        $request->validate([
            'news_title' => 'required|string|max:255',
            'news_body'  => 'required|string|max:4000',
        ]);

        try {
            $userId = AuthService::userId();
            $newsDate = date('Y-m-d H:i:s');

            $sql = "INSERT INTO NEWSES (NEWS_TITLE, NEWS_BODY, USER_ID, NEWS_DATE) 
                    VALUES (:title, :body, :uid, TO_DATE(:ndate, 'YYYY-MM-DD HH24:MI:SS'))";
            $result = $this->oracle->execute($sql, [
                ':title' => $request->input('news_title'),
                ':body'  => $request->input('news_body'),
                ':uid'   => $userId,
                ':ndate' => $newsDate,
            ]);

            if ($result) {
                $this->oracle->commit();
                return back()->with('success', 'News posted successfully.');
            }
            return back()->with('error', 'Failed to post news.');
        } catch (\Throwable $e) {
            return back()->with('error', 'Failed to post news: ' . $e->getMessage());
        }
    }
}
