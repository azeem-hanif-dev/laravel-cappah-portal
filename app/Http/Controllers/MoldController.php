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
        try {
            // Old system query: SELECT m.*, ii.ITEM_DESC FROM MOLDS m
            //                   JOIN inv_items ii ON m.ITEM_ID = ii.ITEM_ID
            //                   WHERE m.TYPE='MAIN'
            $sql = "SELECT m.*, ii.ITEM_CODE, ii.ITEM_DESC,
                           p.SUB_ACC_ID AS PROJECT_NAME
                    FROM MOLDS m
                    LEFT JOIN inv_items ii ON m.ITEM_ID = ii.ITEM_ID
                    LEFT JOIN PROJECTS p ON m.PROJECT_ID = p.PROJECT_ID
                    WHERE m.TYPE = 'MAIN'
                    ORDER BY m.ID DESC";
            $molds = $this->oracle->select($sql);
        } catch (\Throwable $e) {
            $molds = [];
        }

        $stats = [
            'total'    => count($molds),
            'active'   => count(array_filter($molds, fn($m) => ($m['type'] ?? '') === 'MAIN')),
            'inactive' => count(array_filter($molds, fn($m) => ($m['type'] ?? '') !== 'MAIN')),
        ];

        return view('molds.index', compact('molds', 'stats'));
    }

    public function show($id)
    {
        try {
            $sql = "SELECT m.*, ii.ITEM_CODE, ii.ITEM_DESC,
                           p.SUB_ACC_ID AS PROJECT_NAME
                    FROM MOLDS m
                    LEFT JOIN inv_items ii ON m.ITEM_ID = ii.ITEM_ID
                    LEFT JOIN PROJECTS p ON m.PROJECT_ID = p.PROJECT_ID
                    WHERE m.ID = :id";
            $mold = $this->oracle->selectOne($sql, [':id' => $id]);
        } catch (\Throwable $e) {
            $mold = null;
        }

        if (!$mold) {
            return redirect()->route('molds.index')->with('error', 'Mold not found.');
        }

        try {
            $subSql = "SELECT * FROM MOLDS WHERE MAIN_MOLD_ID = :mid";
            $subMolds = $this->oracle->select($subSql, [':mid' => $id]);
        } catch (\Throwable $e) {
            $subMolds = [];
        }

        try {
            $imgSql = "SELECT * FROM MOLD_IMAGES WHERE MOLD_ID = :mid";
            $images = $this->oracle->select($imgSql, [':mid' => $id]);
        } catch (\Throwable $e) {
            $images = [];
        }

        return view('molds.show', compact('mold', 'subMolds', 'images'));
    }

    public function create()
    {
        try {
            $projects = $this->oracle->select(
                "SELECT * FROM (SELECT PROJECT_ID, SUB_ACC_ID FROM PROJECTS ORDER BY PROJECT_ID DESC) WHERE ROWNUM <= 50"
            );
        } catch (\Throwable $e) {
            $projects = [];
        }
        return view('molds.create', compact('projects'));
    }

    public function store(Request $request)
    {
        try {
            $nextId = $this->oracle->nextSeq('MOLDS_S');
            if (!$nextId) {
                return back()->with('error', 'Failed to generate mold ID.')->withInput();
            }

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
                ':type'     => $request->input('type', 'MAIN'),
            ]);

            if ($result) {
                $this->oracle->commit();
                return redirect()->route('molds.show', $nextId)
                    ->with('success', 'Mold created successfully.');
            }
        } catch (\Throwable $e) {
        }

        return back()->with('error', 'Failed to create mold.')->withInput();
    }

    public function overview()
    {
        try {
            $sql = "SELECT TYPE, COUNT(*) AS CNT FROM MOLDS GROUP BY TYPE";
            $typeData = $this->oracle->select($sql);
        } catch (\Throwable $e) {
            $typeData = [];
        }

        return view('molds.overview', compact('typeData'));
    }

    public function production()
    {
        try {
            $sql = "SELECT m.*, ii.ITEM_CODE, ii.ITEM_DESC,
                           p.SUB_ACC_ID AS PROJECT_NAME
                    FROM MOLDS m
                    LEFT JOIN inv_items ii ON m.ITEM_ID = ii.ITEM_ID
                    LEFT JOIN PROJECTS p ON m.PROJECT_ID = p.PROJECT_ID
                    ORDER BY m.ID DESC";
            $molds = $this->oracle->select($sql);
        } catch (\Throwable $e) {
            $molds = [];
        }

        return view('molds.production', compact('molds'));
    }
}
