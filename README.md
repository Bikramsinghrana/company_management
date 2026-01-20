# compamy_management

# Company Management System

A comprehensive web-based application for managing companies, employees, and training programs with advanced registration controls and business rule enforcement.

## 📋 Project Overview

The **Company Management System** is a full-featured CRUD (Create, Read, Update, Delete) application built with **Core PHP** and **MySQL**. This system enables organizations to manage multiple companies, their employees, training programs, and track employee registrations with intelligent validation and business rule enforcement.

> **Note:** This project uses Core PHP with no external frameworks for maximum transparency and educational value.

---

## ✨ Features

### Core Functionality
- **Company Management** - Create, read, update, and delete company records
- **Employee Management** - Manage employees with company associations
- **Training Programs** - Administer training programs with scheduling
- **Registration System** - Track and manage employee program registrations
- **AJAX-Powered Interface** - Dynamic data loading without page refreshes
- **Responsive Design** - Bootstrap-based responsive UI

### Business Rule Enforcement
- ✓ Maximum 2 programs per employee
- ✓ Maximum 5 employees per program
- ✓ Prevents registration for past-dated programs
- ✓ Prevents duplicate registrations
- ✓ Automatic validation on all operations

### API Endpoints
- RESTful API endpoints for all entities (companies, employees, programs, registrations)
- Separate create, read, update, and delete operations
- JSON response format for seamless integration

---

## 🛠 Technologies Used

| Technology | Version | Purpose |
|-----------|---------|---------|
| **PHP** | 7.4+ | Server-side logic and database operations |
| **MySQL** | 5.7+ | Relational database management |
| **jQuery** | 3.x | Client-side AJAX requests and DOM manipulation |
| **Bootstrap** | 4.x/5.x | Responsive UI framework |
| **HTML5/CSS3** | - | Frontend markup and styling |

---

## 📁 Project Structure

```
php_crud_project/
├── api/                          # RESTful API endpoints
│   ├── companies/                # Company API operations
│   │   ├── create.php
│   │   ├── read.php
│   │   ├── update.php
│   │   └── delete.php
│   ├── employees/                # Employee API operations
│   │   ├── create.php
│   │   ├── read.php
│   │   ├── update.php
│   │   └── delete.php
│   ├── programs/                 # Training program API operations
│   │   ├── create.php
│   │   ├── read.php
│   │   ├── update.php
│   │   └── delete.php
│   └── registrations/            # Registration API operations
│       ├── create.php
│       ├── read.php
│       ├── delete.php
│       └── check.php
├── config/                       # Configuration files
│   └── database.php              # Database connection settings
├── includes/                     # Reusable components
│   └── functions.php             # Helper functions
├── assets/                       # Frontend assets
│   ├── css/
│   │   └── style.css             # Custom styling
│   └── js/
│       └── app.js                # Client-side JavaScript
├── companies.php                 # Company management page
├── employees.php                 # Employee management page
├── programs.php                  # Program management page
├── registrations.php             # Registration management page
├── index.php                     # Homepage/Dashboard
├── database.sql                  # Database schema and sample data
└── README                        # Project documentation
```

---

## 🗄 Database Schema

### Tables

#### `companies`
- `id` (INT, Primary Key)
- `name` (VARCHAR)
- `industry` (VARCHAR)
- `location` (VARCHAR)
- `created_at` (TIMESTAMP)

#### `employees`
- `id` (INT, Primary Key)
- `name` (VARCHAR)
- `company_id` (INT, Foreign Key)
- `position` (VARCHAR)
- `email` (VARCHAR)
- `created_at` (TIMESTAMP)

#### `programs`
- `id` (INT, Primary Key)
- `name` (VARCHAR)
- `description` (TEXT)
- `start_date` (DATE)
- `end_date` (DATE)
- `max_participants` (INT)
- `created_at` (TIMESTAMP)

#### `registrations`
- `id` (INT, Primary Key)
- `employee_id` (INT, Foreign Key)
- `program_id` (INT, Foreign Key)
- `registration_date` (TIMESTAMP)
- `status` (VARCHAR) - pending/confirmed/completed

---

## 🚀 Getting Started

### Prerequisites
- Apache web server (or similar)
- PHP 7.4 or higher
- MySQL 5.7 or higher
- XAMPP, LAMP, or WAMP stack (recommended)

### Installation Steps

1. **Clone or Download the Project**
   ```bash
   cd c:\xampp\htdocs\
   # Place the project folder here or clone from repository
   ```

2. **Import Database Schema**
   - Open phpMyAdmin (typically at `http://localhost/phpmyadmin`)
   - Create a new database named `company_management`
   - Import the `database.sql` file to create tables and sample data

3. **Configure Database Connection**
   - Open [config/database.php](config/database.php)
   - Update the following credentials:
     ```php
     $servername = "localhost";
     $username = "root";           // Your MySQL username
     $password = "";               // Your MySQL password
     $database = "company_management";
     ```

4. **Access the Application**
   - Open your web browser
   - Navigate to: `http://localhost/php_crud_project/`

---

## 📖 Usage Guide

### Managing Companies
1. Go to **Companies** page
2. Click **Add Company** to create new company
3. Fill in company details (name, industry, location)
4. **Edit** or **Delete** existing companies as needed

### Managing Employees
1. Navigate to **Employees** page
2. Select a company from dropdown
3. Click **Add Employee** to register new employee
4. Assign position and contact information
5. Manage employee records (edit/delete)

### Creating Training Programs
1. Access **Programs** page
2. Click **Add Program** to create new training
3. Define program details (name, dates, capacity)
4. Set maximum participants (default: 5)
5. Update or remove programs as needed

### Employee Program Registration
1. Go to **Registrations** page
2. Select employee from dropdown
3. Choose training program to register
4. System automatically validates:
   - Employee hasn't already registered for this program
   - Employee hasn't exceeded 2-program limit
   - Program hasn't passed start date
   - Program hasn't reached 5-employee capacity
5. Confirm registration if all checks pass

---

## 🔌 API Reference

### Endpoints Overview

**Companies**
- `GET api/companies/read.php` - Retrieve all companies
- `POST api/companies/create.php` - Create new company
- `POST api/companies/update.php` - Update company
- `POST api/companies/delete.php` - Delete company

**Employees**
- `GET api/employees/read.php?company_id=X` - Get employees by company
- `POST api/employees/create.php` - Create new employee
- `POST api/employees/update.php` - Update employee
- `POST api/employees/delete.php` - Delete employee

**Programs**
- `GET api/programs/read.php` - Retrieve all programs
- `POST api/programs/create.php` - Create new program
- `POST api/programs/update.php` - Update program
- `POST api/programs/delete.php` - Delete program

**Registrations**
- `GET api/registrations/read.php` - Get all registrations
- `GET api/registrations/check.php?employee_id=X&program_id=Y` - Check if registration exists
- `POST api/registrations/create.php` - Create registration
- `POST api/registrations/delete.php` - Delete registration

---

## 🎯 Business Rules Implementation

| Rule | Validation | Error Handling |
|------|-----------|----------------|
| Max 2 programs per employee | Checked on registration creation | Prevents duplicate registration |
| Max 5 employees per program | Count validated before save | Displays capacity exceeded message |
| No past-dated programs | Date comparison with current date | Blocks registration for expired programs |
| No duplicate registrations | Database query for existing records | Prevents multiple registrations for same pair |

---

## 🔒 Security Considerations

- Input validation on all form submissions
- Prepared statements for database queries (when applicable)
- AJAX CSRF protection recommendations
- Database credentials secured in config file
- User input sanitization

---

## 📝 Example Workflow

1. **Create Company**: "Tech Solutions Inc."
2. **Add Employees**: John Smith, Sarah Johnson (associated with Tech Solutions)
3. **Create Program**: "Advanced PHP Development" (Start: 2026-02-15, Capacity: 5)
4. **Register Employee**: John Smith registers for PHP program
5. **Track**: Monitor registrations and program capacity

---

## 🐛 Troubleshooting

| Issue | Solution |
|-------|----------|
| Database connection error | Verify credentials in [config/database.php](config/database.php) and MySQL is running |
| AJAX requests failing | Check browser console for errors; verify API endpoint paths |
| Programs not loading | Ensure database tables are populated; check MySQL connection |
| Registration blocked | Verify business rules aren't violated; check program capacity and dates |

---

## 📧 Support & Contribution

For issues, bug reports, or feature requests, please review the code comments and database schema documentation.

---

## 📄 License

This project is provided as-is for educational purposes.

---

**Last Updated:** January 2026  
**Version:** 1.0.0

Validation

Frontend validation using jQuery

Backend validation using PHP & SQL

Database-level constraints applied