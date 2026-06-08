<?php

namespace App\Services;

use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Hash;

/**
 * Authentication Service
 * 
 * Manages user login, logout, and session state against the Oracle database.
 * Mirrors the authentication flow from the legacy cappah_management_portal.
 */
class AuthService
{
    private OracleService $oracle;

    public function __construct()
    {
        $this->oracle = OracleService::instance();
    }

    /**
     * Attempt login with username and password
     */
    public function login(string $username, string $password): array
    {
        // Verify Oracle connection first
        if (!OracleService::instance()->test()) {
            return ['success' => false, 'message' => 'Database connection failed. Please check Oracle configuration.'];
        }

        $sql = "SELECT USER_ID, FULL_NAME, USER_NAME, EMAIL, PWD, 
                       USER_DESIGNATION, USER_DESC, EMP_ID, BLOCKED, 
                       ERP_USER_ID, DEPART_ID, USER_TYPE, PHONE
                FROM SYS_APP_USERS 
                WHERE UPPER(USER_NAME) = UPPER(:uname)";

        $user = $this->oracle->selectOne($sql, [':uname' => $username]);

        if (!$user) {
            return ['success' => false, 'message' => 'Invalid username or password.'];
        }

        if (!empty($user['blocked']) && $user['blocked'] == 1) {
            return ['success' => false, 'message' => 'Your account has been blocked. Contact administrator.'];
        }

        // Verify password.
        // Stored passwords may be bcrypt ($2y$...) or legacy plaintext.
        // Check the format first to avoid BcryptHasher throwing on plaintext.
        $passwordMatch = false;
        $storedPwd = $user['pwd'] ?? '';

        if (!empty($storedPwd) && str_starts_with($storedPwd, '$2y$')) {
            // Bcrypt hash — use Hash::check
            $passwordMatch = Hash::check($password, $storedPwd);
        } elseif (!empty($storedPwd) && $storedPwd === $password) {
            // Legacy plaintext match — auto-upgrade to bcrypt
            $passwordMatch = true;
            $newHash = Hash::make($password);
            $this->oracle->execute(
                "UPDATE SYS_APP_USERS SET PWD = :pwd WHERE USER_ID = :uid",
                [':pwd' => $newHash, ':uid' => (int)$user['user_id']]
            );
            $this->oracle->commit();
        }

        if (!$passwordMatch) {
            return ['success' => false, 'message' => 'Invalid username or password.'];
        }

        // Update user as ACTIVE
        $this->oracle->execute(
            "UPDATE SYS_APP_USERS SET ACTIVE = 1 WHERE USER_ID = :uid",
            [':uid' => (int)$user['user_id']]
        );
        $this->oracle->commit();

        // Set session
        $sessionUser = [
            'user_id'          => $user['user_id'],
            'full_name'        => $user['full_name'],
            'user_name'        => $user['user_name'],
            'email'            => $user['email'],
            'user_designation' => $user['user_designation'] ?? '',
            'emp_id'           => $user['emp_id'] ?? '',
            'erp_user_id'      => $user['erp_user_id'] ?? '',
            'depart_id'        => $user['depart_id'] ?? '',
            'user_type'        => $user['user_type'] ?? 0,
            'phone'            => $user['phone'] ?? '',
        ];

        Session::put('user', $sessionUser);
        Session::put('user_id', $user['user_id']);
        Session::put('username', $user['user_name']);
        Session::put('full_name', $user['full_name']);
        Session::put('depart_id', $user['depart_id'] ?? '');
        Session::put('branchid', '02'); // Branch ID is hardcoded in legacy system (SYS_APP_USERS has no BRANCH_ID column)

        return ['success' => true, 'user' => $sessionUser];
    }

    /**
     * Logout current user
     */
    public function logout(): void
    {
        $userId = Session::get('user_id');
        if ($userId) {
            $this->oracle->execute(
                "UPDATE SYS_APP_USERS SET ACTIVE = 0 WHERE USER_ID = :uid",
                [':uid' => $userId]
            );
            $this->oracle->commit();
        }

        Session::flush();
    }

    /**
     * Check if user is logged in
     */
    public static function check(): bool
    {
        return Session::has('user_id') && Session::has('username');
    }

    /**
     * Get current user
     */
    public static function user(): ?array
    {
        return Session::get('user');
    }

    /**
     * Get current user ID
     */
    public static function userId(): ?int
    {
        return Session::get('user_id');
    }

    /**
     * Get current department ID
     */
    public static function departId(): ?string
    {
        return Session::get('depart_id');
    }

    /**
     * Get current branch ID
     */
    public static function branchId(): string
    {
        return Session::get('branchid', '02');
    }

    /**
     * Get allowed routes for current user (RBAC)
     */
    public function getAllowedRoutes(): array
    {
        $userId = Session::get('user_id');
        if (!$userId) return [];

        $sql = "SELECT PR.ROUTE_ID, PR.ROUTE_NAME, PR.ROUTE_ADDRESS, 
                       PR.ROUTE_SUBITEMS, PR.ROUTE_TYPE, PR.MAIN_ITEM_ID, 
                       PR.PERIORITY
                FROM USERS_ROLES UR
                JOIN PORTAL_ROUTES PR ON PR.ROUTE_ID = UR.ROUTE_ID
                WHERE UR.USER_ID = :uid
                  AND UR.ROLE_STATUS = 'ALLOW'
                  AND PR.ROUTE_STATUS = 'NOT_BLOCK'
                ORDER BY PR.PERIORITY";

        return $this->oracle->select($sql, [':uid' => $userId]);
    }

    /**
     * Check if current user can access a specific route
     */
    public function canAccess(string $routeAddress): bool
    {
        $userId = Session::get('user_id');
        if (!$userId) return false;

        $sql = "SELECT COUNT(ROUTE_ADDRESS) AS ALLOW
                FROM USERS_ROLES UR
                JOIN PORTAL_ROUTES PR ON PR.ROUTE_ID = UR.ROUTE_ID
                WHERE UR.USER_ID = :uid
                  AND UR.ROLE_STATUS = 'ALLOW'
                  AND PR.ROUTE_STATUS = 'NOT_BLOCK'
                  AND PR.ROUTE_ADDRESS = :addr";

        $result = $this->oracle->selectOne($sql, [
            ':uid'  => $userId,
            ':addr' => $routeAddress,
        ]);

        return ($result && (int)($result['allow'] ?? 0) > 0);
    }

    /**
     * Get user types list
     */
    public function getUserTypes(): array
    {
        return $this->oracle->select("SELECT TYPES_ID, TYPES_DESC FROM USER_TYPES ORDER BY TYPES_ID");
    }
}
