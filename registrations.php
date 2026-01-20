<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrations - Training System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body data-module="registrations">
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
                    <li class="nav-item"><a class="nav-link" href="index.php"><i class="bi bi-house me-1"></i>Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link" href="companies.php"><i class="bi bi-building me-1"></i>Companies</a></li>
                    <li class="nav-item"><a class="nav-link" href="employees.php"><i class="bi bi-people me-1"></i>Employees</a></li>
                    <li class="nav-item"><a class="nav-link" href="programs.php"><i class="bi bi-calendar-event me-1"></i>Programs</a></li>
                    <li class="nav-item"><a class="nav-link active" href="registrations.php"><i class="bi bi-clipboard-check me-1"></i>Registrations</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="main-container">
        <div class="page-header">
            <h1><i class="bi bi-clipboard-check me-2"></i>Program Registrations</h1>
            <p>Register employees for training programs</p>
        </div>

        <div class="row">
            <!-- Registration Form -->
            <div class="col-lg-4 mb-4">
                <div class="card">
                    <div class="card-header">
                        <i class="bi bi-plus-circle me-1"></i>New Registration
                    </div>
                    <div class="card-body">
                        <form id="registrationForm">
                            <!-- Step 1: Select Company -->
                            <div class="mb-3">
                                <label for="regCompany" class="form-label required">1. Select Company</label>
                                <select class="form-select" id="regCompany" name="company_id" required>
                                    <option value="">-- Select Company --</option>
                                </select>
                                <small class="text-muted">Select a company to load its employees</small>
                            </div>

                            <!-- Step 2: Select Employee (loaded via AJAX) -->
                            <div class="mb-3">
                                <label for="regEmployee" class="form-label required">2. Select Employee</label>
                                <select class="form-select" id="regEmployee" name="employee_id" required disabled>
                                    <option value="">-- Select Employee --</option>
                                </select>
                                <small class="text-muted">Employees are loaded based on company selection</small>
                            </div>

                            <!-- Step 3: Select Program -->
                            <div class="mb-3">
                                <label for="regProgram" class="form-label required">3. Select Program</label>
                                <select class="form-select" id="regProgram" name="program_id" required>
                                    <option value="">-- Select Program --</option>
                                </select>
                                <small class="text-muted">Past programs and full programs are disabled</small>
                            </div>

                            <!-- Registration Status (shown via AJAX) -->
                            <div id="registrationStatus" style="display: none;"></div>

                            <!-- Submit Button -->
                            <button type="submit" class="btn btn-success w-100" id="btnRegister" disabled>
                                <i class="bi bi-check-circle me-1"></i>Register Employee
                            </button>
                        </form>

                        <!-- Business Rules Info -->
                        <div class="alert-info-box mt-3">
                            <strong><i class="bi bi-info-circle me-1"></i>Business Rules:</strong>
                            <ul class="mb-0 mt-2 small">
                                <li>Max <strong>2 programs</strong> per employee</li>
                                <li>Max <strong>5 employees</strong> per program</li>
                                <li><strong>Past programs</strong> are disabled</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Registrations List -->
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <span><i class="bi bi-list-ul me-1"></i>Current Registrations</span>
                        <div class="search-box">
                            <i class="bi bi-search search-icon"></i>
                            <input type="text" id="searchInput" class="form-control" placeholder="Search registrations..." autocomplete="off">
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th width="50">ID</th>
                                        <th>Employee / Company</th>
                                        <th>Program / Dates</th>
                                        <th>Registered On</th>
                                        <th width="80">Status</th>
                                        <th width="100">Action</th>
                                    </tr>
                                </thead>
                                <tbody id="registrationsTableBody">
                                    <tr><td colspan="6" class="text-center py-4"><div class="spinner-border text-primary"></div></td></tr>
                                </tbody>
                            </table>
                        </div>
                        <div class="d-flex justify-content-center p-3">
                            <nav><ul class="pagination" id="pagination"></ul></nav>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="assets/js/app.js"></script>
</body>
</html>
