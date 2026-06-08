<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\OracleService;
use App\Services\AuthService;

class ActivityController extends Controller
{
    private OracleService $oracle;

    public function __construct()
    {
        $this->oracle = OracleService::instance();
    }

    public function index()
    {
        $departId = AuthService::departId();

        $sql = "SELECT ad.*, p.SUB_ACC_ID AS PROJECT_NAME
                FROM ACTIVITY_DAILY ad
                LEFT JOIN PROJECTS p ON ad.PROJECT_ID = p.PROJECT_ID
                WHERE ad.DEPART_ID = :depart OR :depart IS NULL
                ORDER BY ad.ACTIVITY_DATE DESC, ad.ACTIVITY_ID DESC";
        $activities = $this->oracle->select($sql, [':depart' => $departId]);

        return view('activity.index', compact('activities'));
    }

    public function personActivity($userId)
    {
        try {
            $sql = "SELECT ad.*, p.SUB_ACC_ID AS PROJECT_NAME, sau.FULL_NAME
                    FROM ACTIVITY_DAILY ad
                    LEFT JOIN PROJECTS p ON ad.PROJECT_ID = p.PROJECT_ID
                    LEFT JOIN SYS_APP_USERS sau ON :uid = sau.USER_ID
                    WHERE ad.CREATED_BY = :uid2 OR ad.EMP_ID = :uid3
                    ORDER BY ad.ACTIVITY_DATE DESC";
            $activities = $this->oracle->select($sql, [':uid' => $userId, ':uid2' => $userId, ':uid3' => $userId]);
            $person = $this->oracle->selectOne("SELECT FULL_NAME, EMAIL FROM SYS_APP_USERS WHERE USER_ID = :uid", [':uid' => $userId]);
        } catch (\Throwable $e) { $activities = []; $person = null; }
        return view('activity.person', compact('activities', 'person', 'userId'));
    }
}
