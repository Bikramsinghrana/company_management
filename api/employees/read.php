<?php
declare(strict_types=1);

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonResponse(false, 'Method not allowed', [], 405);
}

$pdo = getConnection();
if (!$pdo) {
    jsonResponse(false, 'Database connection failed', [], 500);
}

try {
    $employeeId = isset($_GET['id']) ? (int)$_GET['id'] : null;
    $companyId = isset($_GET['company_id']) ? (int)$_GET['company_id'] : null;
    
    if ($employeeId !== null && $employeeId > 0) {
        $stmt = $pdo->prepare('
            SELECT e.*, c.name as company_name 
            FROM employees e 
            LEFT JOIN companies c ON e.company_id = c.id 
            WHERE e.id = ?
        ');
        $stmt->execute([$employeeId]);
        $employee = $stmt->fetch();
        
        if (!$employee) {
            jsonResponse(false, 'Employee not found', [], 404);
        }
        
        jsonResponse(true, 'Employee fetched successfully', ['employee' => $employee]);
        
    } elseif ($companyId !== null && $companyId > 0) {
        $activeOnly = isset($_GET['active_only']) && $_GET['active_only'] === '1';
        
        $sql = 'SELECT id, name, email, position FROM employees WHERE company_id = ?';
        if ($activeOnly) {
            $sql .= " AND status = 'active'";
        }
        $sql .= ' ORDER BY name ASC';
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$companyId]);
        $employees = $stmt->fetchAll();
        
        jsonResponse(true, 'Employees fetched successfully', ['employees' => $employees]);
        
    } else {
        $search = sanitize($_GET['search'] ?? '');
        $page = max(1, (int)($_GET['page'] ?? 1));
        $limit = min(100, max(1, (int)($_GET['limit'] ?? 10)));
        $offset = ($page - 1) * $limit;
        
        $whereClause = '';
        $params = [];
        
        if (!empty($search)) {
            $whereClause = 'WHERE (e.name LIKE ? OR e.email LIKE ? OR c.name LIKE ?)';
            $searchTerm = "%{$search}%";
            $params = [$searchTerm, $searchTerm, $searchTerm];
        }
        
        $countSql = "SELECT COUNT(*) FROM employees e LEFT JOIN companies c ON e.company_id = c.id {$whereClause}";
        $stmt = $pdo->prepare($countSql);
        $stmt->execute($params);
        $totalRecords = (int)$stmt->fetchColumn();
        
        $sql = "
            SELECT e.*, c.name as company_name 
            FROM employees e 
            LEFT JOIN companies c ON e.company_id = c.id 
            {$whereClause} 
            ORDER BY e.created_at DESC 
            LIMIT ? OFFSET ?
        ";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(array_merge($params, [$limit, $offset]));
        $employees = $stmt->fetchAll();
        
        $totalPages = (int)ceil($totalRecords / $limit);
        
        jsonResponse(true, 'Employees fetched successfully', [
            'employees'  => $employees,
            'pagination' => [
                'current_page'  => $page,
                'total_pages'   => $totalPages,
                'total_records' => $totalRecords,
                'per_page'      => $limit
            ]
        ]);
    }
    
} catch (PDOException $e) {
    error_log('Read Employees Error: ' . $e->getMessage());
    jsonResponse(false, 'Failed to fetch employees', [], 500);
}
