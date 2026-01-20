<?php
declare(strict_types=1);

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Method not allowed', [], 405);
}

$data = getRequestData();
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
    $stmt = $pdo->prepare('SELECT id FROM companies WHERE id = ?');
    $stmt->execute([$employeeData['company_id']]);
    
    if (!$stmt->fetch()) {
        jsonResponse(false, 'Company not found', ['errors' => ['company_id' => 'Selected company does not exist']], 422);
    }
    
    $stmt = $pdo->prepare('SELECT id FROM employees WHERE email = ?');
    $stmt->execute([$employeeData['email']]);
    
    if ($stmt->fetch()) {
        jsonResponse(false, 'Email already exists', ['errors' => ['email' => 'This email is already registered']], 422);
    }
    
    $sql = 'INSERT INTO employees (company_id, name, email, phone, position, status) VALUES (?, ?, ?, ?, ?, ?)';
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        $employeeData['company_id'],
        $employeeData['name'],
        $employeeData['email'],
        $employeeData['phone'] ?: null,
        $employeeData['position'] ?: null,
        $employeeData['status']
    ]);
    
    $employeeId = (int)$pdo->lastInsertId();
    
    jsonResponse(true, 'Employee created successfully', ['id' => $employeeId], 201);
    
} catch (PDOException $e) {
    error_log('Create Employee Error: ' . $e->getMessage());
    jsonResponse(false, 'Failed to create employee', [], 500);
}
