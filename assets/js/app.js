(function($) {
    'use strict';

    const API_BASE = 'api/';
    const DEBOUNCE_DELAY = 300;

    let currentPage = 1;
    let searchTerm = '';
    let isLoading = false;
    let currentModule = '';

    function init() {
        currentModule = $('body').data('module') || 'dashboard';
        bindCommonEvents();
        
        switch(currentModule) {
            case 'companies':
                initCompaniesModule();
                break;
            case 'employees':
                initEmployeesModule();
                break;
            case 'programs':
                initProgramsModule();
                break;
            case 'registrations':
                initRegistrationsModule();
                break;
        }
    }

    function bindCommonEvents() {
        $('#searchInput').on('input', debounce(handleSearch, DEBOUNCE_DELAY));
        $(document).on('click', '.page-link', handlePagination);
    }

    function initCompaniesModule() {
        loadCompanies();
        $('#companyForm').on('submit', handleCompanySubmit);
        $('#companyModal').on('hidden.bs.modal', resetCompanyForm);
        $('#btnAddCompany').on('click', openAddCompanyModal);
        $(document).on('click', '.btn-edit-company', handleEditCompany);
        $(document).on('click', '.btn-delete-company', handleDeleteCompanyClick);
        $('#btnConfirmDelete').on('click', confirmDeleteCompany);
        $('#companyForm input, #companyForm textarea, #companyForm select').on('blur', validateCompanyField);
        $('#companyForm input, #companyForm textarea').on('input', clearFieldError);
    }

    function loadCompanies(page = 1) {
        if (isLoading) return;
        isLoading = true;
        currentPage = page;
        showLoading();

        $.ajax({
            url: `${API_BASE}companies/read.php`,
            method: 'GET',
            data: { page: page, limit: 10, search: searchTerm },
            dataType: 'json'
        })
        .done(function(response) {
            if (response.success) {
                renderCompanies(response.data.companies);
                renderPagination(response.data.pagination);
            } else {
                showToast(response.message, 'error');
            }
        })
        .fail(function() {
            showToast('Failed to load companies', 'error');
        })
        .always(function() {
            isLoading = false;
            hideLoading();
        });
    }

    function renderCompanies(companies) {
        const $tbody = $('#companiesTableBody');
        $tbody.empty();

        if (companies.length === 0) {
            $tbody.html(`
                <tr><td colspan="6">
                    <div class="empty-state">
                        <i class="bi bi-building"></i>
                        <h5>No companies found</h5>
                        <p>Add a new company to get started.</p>
                    </div>
                </td></tr>
            `);
            return;
        }

        companies.forEach(function(company) {
            const statusClass = company.status === 'active' ? 'badge-active' : 'badge-inactive';
            $tbody.append(`
                <tr class="fade-in">
                    <td>${company.id}</td>
                    <td><strong>${escapeHtml(company.name)}</strong></td>
                    <td>${escapeHtml(company.email)}</td>
                    <td>${escapeHtml(company.phone || '-')}</td>
                    <td><span class="badge ${statusClass}">${company.status}</span></td>
                    <td>
                        <div class="action-buttons">
                            <button class="btn btn-outline-primary btn-sm btn-edit-company" data-id="${company.id}" title="Edit">
                                <i class="bi bi-pencil"></i>
                            </button>
                            <button class="btn btn-outline-danger btn-sm btn-delete-company" data-id="${company.id}" data-name="${escapeHtml(company.name)}" title="Delete">
                                <i class="bi bi-trash"></i>
                            </button>
                        </div>
                    </td>
                </tr>
            `);
        });
    }

    function openAddCompanyModal() {
        resetCompanyForm();
        $('#companyModalLabel').text('Add New Company');
        $('#companyModal').modal('show');
    }

    function handleEditCompany() {
        const companyId = $(this).data('id');
        showLoading();

        $.ajax({
            url: `${API_BASE}companies/read.php`,
            method: 'GET',
            data: { id: companyId },
            dataType: 'json'
        })
        .done(function(response) {
            if (response.success) {
                const c = response.data.company;
                $('#companyId').val(c.id);
                $('#companyName').val(c.name);
                $('#companyEmail').val(c.email);
                $('#companyPhone').val(c.phone || '');
                $('#companyAddress').val(c.address || '');
                $('#companyStatus').val(c.status);
                $('#companyModalLabel').text('Edit Company');
                $('#companyModal').modal('show');
            } else {
                showToast(response.message, 'error');
            }
        })
        .fail(function() {
            showToast('Failed to load company data', 'error');
        })
        .always(hideLoading);
    }

    function handleCompanySubmit(e) {
        e.preventDefault();
        if (!validateCompanyForm()) return;

        const formData = {
            id: $('#companyId').val(),
            name: $('#companyName').val().trim(),
            email: $('#companyEmail').val().trim(),
            phone: $('#companyPhone').val().trim(),
            address: $('#companyAddress').val().trim(),
            status: $('#companyStatus').val()
        };

        const isEdit = formData.id !== '';
        const url = isEdit ? `${API_BASE}companies/update.php` : `${API_BASE}companies/create.php`;

        setFormLoading('#companyForm', true);

        $.ajax({
            url: url,
            method: 'POST',
            data: formData,
            dataType: 'json'
        })
        .done(function(response) {
            if (response.success) {
                showToast(response.message, 'success');
                $('#companyModal').modal('hide');
                loadCompanies(isEdit ? currentPage : 1);
            } else {
                if (response.data && response.data.errors) {
                    displayValidationErrors(response.data.errors, 'company');
                } else {
                    showToast(response.message, 'error');
                }
            }
        })
        .fail(function() {
            showToast('Operation failed', 'error');
        })
        .always(function() {
            setFormLoading('#companyForm', false);
        });
    }

    function handleDeleteCompanyClick() {
        $('#deleteItemId').val($(this).data('id'));
        $('#deleteItemName').text($(this).data('name'));
        $('#deleteItemType').val('company');
        $('#deleteModal').modal('show');
    }

    function confirmDeleteCompany() {
        const itemId = $('#deleteItemId').val();
        const itemType = $('#deleteItemType').val();
        
        let url = '';
        if (itemType === 'company') url = `${API_BASE}companies/delete.php`;
        else if (itemType === 'employee') url = `${API_BASE}employees/delete.php`;
        else if (itemType === 'program') url = `${API_BASE}programs/delete.php`;
        else if (itemType === 'registration') url = `${API_BASE}registrations/delete.php`;

        setButtonLoading('#btnConfirmDelete', true);

        $.ajax({
            url: url,
            method: 'POST',
            data: { id: itemId },
            dataType: 'json'
        })
        .done(function(response) {
            if (response.success) {
                showToast(response.message, 'success');
                $('#deleteModal').modal('hide');
                if (currentModule === 'companies') loadCompanies(currentPage);
                else if (currentModule === 'employees') loadEmployees(currentPage);
                else if (currentModule === 'programs') loadPrograms(currentPage);
                else if (currentModule === 'registrations') loadRegistrations(currentPage);
            } else {
                showToast(response.message, 'error');
            }
        })
        .fail(function() {
            showToast('Delete failed', 'error');
        })
        .always(function() {
            setButtonLoading('#btnConfirmDelete', false);
        });
    }

    function resetCompanyForm() {
        $('#companyForm')[0].reset();
        $('#companyId').val('');
        $('#companyForm').find('.is-invalid').removeClass('is-invalid');
    }

    function validateCompanyForm() {
        let isValid = true;
        $('#companyForm').find('input[required], select[required]').each(function() {
            if (!validateCompanyField.call(this)) isValid = false;
        });
        return isValid;
    }

    function validateCompanyField() {
        const $field = $(this);
        const value = $field.val().trim();
        const fieldId = $field.attr('id');
        let error = '';

        if (fieldId === 'companyName' && !value) {
            error = 'Company name is required';
        } else if (fieldId === 'companyEmail') {
            if (!value) error = 'Email is required';
            else if (!isValidEmail(value)) error = 'Please enter a valid email';
        }

        if (error) {
            showFieldError($field, error);
            return false;
        }
        clearFieldError.call(this);
        return true;
    }

    function initEmployeesModule() {
        loadEmployees();
        loadCompaniesForDropdown();
        
        $('#employeeForm').on('submit', handleEmployeeSubmit);
        $('#employeeModal').on('hidden.bs.modal', resetEmployeeForm);
        $('#btnAddEmployee').on('click', openAddEmployeeModal);
        $(document).on('click', '.btn-edit-employee', handleEditEmployee);
        $(document).on('click', '.btn-delete-employee', handleDeleteEmployeeClick);
    }

    function loadEmployees(page = 1) {
        if (isLoading) return;
        isLoading = true;
        currentPage = page;
        showLoading();

        $.ajax({
            url: `${API_BASE}employees/read.php`,
            method: 'GET',
            data: { page: page, limit: 10, search: searchTerm },
            dataType: 'json'
        })
        .done(function(response) {
            if (response.success) {
                renderEmployees(response.data.employees);
                renderPagination(response.data.pagination);
            } else {
                showToast(response.message, 'error');
            }
        })
        .fail(function() {
            showToast('Failed to load employees', 'error');
        })
        .always(function() {
            isLoading = false;
            hideLoading();
        });
    }

    function renderEmployees(employees) {
        const $tbody = $('#employeesTableBody');
        $tbody.empty();

        if (employees.length === 0) {
            $tbody.html(`
                <tr><td colspan="7">
                    <div class="empty-state">
                        <i class="bi bi-people"></i>
                        <h5>No employees found</h5>
                        <p>Add a new employee to get started.</p>
                    </div>
                </td></tr>
            `);
            return;
        }

        employees.forEach(function(emp) {
            const statusClass = emp.status === 'active' ? 'badge-active' : 'badge-inactive';
            $tbody.append(`
                <tr class="fade-in">
                    <td>${emp.id}</td>
                    <td><strong>${escapeHtml(emp.name)}</strong></td>
                    <td>${escapeHtml(emp.email)}</td>
                    <td>${escapeHtml(emp.company_name || '-')}</td>
                    <td>${escapeHtml(emp.position || '-')}</td>
                    <td><span class="badge ${statusClass}">${emp.status}</span></td>
                    <td>
                        <div class="action-buttons">
                            <button class="btn btn-outline-primary btn-sm btn-edit-employee" data-id="${emp.id}" title="Edit">
                                <i class="bi bi-pencil"></i>
                            </button>
                            <button class="btn btn-outline-danger btn-sm btn-delete-employee" data-id="${emp.id}" data-name="${escapeHtml(emp.name)}" title="Delete">
                                <i class="bi bi-trash"></i>
                            </button>
                        </div>
                    </td>
                </tr>
            `);
        });
    }

    function loadCompaniesForDropdown(selectedId = null) {
        $.ajax({
            url: `${API_BASE}companies/read.php`,
            method: 'GET',
            data: { limit: 100, active_only: '1' },
            dataType: 'json'
        })
        .done(function(response) {
            if (response.success) {
                const $select = $('#employeeCompany');
                $select.find('option:not(:first)').remove();
                response.data.companies.forEach(function(c) {
                    $select.append(`<option value="${c.id}" ${selectedId == c.id ? 'selected' : ''}>${escapeHtml(c.name)}</option>`);
                });
            }
        });
    }

    function openAddEmployeeModal() {
        resetEmployeeForm();
        loadCompaniesForDropdown();
        $('#employeeModalLabel').text('Add New Employee');
        $('#employeeModal').modal('show');
    }

    function handleEditEmployee() {
        const employeeId = $(this).data('id');
        showLoading();

        $.ajax({
            url: `${API_BASE}employees/read.php`,
            method: 'GET',
            data: { id: employeeId },
            dataType: 'json'
        })
        .done(function(response) {
            if (response.success) {
                const e = response.data.employee;
                loadCompaniesForDropdown(e.company_id);
                $('#employeeId').val(e.id);
                $('#employeeName').val(e.name);
                $('#employeeEmail').val(e.email);
                $('#employeePhone').val(e.phone || '');
                $('#employeePosition').val(e.position || '');
                $('#employeeStatus').val(e.status);
                $('#employeeModalLabel').text('Edit Employee');
                $('#employeeModal').modal('show');
            } else {
                showToast(response.message, 'error');
            }
        })
        .fail(function() {
            showToast('Failed to load employee data', 'error');
        })
        .always(hideLoading);
    }

    function handleEmployeeSubmit(e) {
        e.preventDefault();

        const formData = {
            id: $('#employeeId').val(),
            company_id: $('#employeeCompany').val(),
            name: $('#employeeName').val().trim(),
            email: $('#employeeEmail').val().trim(),
            phone: $('#employeePhone').val().trim(),
            position: $('#employeePosition').val().trim(),
            status: $('#employeeStatus').val()
        };

        if (!formData.name || !formData.email || !formData.company_id) {
            showToast('Please fill all required fields', 'error');
            return;
        }

        const isEdit = formData.id !== '';
        const url = isEdit ? `${API_BASE}employees/update.php` : `${API_BASE}employees/create.php`;

        setFormLoading('#employeeForm', true);

        $.ajax({
            url: url,
            method: 'POST',
            data: formData,
            dataType: 'json'
        })
        .done(function(response) {
            if (response.success) {
                showToast(response.message, 'success');
                $('#employeeModal').modal('hide');
                loadEmployees(isEdit ? currentPage : 1);
            } else {
                if (response.data && response.data.errors) {
                    displayValidationErrors(response.data.errors, 'employee');
                } else {
                    showToast(response.message, 'error');
                }
            }
        })
        .fail(function() {
            showToast('Operation failed', 'error');
        })
        .always(function() {
            setFormLoading('#employeeForm', false);
        });
    }

    function handleDeleteEmployeeClick() {
        $('#deleteItemId').val($(this).data('id'));
        $('#deleteItemName').text($(this).data('name'));
        $('#deleteItemType').val('employee');
        $('#deleteModal').modal('show');
    }

    function resetEmployeeForm() {
        $('#employeeForm')[0].reset();
        $('#employeeId').val('');
        $('#employeeForm').find('.is-invalid').removeClass('is-invalid');
    }

    function initProgramsModule() {
        loadPrograms();
        
        $('#programForm').on('submit', handleProgramSubmit);
        $('#programModal').on('hidden.bs.modal', resetProgramForm);
        $('#btnAddProgram').on('click', openAddProgramModal);
        $(document).on('click', '.btn-edit-program', handleEditProgram);
        $(document).on('click', '.btn-delete-program', handleDeleteProgramClick);
    }

    function loadPrograms(page = 1) {
        if (isLoading) return;
        isLoading = true;
        currentPage = page;
        showLoading();

        $.ajax({
            url: `${API_BASE}programs/read.php`,
            method: 'GET',
            data: { page: page, limit: 10, search: searchTerm },
            dataType: 'json'
        })
        .done(function(response) {
            if (response.success) {
                renderPrograms(response.data.programs);
                renderPagination(response.data.pagination);
            } else {
                showToast(response.message, 'error');
            }
        })
        .fail(function() {
            showToast('Failed to load programs', 'error');
        })
        .always(function() {
            isLoading = false;
            hideLoading();
        });
    }

    function renderPrograms(programs) {
        const $tbody = $('#programsTableBody');
        $tbody.empty();

        if (programs.length === 0) {
            $tbody.html(`
                <tr><td colspan="6">
                    <div class="empty-state">
                        <i class="bi bi-calendar-event"></i>
                        <h5>No programs found</h5>
                        <p>Add a new training program to get started.</p>
                    </div>
                </td></tr>
            `);
            return;
        }

        programs.forEach(function(prog) {
            let dateStatus = '';
            let dateClass = '';
            if (prog.is_past) {
                dateStatus = '<span class="badge badge-past ms-1">Past</span>';
                dateClass = 'text-muted';
            } else {
                dateStatus = '<span class="badge badge-upcoming ms-1">Upcoming</span>';
            }

            let capacityClass = '';
            if (prog.slots_available <= 0) capacityClass = 'text-danger fw-bold';
            else if (prog.slots_available <= 2) capacityClass = 'text-warning';

            $tbody.append(`
                <tr class="fade-in">
                    <td>${prog.id}</td>
                    <td><strong>${escapeHtml(prog.name)}</strong></td>
                    <td class="${dateClass}">${formatDate(prog.start_date)} - ${formatDate(prog.end_date)} ${dateStatus}</td>
                    <td class="${capacityClass}">${prog.registered_count}/${prog.max_participants}</td>
                    <td><span class="badge ${prog.status === 'active' ? 'badge-active' : 'badge-inactive'}">${prog.status}</span></td>
                    <td>
                        <div class="action-buttons">
                            <button class="btn btn-outline-primary btn-sm btn-edit-program" data-id="${prog.id}" title="Edit">
                                <i class="bi bi-pencil"></i>
                            </button>
                            <button class="btn btn-outline-danger btn-sm btn-delete-program" data-id="${prog.id}" data-name="${escapeHtml(prog.name)}" title="Delete">
                                <i class="bi bi-trash"></i>
                            </button>
                        </div>
                    </td>
                </tr>
            `);
        });
    }

    function openAddProgramModal() {
        resetProgramForm();
        $('#programModalLabel').text('Add New Program');
        $('#programModal').modal('show');
    }

    function handleEditProgram() {
        const programId = $(this).data('id');
        showLoading();

        $.ajax({
            url: `${API_BASE}programs/read.php`,
            method: 'GET',
            data: { id: programId },
            dataType: 'json'
        })
        .done(function(response) {
            if (response.success) {
                const p = response.data.program;
                $('#programId').val(p.id);
                $('#programName').val(p.name);
                $('#programDescription').val(p.description || '');
                $('#programStartDate').val(p.start_date);
                $('#programEndDate').val(p.end_date);
                $('#programMaxParticipants').val(p.max_participants);
                $('#programStatus').val(p.status);
                $('#programModalLabel').text('Edit Program');
                $('#programModal').modal('show');
            } else {
                showToast(response.message, 'error');
            }
        })
        .fail(function() {
            showToast('Failed to load program data', 'error');
        })
        .always(hideLoading);
    }

    function handleProgramSubmit(e) {
        e.preventDefault();

        const formData = {
            id: $('#programId').val(),
            name: $('#programName').val().trim(),
            description: $('#programDescription').val().trim(),
            start_date: $('#programStartDate').val(),
            end_date: $('#programEndDate').val(),
            max_participants: $('#programMaxParticipants').val(),
            status: $('#programStatus').val()
        };

        if (!formData.name || !formData.start_date || !formData.end_date) {
            showToast('Please fill all required fields', 'error');
            return;
        }

        const isEdit = formData.id !== '';
        const url = isEdit ? `${API_BASE}programs/update.php` : `${API_BASE}programs/create.php`;

        setFormLoading('#programForm', true);

        $.ajax({
            url: url,
            method: 'POST',
            data: formData,
            dataType: 'json'
        })
        .done(function(response) {
            if (response.success) {
                showToast(response.message, 'success');
                $('#programModal').modal('hide');
                loadPrograms(isEdit ? currentPage : 1);
            } else {
                if (response.data && response.data.errors) {
                    displayValidationErrors(response.data.errors, 'program');
                } else {
                    showToast(response.message, 'error');
                }
            }
        })
        .fail(function() {
            showToast('Operation failed', 'error');
        })
        .always(function() {
            setFormLoading('#programForm', false);
        });
    }

    function handleDeleteProgramClick() {
        $('#deleteItemId').val($(this).data('id'));
        $('#deleteItemName').text($(this).data('name'));
        $('#deleteItemType').val('program');
        $('#deleteModal').modal('show');
    }

    function resetProgramForm() {
        $('#programForm')[0].reset();
        $('#programId').val('');
        $('#programMaxParticipants').val('5');
        $('#programForm').find('.is-invalid').removeClass('is-invalid');
    }

    function initRegistrationsModule() {
        loadRegistrations();
        loadCompaniesForRegistration();
        loadProgramsForRegistration();
        
        $('#regCompany').on('change', handleCompanyChange);
        $('#regEmployee, #regProgram').on('change', checkRegistrationStatus);
        $('#registrationForm').on('submit', handleRegistrationSubmit);
        $(document).on('click', '.btn-cancel-registration', handleCancelRegistration);
    }

    function loadRegistrations(page = 1) {
        if (isLoading) return;
        isLoading = true;
        currentPage = page;
        showLoading();

        $.ajax({
            url: `${API_BASE}registrations/read.php`,
            method: 'GET',
            data: { page: page, limit: 10, search: searchTerm },
            dataType: 'json'
        })
        .done(function(response) {
            if (response.success) {
                renderRegistrations(response.data.registrations);
                renderPagination(response.data.pagination);
            } else {
                showToast(response.message, 'error');
            }
        })
        .fail(function() {
            showToast('Failed to load registrations', 'error');
        })
        .always(function() {
            isLoading = false;
            hideLoading();
        });
    }

    function renderRegistrations(registrations) {
        const $tbody = $('#registrationsTableBody');
        $tbody.empty();

        if (registrations.length === 0) {
            $tbody.html(`
                <tr><td colspan="6">
                    <div class="empty-state">
                        <i class="bi bi-clipboard-check"></i>
                        <h5>No registrations found</h5>
                        <p>Register employees for training programs.</p>
                    </div>
                </td></tr>
            `);
            return;
        }

        registrations.forEach(function(reg) {
            $tbody.append(`
                <tr class="fade-in">
                    <td>${reg.id}</td>
                    <td><strong>${escapeHtml(reg.employee_name)}</strong><br><small class="text-muted">${escapeHtml(reg.company_name)}</small></td>
                    <td><strong>${escapeHtml(reg.program_name)}</strong><br><small class="text-muted">${formatDate(reg.start_date)} - ${formatDate(reg.end_date)}</small></td>
                    <td>${formatDateTime(reg.registration_date)}</td>
                    <td><span class="badge badge-${reg.status}">${reg.status}</span></td>
                    <td>
                        <button class="btn btn-outline-danger btn-sm btn-cancel-registration" data-id="${reg.id}" title="Cancel Registration">
                            <i class="bi bi-x-circle"></i> Cancel
                        </button>
                    </td>
                </tr>
            `);
        });
    }

    function loadCompaniesForRegistration() {
        $.ajax({
            url: `${API_BASE}companies/read.php`,
            method: 'GET',
            data: { limit: 100, active_only: '1' },
            dataType: 'json'
        })
        .done(function(response) {
            if (response.success) {
                const $select = $('#regCompany');
                $select.find('option:not(:first)').remove();
                response.data.companies.forEach(function(c) {
                    $select.append(`<option value="${c.id}">${escapeHtml(c.name)}</option>`);
                });
            }
        });
    }

    function loadProgramsForRegistration() {
        $.ajax({
            url: `${API_BASE}programs/read.php`,
            method: 'GET',
            data: { limit: 100, active_only: '1' },
            dataType: 'json'
        })
        .done(function(response) {
            if (response.success) {
                const $select = $('#regProgram');
                $select.find('option:not(:first)').remove();
                response.data.programs.forEach(function(p) {
                    let extra = '';
                    if (p.is_past) {
                        extra = ' [PAST - Cannot Register]';
                    } else if (p.slots_available <= 0) {
                        extra = ' [FULL]';
                    } else {
                        extra = ` [${p.slots_available} slots available]`;
                    }
                    const disabled = p.is_past || p.slots_available <= 0 ? 'disabled' : '';
                    $select.append(`<option value="${p.id}" data-is-past="${p.is_past}" data-slots="${p.slots_available}" ${disabled}>${escapeHtml(p.name)}${extra}</option>`);
                });
            }
        });
    }

    function handleCompanyChange() {
        const companyId = $(this).val();
        const $employeeSelect = $('#regEmployee');
        
        $employeeSelect.find('option:not(:first)').remove();
        $employeeSelect.prop('disabled', true);
        clearRegistrationStatus();
        
        if (!companyId) return;
        
        $.ajax({
            url: `${API_BASE}employees/read.php`,
            method: 'GET',
            data: { company_id: companyId, active_only: '1' },
            dataType: 'json'
        })
        .done(function(response) {
            if (response.success && response.data.employees.length > 0) {
                response.data.employees.forEach(function(emp) {
                    $employeeSelect.append(`<option value="${emp.id}">${escapeHtml(emp.name)} (${escapeHtml(emp.position || 'N/A')})</option>`);
                });
                $employeeSelect.prop('disabled', false);
            } else {
                $employeeSelect.append('<option value="" disabled>No employees found for this company</option>');
            }
        })
        .fail(function() {
            showToast('Failed to load employees', 'error');
        });
    }

    function checkRegistrationStatus() {
        const employeeId = $('#regEmployee').val();
        const programId = $('#regProgram').val();
        
        if (!employeeId || !programId) {
            clearRegistrationStatus();
            return;
        }
        
        $.ajax({
            url: `${API_BASE}registrations/check.php`,
            method: 'GET',
            data: { employee_id: employeeId, program_id: programId },
            dataType: 'json'
        })
        .done(function(response) {
            if (response.success) {
                displayRegistrationStatus(response.data);
            }
        })
        .fail(function() {
            showToast('Failed to check registration status', 'error');
        });
    }

    function displayRegistrationStatus(data) {
        const $statusDiv = $('#registrationStatus');
        const $submitBtn = $('#btnRegister');
        
        $statusDiv.empty().show();
        
        let html = '';
        let statusClass = 'status-ok';
        
        if (data.errors && data.errors.length > 0) {
            statusClass = 'status-error';
            html += '<div class="alert-error-box mb-2">';
            html += '<strong><i class="bi bi-exclamation-triangle me-1"></i>Cannot Register:</strong><ul class="mb-0 mt-1">';
            data.errors.forEach(function(err) {
                html += `<li>${escapeHtml(err)}</li>`;
            });
            html += '</ul></div>';
        }
        
        if (data.warnings && data.warnings.length > 0) {
            if (statusClass !== 'status-error') statusClass = 'status-warning';
            html += '<div class="alert-warning-box mb-2">';
            html += '<strong><i class="bi bi-info-circle me-1"></i>Notice:</strong><ul class="mb-0 mt-1">';
            data.warnings.forEach(function(warn) {
                html += `<li>${escapeHtml(warn)}</li>`;
            });
            html += '</ul></div>';
        }
        
        if (data.can_register) {
            html += '<div class="alert-info-box">';
            html += '<i class="bi bi-check-circle me-1"></i>Ready to register! Click the button below.';
            html += '</div>';
        }
        
        $statusDiv.html(`<div class="selection-status ${statusClass}">${html}</div>`);
        $submitBtn.prop('disabled', !data.can_register);
    }

    function clearRegistrationStatus() {
        $('#registrationStatus').empty().hide();
        $('#btnRegister').prop('disabled', true);
    }

    function handleRegistrationSubmit(e) {
        e.preventDefault();
        
        const employeeId = $('#regEmployee').val();
        const programId = $('#regProgram').val();
        
        if (!employeeId || !programId) {
            showToast('Please select both employee and program', 'error');
            return;
        }
        
        setButtonLoading('#btnRegister', true);
        
        $.ajax({
            url: `${API_BASE}registrations/create.php`,
            method: 'POST',
            data: { employee_id: employeeId, program_id: programId },
            dataType: 'json'
        })
        .done(function(response) {
            if (response.success) {
                showToast(response.message, 'success');
                $('#registrationForm')[0].reset();
                $('#regEmployee').prop('disabled', true).find('option:not(:first)').remove();
                clearRegistrationStatus();
                loadRegistrations(1);
                loadProgramsForRegistration();
            } else {
                showToast(response.message, 'error');
            }
        })
        .fail(function() {
            showToast('Registration failed', 'error');
        })
        .always(function() {
            setButtonLoading('#btnRegister', false);
        });
    }

    function handleCancelRegistration() {
        const regId = $(this).data('id');
        
        if (!confirm('Are you sure you want to cancel this registration?')) return;
        
        $.ajax({
            url: `${API_BASE}registrations/delete.php`,
            method: 'POST',
            data: { id: regId },
            dataType: 'json'
        })
        .done(function(response) {
            if (response.success) {
                showToast(response.message, 'success');
                loadRegistrations(currentPage);
                loadProgramsForRegistration();
            } else {
                showToast(response.message, 'error');
            }
        })
        .fail(function() {
            showToast('Failed to cancel registration', 'error');
        });
    }

    function handleSearch() {
        searchTerm = $(this).val().trim();
        if (currentModule === 'companies') loadCompanies(1);
        else if (currentModule === 'employees') loadEmployees(1);
        else if (currentModule === 'programs') loadPrograms(1);
        else if (currentModule === 'registrations') loadRegistrations(1);
    }

    function handlePagination(e) {
        e.preventDefault();
        const $this = $(this);
        if ($this.parent().hasClass('disabled') || $this.parent().hasClass('active')) return;
        
        const page = parseInt($this.data('page'));
        if (!isNaN(page) && page > 0) {
            if (currentModule === 'companies') loadCompanies(page);
            else if (currentModule === 'employees') loadEmployees(page);
            else if (currentModule === 'programs') loadPrograms(page);
            else if (currentModule === 'registrations') loadRegistrations(page);
        }
    }

    function renderPagination(pagination) {
        const $pagination = $('#pagination');
        $pagination.empty();
        if (pagination.total_pages <= 1) return;

        $pagination.append(`
            <li class="page-item ${pagination.current_page === 1 ? 'disabled' : ''}">
                <a class="page-link" href="#" data-page="${pagination.current_page - 1}"><i class="bi bi-chevron-left"></i></a>
            </li>
        `);

        const startPage = Math.max(1, pagination.current_page - 2);
        const endPage = Math.min(pagination.total_pages, pagination.current_page + 2);

        for (let i = startPage; i <= endPage; i++) {
            $pagination.append(`
                <li class="page-item ${i === pagination.current_page ? 'active' : ''}">
                    <a class="page-link" href="#" data-page="${i}">${i}</a>
                </li>
            `);
        }

        $pagination.append(`
            <li class="page-item ${pagination.current_page === pagination.total_pages ? 'disabled' : ''}">
                <a class="page-link" href="#" data-page="${pagination.current_page + 1}"><i class="bi bi-chevron-right"></i></a>
            </li>
        `);
    }

    function showFieldError($field, message) {
        $field.addClass('is-invalid');
        $field.siblings('.invalid-feedback').text(message);
    }

    function clearFieldError() {
        $(this).removeClass('is-invalid');
        $(this).siblings('.invalid-feedback').text('');
    }

    function displayValidationErrors(errors, prefix) {
        Object.keys(errors).forEach(function(field) {
            const $field = $(`#${prefix}${capitalizeFirst(field)}`);
            if ($field.length) showFieldError($field, errors[field]);
        });
    }

    function setFormLoading(formSelector, loading) {
        const $form = $(formSelector);
        const $btn = $form.find('button[type="submit"]');
        if (loading) {
            $btn.prop('disabled', true).data('original-text', $btn.html()).html('<span class="spinner-border spinner-border-sm me-1"></span> Saving...');
            $form.find('input, textarea, select').prop('disabled', true);
        } else {
            $btn.prop('disabled', false).html($btn.data('original-text') || 'Save');
            $form.find('input, textarea, select').prop('disabled', false);
        }
    }

    function setButtonLoading(btnSelector, loading) {
        const $btn = $(btnSelector);
        if (loading) {
            $btn.prop('disabled', true).data('original-text', $btn.html()).html('<span class="spinner-border spinner-border-sm me-1"></span> Processing...');
        } else {
            $btn.prop('disabled', false).html($btn.data('original-text') || 'Submit');
        }
    }

    function showLoading() {
        if ($('#loadingOverlay').length === 0) {
            $('body').append('<div id="loadingOverlay" class="spinner-overlay"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div></div>');
        }
        $('#loadingOverlay').show();
    }

    function hideLoading() {
        $('#loadingOverlay').hide();
    }

    function showToast(message, type = 'success') {
        const toastClass = type === 'success' ? 'toast-success' : (type === 'warning' ? 'toast-warning' : 'toast-error');
        const icon = type === 'success' ? 'bi-check-circle' : (type === 'warning' ? 'bi-exclamation-triangle' : 'bi-exclamation-circle');
        
        const toastHtml = `
            <div class="toast ${toastClass} fade-in" role="alert">
                <div class="toast-body d-flex align-items-center">
                    <i class="bi ${icon} me-2"></i>
                    <span>${escapeHtml(message)}</span>
                    <button type="button" class="btn-close btn-close-white ms-auto" data-bs-dismiss="toast"></button>
                </div>
            </div>
        `;
        
        let $container = $('.toast-container');
        if ($container.length === 0) {
            $container = $('<div class="toast-container"></div>').appendTo('body');
        }
        
        const $toast = $(toastHtml).appendTo($container);
        const toast = new bootstrap.Toast($toast[0], { delay: 4000 });
        toast.show();
        $toast.on('hidden.bs.toast', function() { $(this).remove(); });
    }

    function isValidEmail(email) {
        return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
    }

    function escapeHtml(text) {
        if (!text) return '';
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    function formatDate(dateStr) {
        if (!dateStr) return '-';
        const date = new Date(dateStr);
        return date.toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' });
    }

    function formatDateTime(dateStr) {
        if (!dateStr) return '-';
        const date = new Date(dateStr);
        return date.toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' });
    }

    function capitalizeFirst(str) {
        return str.charAt(0).toUpperCase() + str.slice(1);
    }

    function debounce(func, wait) {
        let timeout;
        return function(...args) {
            clearTimeout(timeout);
            timeout = setTimeout(() => func.apply(this, args), wait);
        };
    }

    $(document).ready(init);

})(jQuery);
