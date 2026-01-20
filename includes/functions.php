<?php
declare(strict_types=1);

function sanitize(string $data): string
{
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

function isValidEmail(string $email): bool
{
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function isValidPhone(string $phone): bool
{
    if (empty($phone)) {
        return true;
    }
    return preg_match('/^[\d\s\-\(\)\+]{10,20}$/', $phone) === 1;
}

function isRequired($value): bool
{
    return !empty(trim((string)$value));
}

function minLength(string $value, int $min): bool
{
    return strlen(trim($value)) >= $min;
}

function maxLength(string $value, int $max): bool
{
    return strlen(trim($value)) <= $max;
}

function isValidDate(string $date, string $format = 'Y-m-d'): bool
{
    $d = DateTime::createFromFormat($format, $date);
    return $d && $d->format($format) === $date;
}

function jsonResponse(bool $success, string $message, array $data = [], int $statusCode = 200): void
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data'    => $data
    ], JSON_UNESCAPED_UNICODE);
    
    exit;
}

function validateCompanyData(array $data): array
{
    $errors = [];
    
    if (!isRequired($data['name'] ?? '')) {
        $errors['name'] = 'Company name is required';
    } elseif (!minLength($data['name'], 2)) {
        $errors['name'] = 'Company name must be at least 2 characters';
    }
    
    if (!isRequired($data['email'] ?? '')) {
        $errors['email'] = 'Email is required';
    } elseif (!isValidEmail($data['email'])) {
        $errors['email'] = 'Please enter a valid email address';
    }
    
    if (!empty($data['phone']) && !isValidPhone($data['phone'])) {
        $errors['phone'] = 'Please enter a valid phone number';
    }
    
    return $errors;
}

function validateEmployeeData(array $data): array
{
    $errors = [];
    
    if (!isRequired($data['company_id'] ?? '')) {
        $errors['company_id'] = 'Company is required';
    }
    
    if (!isRequired($data['name'] ?? '')) {
        $errors['name'] = 'Employee name is required';
    } elseif (!minLength($data['name'], 2)) {
        $errors['name'] = 'Name must be at least 2 characters';
    }
    
    if (!isRequired($data['email'] ?? '')) {
        $errors['email'] = 'Email is required';
    } elseif (!isValidEmail($data['email'])) {
        $errors['email'] = 'Please enter a valid email address';
    }
    
    if (!empty($data['phone']) && !isValidPhone($data['phone'])) {
        $errors['phone'] = 'Please enter a valid phone number';
    }
    
    return $errors;
}

function validateProgramData(array $data): array
{
    $errors = [];
    
    if (!isRequired($data['name'] ?? '')) {
        $errors['name'] = 'Program name is required';
    } elseif (!minLength($data['name'], 2)) {
        $errors['name'] = 'Program name must be at least 2 characters';
    }
    
    if (!isRequired($data['start_date'] ?? '')) {
        $errors['start_date'] = 'Start date is required';
    } elseif (!isValidDate($data['start_date'])) {
        $errors['start_date'] = 'Please enter a valid start date';
    }
    
    if (!isRequired($data['end_date'] ?? '')) {
        $errors['end_date'] = 'End date is required';
    } elseif (!isValidDate($data['end_date'])) {
        $errors['end_date'] = 'Please enter a valid end date';
    }
    
    if (!empty($data['start_date']) && !empty($data['end_date'])) {
        if (strtotime($data['end_date']) < strtotime($data['start_date'])) {
            $errors['end_date'] = 'End date must be after start date';
        }
    }
    
    if (isset($data['max_participants'])) {
        $max = (int)$data['max_participants'];
        if ($max < 1 || $max > 100) {
            $errors['max_participants'] = 'Max participants must be between 1 and 100';
        }
    }
    
    return $errors;
}

function getRequestData(): array
{
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    
    if (stripos($contentType, 'application/json') !== false) {
        $json = file_get_contents('php://input');
        return json_decode($json, true) ?? [];
    }
    
    return $_POST;
}

function hasReachedMaxPrograms(PDO $pdo, int $employeeId, int $maxPrograms = 2): bool
{
    $stmt = $pdo->prepare("
        SELECT COUNT(*) 
        FROM registrations 
        WHERE employee_id = ? AND status = 'registered'
    ");
    $stmt->execute([$employeeId]);
    return (int)$stmt->fetchColumn() >= $maxPrograms;
}

function hasReachedMaxParticipants(PDO $pdo, int $programId): bool
{
    $stmt = $pdo->prepare("
        SELECT p.max_participants, COUNT(r.id) as registered_count
        FROM programs p
        LEFT JOIN registrations r ON p.id = r.program_id AND r.status = 'registered'
        WHERE p.id = ?
        GROUP BY p.id
    ");
    $stmt->execute([$programId]);
    $result = $stmt->fetch();
    
    if (!$result) {
        return true;
    }
    
    return $result['registered_count'] >= $result['max_participants'];
}

function isProgramStartDatePast(PDO $pdo, int $programId): bool
{
    $stmt = $pdo->prepare("SELECT start_date FROM programs WHERE id = ?");
    $stmt->execute([$programId]);
    $result = $stmt->fetch();
    
    if (!$result) {
        return true;
    }
    
    return strtotime($result['start_date']) < strtotime(date('Y-m-d'));
}

function isAlreadyRegistered(PDO $pdo, int $employeeId, int $programId): bool
{
    $stmt = $pdo->prepare("
        SELECT COUNT(*) 
        FROM registrations 
        WHERE employee_id = ? AND program_id = ? AND status = 'registered'
    ");
    $stmt->execute([$employeeId, $programId]);
    return (int)$stmt->fetchColumn() > 0;
}
