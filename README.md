
# Employee Management System

A web-based Employee Management System built using Core PHP and MySQL. This application provides a simple and secure way to manage employee records through a dashboard with CRUD operations, search, designation filtering, pagination and CSV export.

## Features

### 1. User Authentication
- User registration and login.
- Secure password hashing using PHP.
- Session-based authentication.
- Logout functionality.
- Protected dashboard access.

### 2. Employee Management (CRUD)
- Add new employee records.
- View employee details.
- Update employee information.
- Delete employee records with confirmation.
- Manage employee name, phone, designation and salary.

### 3. Dashboard
- Total employee count.
- Total salary calculation.
- Total number of designations.
- Organized employee records table.

### 4. Search and Filtering
- Search employees by name.
- Search by phone number.
- Search by designation.
- Filter employees by designation.
- Reset search and filter options.

### 5. Pagination
- Display five employee records per page.
- Previous and next page navigation.
- Numbered pagination.
- Preserve search and filter selections while navigating pages.

### 6. CSV Export
- Download employee records in CSV format.
- Export all matching records, including records across multiple pages.
- Preserve active search and designation filters.
- UTF-8 BOM support for Excel compatibility.

### 7. Security and Validation
- Prepared SQL statements to help prevent SQL injection.
- Password hashing and verification.
- CSRF token validation for protected form submissions.
- Server-side input validation.
- HTML output escaping to reduce XSS risks.
- Session-based page protection.
- CSV formula injection mitigation.

## Technologies Used

- **Backend:** Core PHP
- **Database:** MySQL
- **Frontend:** HTML5, CSS3, Bootstrap 5, JavaScript
- **Development Environment:** XAMPP
- **Version Control:** Git and GitHub

## Project Structure

```text
PHP_CRUD_SESSION/
│
├── db.php
├── register.php
├── login.php
├── logout.php
├── home.php
├── edit.php
├── delete.php
├── export.php
├── README.md
└── sessionmodule_test.sql
```

## Installation and Setup

### Prerequisites

- XAMPP
- PHP
- MySQL
- Web browser

### Step 1: Clone the Repository

```bash
git clone YOUR_GITHUB_REPOSITORY_URL
```

Alternatively, download and extract the project ZIP file.

### Step 2: Move the Project

Place the project folder inside the XAMPP `htdocs` directory.

```text
C:\xampp\htdocs\PHP_CRUD_SESSION
```

### Step 3: Start XAMPP

Open XAMPP Control Panel and start:

- Apache
- MySQL

### Step 4: Create the Database

1. Open phpMyAdmin:

```text
http://localhost/phpmyadmin
```

2. Create a database named:

```text
sessionmodule_test
```

3. Select the database.
4. Click the Import tab.
5. Choose `sessionmodule_test.sql`.
6. Click Import.

### Step 5: Configure Database Connection

Open `db.php` and configure your database credentials if required.

```php
$servername = "localhost";
$username = "root";
$password = "";
$db_name = "sessionmodule_test";
```

### Step 6: Run the Application

Open the following URL in your browser:

```text
http://localhost/PHP_CRUD_SESSION/
```

Register a new account and log in to access the Employee Management Dashboard.

## Database Structure

**Database Name:** `sessionmodule_test`

### Table: emp

Stores registered user account information.

- name
- phone
- email
- password

### Table: sal

Stores employee records.

- id
- name
- phone
- designation
- salary

The SQL file included in this repository provides the database structure and any included sample records.

## Screenshots


## Screenshots

### Registration Page
![Registration](screenshots/Registration.png)

### Login Page
![Login](screenshots/Login.png)

### Employee Dashboard
![Employee Dashboard](screenshots/Employee Dashboard.png)

### Add Employee
![Add Employee](screenshots/Add Employee.png)

### Search Employee
![Search Employee](screenshots/Search Employee.png)

### Edit Employee
![Edit Employee](screenshots/Edit Employee.png)

### CSV Export
![CSV Export](screenshots/CSV.png)


## Future Improvements

- Employee profile management.
- Advanced reporting and analytics.
- Role-based access control.
- Additional dashboard enhancements.

## Author

**Anish Chavan**

GitHub: https://github.com/Anish0712

LinkedIn: https://linkedin.com/in/anishchavan07
