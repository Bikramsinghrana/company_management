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
    $registrationId = isset($_GET['id']) ? (int)$_GET['id'] : null;
    $programId = isset($_GET['program_id']) ? (int)$_GET['program_id'] : null;
    $employeeId = isset($_GET['employee_id']) ? (int)$_GET['employee_id'] : null;
    
    if ($registrationId !== null && $registrationId > 0) {
        $stmt = $pdo->prepare("
            SELECT r.*, 
                   e.name as employee_name, e.email as employee_email,
                   p.name as program_name, p.start_date, p.end_date,
                   c.name as company_name
            FROM registrations r
            JOIN employees e ON r.employee_id = e.id
            JOIN programs p ON r.program_id = p.id
            JOIN companies c ON e.company_id = c.id
            WHERE r.id = ?
        ");
        $stmt->execute([$registrationId]);
        $registration = $stmt->fetch();
        
        if (!$registration) {
            jsonResponse(false, 'Registration not found', [], 404);
        }
        
        jsonResponse(true, 'Registration fetched successfully', ['registration' => $registration]);
        
    } elseif ($programId !== null && $programId > 0) {
        $stmt = $pdo->prepare("
            SELECT r.*, 
                   e.name as employee_name, e.email as employee_email,
                   c.name as company_name
            FROM registrations r
            JOIN employees e ON r.employee_id = e.id
            JOIN companies c ON e.company_id = c.id
            WHERE r.program_id = ? AND r.status = 'registered'
            ORDER BY r.registration_date DESC
        ");
        $stmt->execute([$programId]);
        $registrations = $stmt->fetchAll();
        
        jsonResponse(true, 'Registrations fetched successfully', ['registrations' => $registrations]);
        
    } elseif ($employeeId !== null && $employeeId > 0) {
        $stmt = $pdo->prepare("
            SELECT r.*, 
                   p.name as program_name, p.start_date, p.end_date
            FROM registrations r
            JOIN programs p ON r.program_id = p.id
            WHERE r.employee_id = ? AND r.status = 'registered'
            ORDER BY p.start_date ASC
        ");
        $stmt->execute([$employeeId]);
        $registrations = $stmt->fetchAll();
        
        jsonResponse(true, 'Registrations fetched successfully', ['registrations' => $registrations]);
        
    } else {
        $search = sanitize($_GET['search'] ?? '');
        $page = max(1, (int)($_GET['page'] ?? 1));
        $limit = min(100, max(1, (int)($_GET['limit'] ?? 10)));
        $offset = ($page - 1) * $limit;
        
        $whereClause = '';
        $params = [];
        
        if (!empty($search)) {
            $whereClause = 'WHERE (e.name LIKE ? OR p.name LIKE ? OR c.name LIKE ?)';
            $searchTerm = "%{$search}%";
            $params = [$searchTerm, $searchTerm, $searchTerm];
        }
        
        $countSql = "
            SELECT COUNT(*) 
            FROM registrations r
            JOIN employees e ON r.employee_id = e.id
            JOIN programs p ON r.program_id = p.id
            JOIN companies c ON e.company_id = c.id
            {$whereClause}
        ";
        $stmt = $pdo->prepare($countSql);
        $stmt->execute($params);
        $totalRecords = (int)$stmt->fetchColumn();
        
        $sql = "
            SELECT r.*, 
                   e.name as employee_name, e.email as employee_email,
                   p.name as program_name, p.start_date, p.end_date,
                   c.name as company_name
            FROM registrations r
            JOIN employees e ON r.employee_id = e.id
            JOIN programs p ON r.program_id = p.id
            JOIN companies c ON e.company_id = c.id
            {$whereClause}
            ORDER BY r.registration_date DESC
            LIMIT ? OFFSET ?
        ";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(array_merge($params, [$limit, $offset]));
        $registrations = $stmt->fetchAll();
        
        $totalPages = (int)ceil($totalRecords / $limit);
        
        jsonResponse(true, 'Registrations fetched successfully', [
            'registrations' => $registrations,
            'pagination'    => [
                'current_page'  => $page,
                'total_pages'   => $totalPages,
                'total_records' => $totalRecords,
                'per_page'      => $limit
            ]
        ]);
    }
    
} catch (PDOException $e) {
    error_log('Read Registrations Error: ' . $e->getMessage());
    jsonResponse(false, 'Failed to fetch registrations', [], 500);
}
