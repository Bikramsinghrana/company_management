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

$companyId = isset($data['id']) ? (int)$data['id'] : 0;
if ($companyId <= 0) {
    jsonResponse(false, 'Valid company ID is required', [], 400);
}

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
    $stmt = $pdo->prepare('SELECT id FROM companies WHERE id = ?');
    $stmt->execute([$companyId]);
    
    if (!$stmt->fetch()) {
        jsonResponse(false, 'Company not found', [], 404);
    }
    
    $stmt = $pdo->prepare('SELECT id FROM companies WHERE email = ? AND id != ?');
    $stmt->execute([$companyData['email'], $companyId]);
    
    if ($stmt->fetch()) {
        jsonResponse(false, 'Email already exists', ['errors' => ['email' => 'This email is already registered']], 422);
    }
    
    $sql = 'UPDATE companies SET name = ?, email = ?, phone = ?, address = ?, status = ? WHERE id = ?';
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        $companyData['name'],
        $companyData['email'],
        $companyData['phone'] ?: null,
        $companyData['address'] ?: null,
        $companyData['status'],
        $companyId
    ]);
    
    jsonResponse(true, 'Company updated successfully', ['id' => $companyId]);
    
} catch (PDOException $e) {
    error_log('Update Company Error: ' . $e->getMessage());
    jsonResponse(false, 'Failed to update company', [], 500);
}
