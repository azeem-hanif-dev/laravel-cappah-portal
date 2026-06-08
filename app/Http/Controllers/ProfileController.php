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
}
