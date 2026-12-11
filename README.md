# Class Management System (PHP + MySQL)

A small PHP web application to manage **Departments, Courses, Classes and Faculty**.
Every table supports **Save, Edit, Delete and List** (with search).

## Requirements covered

| # | Requirement | Where |
|---|-------------|-------|
| 1 | Database `db_cls` | `db_cls.sql` |
| 2.1 | `department` (id, department_name, description, location, status) | `db_cls.sql` |
| 2.2 | `course` (id, course_name, duration, no_of_sem, department_id, description, status) | `db_cls.sql` |
| 2.3 | `class` (id, class_name, course_id, semester, section) | `db_cls.sql` |
| 2.4 | `faculty` (id, faculty_name, mobile_no, address, department_id, email, status) | `db_cls.sql` |
| 3 | PHP pages with HTML + CSS | `assets/style.css`, `includes/header.php`, `includes/footer.php` |
| 3.1 | Save / Edit / Delete / List on department | `department.php` |
| 3.2 | Save / Edit / Delete / List on course | `course.php` |
| 3.3 | Save / Edit / Delete / List on class | `class.php` |
| 3.4 | Save / Edit / Delete / List on faculty | `faculty.php` |

## Folder structure

```
class_management/
├── db_cls.sql            database + tables + sample data
├── config.php            database connection settings
├── index.php             dashboard (totals, recent faculty, chart)
├── department.php        department CRUD
├── course.php            course CRUD
├── class.php             class CRUD
├── faculty.php           faculty CRUD
├── includes/
│   ├── functions.php     helpers (escaping, flash messages, CSRF)
│   ├── header.php        top navigation
│   └── footer.php
└── assets/style.css      all styling
```

## How to run with XAMPP

1. Copy the `class_management` folder into XAMPP's web folder:
   - Linux: `/opt/lampp/htdocs/`
   - Windows: `C:\xampp\htdocs\`
2. Start **Apache** and **MySQL** from the XAMPP control panel.
3. Open `http://localhost/phpmyadmin`, click **Import**, choose `db_cls.sql`, and click **Go**.
   Or from a terminal:
   ```bash
   /opt/lampp/bin/mysql -u root < db_cls.sql
   ```
4. Open `http://localhost/class_management/` in the browser.

If your MySQL user or password is not `root` with an empty password, edit the values at the top of `config.php`.

## How to run with PHP's built-in server

```bash
mysql -u root -p < db_cls.sql
php -S localhost:8000
```

Then open `http://localhost:8000`.

## Features

- Left sidebar navigation. Each table has its own **Add** link (for example "Add Course") and **List** link (for example "Course List").
- Add view shows only the form. List view shows only the searchable table. Each page also has a button to switch between the two.
- Modern design: dark sidebar, Plus Jakarta Sans font, icons, gradient dashboard cards, toast messages and a styled delete-confirmation dialog.
- Dashboard with totals, recent faculty and a courses-per-department chart.
- Works on mobile: the sidebar becomes a slide-in menu.
- **Save** adds a new record. **Edit** loads the record into the form, and **Update** saves the changes.
- **Delete** asks for confirmation in a dialog first.
- Courses and faculty pick their department from a dropdown. Classes pick their course from a dropdown.
- Records that are still in use cannot be deleted. For example, a department with courses or faculty shows a clear message instead of an error.
- Form validation on both browser and server: required fields, 10-digit mobile number, valid email, unique email and department name, and semester not above the course's semester count.
- Security: PDO prepared statements against SQL injection, escaped output against XSS, and CSRF tokens on every form.
