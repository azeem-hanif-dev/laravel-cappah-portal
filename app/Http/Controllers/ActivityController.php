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

    public function storeActivity(Request $request)
    {
        $userId = AuthService::userId();
        $departId = AuthService::departId();
        $branchId = AuthService::branchId();

        $activityId = $this->oracle->nextSeq('DAILY_ACTIVITY_S');
        if (!$activityId) {
            return back()->with('error', 'Failed to generate activity ID.')->withInput();
        }

        $sql = "INSERT INTO ACTIVITY_DAILY (
                    ACTIVITY_ID, DEPART_ID, ACTIVITY_DATE,
                    PROJECT_ID, BRANCH_ID, CREATED_BY
                ) VALUES (
                    :aid, :dept, TO_DATE(:adate, 'YYYY-MM-DD'),
                    :pid, :bid, :cby
                )";

        $result = $this->oracle->execute($sql, [
            ':aid'   => $activityId,
            ':dept'  => $departId,
            ':adate' => $request->input('activity_date', date('Y-m-d')),
            ':pid'   => $request->input('project_id', ''),
            ':bid'   => $branchId,
            ':cby'   => $userId,
        ]);

        if (!$result) {
            return back()->with('error', 'Failed to create activity.')->withInput();
        }

        if ($request->hasFile('attachments')) {
            foreach ($request->file('attachments') as $file) {
                $attachId = $this->oracle->nextSeq('DAILY_ACTIVITY_ATTACH_S');
                if (!$attachId) continue;

                $attachSql = "INSERT INTO DAILY_ATTACH (
                                ATTACH_ID, ATTACH, REMARKS, F_NAME, F_TYPE, EX
                            ) VALUES (
                                :aid, :blob, :remarks, :fname, :ftype, :ex
                            )";

                $this->oracle->execute($attachSql, [
                    ':aid'     => $attachId,
                    ':blob'    => file_get_contents($file->getRealPath()),
                    ':remarks' => $request->input('file_remarks', ''),
                    ':fname'   => $file->getClientOriginalName(),
                    ':ftype'   => $file->getMimeType(),
                    ':ex'      => $file->getClientOriginalExtension(),
                ]);
            }
        }

        $this->oracle->commit();
        return redirect()->route('activity.index')
            ->with('success', 'Activity #' . $activityId . ' created successfully.');
    }
}
