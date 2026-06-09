<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;

/**
 * Oracle Database Service
 * 
 * Wraps native PHP OCI8 functions for Oracle database operations.
 * This service provides all the CRUD operations used by the legacy
 * cappah_management_portal application.
 */
class OracleService
{
    private static ?OracleService $instance = null;
    private $connection = null;
    private bool $connected = false;
    private array $config;

    public function __construct()
    {
        $this->config = [
            'host'     => env('ORACLE_HOST', '81.171.27.19'),
            'port'     => env('ORACLE_PORT', '1521'),
            'sid'      => env('ORACLE_SID', 'orcl'),
            'username' => env('ORACLE_USERNAME', 'erp'),
            'password' => env('ORACLE_PASSWORD', ''),
        ];
    }

    /**
     * Get singleton instance
     */
    public static function instance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Connect to Oracle database
     */
    public function connect(): bool
    {
        if ($this->connected && $this->connection) {
            return true;
        }

        if (!function_exists('oci_connect')) {
            Log::error('Oracle OCI8 extension not loaded.');
            return false;
        }

        $tns = sprintf(
            "(DESCRIPTION=(ADDRESS_LIST=(ADDRESS=(PROTOCOL=TCP)(HOST=%s)(PORT=%s)))(CONNECT_DATA=(SID=%s)))",
            $this->config['host'],
            $this->config['port'],
            $this->config['sid']
        );

        $conn = @oci_connect($this->config['username'], $this->config['password'], $tns, 'AL32UTF8');

        if (!$conn) {
            $err = oci_error();
            Log::error('Oracle connection failed: ' . ($err['message'] ?? 'Unknown error'));
            return false;
        }

        $this->connection = $conn;
        $this->connected = true;
        return true;
    }

    /**
     * Get the raw OCI connection resource
     */
    public function getConnection()
    {
        if (!$this->connected) {
            $this->connect();
        }
        return $this->connection;
    }

    /**
     * Execute a SELECT query and return all rows as associative array
     */
    public function select(string $sql, array $binds = []): array
    {
        $conn = $this->getConnection();
        if (!$conn) return [];

        $stmt = oci_parse($conn, $sql);
        if (!$stmt) {
            Log::error('OCI parse error: ' . json_encode(oci_error($conn)));
            return [];
        }

        // Bind parameters
        foreach ($binds as $key => $val) {
            if (is_int($val)) {
                oci_bind_by_name($stmt, $key, $binds[$key], -1, OCI_B_INT);
            } else {
                oci_bind_by_name($stmt, $key, $binds[$key], -1, SQLT_CHR);
            }
        }

        $exec = @oci_execute($stmt);
        if (!$exec) {
            $err = oci_error($stmt);
            Log::error('OCI execute error: ' . ($err['message'] ?? 'Unknown'));
            oci_free_statement($stmt);
            return [];
        }

        $results = [];
        while ($row = oci_fetch_array($stmt, OCI_ASSOC + OCI_RETURN_NULLS)) {
            // Clean up keys (Oracle returns uppercase)
            $clean = [];
            foreach ($row as $k => $v) {
                // Convert OCI-Lob objects (BLOBs/CLOBs) to strings to prevent Blade errors
                if (is_object($v) && method_exists($v, 'load')) {
                    try { $v = $v->load(); } catch (\Throwable $e) { $v = null; }
                }
                $clean[strtolower($k)] = $v;
            }
            $results[] = $clean;
        }

        oci_free_statement($stmt);
        return $results;
    }

    /**
     * Execute a SELECT query and return the first row
     */
    public function selectOne(string $sql, array $binds = []): ?array
    {
        $rows = $this->select($sql, $binds);
        return $rows[0] ?? null;
    }

    /**
     * Execute a SELECT query and return a single scalar value
     */
    public function scalar(string $sql, array $binds = []): mixed
    {
        $row = $this->selectOne($sql, $binds);
        if ($row) {
            return reset($row);
        }
        return null;
    }

    /**
     * Execute INSERT/UPDATE/DELETE statement
     * For INSERT with RETURNING clause, returns the generated ID
     */
    public function execute(string $sql, array $binds = []): bool
    {
        $conn = $this->getConnection();
        if (!$conn) return false;

        $stmt = oci_parse($conn, $sql);
        if (!$stmt) {
            Log::error('OCI parse error: ' . json_encode(oci_error($conn)));
            return false;
        }

        foreach ($binds as $key => $val) {
            if (is_int($val)) {
                oci_bind_by_name($stmt, $key, $binds[$key], -1, OCI_B_INT);
            } else {
                oci_bind_by_name($stmt, $key, $binds[$key], -1, SQLT_CHR);
            }
        }

        $exec = @oci_execute($stmt, OCI_NO_AUTO_COMMIT);
        if (!$exec) {
            $err = oci_error($stmt);
            Log::error('OCI execute error: ' . ($err['message'] ?? 'Unknown'));
            @oci_rollback($conn);
            oci_free_statement($stmt);
            return false;
        }

        oci_free_statement($stmt);
        return true;
    }

    /**
     * Insert and return the generated sequence ID
     * Uses Oracle's INSERT ... RETURNING ... INTO :id pattern
     */
    public function insertWithId(string $sql, string $returnBindName = ':id', int $returnSize = 32): ?int
    {
        $conn = $this->getConnection();
        if (!$conn) return null;

        $stmt = oci_parse($conn, $sql);
        if (!$stmt) {
            Log::error('OCI parse error: ' . json_encode(oci_error($conn)));
            return null;
        }

        // Bind the return value
        $generatedId = null;
        oci_bind_by_name($stmt, $returnBindName, $generatedId, $returnSize, SQLT_INT);

        $exec = @oci_execute($stmt, OCI_NO_AUTO_COMMIT);
        if (!$exec) {
            $err = oci_error($stmt);
            Log::error('OCI insertWithId error: ' . ($err['message'] ?? 'Unknown'));
            @oci_rollback($conn);
            oci_free_statement($stmt);
            return null;
        }

        oci_free_statement($stmt);
        return $generatedId ? (int)$generatedId : null;
    }

    /**
     * Get next value from an Oracle sequence
     * Only accepts safe sequence names (alphanumeric + underscore)
     */
    public function nextSeq(string $sequenceName): ?int
    {
        // Validate sequence name to prevent SQL injection
        if (!preg_match('/^[A-Za-z0-9_]+$/', $sequenceName)) {
            Log::error('Invalid sequence name: ' . $sequenceName);
            return null;
        }
        $sql = "SELECT {$sequenceName}.NEXTVAL AS ID FROM DUAL";
        $val = $this->scalar($sql);
        return $val !== null ? (int)$val : null;
    }

    /**
     * Commit the current transaction
     */
    public function commit(): bool
    {
        $conn = $this->getConnection();
        if (!$conn) return false;
        return @oci_commit($conn);
    }

    /**
     * Rollback the current transaction
     */
    public function rollback(): bool
    {
        $conn = $this->getConnection();
        if (!$conn) return false;
        return @oci_rollback($conn);
    }

    /**
     * Close the Oracle connection
     */
    public function disconnect(): void
    {
        if ($this->connection) {
            @oci_close($this->connection);
            $this->connection = null;
            $this->connected = false;
        }
    }

    public function __destruct()
    {
        $this->disconnect();
    }

    // ─── BLOB Helper Methods ────────────────────────

    /**
     * Read a BLOB field from a query result
     */
    public function loadBlob(string $sql, string $blobColumn, array $binds = []): ?string
    {
        $conn = $this->getConnection();
        if (!$conn) return null;

        $stmt = oci_parse($conn, $sql);
        if (!$stmt) return null;

        // Bind BLOB descriptor to receive the LOB locator
        $blob = null;
        oci_bind_by_name($stmt, ':blob', $blob, -1, OCI_B_BLOB);

        foreach ($binds as $key => $val) {
            oci_bind_by_name($stmt, $key, $binds[$key], -1, SQLT_CHR);
        }

        oci_execute($stmt, OCI_DEFAULT);
        $row = oci_fetch_array($stmt, OCI_ASSOC);
        
        $result = null;
        if ($row && isset($row[$blobColumn]) && is_object($row[$blobColumn])) {
            $result = $row[$blobColumn]->load();
        }

        oci_free_statement($stmt);
        return $result;
    }

    /**
     * Insert/update a BLOB field
     */
    public function saveBlob(string $table, string $blobColumn, string $content, string $whereClause, array $whereBinds = []): bool
    {
        $conn = $this->getConnection();
        if (!$conn) return false;

        $sql = "UPDATE {$table} SET {$blobColumn} = EMPTY_BLOB() WHERE {$whereClause} RETURNING {$blobColumn} INTO :blob";
        $stmt = oci_parse($conn, $sql);

        $blobDesc = oci_new_descriptor($conn, OCI_D_LOB);
        oci_bind_by_name($stmt, ':blob', $blobDesc, -1, OCI_B_BLOB);

        foreach ($whereBinds as $key => $val) {
            oci_bind_by_name($stmt, $key, $whereBinds[$key], -1, SQLT_CHR);
        }

        oci_execute($stmt, OCI_DEFAULT);
        
        if (!$blobDesc->save($content)) {
            oci_rollback($conn);
            oci_free_statement($stmt);
            return false;
        }

        oci_commit($conn);
        oci_free_statement($stmt);
        $blobDesc->free();
        return true;
    }

    /**
     * Test the Oracle connection
     */
    public function test(): bool
    {
        return $this->connect();
    }
}
