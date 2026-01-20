<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Training Program Registration System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body data-module="dashboard">
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-light bg-light sticky-top">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="bi bi-mortarboard-fill me-2"></i>Training System
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link active" href="index.php"><i class="bi bi-house me-1"></i>Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="companies.php"><i class="bi bi-building me-1"></i>Companies</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="employees.php"><i class="bi bi-people me-1"></i>Employees</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="programs.php"><i class="bi bi-calendar-event me-1"></i>Programs</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="registrations.php"><i class="bi bi-clipboard-check me-1"></i>Registrations</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Main Container -->
    <div class="main-container">
        <div class="page-header text-center mb-5">
            <h1><i class="bi bi-mortarboard-fill me-2"></i>Training Program Registration System</h1>
            <p class="lead">Manage companies, employees, training programs, and registrations</p>
        </div>

        <!-- Stats Row -->
        <div class="row g-4 mb-5">
            <div class="col-md-3">
                <div class="stat-card text-center">
                    <div class="stat-icon mx-auto mb-3" style="background-color: rgba(79, 70, 229, 0.1); color: #4f46e5;">
                        <i class="bi bi-building"></i>
                    </div>
                    <div class="stat-value" id="statCompanies">-</div>
                    <div class="stat-label">Companies</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card text-center">
                    <div class="stat-icon mx-auto mb-3" style="background-color: rgba(22, 163, 74, 0.1); color: #16a34a;">
                        <i class="bi bi-people"></i>
                    </div>
                    <div class="stat-value" id="statEmployees">-</div>
                    <div class="stat-label">Employees</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card text-center">
                    <div class="stat-icon mx-auto mb-3" style="background-color: rgba(217, 119, 6, 0.1); color: #d97706;">
                        <i class="bi bi-calendar-event"></i>
                    </div>
                    <div class="stat-value" id="statPrograms">-</div>
                    <div class="stat-label">Programs</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card text-center">
                    <div class="stat-icon mx-auto mb-3" style="background-color: rgba(8, 145, 178, 0.1); color: #0891b2;">
                        <i class="bi bi-clipboard-check"></i>
                    </div>
                    <div class="stat-value" id="statRegistrations">-</div>
                    <div class="stat-label">Registrations</div>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="row g-4">
            <div class="col-md-6 col-lg-3">
                <a href="companies.php" class="card h-100 text-decoration-none">
                    <div class="card-body text-center">
                        <i class="bi bi-building display-4 text-primary mb-3"></i>
                        <h5 class="card-title">Manage Companies</h5>
                        <p class="card-text text-muted">Add, edit, and delete companies</p>
                    </div>
                </a>
            </div>
            <div class="col-md-6 col-lg-3">
                <a href="employees.php" class="card h-100 text-decoration-none">
                    <div class="card-body text-center">
                        <i class="bi bi-people display-4 text-success mb-3"></i>
                        <h5 class="card-title">Manage Employees</h5>
                        <p class="card-text text-muted">Add, edit, and delete employees</p>
                    </div>
                </a>
            </div>
            <div class="col-md-6 col-lg-3">
                <a href="programs.php" class="card h-100 text-decoration-none">
                    <div class="card-body text-center">
                        <i class="bi bi-calendar-event display-4 text-warning mb-3"></i>
                        <h5 class="card-title">Manage Programs</h5>
                        <p class="card-text text-muted">Add, edit, and delete training programs</p>
                    </div>
                </a>
            </div>
            <div class="col-md-6 col-lg-3">
                <a href="registrations.php" class="card h-100 text-decoration-none">
                    <div class="card-body text-center">
                        <i class="bi bi-clipboard-check display-4 text-info mb-3"></i>
                        <h5 class="card-title">Register Employees</h5>
                        <p class="card-text text-muted">Register employees for programs</p>
                    </div>
                </a>
            </div>
        </div>

        <!-- Business Rules Info -->
        <div class="card mt-5">
            <div class="card-header">
                <i class="bi bi-info-circle me-2"></i>Business Rules
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <ul class="list-unstyled">
                            <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>One employee can register for <strong>maximum 2 programs</strong></li>
                            <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>One program can have <strong>maximum 5 employees</strong></li>
                        </ul>
                    </div>
                    <div class="col-md-6">
                        <ul class="list-unstyled">
                            <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Cannot register for <strong>past programs</strong></li>
                            <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Real-time validation with <strong>AJAX</strong></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script>
        $(document).ready(function() {
            // Load stats
            $.when(
                $.get('api/companies/read.php', {limit: 1}),
                $.get('api/employees/read.php', {limit: 1}),
                $.get('api/programs/read.php', {limit: 1}),
                $.get('api/registrations/read.php', {limit: 1})
            ).done(function(companies, employees, programs, registrations) {
                if (companies[0].success) $('#statCompanies').text(companies[0].data.pagination.total_records);
                if (employees[0].success) $('#statEmployees').text(employees[0].data.pagination.total_records);
                if (programs[0].success) $('#statPrograms').text(programs[0].data.pagination.total_records);
                if (registrations[0].success) $('#statRegistrations').text(registrations[0].data.pagination.total_records);
            });
        });
    </script>
</body>
</html>
