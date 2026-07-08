# LibraryHub - System Documentation

## 1. Problem Background

Schools, colleges, and community libraries still rely on paper registers or spreadsheets to track books, members, loans, and fines. This leads to:

- Lost records of borrowed books
- Late returns not tracked
- No member borrowing history
- No quick way to know book availability
- Difficulty generating monthly or yearly reports
- No role-based access control over sensitive data
- No audit trail of who performed which action

## 2. Objectives

LibraryHub digitizes library operations by allowing:

- Members to register, browse, reserve books, and view their loan/fine history
- Librarians to manage books, categories, loans, reservations, and fines
- Admins to manage librarians and members, view reports, and audit logs
- All sensitive data to be encrypted before storage
- Secure authentication, role-based access, and audit logging

## 3. Technology Stack

| Layer | Technology |
|-------|------------|
| Frontend | HTML5, CSS3, Font Awesome 6, vanilla JavaScript |
| Backend | Core PHP 8+ with Object-Oriented Programming |
| Database | MySQL with PDO |
| Web Server | Apache (XAMPP locally, AWS Lightsail/EC2 LAMP for production) |
| Security | Password hashing, prepared statements, CSRF tokens, AES-256-GCM encryption, output escaping, secure sessions |

No frameworks such as Laravel, CodeIgniter, Symfony, Yii, or CakePHP are used.

---

## 4. Application Architecture

### 4.1 Folder Structure

```
libraryhub/
├── index.php                 # Public landing page (root entry point)
├── public/                   # Application pages accessible through the browser
│   ├── index.php             # Landing copy (kept for compatibility)
│   ├── login.php
│   ├── logout.php
│   ├── dashboard.php
│   ├── migrate.php           # Visual migration runner
│   ├── admin/                # Admin-only pages
│   ├── librarian/            # Admin/Librarian pages
│   └── member/               # Member-only pages
├── classes/                  # Core PHP classes (OOP layer)
├── includes/                 # Shared templates and helper functions
├── config/                   # Configuration and environment files
├── migrations/               # Versioned SQL migration files
├── docs/                     # Documentation and SQL seed files
└── uploads/                  # File uploads (if enabled)
```

### 4.2 Request Flow

1. The browser requests a page (e.g. `http://localhost/fufu-project/libraryhub/public/login.php`).
2. The page includes `includes/init.php` which:
   - Loads the configuration from `config/.env`
   - Registers all model classes
   - Starts the secure session
   - Retrieves any flash messages
3. The page performs its business logic, validates input, and calls model classes.
4. Output is rendered inside `includes/header.php` and `includes/footer.php`.
5. `baseUrl()` builds URLs using `APP_URL` from `.env`, so links remain correct if the project path changes.

---

## 5. Database Design (3NF)

### 5.1 Tables

| Table | Purpose |
|-------|---------|
| `roles` | User role definitions (admin, librarian, member) |
| `users` | Shared authentication data |
| `members` | Encrypted member profiles |
| `librarians` | Encrypted librarian and admin profiles |
| `categories` | Book categories |
| `books` | Book details with encrypted title, author, publisher |
| `loans` | Book borrowing records |
| `reservations` | Book reservation records |
| `fines` | Late return fines |
| `audit_logs` | Security and action logs |
| `migrations` | Versioned migration registry |

### 5.2 3NF Justification

- Each table has one clear purpose
- No repeating groups
- Non-key attributes depend only on the primary key
- Related data connected through foreign keys
- No transitive dependencies

### 5.3 Entity Relationship Summary

```text
roles 1 ---- * users
users 1 ---- 1 members
users 1 ---- 1 librarians
users 1 ---- * loans (librarian who processed the loan)
members 1 ---- * loans
members 1 ---- * reservations
books * ---- 1 categories
books 1 ---- * loans
books 1 ---- * reservations
loans 1 ---- 1 fines
users * ---- * audit_logs
```

---

## 6. OOP Concepts Demonstrated

### 6.1 Classes and Objects

Every entity is represented as a class with objects created as needed.

### 6.2 Constructors

Each model class uses constructors to initialize required properties. Example: `Book::__construct()` accepts category, title, author, publisher, ISBN, year, copies, and status.

### 6.3 Encapsulation

- `Database` hides connection details behind a singleton.
- `Encryption` hides key management and cipher logic.
- `Session` wraps session handling.
- Models use private properties with public methods.

### 6.4 Inheritance

- `Member`, `Librarian`, and `Admin` inherit from abstract `User`.
- They reuse login/logout logic and profile creation patterns.

### 6.5 Polymorphism

- Each subclass overrides `getRoleName()`, `createProfile()`, `getAll()`, and `update()`.
- Different dashboards are shown based on the role stored in the session.

### 6.6 Abstraction

- `User` is an abstract base class.
- `CrudInterface` forces `create()`, `read()`, `update()`, `delete()` on model classes.

---

## 7. User Flows and Use Cases

### 7.1 Public / Landing Flow

#### 7.1.1 Landing Page
- **Entry:** `/index.php` (project root)
- **Required role:** None
- **Actions:**
  1. Show marketing hero, feature cards, and security claims.
  2. If already logged in, redirect to `public/dashboard.php`.
- **Key classes/methods:** `Session::isLoggedIn()`, `redirect()`, `baseUrl()`
- **Writes to DB:** No

#### 7.1.2 Login
- **Entry:** `public/login.php`
- **Required role:** None
- **Actions:**
  1. If already logged in, redirect to dashboard.
  2. Validate the CSRF token.
  3. Validate email and password length.
  4. Call `Auth::login($email, $password)`.
  5. If successful, set a flash message and redirect to dashboard.
  6. If failed, show an error message.
- **Key classes/methods:** `Session::validateCsrfToken()`, `Validator`, `Auth::login()`
- **Writes to DB:** Yes (last_login, possible password rehash, audit log)

#### 7.1.3 Logout
- **Entry:** `public/logout.php`
- **Required role:** Any authenticated user
- **Actions:**
  1. Call `Auth::logout()`.
  2. Destroy the session.
  3. Set a success flash and redirect to login.
- **Key classes/methods:** `Auth::logout()`, `Session::destroy()`, `AuditLog::log()`
- **Writes to DB:** Yes (audit log)

### 7.2 Role-Based Dashboard

- **Entry:** `public/dashboard.php`
- **Required role:** Any authenticated role (`requireAuth()`)
- **Actions:**
  1. Load summary statistics via `Report::getSummary()`.
  2. Show quick-action cards only to Admin/Librarian (role 1 or 2).
  3. Render role-specific sidebar from `includes/header.php`.
- **Key classes/methods:** `Report::getSummary()`, `formatMoney()`, `statusBadge()`
- **Writes to DB:** No

### 7.3 Admin Flows

#### 7.3.1 Manage Librarians
- **Entry:** `public/admin/librarians.php`
- **Required role:** Admin only (`requireRole(1)`)
- **Actions:**
  1. List all librarians (`Librarian::getAll()`).
  2. Add a new librarian: validate input, call `Librarian::create()`.
  3. Edit a librarian: validate input, call `Librarian::update()`.
  4. Delete a librarian: call `Librarian::delete()`.
- **Key classes/methods:** `Librarian`, `Validator`, `Auth::hashPassword()`
- **Writes to DB:** Yes

#### 7.3.2 Manage Members
- **Entry:** `public/admin/members.php`
- **Required role:** Admin only
- **Actions:**
  1. List all members (`Member::getAll()`).
  2. Add, edit, or delete members similar to librarians.
- **Key classes/methods:** `Member`, `Validator`, `Auth::hashPassword()`
- **Writes to DB:** Yes

#### 7.3.3 Reports
- **Entry:** `public/admin/reports.php`
- **Required role:** Admin only
- **Actions:**
  1. Display summary statistics.
  2. Show loans per month, new members per month, most borrowed books, loans by category, and overdue loans.
- **Key classes/methods:** `Report::getSummary()`, `Report::loansByMonth()`, `Report::membersByMonth()`, `Report::mostBorrowedBooks()`, `Report::loansByCategory()`
- **Writes to DB:** No

#### 7.3.4 Audit Logs
- **Entry:** `public/admin/audit_logs.php`
- **Required role:** Admin only
- **Actions:**
  1. Paginated view of recent audit logs.
  2. Shows user email, action, JSON details, IP address, and timestamp.
- **Key classes/methods:** `AuditLog::getRecent()`, `AuditLog::count()`
- **Writes to DB:** No

### 7.4 Librarian Flows

#### 7.4.1 Manage Categories
- **Entry:** `public/librarian/categories.php`
- **Required role:** Admin or Librarian (`requireAdminOrLibrarian()`)
- **Actions:**
  1. List categories.
  2. Add, edit, or delete categories.
  3. Prevent deletion if books are linked.
- **Key classes/methods:** `Category`
- **Writes to DB:** Yes

#### 7.4.2 Manage Books
- **Entry:** `public/librarian/books.php`
- **Required role:** Admin or Librarian
- **Actions:**
  1. List, add, edit, delete books.
  2. Search by title, author, ISBN, category, status.
  3. Encrypt title/author/publisher before storage.
- **Key classes/methods:** `Book`, `Category::getAll()`, `Encryption::encrypt()`
- **Writes to DB:** Yes

#### 7.4.3 Manage Loans
- **Entry:** `public/librarian/loans.php`
- **Required role:** Admin or Librarian
- **Actions:**
  1. Issue a loan to a member for an available book (`Loan::create()`).
  2. Decrement available copies via `Book::updateAvailability()`.
  3. Return a book (`Loan::returnBook()`).
  4. If returned late, calculate fine at **TZS 1,000 per late day**.
  5. Create a fine record via `Fine::createFromLoan()`.
  6. Increment available copies.
- **Key classes/methods:** `Loan`, `Book::updateAvailability()`, `Fine::createFromLoan()`
- **Writes to DB:** Yes

#### 7.4.4 Manage Reservations
- **Entry:** `public/librarian/reservations.php`
- **Required role:** Admin or Librarian
- **Actions:**
  1. View all reservations.
  2. Filter by status.
  3. Fulfill or cancel pending reservations.
- **Key classes/methods:** `Reservation::getAll()`, `Reservation::fulfill()`, `Reservation::cancel()`
- **Writes to DB:** Yes

#### 7.4.5 Manage Fines
- **Entry:** `public/librarian/fines.php`
- **Required role:** Admin or Librarian
- **Actions:**
  1. List all fines and filter by status.
  2. Record partial or full payments (`Fine::recordPayment()`).
  3. Mark fine as `paid` when paid amount equals total amount.
- **Key classes/methods:** `Fine::getAll()`, `Fine::recordPayment()`
- **Writes to DB:** Yes

#### 7.4.6 View Members
- **Entry:** `public/librarian/members.php`
- **Required role:** Admin or Librarian
- **Actions:** Read-only list of all members.
- **Key classes/methods:** `Member::getAll()`
- **Writes to DB:** No

### 7.5 Member Flows

#### 7.5.1 Browse and Reserve Books
- **Entry:** `public/member/books.php`
- **Required role:** Member only (`requireRole(3)`)
- **Actions:**
  1. Browse available books.
  2. Search/filter by keyword and category.
  3. Reserve a book for 7 days (prevents duplicate pending reservations for the same book).
- **Key classes/methods:** `Book::getAvailable()`, `Reservation::create()`
- **Writes to DB:** Yes

#### 7.5.2 My Loans
- **Entry:** `public/member/my_loans.php`
- **Required role:** Member only
- **Actions:** View current and past loans with dates, status, and any fine amount.
- **Key classes/methods:** `Member::getMemberIdByUserId()`, `Loan::getByMember()`
- **Writes to DB:** No

#### 7.5.3 My Reservations
- **Entry:** `public/member/my_reservations.php`
- **Required role:** Member only
- **Actions:** View own reservations and cancel pending ones.
- **Key classes/methods:** `Reservation::getByMember()`, `Reservation::cancel()`
- **Writes to DB:** Yes

#### 7.5.4 My Fines
- **Entry:** `public/member/my_fines.php`
- **Required role:** Member only
- **Actions:** View fine history, amount paid, balance, status, and total pending balance (all shown in TZS).
- **Key classes/methods:** `Fine::getByMember()`, `formatMoney()`
- **Writes to DB:** No

### 7.6 Migration Flow

#### 7.6.1 Visual Migration UI
- **Entry:** `public/migrate.php`
- **Required role:** None (protected by localhost IP or `MIGRATE_TOKEN` environment variable)
- **Actions:**
  1. Check database connection.
  2. Show all migration files and their applied/pending status.
  3. Run pending migrations.
  4. Roll back the latest migration registry entry.
  5. Re-apply seed data.
- **Key classes/methods:** `Migrator`
- **Writes to DB:** Yes

#### 7.6.2 Migration Engine
- **Entry:** `classes/Migrator.php`
- **Actions:**
  1. Discover `.sql` files in `/migrations`.
  2. Split SQL statements on semicolons while ignoring delimiters inside strings.
  3. Run each migration in a transaction.
  4. Track applied versions in the `migrations` table.
- **Key classes/methods:** `Migrator::getMigrations()`, `Migrator::migrate()`, `Migrator::rollback()`, `Migrator::seed()`
- **Writes to DB:** Yes

---

## 8. Security Implementation (Step-by-Step)

### 8.1 Environment Configuration

- Configuration is stored in `config/.env`.
- The `.env` file is outside the web root (it sits inside `config/`, which has no direct public access).
- `config/env.example` provides a template for new deployments.
- Never commit `.env` to version control.

### 8.2 Password Security

1. When a user is created or a password is reset, `Auth::hashPassword()` calls `password_hash($password, PASSWORD_DEFAULT)`.
2. The resulting bcrypt hash is stored in `users.password_hash`.
3. During login, `Auth::login()` calls `password_verify($password, $hash)`.
4. If PHP's default algorithm has changed, `password_needs_rehash()` returns true and the password is rehashed automatically.
5. Failed login attempts are logged to `audit_logs`.

### 8.3 Session Security

1. `Session::start()` is called by `includes/init.php` on every request.
2. `session.use_strict_mode` is enabled to prevent session fixation using uninitialized IDs.
3. `session.cookie_httponly` is enabled to prevent JavaScript from reading the session cookie.
4. If the request uses HTTPS, `session.cookie_secure` is enabled.
5. The session ID is regenerated on first visit and every 30 minutes (`session_regenerate_id(true)`).
6. `Session::destroy()` clears session data and sets an expired cookie with `samesite=Strict`.
7. After a successful login, `Auth::login()` calls `session_regenerate_id(true)` again to prevent session fixation attacks.

### 8.4 CSRF Protection

1. `Session::getCsrfToken()` generates a 32-byte token stored in `$_SESSION['csrf_token']`.
2. Every form includes the token as a hidden input (`<input type="hidden" name="csrf_token" value="...">`).
3. State-changing links include `csrf_token` as a query parameter.
4. On POST/GET state-changing requests, the page calls `Session::validateCsrfToken($token)` and uses `hash_equals()` for timing-safe comparison.
5. If validation fails, the action is rejected.

### 8.5 Role-Based Access Control

1. When a user logs in, `Auth::login()` stores `user_id` and `role_id` in the session.
2. Protected pages call `requireAuth()`, `requireRole(1)`, or `requireAdminOrLibrarian()`.
3. Unauthorized users are redirected to the dashboard with an error flash message.
4. The sidebar in `includes/header.php` only shows links allowed for the current role.

### 8.6 SQL Injection Prevention

1. All database access goes through PDO.
2. Every query that includes user input uses prepared statements with bound parameters.
3. Dynamic table names in `User::read()` are role-specific table names controlled by the class, not by user input.
4. No raw user strings are concatenated into SQL.

### 8.7 Output Escaping (XSS Prevention)

1. The global helper `e()` wraps `htmlspecialchars($text, ENT_QUOTES, 'UTF-8')`.
2. All dynamic output in templates is passed through `e()` or cast to safe types such as `(int)`.
3. HTML attributes built from variables are also escaped.

### 8.8 Data Encryption

#### 8.8.1 Algorithm Details

- **Algorithm:** AES-256-GCM authenticated encryption
- **Key length:** 32 bytes
- **IV length:** 12 bytes (random per encryption)
- **Authentication tag length:** 16 bytes
- **Storage format:** base64(`IV` + `ciphertext` + `auth_tag`)
- **Key source:** base64-encoded 32-byte string from `ENCRYPTION_KEY` in `.env`

#### 8.8.2 Encryption Flow

1. `Encryption::encrypt($plaintext)` loads the key from `.env`.
2. It generates a random 12-byte IV using `random_bytes()`.
3. It calls `openssl_encrypt()` with `AES-256-GCM` and `OPENSSL_RAW_DATA`.
4. It concatenates IV, ciphertext, and authentication tag.
5. It returns a base64-encoded string.

#### 8.8.3 Decryption Flow

1. `Encryption::decrypt($ciphertext)` loads the key from `.env`.
2. It base64-decodes the stored value.
3. It extracts the IV (first 12 bytes), tag (last 16 bytes), and ciphertext (middle).
4. It calls `openssl_decrypt()` and verifies the authentication tag.
5. If any step fails, a `RuntimeException` is thrown.

#### 8.8.4 Encrypted Fields

| Entity | Encrypted Fields |
|--------|------------------|
| Member | first_name, last_name, phone, address |
| Librarian | first_name, last_name, phone |
| Admin | first_name, last_name, phone (via Librarian inheritance) |
| Book | title, author, publisher |

#### 8.8.5 Search on Encrypted Fields

- Encrypted values cannot be searched directly in SQL.
- The application decrypts records in PHP memory (`Member::search()`, `Book::search()`).
- Filtering is then applied to the decrypted plaintext.
- This trade-off prioritizes privacy over large-scale search performance, which is appropriate for a small library.

### 8.9 Audit Logging

1. `AuditLog::log()` accepts `user_id`, `action`, optional JSON `details`, and the client IP address.
2. It is called on all security-sensitive actions: login, logout, failed logins, create/update/delete of users/books/categories/loans/reservations/fines, and password resets.
3. If logging fails, the error is written to the web server error log and the application flow continues (fail-open for logging, fail-closed for business logic).
4. Only admins can view audit logs through `public/admin/audit_logs.php`.

### 8.10 Fine/Currency Configuration

- All money amounts are displayed in **TZS (Tanzanian Shillings)** via `formatMoney()`.
- Overdue fines are calculated at **TZS 1,000 per late day** in `Loan::returnBook()`.
- Fine payments are validated to never exceed the total fine amount.

---

## 9. CRUD Operations

### 9.1 Admin

- Manage librarians (create, read, update, delete)
- Manage members (create, read, update, delete)
- View system reports
- View audit logs

### 9.2 Librarian

- Manage categories (CRUD)
- Manage books (CRUD, search, filter)
- Manage loans (issue, return)
- Manage reservations (fulfill, cancel)
- Manage fines (record payments)
- View members (read-only)

### 9.3 Member

- Browse available books
- Reserve books
- View own loans
- View own reservations
- View own fines

---

## 10. Search Functionality

- Books can be searched by title, author, ISBN, category, and status.
- Search on encrypted fields is performed by decrypting records in PHP and filtering.
- Loans and reservations can be filtered by status.

---

## 11. Reporting Features

- Dashboard summary statistics
- Loans per month
- New members per month
- Most borrowed books
- Loans by category
- Overdue loans report
- Fines collected and pending (shown in TZS)

---

## 12. Migration System

### 12.1 Migration Files

Migration files are stored in `/migrations/` and named with a timestamp prefix:

```
2026_07_08_000001_create_roles_table.sql
2026_07_08_000002_create_users_table.sql
...
2026_07_08_000011_seed_data.sql
```

### 12.2 Applying Migrations

1. Open `public/migrate.php` from `localhost` or with a `MIGRATE_TOKEN`.
2. The page lists pending and applied migrations.
3. Click **Run Pending Migrations**.
4. `Migrator::migrate()` runs each pending file inside a transaction and records the version in the `migrations` table.

### 12.3 Rolling Back

1. Click **Roll Back Latest Migration**.
2. The latest row is removed from the `migrations` table.
3. Note: this is a registry rollback; in a production system each migration should also have an explicit `down` SQL file.

### 12.4 Seeding

1. Click **Seed Sample Data**.
2. `Migrator::seed()` re-runs the seed migration file without duplicate-key errors (`ON DUPLICATE KEY UPDATE`).

---

## 13. Deployment Instructions

1. Launch an AWS Lightsail LAMP instance or EC2 t2.micro.
2. Configure the security group for HTTP (80), HTTPS (443), and SSH (22).
3. Upload project files to the server.
4. Point Apache document root to `/libraryhub` (the root `index.php` is now the landing page).
5. Import `docs/libraryhub_schema.sql` or apply migrations via `public/migrate.php`.
6. Create `/libraryhub/config/.env` with a secure encryption key.
7. Enable HTTPS with Let's Encrypt.
8. Remove or protect `public/migrate.php` in production.
9. Test the live URL.

---

## 14. Default Login Credentials (Development Only)

| Role | Email | Password |
|------|-------|----------|
| Admin | admin@libraryhub.com | admin123 |
| Librarian | librarian@libraryhub.com | librarian123 |
| Member | member@libraryhub.com | member123 |

**Change all default passwords before production deployment.**

---

## 15. Testing Evidence

### 15.1 Functional Testing

- Login with each role.
- Create, read, update, and delete books and categories.
- Issue and return loans.
- Create and cancel reservations.
- Record fine payments.

### 15.2 Security Testing

- Verify encrypted data in the database versus decrypted display.
- Verify CSRF protection by removing the token from a form submission.
- Verify role-based access control by visiting admin pages as a member.
- Verify SQL injection is blocked by prepared statements.
- Verify output escaping by attempting to inject script tags into input fields.

### 15.3 Encryption Verification

1. Open phpMyAdmin.
2. View `members`, `librarians`, or `books` tables.
3. Observe encrypted values in `encrypted_*` columns.
4. Open the application pages to see plaintext after decryption.

---

## 16. Challenges Encountered

- MySQL was not running initially; resolved by connecting through the correct socket and user.
- Ensuring encrypted fields remain searchable required decrypting records in PHP memory.
- Preventing accidental deletion of accounts and linked records required careful transaction handling.
- Moving the entry point from `public/index.php` to the project root required updating `APP_URL` and all `baseUrl()` references to include `public/` for application pages.

---

## 17. Recommendations

- Change the encryption key and all default passwords before deployment.
- Move `.env` outside the web root on production.
- Enable HTTPS and configure secure cookie flags.
- Remove or password-protect `public/migrate.php` in production.
- Schedule regular database backups.
- Add email notifications for overdue books.
- Extend reports with charts using a lightweight library.
- Add automated PHPUnit/Pest tests for model classes.
