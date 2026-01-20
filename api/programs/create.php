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
$programData = [
    'name'             => sanitize($data['name'] ?? ''),
    'description'      => sanitize($data['description'] ?? ''),
    'start_date'       => sanitize($data['start_date'] ?? ''),
    'end_date'         => sanitize($data['end_date'] ?? ''),
    'max_participants' => (int)($data['max_participants'] ?? 5),
    'status'           => sanitize($data['status'] ?? 'active')
];

$errors = validateProgramData($programData);
if (!empty($errors)) {
    jsonResponse(false, 'Validation failed', ['errors' => $errors], 422);
}

$pdo = getConnection();
if (!$pdo) {
    jsonResponse(false, 'Database connection failed', [], 500);
}

try {
    $sql = 'INSERT INTO programs (name, description, start_date, end_date, max_participants, status) VALUES (?, ?, ?, ?, ?, ?)';
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        $programData['name'],
        $programData['description'] ?: null,
        $programData['start_date'],
        $programData['end_date'],
        $programData['max_participants'],
        $programData['status']
    ]);
    
    $programId = (int)$pdo->lastInsertId();
    
    jsonResponse(true, 'Program created successfully', ['id' => $programId], 201);
    
} catch (PDOException $e) {
    error_log('Create Program Error: ' . $e->getMessage());
    jsonResponse(false, 'Failed to create program', [], 500);
}
