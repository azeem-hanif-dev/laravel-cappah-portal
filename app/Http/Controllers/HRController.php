<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\OracleService;
use App\Services\AuthService;

class HRController extends Controller
{
    private OracleService $oracle;

    public function __construct()
    {
        $this->oracle = OracleService::instance();
    }

    public function index(Request $request)
    {
        $selectedDepartment = $request->input('department', '');
        $employeeCode = $request->input('employee_code', '');
        $cnic = $request->input('cnic', '');

        $empSql = "SELECT COUNT(*) AS TOTAL FROM HR_EMPLOYEES";
        $totalEmp = (int)($this->oracle->scalar($empSql) ?? 0);

        $attSql = "SELECT COUNT(DISTINCT EMP_ID) AS CNT 
                   FROM HR_ATT_LOG 
                   WHERE TRUNC(ATTENDANCE_DATE) = TRUNC(SYSDATE)";
        $presentToday = (int)($this->oracle->scalar($attSql) ?? 0);

        $deptSql = "SELECT DEPT_DESC, COUNT(*) AS EMP_COUNT
                    FROM HR_EMPLOYEES he
                    JOIN DEPARTMENTS d ON he.DEPT_ID = d.DEPT_ID
                    GROUP BY DEPT_DESC
                    ORDER BY DEPT_DESC";
        $deptEmployees = $this->oracle->select($deptSql);

        // Departments for filter dropdown
        $departments = [];
        try {
            $departments = $this->oracle->select("SELECT DEPT_ID, DEPT_DESC FROM DEPARTMENTS ORDER BY DEPT_ID");
        } catch (\Exception $e) {
        }

        $stats = [
            'total'         => $totalEmp,
            'present_today' => $presentToday,
            'on_leave'      => (int)($totalEmp * 0.10),
        ];

        return view('hr.index', compact('stats', 'deptEmployees', 'departments', 'selectedDepartment', 'employeeCode', 'cnic'));
    }

    public function employees()
    {
        $sql = "SELECT he.*, d.DEPT_DESC AS DEPARTMENT_NAME
                FROM HR_EMPLOYEES he
                LEFT JOIN DEPARTMENTS d ON he.DEPT_ID = d.DEPT_ID
                ORDER BY he.EMP_ID";
        $employees = $this->oracle->select($sql);

        return view('hr.employees', compact('employees'));
    }

    public function attendance()
    {
        $sql = "SELECT hal.*, he.EMP_NAME, he.EMP_NO
                FROM HR_ATT_LOG hal
                LEFT JOIN HR_EMPLOYEES he ON hal.EMP_ID = he.EMP_ID
                WHERE TRUNC(hal.ATTENDANCE_DATE) >= TRUNC(SYSDATE) - 30
                ORDER BY hal.ATTENDANCE_DATE DESC, hal.TRAN_TIME DESC";
        $attendance = $this->oracle->select($sql);

        return view('hr.attendance', compact('attendance'));
    }

    public function leaves()
    {
        $sql = "SELECT * FROM (SELECT * FROM HR_EMPLOYEES ORDER BY EMP_ID) WHERE ROWNUM <= 50";
        $employees = $this->oracle->select($sql);

        return view('hr.leaves', compact('employees'));
    }

    public function recruitment()
    {
        return view('hr.recruitment');
    }

    // ──────────────────────────────────────────────
    // Employee Detail / Profile
    // ──────────────────────────────────────────────

    public function employeeDetail($empId)
    {
        try {
            $sql = "SELECT he.*, 
                           d.DEPT_DESC AS DEPARTMENT_NAME,
                           dv.DATA_VALUE AS DESIGNATION_NAME,
                           (SELECT AVG(EMP_RATE) FROM EMP_RATING WHERE EMP_ID = :eid) AS AVG_RATING
                    FROM HR_EMPLOYEES he
                    LEFT JOIN DEPARTMENTS d ON he.DEPT_ID = d.DEPT_ID
                    LEFT JOIN DATA_VALUES dv ON he.DESIGNATION_ID = dv.DATA_ID AND dv.VALUE_SET_ID = 52
                    WHERE he.EMP_ID = :eid";
            $employee = $this->oracle->selectOne($sql, [':eid' => $empId]);

            // Fetch profile photo from SYS_USER_PICTURES if available
            $photo = null;
            try {
                $pic = $this->oracle->selectOne(
                    "SELECT PICTURE FROM SYS_USER_PICTURES WHERE EMP_ID = :eid",
                    [':eid' => $empId]
                );
                if ($pic && !empty($pic['picture']) && is_object($pic['picture'])) {
                    $photo = base64_encode($pic['picture']->load());
                }
            } catch (\Throwable $e) { /* photo optional */ }

            if (!$employee) {
                return back()->with('error', 'Employee not found.');
            }

            return view('hr.employee-detail', compact('employee', 'empId', 'photo'));
        } catch (\Throwable $e) {
            return back()->with('error', 'Failed to load employee detail: ' . $e->getMessage());
        }
    }

    // ──────────────────────────────────────────────
    // Employee Leaves
    // ──────────────────────────────────────────────

    public function employeeLeaves($empId)
    {
        try {
            $empSql = "SELECT EMP_NAME, EMP_NO FROM HR_EMPLOYEES WHERE EMP_ID = :eid";
            $employee = $this->oracle->selectOne($empSql, [':eid' => $empId]);

            $leaveSql = "SELECT * FROM HR_EMP_LEAVES 
                         WHERE EMP_ID = :eid 
                         ORDER BY LEAVE_FROM_DATE DESC";
            $leaves = $this->oracle->select($leaveSql, [':eid' => $empId]);

            $availedSql = "SELECT COALESCE(SUM(LEAVE_DAYS), 0) AS AVAILED 
                           FROM HR_EMP_LEAVES 
                           WHERE EMP_ID = :eid AND STATUS = 'APPROVED'";
            $availed = (int)($this->oracle->scalar($availedSql, [':eid' => $empId]) ?? 0);
            $remaining = max(0, 24 - $availed);

            return view('hr.employee-leaves', compact('employee', 'leaves', 'availed', 'remaining', 'empId'));
        } catch (\Throwable $e) {
            return back()->with('error', 'Failed to load leaves: ' . $e->getMessage());
        }
    }

    // ──────────────────────────────────────────────
    // Employee Loans
    // ──────────────────────────────────────────────

    public function employeeLoans($empId)
    {
        try {
            $empSql = "SELECT EMP_NAME, EMP_NO FROM HR_EMPLOYEES WHERE EMP_ID = :eid";
            $employee = $this->oracle->selectOne($empSql, [':eid' => $empId]);

            $loanSql = "SELECT * FROM HR_LOANS 
                        WHERE EMP_ID = :eid 
                        ORDER BY LOAN_DATE DESC";
            $loans = $this->oracle->select($loanSql, [':eid' => $empId]);

            return view('hr.employee-loans', compact('employee', 'loans', 'empId'));
        } catch (\Throwable $e) {
            return back()->with('error', 'Failed to load loans: ' . $e->getMessage());
        }
    }

    // ──────────────────────────────────────────────
    // Employee Overtime
    // ──────────────────────────────────────────────

    public function employeeOvertime($empId)
    {
        try {
            $empSql = "SELECT EMP_NAME, EMP_NO FROM HR_EMPLOYEES WHERE EMP_ID = :eid";
            $employee = $this->oracle->selectOne($empSql, [':eid' => $empId]);

            $otSql = "SELECT * FROM HR_OTS 
                      WHERE EMP_ID = :eid 
                      ORDER BY OT_DATE DESC";
            $overtimes = $this->oracle->select($otSql, [':eid' => $empId]);

            return view('hr.employee-overtime', compact('employee', 'overtimes', 'empId'));
        } catch (\Throwable $e) {
            return back()->with('error', 'Failed to load overtime: ' . $e->getMessage());
        }
    }

    // ──────────────────────────────────────────────
    // Employee Projects
    // ──────────────────────────────────────────────

    public function employeeProjects($empId)
    {
        try {
            $empSql = "SELECT EMP_NAME, EMP_NO FROM HR_EMPLOYEES WHERE EMP_ID = :eid";
            $employee = $this->oracle->selectOne($empSql, [':eid' => $empId]);

            $projSql = "SELECT * FROM PROJECTS 
                        WHERE MSG_USER LIKE :like_val 
                           OR PRO_SUPERVISOR_ID = :eid
                        ORDER BY PROJECT_ID DESC";
            $projects = $this->oracle->select($projSql, [
                ':like_val' => '%' . $empId . '%',
                ':eid'      => $empId,
            ]);

            return view('hr.employee-projects', compact('employee', 'projects', 'empId'));
        } catch (\Throwable $e) {
            return back()->with('error', 'Failed to load projects: ' . $e->getMessage());
        }
    }

    // ──────────────────────────────────────────────
    // Employee Attendance
    // ──────────────────────────────────────────────

    public function employeeAttendance($empId)
    {
        try {
            $empSql = "SELECT EMP_NAME, EMP_NO FROM HR_EMPLOYEES WHERE EMP_ID = :eid";
            $employee = $this->oracle->selectOne($empSql, [':eid' => $empId]);

            $attSql = "SELECT * FROM HR_ATT_LOG 
                       WHERE EMP_ID = :eid 
                         AND TRUNC(ATTENDANCE_DATE) >= TRUNC(SYSDATE) - 30
                       ORDER BY ATTENDANCE_DATE DESC, TRAN_TIME DESC";
            $attendance = $this->oracle->select($attSql, [':eid' => $empId]);

            return view('hr.employee-attendance', compact('employee', 'attendance', 'empId'));
        } catch (\Throwable $e) {
            return back()->with('error', 'Failed to load attendance: ' . $e->getMessage());
        }
    }

    // ──────────────────────────────────────────────
    // Employee Comments
    // ──────────────────────────────────────────────

    public function employeeComments($empId)
    {
        try {
            $empSql = "SELECT EMP_NAME, EMP_NO FROM HR_EMPLOYEES WHERE EMP_ID = :eid";
            $employee = $this->oracle->selectOne($empSql, [':eid' => $empId]);

            $commentSql = "SELECT * FROM HR_COMMENTS 
                           WHERE EMP_ID = :eid 
                           ORDER BY COMMENT_DATE DESC";
            $comments = $this->oracle->select($commentSql, [':eid' => $empId]);

            return view('hr.employee-comments', compact('employee', 'comments', 'empId'));
        } catch (\Throwable $e) {
            return back()->with('error', 'Failed to load comments: ' . $e->getMessage());
        }
    }

    public function storeEmployeeComment(Request $request, $empId)
    {
        $request->validate([
            'comment_text' => 'required|string|max:4000',
        ]);

        try {
            $userId = AuthService::userId();
            $commentDate = date('Y-m-d H:i:s');

            $sql = "INSERT INTO HR_COMMENTS (EMP_ID, COMMENT_TEXT, COMMENT_DATE, USER_ID) 
                    VALUES (:eid, :ctext, TO_DATE(:cdate, 'YYYY-MM-DD HH24:MI:SS'), :uid)";
            $result = $this->oracle->execute($sql, [
                ':eid'   => $empId,
                ':ctext' => $request->input('comment_text'),
                ':cdate' => $commentDate,
                ':uid'   => $userId,
            ]);

            if ($result) {
                $this->oracle->commit();
                return back()->with('success', 'Comment added successfully.');
            }
            return back()->with('error', 'Failed to add comment.');
        } catch (\Throwable $e) {
            return back()->with('error', 'Failed to add comment: ' . $e->getMessage());
        }
    }

    // ──────────────────────────────────────────────
    // Employee Files / Attachments
    // ──────────────────────────────────────────────

    public function employeeFiles($empId)
    {
        try {
            $empSql = "SELECT EMP_NAME, EMP_NO FROM HR_EMPLOYEES WHERE EMP_ID = :eid";
            $employee = $this->oracle->selectOne($empSql, [':eid' => $empId]);

            $fileSql = "SELECT * FROM EMPLOYEE_FILES 
                        WHERE EMP_ID = :eid 
                        ORDER BY UPLOAD_DATE DESC";
            $files = $this->oracle->select($fileSql, [':eid' => $empId]);

            return view('hr.employee-files', compact('employee', 'files', 'empId'));
        } catch (\Throwable $e) {
            return back()->with('error', 'Failed to load files: ' . $e->getMessage());
        }
    }

    public function storeEmployeeFile(Request $request, $empId)
    {
        $request->validate([
            'file'        => 'required|file|max:10240',
            'description' => 'nullable|string|max:500',
        ]);

        try {
            $file = $request->file('file');
            $fileName = time() . '_' . $file->getClientOriginalName();
            $filePath = $file->storeAs('employee_files/' . $empId, $fileName, 'public');
            $uploadDate = date('Y-m-d H:i:s');
            $userId = AuthService::userId();

            $sql = "INSERT INTO EMPLOYEE_FILES (EMP_ID, FILE_NAME, FILE_PATH, DESCRIPTION, UPLOAD_DATE, UPLOADED_BY) 
                    VALUES (:eid, :fname, :fpath, :desc, TO_DATE(:udate, 'YYYY-MM-DD HH24:MI:SS'), :uid)";
            $result = $this->oracle->execute($sql, [
                ':eid'   => $empId,
                ':fname' => $file->getClientOriginalName(),
                ':fpath' => $filePath,
                ':desc'  => $request->input('description', ''),
                ':udate' => $uploadDate,
                ':uid'   => $userId,
            ]);

            if ($result) {
                $this->oracle->commit();
                return back()->with('success', 'File uploaded successfully.');
            }
            return back()->with('error', 'Failed to upload file.');
        } catch (\Throwable $e) {
            return back()->with('error', 'Failed to upload file: ' . $e->getMessage());
        }
    }

    // ──────────────────────────────────────────────
    // Employee Job Descriptions
    // ──────────────────────────────────────────────

    public function employeeJD($empId)
    {
        try {
            $empSql = "SELECT EMP_NAME, EMP_NO FROM HR_EMPLOYEES WHERE EMP_ID = :eid";
            $employee = $this->oracle->selectOne($empSql, [':eid' => $empId]);

            $jdSql = "SELECT * FROM hr_jds 
                      WHERE EMP_ID = :eid 
                      ORDER BY JD_DATE DESC";
            $jds = $this->oracle->select($jdSql, [':eid' => $empId]);

            return view('hr.employee-jd', compact('employee', 'jds', 'empId'));
        } catch (\Throwable $e) {
            return back()->with('error', 'Failed to load job descriptions: ' . $e->getMessage());
        }
    }

    public function storeEmployeeJD(Request $request, $empId)
    {
        $request->validate([
            'jd_title'       => 'required|string|max:255',
            'jd_description' => 'required|string|max:4000',
        ]);

        try {
            $jdDate = $request->input('jd_date', date('Y-m-d'));
            $userId = AuthService::userId();

            $sql = "INSERT INTO hr_jds (EMP_ID, JD_TITLE, JD_DESCRIPTION, JD_DATE, CREATED_BY) 
                    VALUES (:eid, :title, :desc, TO_DATE(:jd, 'YYYY-MM-DD'), :uid)";
            $result = $this->oracle->execute($sql, [
                ':eid'   => $empId,
                ':title' => $request->input('jd_title'),
                ':desc'  => $request->input('jd_description'),
                ':jd'    => $jdDate,
                ':uid'   => $userId,
            ]);

            if ($result) {
                $this->oracle->commit();
                return back()->with('success', 'Job description added successfully.');
            }
            return back()->with('error', 'Failed to add job description.');
        } catch (\Throwable $e) {
            return back()->with('error', 'Failed to add job description: ' . $e->getMessage());
        }
    }

    // ──────────────────────────────────────────────
    // Employee Performance Rating
    // ──────────────────────────────────────────────

    public function employeeRating($empId)
    {
        try {
            $empSql = "SELECT EMP_NAME, EMP_NO FROM HR_EMPLOYEES WHERE EMP_ID = :eid";
            $employee = $this->oracle->selectOne($empSql, [':eid' => $empId]);

            $ratingSql = "SELECT * FROM EMP_RATING 
                          WHERE EMP_ID = :eid 
                          ORDER BY RATING_DATE DESC";
            $ratings = $this->oracle->select($ratingSql, [':eid' => $empId]);

            $avgSql = "SELECT AVG(EMP_RATE) AS AVG_RATING FROM EMP_RATING WHERE EMP_ID = :eid";
            $avgRating = round((float)($this->oracle->scalar($avgSql, [':eid' => $empId]) ?? 0), 1);

            return view('hr.employee-rating', compact('employee', 'ratings', 'avgRating', 'empId'));
        } catch (\Throwable $e) {
            return back()->with('error', 'Failed to load ratings: ' . $e->getMessage());
        }
    }

    public function storeEmployeeRating(Request $request, $empId)
    {
        $request->validate([
            'emp_rate'    => 'required|numeric|min:0|max:5',
            'remarks'     => 'nullable|string|max:1000',
            'rating_date' => 'required|date',
        ]);

        try {
            $userId = AuthService::userId();

            $sql = "INSERT INTO EMP_RATING (EMP_ID, EMP_RATE, REMARKS, RATING_DATE, RATED_BY) 
                    VALUES (:eid, :rate, :remarks, TO_DATE(:rdate, 'YYYY-MM-DD'), :uid)";
            $result = $this->oracle->execute($sql, [
                ':eid'     => $empId,
                ':rate'    => $request->input('emp_rate'),
                ':remarks' => $request->input('remarks', ''),
                ':rdate'   => $request->input('rating_date'),
                ':uid'     => $userId,
            ]);

            if ($result) {
                $this->oracle->commit();
                return back()->with('success', 'Rating submitted successfully.');
            }
            return back()->with('error', 'Failed to submit rating.');
        } catch (\Throwable $e) {
            return back()->with('error', 'Failed to submit rating: ' . $e->getMessage());
        }
    }

    // ──────────────────────────────────────────────
    // Employee Locations
    // ──────────────────────────────────────────────

    public function employeeLocations($empId)
    {
        try {
            $empSql = "SELECT EMP_NAME, EMP_NO FROM HR_EMPLOYEES WHERE EMP_ID = :eid";
            $employee = $this->oracle->selectOne($empSql, [':eid' => $empId]);

            $locSql = "SELECT * FROM LOCATIONS 
                       WHERE EMP_ID = :eid 
                       ORDER BY LOCATION_DATE DESC";
            $locations = $this->oracle->select($locSql, [':eid' => $empId]);

            return view('hr.employee-locations', compact('employee', 'locations', 'empId'));
        } catch (\Throwable $e) {
            return back()->with('error', 'Failed to load locations: ' . $e->getMessage());
        }
    }
}
