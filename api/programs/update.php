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

$programId = isset($data['id']) ? (int)$data['id'] : 0;
if ($programId <= 0) {
    jsonResponse(false, 'Valid program ID is required', [], 400);
}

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
    $stmt = $pdo->prepare('SELECT id FROM programs WHERE id = ?');
    $stmt->execute([$programId]);
    
    if (!$stmt->fetch()) {
        jsonResponse(false, 'Program not found', [], 404);
    }
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM registrations WHERE program_id = ? AND status = 'registered'");
    $stmt->execute([$programId]);
    $currentRegistrations = (int)$stmt->fetchColumn();
    
    if ($programData['max_participants'] < $currentRegistrations) {
        jsonResponse(false, "Cannot reduce max participants below current registrations ({$currentRegistrations})", 
            ['errors' => ['max_participants' => "Current registrations: {$currentRegistrations}"]], 422);
    }
    
    $sql = 'UPDATE programs SET name = ?, description = ?, start_date = ?, end_date = ?, max_participants = ?, status = ? WHERE id = ?';
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        $programData['name'],
        $programData['description'] ?: null,
        $programData['start_date'],
        $programData['end_date'],
        $programData['max_participants'],
        $programData['status'],
        $programId
    ]);
    
    jsonResponse(true, 'Program updated successfully', ['id' => $programId]);
    
} catch (PDOException $e) {
    error_log('Update Program Error: ' . $e->getMessage());
    jsonResponse(false, 'Failed to update program', [], 500);
}
