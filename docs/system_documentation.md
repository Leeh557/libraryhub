# LibraryHub - System Documentation

## 1. Problem Background

Schools, colleges, and community libraries still rely on paper registers or spreadsheets to track books, members, loans, and fines. This leads to:
- Lost records of borrowed books
- Late returns not tracked
- No member borrowing history
- No quick way to know book availability
- Difficulty generating monthly or yearly reports

## 2. Objectives

LibraryHub digitizes library operations by allowing:
- Members to register, browse, reserve books, and view their loan/fine history
- Librarians to manage books, categories, loans, reservations, and fines
- Admins to manage librarians and members, view reports, and audit logs
- All sensitive data to be encrypted before storage
- Secure authentication and role-based access

## 3. Technology Stack

| Layer | Technology |
|-------|------------|
| Frontend | HTML5, CSS3, Font Awesome 6, vanilla JavaScript |
| Backend | Core PHP 8+ with Object-Oriented Programming |
| Database | MySQL with PDO |
| Security | Password hashing, prepared statements, CSRF tokens, AES-256-GCM encryption, output escaping, secure sessions |
| Local Server | XAMPP |
| Hosting | AWS Lightsail / EC2 LAMP stack |

No frameworks such as Laravel, CodeIgniter, Symfony, Yii, or CakePHP are used.

## 4. Database Design (3NF)

### Tables

1. **roles** - Stores user role definitions
2. **users** - Shared authentication data
3. **members** - Encrypted member profiles
4. **librarians** - Encrypted librarian and admin profiles
5. **categories** - Book categories
6. **books** - Book details with encrypted title, author, publisher
7. **loans** - Book borrowing records
8. **reservations** - Book reservation records
9. **fines** - Late return fines
10. **audit_logs** - Security and action logs

### 3NF Justification

- Each table has one clear purpose
- No repeating groups
- Non-key attributes depend only on the primary key
- Related data connected through foreign keys
- No transitive dependencies

## 5. OOP Concepts Demonstrated

### Classes and Objects
Every entity is represented as a class with objects created as needed.

### Constructors
Each model class uses constructors to initialize required properties.

### Encapsulation
- `Database` hides connection details
- `Encryption` hides key management and cipher logic
- `Session` wraps session handling
- Models use private properties with public methods

### Inheritance
- `Member`, `Librarian`, and `Admin` inherit from abstract `User`
- They reuse login/logout and profile reading logic

### Polymorphism
- Each subclass overrides `getRoleName()`, `createProfile()`, `getAll()`, and `update()`
- Different dashboards are shown based on role

### Abstraction
- `User` is an abstract base class
- `CrudInterface` forces `create()`, `read()`, `update()`, `delete()` on model classes

## 6. Security Implementation

### Encryption
- **Algorithm:** AES-256-GCM authenticated encryption
- **Key:** 32-byte key stored in `.env` outside web root
- **Fields encrypted:**
  - Members: first name, last name, phone, address
  - Librarians/Admins: first name, last name, phone
  - Books: title, author, publisher
- **Storage format:** base64(iv + ciphertext + auth_tag)
- **Decryption:** handled automatically in model getters

### Other Security Controls
- Passwords hashed with `password_hash()` and verified with `password_verify()`
- All database queries use PDO prepared statements
- All output escaped with `htmlspecialchars()`
- CSRF token on every form and state-changing link
- `session_regenerate_id(true)` after login
- Role-based access checks on protected pages
- Audit logging of sensitive actions
- HTTPS recommended for AWS deployment

## 7. CRUD Operations

### Admin
- Manage librarians (create, read, update, delete)
- Manage members (create, read, update, delete)
- View system reports
- View audit logs

### Librarian
- Manage categories (CRUD)
- Manage books (CRUD, search, filter)
- Manage loans (issue, return)
- Manage reservations (fulfill, cancel)
- Manage fines (record payments)
- View members

### Member
- Browse available books
- Reserve books
- View own loans
- View own reservations
- View own fines

## 8. Search Functionality

- Books can be searched by title, author, ISBN, category, and status
- Search on encrypted fields is performed by decrypting records in PHP and filtering
- Loans and reservations can be filtered by status

## 9. Reporting Features

- Dashboard summary statistics
- Loans per month
- New members per month
- Most borrowed books
- Loans by category
- Overdue loans report
- Fines collected and pending

## 10. Deployment Instructions

1. Launch an AWS Lightsail LAMP instance or EC2 t2.micro
2. Configure security group for HTTP (80), HTTPS (443), and SSH (22)
3. Upload project files to the server
4. Point Apache document root to `/libraryhub/public`
5. Import `docs/libraryhub_schema.sql` and `docs/seed_data.sql`
6. Create `/libraryhub/config/.env` with a secure encryption key
7. Enable HTTPS with Let's Encrypt
8. Test the live URL

## 11. Default Login Credentials (Development Only)

| Role | Email | Password |
|------|-------|----------|
| Admin | admin@libraryhub.com | admin123 |
| Librarian | librarian@libraryhub.com | librarian123 |
| Member | member@libraryhub.com | member123 |

**Change all default passwords before production deployment.**

## 12. Testing Evidence

### Unit Testing Approach
- Login with each role
- Create, read, update, and delete books and categories
- Issue and return loans
- Create and cancel reservations
- Record fine payments
- Verify encrypted data in database vs decrypted display
- Verify CSRF protection by removing token
- Verify role-based access control

### Encryption Verification
- Open phpMyAdmin
- View `members`, `librarians`, or `books` tables
- Observe encrypted values in `encrypted_*` columns
- Open the application pages to see plaintext after decryption

## 13. Challenges Encountered

- MySQL was not running initially; resolved by connecting through the correct socket and user.
- Ensuring encrypted fields remain searchable required decrypting records in PHP memory.
- Preventing accidental deletion of accounts and linked records required careful transaction handling.

## 14. Recommendations

- Change the encryption key and all default passwords before deployment
- Move `.env` outside the web root on production
- Enable HTTPS and configure secure cookie flags
- Schedule regular database backups
- Add email notifications for overdue books
- Extend reports with charts using a lightweight library
