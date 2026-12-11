# Class Management System

A PHP web application to manage **Departments, Courses, Classes and Faculty** for a college. Every table supports **Save, Edit, Delete and List** with search. Built with plain PHP, MySQL, HTML, CSS and JavaScript, with no framework.

![Dashboard](docs/screenshots/dashboard.png)

| Course list | Add course | Phone |
| --- | --- | --- |
| ![Course list](docs/screenshots/course-list.png) | ![Add course form](docs/screenshots/add-course.png) | ![Add class form on a phone](docs/screenshots/mobile.png) |

**Built with:** PHP 8 · MySQL (PDO) · HTML · CSS (grid, flexbox, custom properties) · vanilla JavaScript

## Highlights

- Full CRUD (create, read, update, delete) on four related tables
- Sidebar with a hover dropdown for each table, showing its **Add** and **List** pages
- Dashboard with totals, recent faculty and a courses-per-department chart
- Linked records are protected: a department that still has courses or faculty cannot be deleted
- Checks on both browser and server: required fields, 10-digit mobile number, valid and unique email, semester not above the course's total
- Security: prepared statements, escaped output and a CSRF token on every form
- Works on phones: the sidebar becomes a slide-in menu

## Run it on your computer (step by step)

### 1. Install XAMPP

Download XAMPP with PHP 8.1 or newer from <https://www.apachefriends.org> and install it. It gives you PHP and MySQL together.

### 2. Get the code

```bash
git clone https://github.com/sonam1107/class_management.git
cd class_management
```

Or click **Code → Download ZIP** on GitHub and unzip it.

### 3. Start MySQL

- **Linux:** `sudo /opt/lampp/lampp startmysql`
- **Windows:** open the XAMPP Control Panel and click **Start** next to MySQL.

### 4. Create the database

This creates the `db_cls` database, its four tables and a few sample rows. Run it inside the project folder:

- **Linux:** `/opt/lampp/bin/mysql -u root < db_cls.sql`
- **Windows:** `C:\xampp\mysql\bin\mysql.exe -u root < db_cls.sql`

Or open <http://localhost/phpmyadmin>, click **Import**, choose `db_cls.sql` and click **Go**.

### 5. Start the site

- **Linux:** `/opt/lampp/bin/php -S localhost:8000`
- **Windows:** `C:\xampp\php\php.exe -S localhost:8000`

Keep this terminal open while you use the site. Press Ctrl+C to stop it.

### 6. Open the website

Go to <http://localhost:8000>. Start with **Departments → Add Department**, then add courses, classes and faculty.

**Using XAMPP's Apache instead:** copy the folder into `htdocs` (`/opt/lampp/htdocs` on Linux, `C:\xampp\htdocs` on Windows), start Apache, and open `http://localhost/class_management/`. Copy it again after every change.

**If something goes wrong:**

- *"Database connection failed":* MySQL is not running, or step 4 was skipped.
- *Old design after a change:* press Ctrl+Shift+R to reload without the browser cache.
- *Different MySQL user or password:* change them at the top of `config.php`.

## Database

| Table | Columns | Linked to |
| --- | --- | --- |
| `department` | id, department_name, description, location, status | |
| `course` | id, course_name, duration, no_of_sem, department_id, description, status | department |
| `class` | id, class_name, course_id, semester, section | course |
| `faculty` | id, faculty_name, mobile_no, address, department_id, email, status | department |

Foreign keys stop a record from being deleted while other records still use it.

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

## Folders

```
class_management/
├── db_cls.sql            database, tables and sample data
├── config.php            database connection settings
├── index.php             dashboard (totals, recent faculty, chart)
├── department.php        department add / edit / delete / list
├── course.php            course add / edit / delete / list
├── class.php             class add / edit / delete / list
├── faculty.php           faculty add / edit / delete / list
├── includes/
│   ├── functions.php     helpers: escaping, messages, CSRF, icons
│   ├── header.php        sidebar menu and top bar
│   └── footer.php        delete dialog and page scripts
├── assets/style.css      all styling
└── docs/screenshots/     pictures used in this README
```

## Features

- **Save** adds a new record. **Edit** loads it into the form, and **Update** saves the changes.
- **Delete** asks for confirmation in a dialog first.
- The Add page shows only the form, and the List page shows only the searchable table. A button on each page switches between them.
- Courses and faculty pick their department from a dropdown. Classes pick their course from a dropdown.
- Success and error messages pop up in the corner and fade away.
- Design: dark sidebar, Plus Jakarta Sans font, SVG icons, gradient dashboard cards.

## How a page works

1. The form sends its data to the same page with POST.
2. PHP checks the CSRF token and every field.
3. The record is saved with a prepared statement.
4. The page redirects to the list and shows a success message, so refreshing does not save it twice.
