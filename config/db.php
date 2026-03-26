<?php
// Firebase Realtime Database Configuration
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/firebase.php';

use Kreait\Firebase\Factory;

class FirebaseStatementEmulator {
    private $db;
    private $query;
    private $results = [];
    
    public function __construct($db, $query) {
        $this->db = $db;
        $this->query = trim($query);
    }
    
    private function parseValue($raw) {
        $raw = trim($raw);
        if ($raw === '?') {
            return '?';
        }
        if (preg_match('/^["\'](.*)["\']$/', $raw, $m)) {
            return stripcslashes($m[1]);
        }
        if (is_numeric($raw)) {
            return strpos($raw, '.') !== false ? (float)$raw : (int)$raw;
        }
        return $raw;
    }

    private function parseWhere($wherePart, $params) {
        $conditions = [];
        if (!$wherePart) {
            return $conditions;
        }

        $paramIndex = 0;
        $parts = preg_split('/\s+AND\s+/i', trim($wherePart));
        foreach ($parts as $part) {
            $part = trim($part);
            if (preg_match('/^([\w\.]+)\s*=\s*(\?|".*?"|\'.*?\'|\d+)$/i', $part, $m)) {
                $field = trim($m[1]);
                $rawValue = $m[2];
                if ($rawValue === '?') {
                    $value = $params[$paramIndex] ?? null;
                    $paramIndex++;
                } else {
                    $value = $this->parseValue($rawValue);
                }
                if (strpos($field, '.') !== false) {
                    $field = explode('.', $field)[1];
                }
                $conditions[] = ['field' => $field, 'value' => $value];
            }
        }

        return $conditions;
    }

    private function applyWhere(array $rows, array $conditions) {
        if (empty($conditions)) {
            return $rows;
        }
        return array_values(array_filter($rows, function ($row) use ($conditions) {
            foreach ($conditions as $condition) {
                $field = $condition['field'];
                $value = $condition['value'];
                $rowValue = $row[$field] ?? null;
                if ((string)$rowValue !== (string)$value) {
                    return false;
                }
            }
            return true;
        }));
    }

    private function applyOrder(array $rows, $field, $direction) {
        if (!$field) {
            return $rows;
        }
        usort($rows, function ($a, $b) use ($field, $direction) {
            $av = $a[$field] ?? null;
            $bv = $b[$field] ?? null;
            if ($av == $bv) {
                return 0;
            }
            $cmp = ($av < $bv) ? -1 : 1;
            return strtoupper($direction) === 'DESC' ? -$cmp : $cmp;
        });
        return $rows;
    }
    
    public function execute($params = []) {
        if (stripos($this->query, 'SELECT') === 0) {
            return $this->executeSelect($params);
        }
        if (stripos($this->query, 'INSERT') === 0) {
            return $this->executeInsert($params);
        }
        if (stripos($this->query, 'UPDATE') === 0) {
            return $this->executeUpdate($params);
        }
        $this->results = [];
        return false;
    }

    private function executeSelect($params) {
        $sql = preg_replace('/\s+/', ' ', trim($this->query));

        if (stripos($sql, ' JOIN ') !== false) {
            $this->results = [];
            return true;
        }

        if (!preg_match('/^SELECT\s+(.+?)\s+FROM\s+(\w+)(.*)$/i', $sql, $m)) {
            $this->results = [];
            return false;
        }

        $selectPart = trim($m[1]);
        $table = trim($m[2]);
        $rest = trim($m[3]);

        $wherePart = '';
        $orderField = null;
        $orderDirection = 'ASC';
        $limit = null;

        if (preg_match('/\bWHERE\b\s+(.+?)(?=\bORDER BY\b|\bLIMIT\b|$)/i', $rest, $mw)) {
            $wherePart = trim($mw[1]);
        }
        if (preg_match('/\bORDER BY\b\s+([\w\.]+)(?:\s+(ASC|DESC))?/i', $rest, $mo)) {
            $orderField = strpos($mo[1], '.') !== false ? explode('.', $mo[1])[1] : $mo[1];
            $orderDirection = strtoupper($mo[2] ?? 'ASC');
        }
        if (preg_match('/\bLIMIT\b\s+(\d+)/i', $rest, $ml)) {
            $limit = (int)$ml[1];
        }

        $rows = $this->db->getTableRows($table);
        $conditions = $this->parseWhere($wherePart, $params);
        $rows = $this->applyWhere($rows, $conditions);
        $rows = $this->applyOrder($rows, $orderField, $orderDirection);
        if ($limit !== null) {
            $rows = array_slice($rows, 0, $limit);
        }

        if (preg_match('/^COUNT\(\*\)/i', $selectPart)) {
            $this->results = [['COUNT(*)' => count($rows)]];
            return true;
        }

        if ($selectPart !== '*') {
            $fields = array_map('trim', explode(',', $selectPart));
            $mapped = [];
            foreach ($rows as $row) {
                $entry = [];
                foreach ($fields as $field) {
                    $field = preg_replace('/\s+AS\s+.+$/i', '', $field);
                    $field = strpos($field, '.') !== false ? explode('.', $field)[1] : $field;
                    $entry[$field] = $row[$field] ?? null;
                }
                $mapped[] = $entry;
            }
            $rows = $mapped;
        }

        $this->results = $rows;
        return true;
    }

    private function executeInsert($params) {
        if (!preg_match('/^INSERT\s+INTO\s+(\w+)\s*\((.+)\)\s*VALUES\s*\((.+)\)$/is', $this->query, $m)) {
            return false;
        }
        $table = trim($m[1]);
        $fields = array_map('trim', explode(',', $m[2]));
        $row = [];
        foreach ($fields as $idx => $field) {
            $row[$field] = $params[$idx] ?? null;
        }

        if (!isset($row['created_at'])) {
            $row['created_at'] = date('Y-m-d H:i:s');
        }
        if (!isset($row['is_read']) && in_array($table, ['notifications', 'messages'], true)) {
            $row['is_read'] = 0;
        }

        $id = $this->db->insertRow($table, $row);
        $this->db->setLastInsertId($id);
        $this->results = [];
        return true;
    }

    private function executeUpdate($params) {
        if (!preg_match('/^UPDATE\s+(\w+)\s+SET\s+(.+?)\s+WHERE\s+(.+)$/is', preg_replace('/\s+/', ' ', trim($this->query)), $m)) {
            return false;
        }
        $table = trim($m[1]);
        $setPart = trim($m[2]);
        $wherePart = trim($m[3]);

        $setPairs = array_map('trim', explode(',', $setPart));
        $setData = [];
        $paramIndex = 0;
        foreach ($setPairs as $pair) {
            if (preg_match('/^(\w+)\s*=\s*(\?|".*?"|\'.*?\'|\d+)$/', $pair, $sm)) {
                $field = $sm[1];
                $raw = $sm[2];
                if ($raw === '?') {
                    $setData[$field] = $params[$paramIndex] ?? null;
                    $paramIndex++;
                } else {
                    $setData[$field] = $this->parseValue($raw);
                }
            }
        }

        $whereParams = array_slice($params, $paramIndex);
        $conditions = $this->parseWhere($wherePart, $whereParams);
        $this->db->updateRows($table, $conditions, $setData);
        $this->results = [];
        return true;
    }
    
    public function fetch() {
        return $this->results[0] ?? false;
    }
    
    public function fetchAll() {
        return $this->results ?? [];
    }

    public function fetchColumn($column = 0) {
        if (empty($this->results)) {
            return 0;
        }
        $row = $this->results[0];
        if (is_int($column)) {
            $values = array_values($row);
            return $values[$column] ?? null;
        }
        return $row[$column] ?? null;
    }
}

// Firebase Database Wrapper Class for SQL compatibility
class FirebaseDBWrapper {
    private $firebase;
    private $lastInsertId = null;
    
    public function __construct($firebase) {
        $this->firebase = $firebase;
    }
    
    public function prepare($query) {
        return new FirebaseStatementEmulator($this, $query);
    }
    
    public function query($query) {
        $stmt = $this->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    public function getTableRows($table) {
        $data = $this->firebase->getAll($table);
        if (!is_array($data)) {
            return [];
        }

        $rows = [];
        foreach ($data as $key => $row) {
            if (!is_array($row)) {
                continue;
            }
            if (!isset($row['id'])) {
                $row['id'] = is_numeric($key) ? (int)$key : $key;
            }
            $rows[] = $row;
        }
        return $rows;
    }

    public function insertRow($table, $row) {
        $rows = $this->getTableRows($table);
        $maxId = 0;
        foreach ($rows as $r) {
            $id = (int)($r['id'] ?? 0);
            if ($id > $maxId) {
                $maxId = $id;
            }
        }
        $newId = $maxId + 1;
        $row['id'] = $newId;
        $this->firebase->set($table, (string)$newId, $row);
        return $newId;
    }

    public function updateRows($table, $conditions, $setData) {
        $rows = $this->getTableRows($table);
        foreach ($rows as $row) {
            $match = true;
            foreach ($conditions as $condition) {
                $field = $condition['field'];
                $value = $condition['value'];
                if ((string)($row[$field] ?? null) !== (string)$value) {
                    $match = false;
                    break;
                }
            }
            if ($match) {
                $id = $row['id'] ?? null;
                if ($id === null) {
                    continue;
                }
                $this->firebase->update($table, (string)$id, $setData);
            }
        }
    }

    public function setLastInsertId($id) {
        $this->lastInsertId = $id;
    }

    public function lastInsertId() {
        return $this->lastInsertId;
    }
}

// Get Firebase instance
$db = FirebaseDB::getInstance();
$database = $db->getDatabase();

// Helper function to get SQL-compatible wrapper
function getDB() {
    static $wrapper = null;
    if ($wrapper === null) {
        $wrapper = new FirebaseDBWrapper(FirebaseDB::getInstance());
    }
    return $wrapper;
}
?>
