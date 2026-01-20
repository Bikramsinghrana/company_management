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
    $companyId = isset($_GET['id']) ? (int)$_GET['id'] : null;
    
    if ($companyId !== null && $companyId > 0) {
        $stmt = $pdo->prepare('SELECT * FROM companies WHERE id = ?');
        $stmt->execute([$companyId]);
        $company = $stmt->fetch();
        
        if (!$company) {
            jsonResponse(false, 'Company not found', [], 404);
        }
        
        jsonResponse(true, 'Company fetched successfully', ['company' => $company]);
    } else {
        $search = sanitize($_GET['search'] ?? '');
        $page = max(1, (int)($_GET['page'] ?? 1));
        $limit = min(100, max(1, (int)($_GET['limit'] ?? 10)));
        $offset = ($page - 1) * $limit;
        $activeOnly = isset($_GET['active_only']) && $_GET['active_only'] === '1';
        
        $whereClause = '';
        $params = [];
        
        if (!empty($search)) {
            $whereClause = 'WHERE (name LIKE ? OR email LIKE ?)';
            $searchTerm = "%{$search}%";
            $params = [$searchTerm, $searchTerm];
        }
        
        if ($activeOnly) {
            $whereClause .= empty($whereClause) ? "WHERE status = 'active'" : " AND status = 'active'";
        }
        
        $countSql = "SELECT COUNT(*) FROM companies {$whereClause}";
        $stmt = $pdo->prepare($countSql);
        $stmt->execute($params);
        $totalRecords = (int)$stmt->fetchColumn();
        
        $sql = "SELECT * FROM companies {$whereClause} ORDER BY name ASC LIMIT ? OFFSET ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(array_merge($params, [$limit, $offset]));
        $companies = $stmt->fetchAll();
        
        $totalPages = (int)ceil($totalRecords / $limit);
        
        jsonResponse(true, 'Companies fetched successfully', [
            'companies'  => $companies,
            'pagination' => [
                'current_page'  => $page,
                'total_pages'   => $totalPages,
                'total_records' => $totalRecords,
                'per_page'      => $limit
            ]
        ]);
    }
    
} catch (PDOException $e) {
    error_log('Read Companies Error: ' . $e->getMessage());
    jsonResponse(false, 'Failed to fetch companies', [], 500);
}
