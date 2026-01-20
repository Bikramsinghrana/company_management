<?php
declare(strict_types=1);

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, PUT');
header('Access-Control-Allow-Headers: Content-Type');

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' && $_SERVER['REQUEST_METHOD'] !== 'PUT') {
    jsonResponse(false, 'Method not allowed', [], 405);
}

$data = getRequestData();

$employeeId = isset($data['id']) ? (int)$data['id'] : 0;
if ($employeeId <= 0) {
    jsonResponse(false, 'Valid employee ID is required', [], 400);
}

$employeeData = [
    'company_id' => (int)($data['company_id'] ?? 0),
    'name'       => sanitize($data['name'] ?? ''),
    'email'      => sanitize($data['email'] ?? ''),
    'phone'      => sanitize($data['phone'] ?? ''),
    'position'   => sanitize($data['position'] ?? ''),
    'status'     => sanitize($data['status'] ?? 'active')
];

$errors = validateEmployeeData($employeeData);
if (!empty($errors)) {
    jsonResponse(false, 'Validation failed', ['errors' => $errors], 422);
}

$pdo = getConnection();
if (!$pdo) {
    jsonResponse(false, 'Database connection failed', [], 500);
}

try {
    $stmt = $pdo->prepare('SELECT id FROM employees WHERE id = ?');
    $stmt->execute([$employeeId]);
    
    if (!$stmt->fetch()) {
        jsonResponse(false, 'Employee not found', [], 404);
    }
    
    $stmt = $pdo->prepare('SELECT id FROM companies WHERE id = ?');
    $stmt->execute([$employeeData['company_id']]);
    
    if (!$stmt->fetch()) {
        jsonResponse(false, 'Company not found', ['errors' => ['company_id' => 'Selected company does not exist']], 422);
    }
    
    $stmt = $pdo->prepare('SELECT id FROM employees WHERE email = ? AND id != ?');
    $stmt->execute([$employeeData['email'], $employeeId]);
    
    if ($stmt->fetch()) {
        jsonResponse(false, 'Email already exists', ['errors' => ['email' => 'This email is already registered']], 422);
    }
    
    $sql = 'UPDATE employees SET company_id = ?, name = ?, email = ?, phone = ?, position = ?, status = ? WHERE id = ?';
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        $employeeData['company_id'],
        $employeeData['name'],
        $employeeData['email'],
        $employeeData['phone'] ?: null,
        $employeeData['position'] ?: null,
        $employeeData['status'],
        $employeeId
    ]);
    
    jsonResponse(true, 'Employee updated successfully', ['id' => $employeeId]);
    
} catch (PDOException $e) {
    error_log('Update Employee Error: ' . $e->getMessage());
    jsonResponse(false, 'Failed to update employee', [], 500);
}
