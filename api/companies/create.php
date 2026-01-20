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
$companyData = [
    'name'    => sanitize($data['name'] ?? ''),
    'email'   => sanitize($data['email'] ?? ''),
    'phone'   => sanitize($data['phone'] ?? ''),
    'address' => sanitize($data['address'] ?? ''),
    'status'  => sanitize($data['status'] ?? 'active')
];

$errors = validateCompanyData($companyData);
if (!empty($errors)) {
    jsonResponse(false, 'Validation failed', ['errors' => $errors], 422);
}

$pdo = getConnection();
if (!$pdo) {
    jsonResponse(false, 'Database connection failed', [], 500);
}

try {
    $stmt = $pdo->prepare('SELECT id FROM companies WHERE email = ?');
    $stmt->execute([$companyData['email']]);
    
    if ($stmt->fetch()) {
        jsonResponse(false, 'Email already exists', ['errors' => ['email' => 'This email is already registered']], 422);
    }
    
    $sql = 'INSERT INTO companies (name, email, phone, address, status) VALUES (?, ?, ?, ?, ?)';
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        $companyData['name'],
        $companyData['email'],
        $companyData['phone'] ?: null,
        $companyData['address'] ?: null,
        $companyData['status']
    ]);
    
    $companyId = (int)$pdo->lastInsertId();
    
    jsonResponse(true, 'Company created successfully', ['id' => $companyId], 201);
    
} catch (PDOException $e) {
    error_log('Create Company Error: ' . $e->getMessage());
    jsonResponse(false, 'Failed to create company', [], 500);
}
