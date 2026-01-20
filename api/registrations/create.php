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

$employeeId = (int)($data['employee_id'] ?? 0);
$programId = (int)($data['program_id'] ?? 0);

if ($employeeId <= 0) {
    jsonResponse(false, 'Please select an employee', [], 400);
}

if ($programId <= 0) {
    jsonResponse(false, 'Please select a program', [], 400);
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
    
    $stmt = $pdo->prepare('SELECT id, name, start_date, max_participants FROM programs WHERE id = ?');
    $stmt->execute([$programId]);
    $program = $stmt->fetch();
    
    if (!$program) {
        jsonResponse(false, 'Program not found', [], 404);
    }
    
    if (strtotime($program['start_date']) < strtotime(date('Y-m-d'))) {
        jsonResponse(false, 'Cannot register for past programs. This program started on ' . date('M d, Y', strtotime($program['start_date'])), [], 400);
    }
    
    if (isAlreadyRegistered($pdo, $employeeId, $programId)) {
        jsonResponse(false, "Employee '{$employee['name']}' is already registered for '{$program['name']}'", [], 400);
    }
    
    if (hasReachedMaxPrograms($pdo, $employeeId, 2)) {
        jsonResponse(false, "Employee '{$employee['name']}' has already registered for the maximum of 2 programs", [], 400);
    }
    
    if (hasReachedMaxParticipants($pdo, $programId)) {
        jsonResponse(false, "Program '{$program['name']}' has reached its maximum capacity of {$program['max_participants']} participants", [], 400);
    }
    
    $sql = 'INSERT INTO registrations (employee_id, program_id, status) VALUES (?, ?, ?)';
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$employeeId, $programId, 'registered']);
    
    $registrationId = (int)$pdo->lastInsertId();
    
    jsonResponse(true, "Successfully registered '{$employee['name']}' for '{$program['name']}'", [
        'id' => $registrationId,
        'employee_name' => $employee['name'],
        'program_name' => $program['name']
    ], 201);
    
} catch (PDOException $e) {
    if ($e->getCode() == 23000) {
        jsonResponse(false, 'This employee is already registered for this program', [], 400);
    }
    error_log('Create Registration Error: ' . $e->getMessage());
    jsonResponse(false, 'Failed to create registration', [], 500);
}
