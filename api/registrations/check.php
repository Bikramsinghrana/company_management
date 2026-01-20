<?php
declare(strict_types=1);

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonResponse(false, 'Method not allowed', [], 405);
}

$employeeId = isset($_GET['employee_id']) ? (int)$_GET['employee_id'] : 0;
$programId = isset($_GET['program_id']) ? (int)$_GET['program_id'] : 0;

if ($employeeId <= 0 || $programId <= 0) {
    jsonResponse(false, 'Employee ID and Program ID are required', [], 400);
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
    
    $canRegister = true;
    $warnings = [];
    $errors = [];
    
    $isPast = strtotime($program['start_date']) < strtotime(date('Y-m-d'));
    if ($isPast) {
        $canRegister = false;
        $errors[] = "This program has already started (Start date: " . date('M d, Y', strtotime($program['start_date'])) . ")";
    }
    
    $isRegistered = isAlreadyRegistered($pdo, $employeeId, $programId);
    if ($isRegistered) {
        $canRegister = false;
        $errors[] = "'{$employee['name']}' is already registered for this program";
    }
    
    $stmt = $pdo->prepare("
        SELECT COUNT(*) 
        FROM registrations 
        WHERE employee_id = ? AND status = 'registered'
    ");
    $stmt->execute([$employeeId]);
    $employeeProgramCount = (int)$stmt->fetchColumn();
    
    if ($employeeProgramCount >= 2) {
        $canRegister = false;
        $errors[] = "'{$employee['name']}' has already registered for the maximum of 2 programs";
    } elseif ($employeeProgramCount === 1) {
        $warnings[] = "'{$employee['name']}' is already registered for 1 program. They can register for 1 more.";
    }
    
    $stmt = $pdo->prepare("
        SELECT COUNT(*) 
        FROM registrations 
        WHERE program_id = ? AND status = 'registered'
    ");
    $stmt->execute([$programId]);
    $programParticipantCount = (int)$stmt->fetchColumn();
    
    $slotsAvailable = $program['max_participants'] - $programParticipantCount;
    
    if ($slotsAvailable <= 0) {
        $canRegister = false;
        $errors[] = "'{$program['name']}' has reached its maximum capacity of {$program['max_participants']} participants";
    } elseif ($slotsAvailable <= 2) {
        $warnings[] = "Only {$slotsAvailable} slot(s) remaining for this program";
    }
    
    jsonResponse(true, 'Status checked', [
        'can_register'              => $canRegister,
        'is_past_program'           => $isPast,
        'is_already_registered'     => $isRegistered,
        'employee_program_count'    => $employeeProgramCount,
        'employee_max_reached'      => $employeeProgramCount >= 2,
        'program_participant_count' => $programParticipantCount,
        'program_max_participants'  => $program['max_participants'],
        'slots_available'           => $slotsAvailable,
        'program_full'              => $slotsAvailable <= 0,
        'warnings'                  => $warnings,
        'errors'                    => $errors
    ]);
    
} catch (PDOException $e) {
    error_log('Check Registration Error: ' . $e->getMessage());
    jsonResponse(false, 'Failed to check registration status', [], 500);
}
