<?php
declare(strict_types=1);

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' && $_SERVER['REQUEST_METHOD'] !== 'DELETE') {
    jsonResponse(false, 'Method not allowed', [], 405);
}

$data = getRequestData();
$companyId = isset($data['id']) ? (int)$data['id'] : (isset($_GET['id']) ? (int)$_GET['id'] : 0);

if ($companyId <= 0) {
    jsonResponse(false, 'Valid company ID is required', [], 400);
}

$pdo = getConnection();
if (!$pdo) {
    jsonResponse(false, 'Database connection failed', [], 500);
}

try {
    $stmt = $pdo->prepare('SELECT id, name FROM companies WHERE id = ?');
    $stmt->execute([$companyId]);
    $company = $stmt->fetch();
    
    if (!$company) {
        jsonResponse(false, 'Company not found', [], 404);
    }
    
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM employees WHERE company_id = ?');
    $stmt->execute([$companyId]);
    $employeeCount = (int)$stmt->fetchColumn();
    
    if ($employeeCount > 0) {
        jsonResponse(false, "Cannot delete company. It has {$employeeCount} employee(s). Delete employees first.", [], 400);
    }
    
    $stmt = $pdo->prepare('DELETE FROM companies WHERE id = ?');
    $stmt->execute([$companyId]);
    
    jsonResponse(true, "Company '{$company['name']}' deleted successfully", ['id' => $companyId]);
    
} catch (PDOException $e) {
    error_log('Delete Company Error: ' . $e->getMessage());
    jsonResponse(false, 'Failed to delete company', [], 500);
}
