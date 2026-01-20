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
$programId = isset($data['id']) ? (int)$data['id'] : (isset($_GET['id']) ? (int)$_GET['id'] : 0);

if ($programId <= 0) {
    jsonResponse(false, 'Valid program ID is required', [], 400);
}

$pdo = getConnection();
if (!$pdo) {
    jsonResponse(false, 'Database connection failed', [], 500);
}

try {
    $stmt = $pdo->prepare('SELECT id, name FROM programs WHERE id = ?');
    $stmt->execute([$programId]);
    $program = $stmt->fetch();
    
    if (!$program) {
        jsonResponse(false, 'Program not found', [], 404);
    }
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM registrations WHERE program_id = ? AND status = 'registered'");
    $stmt->execute([$programId]);
    $registrationCount = (int)$stmt->fetchColumn();
    
    if ($registrationCount > 0) {
        jsonResponse(false, "Cannot delete program. It has {$registrationCount} active registration(s). Cancel registrations first.", [], 400);
    }
    
    $stmt = $pdo->prepare('DELETE FROM programs WHERE id = ?');
    $stmt->execute([$programId]);
    
    jsonResponse(true, "Program '{$program['name']}' deleted successfully", ['id' => $programId]);
    
} catch (PDOException $e) {
    error_log('Delete Program Error: ' . $e->getMessage());
    jsonResponse(false, 'Failed to delete program', [], 500);
}
