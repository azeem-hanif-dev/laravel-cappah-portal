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
        $sql = "SELECT p.*, d.DEPT_DESC AS DEPARTMENT_NAME, m.ITEM_DESC AS MOLD_NAME
                FROM PRODUCTS p
                LEFT JOIN DEPARTMENTS d ON p.DEPARTMENT_ID = d.DEPT_ID
                LEFT JOIN MOLDS m ON p.PRODUCT_MOLD = m.ID
                WHERE (p.MAIN_PRODUCT_ID IS NULL OR p.MAIN_PRODUCT_ID = 0)
                ORDER BY p.PRODUCT_ID DESC";
        $products = $this->oracle->select($sql);

        $stats = ['total' => count($products)];

        return view('products.index', compact('products', 'stats'));
    }

    public function show($id)
    {
        $sql = "SELECT p.*, d.DEPT_DESC AS DEPARTMENT_NAME, m.ITEM_DESC AS MOLD_NAME
                FROM PRODUCTS p
                LEFT JOIN DEPARTMENTS d ON p.DEPARTMENT_ID = d.DEPT_ID
                LEFT JOIN MOLDS m ON p.PRODUCT_MOLD = m.ID
                WHERE p.PRODUCT_ID = :id";
        $product = $this->oracle->selectOne($sql, [':id' => $id]);

        if (!$product) {
            return redirect()->route('products.index')->with('error', 'Product not found.');
        }

        return view('products.show', compact('product'));
    }

    public function create()
    {
        $departments = $this->oracle->select("SELECT DEPT_ID, DEPT_DESC FROM DEPARTMENTS ORDER BY DEPT_ID");
        $molds = $this->oracle->select("SELECT ID, ITEM_DESC FROM MOLDS ORDER BY ID");

        return view('products.create', compact('departments', 'molds'));
    }

    public function store(Request $request)
    {
        $nextId = $this->oracle->nextSeq('PRODUCTS_S');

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

        return back()->with('error', 'Failed to create product.')->withInput();
    }

    public function overview()
    {
        $sql = "SELECT d.DEPT_DESC, COUNT(p.PRODUCT_ID) AS PRODUCT_COUNT
                FROM PRODUCTS p
                LEFT JOIN DEPARTMENTS d ON p.DEPARTMENT_ID = d.DEPT_ID
                GROUP BY d.DEPT_ID, d.DEPT_DESC
                ORDER BY d.DEPT_ID";
        $deptProducts = $this->oracle->select($sql);

        return view('products.overview', compact('deptProducts'));
    }

    public function qr()
    {
        // Get QR code data
        $qrSql = "SELECT pqc.* FROM PRODUCT_QR_CODES pqc ORDER BY pqc.QR_ID DESC";
        $qrCodes = $this->oracle->select($qrSql);

        // Get QR items with machines and parameters
        $itemsSql = "SELECT qmi.*, ii.ITEM_CODE, ii.ITEM_DESC
                     FROM QR_MOLD_ITEMS qmi
                     LEFT JOIN inv_items ii ON qmi.ITEM_ID = ii.ITEM_ID
                     ORDER BY qmi.PARAME_ID DESC";
        $qrItems = $this->oracle->select($itemsSql);

        return view('products.qr', compact('qrCodes', 'qrItems'));
    }
}
