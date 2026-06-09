<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\OracleService;
use App\Services\AuthService;

class ProductController extends Controller
{
    private OracleService $oracle;

    public function __construct()
    {
        $this->oracle = OracleService::instance();
    }

    public function index()
    {
        try {
            // Fix: query PRODUCTS joined with inv_items and DEPARTMENTS
            $sql = "SELECT p.*, ii.ITEM_CODE, ii.ITEM_DESC,
                           d.DEPT_DESC AS DEPARTMENT_NAME
                    FROM PRODUCTS p
                    LEFT JOIN inv_items ii ON p.ITEM_ID = ii.ITEM_ID
                    LEFT JOIN DEPARTMENTS d ON p.DEPARTMENT_ID = d.DEPT_ID
                    WHERE (p.MAIN_PRODUCT_ID IS NULL OR p.MAIN_PRODUCT_ID = 0)
                    ORDER BY p.PRODUCT_ID DESC";
            $products = $this->oracle->select($sql);
        } catch (\Throwable $e) {
            $products = [];
        }

        $stats = ['total' => count($products)];

        return view('products.index', compact('products', 'stats'));
    }

    public function show($id)
    {
        try {
            $sql = "SELECT p.*, ii.ITEM_CODE, ii.ITEM_DESC,
                           d.DEPT_DESC AS DEPARTMENT_NAME
                    FROM PRODUCTS p
                    LEFT JOIN inv_items ii ON p.ITEM_ID = ii.ITEM_ID
                    LEFT JOIN DEPARTMENTS d ON p.DEPARTMENT_ID = d.DEPT_ID
                    WHERE p.PRODUCT_ID = :id";
            $product = $this->oracle->selectOne($sql, [':id' => $id]);
        } catch (\Throwable $e) {
            $product = null;
        }

        if (!$product) {
            return redirect()->route('products.index')->with('error', 'Product not found.');
        }

        return view('products.show', compact('product'));
    }

    public function create()
    {
        try {
            $departments = $this->oracle->select("SELECT DEPT_ID, DEPT_DESC FROM DEPARTMENTS ORDER BY DEPT_ID");
        } catch (\Throwable $e) {
            $departments = [];
        }

        try {
            $molds = $this->oracle->select("SELECT ID, ITEM_DESC FROM MOLDS ORDER BY ID");
        } catch (\Throwable $e) {
            $molds = [];
        }

        return view('products.create', compact('departments', 'molds'));
    }

    public function store(Request $request)
    {
        try {
            $nextId = $this->oracle->nextSeq('PRODUCTS_S');
            if (!$nextId) {
                return back()->with('error', 'Failed to generate product ID.')->withInput();
            }

            $sql = "INSERT INTO PRODUCTS (PRODUCT_ID, DEPARTMENT_ID, ITEM_ID, TYPE, PRODUCT_MOLD)
                    VALUES (:id, :deptId, :itemId, :type, :moldId)";

            $result = $this->oracle->execute($sql, [
                ':id'     => $nextId,
                ':deptId' => $request->input('department_id'),
                ':itemId' => $request->input('item_id', ''),
                ':type'   => $request->input('type', 'FINISHED'),
                ':moldId' => $request->input('product_mold', ''),
            ]);

            if ($result) {
                $this->oracle->commit();
                return redirect()->route('products.show', $nextId)
                    ->with('success', 'Product created successfully.');
            }
        } catch (\Throwable $e) {
        }

        return back()->with('error', 'Failed to create product.')->withInput();
    }

    public function overview()
    {
        try {
            $sql = "SELECT d.DEPT_DESC, COUNT(p.PRODUCT_ID) AS PRODUCT_COUNT
                    FROM PRODUCTS p
                    LEFT JOIN DEPARTMENTS d ON p.DEPARTMENT_ID = d.DEPT_ID
                    GROUP BY d.DEPT_ID, d.DEPT_DESC
                    ORDER BY d.DEPT_ID";
            $deptProducts = $this->oracle->select($sql);
        } catch (\Throwable $e) {
            $deptProducts = [];
        }

        return view('products.overview', compact('deptProducts'));
    }

    public function qr()
    {
        try {
            $qrSql = "SELECT pqc.* FROM PRODUCT_QR_CODES pqc ORDER BY pqc.QR_ID DESC";
            $qrCodes = $this->oracle->select($qrSql);
        } catch (\Throwable $e) {
            $qrCodes = [];
        }

        try {
            $itemsSql = "SELECT qmi.*, ii.ITEM_CODE, ii.ITEM_DESC
                         FROM QR_MOLD_ITEMS qmi
                         LEFT JOIN inv_items ii ON qmi.ITEM_ID = ii.ITEM_ID
                         ORDER BY qmi.PARAME_ID DESC";
            $qrItems = $this->oracle->select($itemsSql);
        } catch (\Throwable $e) {
            $qrItems = [];
        }

        return view('products.qr', compact('qrCodes', 'qrItems'));
    }
}
