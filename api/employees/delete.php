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
$employeeId = isset($data['id']) ? (int)$data['id'] : (isset($_GET['id']) ? (int)$_GET['id'] : 0);

if ($employeeId <= 0) {
    jsonResponse(false, 'Valid employee ID is required', [], 400);
}

$pdo = getConnection();
if (!$pdo) {
    jsonResponse(false, 'Database connection failed', [], 500);
}

try {
    $stmt = $pdo->prepare('SELECT id, name FROM employees WHERE id = ?');
    $stmt->execute([$employeeId]);
    $employee = $stmt->fetch();
    
    if (!$employee) {
        jsonResponse(false, 'Employee not found', [], 404);
    }
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM registrations WHERE employee_id = ? AND status = 'registered'");
    $stmt->execute([$employeeId]);
    $registrationCount = (int)$stmt->fetchColumn();
    
    if ($registrationCount > 0) {
        jsonResponse(false, "Cannot delete employee. They have {$registrationCount} active registration(s). Cancel registrations first.", [], 400);
    }
    
    $stmt = $pdo->prepare('DELETE FROM employees WHERE id = ?');
    $stmt->execute([$employeeId]);
    
    jsonResponse(true, "Employee '{$employee['name']}' deleted successfully", ['id' => $employeeId]);
    
} catch (PDOException $e) {
    error_log('Delete Employee Error: ' . $e->getMessage());
    jsonResponse(false, 'Failed to delete employee', [], 500);
}
