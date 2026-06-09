<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\OracleService;
use App\Services\AuthService;
use Illuminate\Support\Facades\Hash;

class SettingsController extends Controller
{
    private OracleService $oracle;

    public function __construct()
    {
        $this->oracle = OracleService::instance();
    }

    public function index()
    {
        // Get system settings
        $sql = "SELECT * FROM SYSTEM_SETTINGS WHERE ROWNUM = 1";
        $settings = $this->oracle->selectOne($sql);

        return view('settings.index', compact('settings'));
    }

    public function update(Request $request)
    {
        $sql = "UPDATE SYSTEM_SETTINGS SET 
                    SMTP_HOST = :host,
                    SMTP_PORT = :port,
                    SMTP_USERNAME = :user,
                    SMTP_PASSWORD = :pass,
                    SMTP_SECURE_METHOD = :secureMethod,
                    MAIL_SENT_FROM_ADDRESS = :fromAddr,
                    MAIL_SENT_FROM_NAME = :fromName,
                    SMS_ID = :smsId,
                    SMS_PASSWORD = :smsPass,
                    SMS_MASK = :smsMask
                WHERE ID = 1";

        $result = $this->oracle->execute($sql, [
            ':host'         => $request->input('smtp_host', ''),
            ':port'         => $request->input('smtp_port', '587'),
            ':user'         => $request->input('smtp_username', ''),
            ':pass'         => $request->input('smtp_password', ''),
            ':secureMethod' => $request->input('smtp_secure_method', 'tls'),
            ':fromAddr'     => $request->input('from_address', ''),
            ':fromName'     => $request->input('from_name', ''),
            ':smsId'        => $request->input('sms_id', ''),
            ':smsPass'      => $request->input('sms_password', ''),
            ':smsMask'      => $request->input('sms_mask', ''),
        ]);

        if ($result) {
            $this->oracle->commit();
            return back()->with('success', 'Settings updated successfully.');
        }

        return back()->with('error', 'Failed to update settings.');
    }
}
