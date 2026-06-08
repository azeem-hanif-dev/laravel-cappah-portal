<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\OracleService;
use App\Services\AuthService;

class MoldController extends Controller
{
    private OracleService $oracle;

    public function __construct()
    {
        $this->oracle = OracleService::instance();
    }

    public function index()
    {
        $sql = "SELECT m.*, p.SUB_ACC_ID AS PROJECT_NAME
                FROM MOLDS m
                LEFT JOIN PROJECTS p ON m.PROJECT_ID = p.PROJECT_ID
                WHERE (m.MAIN_MOLD_ID IS NULL OR m.MAIN_MOLD_ID = 0)
                ORDER BY m.ID DESC";
        $molds = $this->oracle->select($sql);

        $stats = [
            'total'   => count($molds),
            'active'  => count(array_filter($molds, fn($m) => ($m['type'] ?? '') !== 'INACTIVE')),
            'inactive' => count(array_filter($molds, fn($m) => ($m['type'] ?? '') === 'INACTIVE')),
        ];

        return view('molds.index', compact('molds', 'stats'));
    }

    public function show($id)
    {
        $sql = "SELECT m.*, p.SUB_ACC_ID AS PROJECT_NAME
                FROM MOLDS m
                LEFT JOIN PROJECTS p ON m.PROJECT_ID = p.PROJECT_ID
                WHERE m.ID = :id";
        $mold = $this->oracle->selectOne($sql, [':id' => $id]);

        if (!$mold) {
            return redirect()->route('molds.index')->with('error', 'Mold not found.');
        }

        // Get sub-molds
        $subSql = "SELECT * FROM MOLDS WHERE MAIN_MOLD_ID = :mid";
        $subMolds = $this->oracle->select($subSql, [':mid' => $id]);

        // Get mold images
        $imgSql = "SELECT * FROM MOLD_IMAGES WHERE MOLD_ID = :mid";
        $images = $this->oracle->select($imgSql, [':mid' => $id]);

        return view('molds.show', compact('mold', 'subMolds', 'images'));
    }

    public function create()
    {
        $projects = $this->oracle->select(
            "SELECT * FROM (SELECT PROJECT_ID, SUB_ACC_ID FROM PROJECTS ORDER BY PROJECT_ID DESC) WHERE ROWNUM <= 50"
        );
        return view('molds.create', compact('projects'));
    }

    public function store(Request $request)
    {
        $nextId = $this->oracle->nextSeq('MOLDS_S');

        $sql = "INSERT INTO MOLDS (ID, PROJECT_ID, ITEM_ID, NO_OF_CAVITY, MOLD_SIZE, 
                MOLD_WEIGHT, MFG_DATE, MOLD_LOCATION, TYPE)
                VALUES (:id, :pid, :itemId, :cavity, :size, :weight, 
                TO_DATE(:mfgDate, 'YYYY-MM-DD'), :location, :type)";

        $result = $this->oracle->execute($sql, [
            ':id'       => $nextId,
            ':pid'      => $request->input('project_id', ''),
            ':itemId'   => $request->input('item_id', ''),
            ':cavity'   => $request->input('no_of_cavity', 1),
            ':size'     => $request->input('mold_size', ''),
            ':weight'   => $request->input('mold_weight', 0),
            ':mfgDate'  => $request->input('mfg_date', date('Y-m-d')),
            ':location' => $request->input('mold_location', ''),
            ':type'     => $request->input('type', 'ACTIVE'),
        ]);

        if ($result) {
            $this->oracle->commit();
            return redirect()->route('molds.show', $nextId)
                ->with('success', 'Mold created successfully.');
        }

        return back()->with('error', 'Failed to create mold.')->withInput();
    }

    public function overview()
    {
        $sql = "SELECT TYPE, COUNT(*) AS CNT FROM MOLDS GROUP BY TYPE";
        $typeData = $this->oracle->select($sql);

        return view('molds.overview', compact('typeData'));
    }

    public function production()
    {
        // Get molds with production data
        $sql = "SELECT m.*, p.SUB_ACC_ID AS PROJECT_NAME
                FROM MOLDS m
                LEFT JOIN PROJECTS p ON m.PROJECT_ID = p.PROJECT_ID
                ORDER BY m.ID DESC";
        $molds = $this->oracle->select($sql);

        return view('molds.production', compact('molds'));
    }
}
