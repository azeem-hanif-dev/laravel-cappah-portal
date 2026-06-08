<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\OracleService;
use App\Services\AuthService;
use Illuminate\Support\Facades\Hash;

class ProfileController extends Controller
{
    private OracleService $oracle;

    public function __construct()
    {
        $this->oracle = OracleService::instance();
    }

    public function index()
    {
        $user = AuthService::user();
        $userId = AuthService::userId();

        // Get full user data from Oracle
        $sql = "SELECT * FROM SYS_APP_USERS WHERE USER_ID = :uid";
        $userData = $this->oracle->selectOne($sql, [':uid' => $userId]);

        return view('profile.index', compact('user', 'userData'));
    }

    public function update(Request $request)
    {
        $userId = AuthService::userId();

        $request->validate([
            'full_name' => 'required|string|max:255',
            'email'     => 'required|email|max:255',
            'phone'     => 'nullable|string|max:20',
        ]);

        $sql = "UPDATE SYS_APP_USERS SET 
                    FULL_NAME = :name,
                    EMAIL = :email,
                    PHONE = :phone
                WHERE USER_ID = :uid";

        $result = $this->oracle->execute($sql, [
            ':name'  => $request->input('full_name'),
            ':email' => $request->input('email'),
            ':phone' => $request->input('phone', ''),
            ':uid'   => $userId,
        ]);

        if ($result) {
            $this->oracle->commit();
            // Update session
            $user = AuthService::user();
            $user['full_name'] = $request->input('full_name');
            $user['email'] = $request->input('email');
            $user['phone'] = $request->input('phone', '');
            session(['user' => $user]);
            session(['full_name' => $request->input('full_name')]);

            return back()->with('success', 'Profile updated successfully.');
        }

        return back()->with('error', 'Failed to update profile.');
    }

    public function updatePassword(Request $request)
    {
        $userId = AuthService::userId();

        $request->validate([
            'current_password' => 'required|string',
            'password'         => 'required|string|min:6|confirmed',
        ]);

        // Get current password
        $sql = "SELECT PWD FROM SYS_APP_USERS WHERE USER_ID = :uid";
        $user = $this->oracle->selectOne($sql, [':uid' => $userId]);

        if (!$user) {
            return back()->with('error', 'User not found.');
        }

        $currentPwd = $user['pwd'] ?? '';

        // Check current password (supports both plaintext and bcrypt)
        if ($currentPwd !== $request->input('current_password') && 
            !Hash::check($request->input('current_password'), $currentPwd)) {
            return back()->with('error', 'Current password is incorrect.');
        }

        // Update with bcrypt hash for security
        $newHash = Hash::make($request->input('password'));
        $updateSql = "UPDATE SYS_APP_USERS SET PWD = :pwd WHERE USER_ID = :uid";
        $result = $this->oracle->execute($updateSql, [':pwd' => $newHash, ':uid' => $userId]);

        if ($result) {
            $this->oracle->commit();
            return back()->with('success', 'Password updated successfully.');
        }

        return back()->with('error', 'Failed to update password.');
    }

    // ──────────────────────────────────────────────
    // Forgot Password
    // ──────────────────────────────────────────────

    public function showForgotPassword()
    {
        return view('auth.forgot-password');
    }

    public function showResetPassword($token)
    {
        return view('auth.reset-password', ['token' => $token]);
    }

    public function forgotPassword(Request $request)
    {
        $request->validate([
            'email' => 'required|email|max:255',
        ]);

        try {
            $email = $request->input('email');

            $sql = "SELECT USER_ID, FULL_NAME, USER_NAME, EMAIL FROM SYS_APP_USERS WHERE UPPER(EMAIL) = UPPER(:email)";
            $user = $this->oracle->selectOne($sql, [':email' => $email]);

            if (!$user) {
                return back()->with('error', 'No account found with that email address.')->withInput();
            }

            $token = bin2hex(random_bytes(32));
            $expiry = date('Y-m-d H:i:s', strtotime('+1 hour'));

            $tokenSql = "UPDATE SYS_APP_USERS SET 
                            RESET_TOKEN = :token,
                            RESET_TOKEN_EXPIRY = TO_DATE(:expiry, 'YYYY-MM-DD HH24:MI:SS')
                         WHERE USER_ID = :uid";
            $this->oracle->execute($tokenSql, [
                ':token'  => $token,
                ':expiry' => $expiry,
                ':uid'    => $user['user_id'],
            ]);
            $this->oracle->commit();

            return back()->with('success', 'Password reset link has been generated. Please contact your administrator with token: ' . $token);
        } catch (\Throwable $e) {
            return back()->with('error', 'Failed to process password reset: ' . $e->getMessage());
        }
    }

    // ──────────────────────────────────────────────
    // Reset Password
    // ──────────────────────────────────────────────

    public function resetPassword(Request $request)
    {
        $request->validate([
            'token'    => 'required|string',
            'email'    => 'required|email|max:255',
            'password' => 'required|string|min:6|confirmed',
        ]);

        try {
            $sql = "SELECT USER_ID, RESET_TOKEN, RESET_TOKEN_EXPIRY 
                    FROM SYS_APP_USERS 
                    WHERE UPPER(EMAIL) = UPPER(:email) AND RESET_TOKEN = :token";
            $user = $this->oracle->selectOne($sql, [
                ':email' => $request->input('email'),
                ':token' => $request->input('token'),
            ]);

            if (!$user) {
                return back()->with('error', 'Invalid or expired reset token.');
            }

            $expiry = $user['reset_token_expiry'] ?? '';
            if (!empty($expiry) && strtotime($expiry) < time()) {
                return back()->with('error', 'Reset token has expired. Please request a new one.');
            }

            $newHash = Hash::make($request->input('password'));

            $updateSql = "UPDATE SYS_APP_USERS SET 
                            PWD = :pwd,
                            RESET_TOKEN = NULL,
                            RESET_TOKEN_EXPIRY = NULL
                          WHERE USER_ID = :uid";
            $result = $this->oracle->execute($updateSql, [
                ':pwd' => $newHash,
                ':uid' => $user['user_id'],
            ]);

            if ($result) {
                $this->oracle->commit();
                return redirect()->route('login')->with('success', 'Password has been reset successfully. You can now log in.');
            }
            return back()->with('error', 'Failed to reset password.');
        } catch (\Throwable $e) {
            return back()->with('error', 'Failed to reset password: ' . $e->getMessage());
        }
    }
}
