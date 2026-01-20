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

$pdo = getConnection();
if (!$pdo) {
    jsonResponse(false, 'Database connection failed', [], 500);
}

try {
    $programId = isset($_GET['id']) ? (int)$_GET['id'] : null;
    
    if ($programId !== null && $programId > 0) {
        $stmt = $pdo->prepare("
            SELECT p.*, 
                   COUNT(CASE WHEN r.status = 'registered' THEN 1 END) as registered_count
            FROM programs p 
            LEFT JOIN registrations r ON p.id = r.program_id
            WHERE p.id = ?
            GROUP BY p.id
        ");
        $stmt->execute([$programId]);
        $program = $stmt->fetch();
        
        if (!$program) {
            jsonResponse(false, 'Program not found', [], 404);
        }
        
        $program['is_past'] = strtotime($program['start_date']) < strtotime(date('Y-m-d'));
        $program['slots_available'] = $program['max_participants'] - $program['registered_count'];
        
        jsonResponse(true, 'Program fetched successfully', ['program' => $program]);
        
    } else {
        $search = sanitize($_GET['search'] ?? '');
        $page = max(1, (int)($_GET['page'] ?? 1));
        $limit = min(100, max(1, (int)($_GET['limit'] ?? 10)));
        $offset = ($page - 1) * $limit;
        $activeOnly = isset($_GET['active_only']) && $_GET['active_only'] === '1';
        $futureOnly = isset($_GET['future_only']) && $_GET['future_only'] === '1';
        
        $whereConditions = [];
        $params = [];
        
        if (!empty($search)) {
            $whereConditions[] = '(p.name LIKE ? OR p.description LIKE ?)';
            $searchTerm = "%{$search}%";
            $params[] = $searchTerm;
            $params[] = $searchTerm;
        }
        
        if ($activeOnly) {
            $whereConditions[] = "p.status = 'active'";
        }
        
        if ($futureOnly) {
            $whereConditions[] = "p.start_date >= CURDATE()";
        }
        
        $whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';
        
        $countSql = "SELECT COUNT(*) FROM programs p {$whereClause}";
        $stmt = $pdo->prepare($countSql);
        $stmt->execute($params);
        $totalRecords = (int)$stmt->fetchColumn();
        
        $sql = "
            SELECT p.*, 
                   COUNT(CASE WHEN r.status = 'registered' THEN 1 END) as registered_count
            FROM programs p 
            LEFT JOIN registrations r ON p.id = r.program_id
            {$whereClause}
            GROUP BY p.id
            ORDER BY p.start_date ASC 
            LIMIT ? OFFSET ?
        ";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(array_merge($params, [$limit, $offset]));
        $programs = $stmt->fetchAll();
        
        $today = date('Y-m-d');
        foreach ($programs as &$program) {
            $program['is_past'] = strtotime($program['start_date']) < strtotime($today);
            $program['slots_available'] = $program['max_participants'] - $program['registered_count'];
        }
        
        $totalPages = (int)ceil($totalRecords / $limit);
        
        jsonResponse(true, 'Programs fetched successfully', [
            'programs'   => $programs,
            'pagination' => [
                'current_page'  => $page,
                'total_pages'   => $totalPages,
                'total_records' => $totalRecords,
                'per_page'      => $limit
            ]
        ]);
    }
    
} catch (PDOException $e) {
    error_log('Read Programs Error: ' . $e->getMessage());
    jsonResponse(false, 'Failed to fetch programs', [], 500);
}
