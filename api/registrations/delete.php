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
$registrationId = isset($data['id']) ? (int)$data['id'] : (isset($_GET['id']) ? (int)$_GET['id'] : 0);

if ($registrationId <= 0) {
    jsonResponse(false, 'Valid registration ID is required', [], 400);
}

$pdo = getConnection();
if (!$pdo) {
    jsonResponse(false, 'Database connection failed', [], 500);
}

try {
    $stmt = $pdo->prepare("
        SELECT r.id, e.name as employee_name, p.name as program_name
        FROM registrations r
        JOIN employees e ON r.employee_id = e.id
        JOIN programs p ON r.program_id = p.id
        WHERE r.id = ?
    ");
    $stmt->execute([$registrationId]);
    $registration = $stmt->fetch();
    
    if (!$registration) {
        jsonResponse(false, 'Registration not found', [], 404);
    }
    
    $stmt = $pdo->prepare('DELETE FROM registrations WHERE id = ?');
    $stmt->execute([$registrationId]);
    
    jsonResponse(true, "Registration cancelled: '{$registration['employee_name']}' from '{$registration['program_name']}'", [
        'id' => $registrationId
    ]);
    
} catch (PDOException $e) {
    error_log('Delete Registration Error: ' . $e->getMessage());
    jsonResponse(false, 'Failed to cancel registration', [], 500);
}
