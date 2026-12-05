<?php
/**
 * Database Configuration
 * Library Management System
 */

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'library_management');
define('DB_CHARSET', 'utf8mb4');

class Database {
    private static ?Database $instance = null;
    private PDO $connection;

    private function __construct() {
        // Connect without selecting a database first so we can create it if needed
        $dsn = "mysql:host=" . DB_HOST . ";charset=" . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
            // Create database if it doesn't exist
            $pdo->exec("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            $pdo->exec("USE `" . DB_NAME . "`");
            $this->connection = $pdo;
            // Run setup to create tables if they don't exist
            $this->setupTables();
        } catch (PDOException $e) {
            error_log("Database connection failed: " . $e->getMessage());
            die(json_encode(['error' => 'Database connection failed: ' . $e->getMessage()]));
        }
    }

    private function setupTables(): void {
        $this->connection->exec("
            CREATE TABLE IF NOT EXISTS users (
                id INT AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(100) NOT NULL,
                email VARCHAR(150) NOT NULL UNIQUE,
                password VARCHAR(255) NOT NULL,
                role ENUM('admin', 'librarian') DEFAULT 'librarian',
                avatar VARCHAR(255) DEFAULT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ");

        $this->connection->exec("
            CREATE TABLE IF NOT EXISTS books (
                id INT AUTO_INCREMENT PRIMARY KEY,
                isbn VARCHAR(20) UNIQUE,
                title VARCHAR(255) NOT NULL,
                author VARCHAR(150) NOT NULL,
                category VARCHAR(100) NOT NULL,
                publisher VARCHAR(150),
                published_year YEAR,
                total_copies INT NOT NULL DEFAULT 1,
                available_copies INT NOT NULL DEFAULT 1,
                description TEXT,
                cover_image VARCHAR(255) DEFAULT NULL,
                softcopy_path VARCHAR(255) DEFAULT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ");

        // Add softcopy_path to existing books table if missing
        try {
            $this->connection->exec("ALTER TABLE books ADD COLUMN IF NOT EXISTS softcopy_path VARCHAR(255) DEFAULT NULL");
        } catch (PDOException $e) { /* column already exists */ }

        $this->connection->exec("
            CREATE TABLE IF NOT EXISTS members (
                id INT AUTO_INCREMENT PRIMARY KEY,
                member_id VARCHAR(20) NOT NULL UNIQUE,
                name VARCHAR(100) NOT NULL,
                email VARCHAR(150) UNIQUE,
                phone VARCHAR(20),
                address TEXT,
                gender ENUM('male', 'female', 'other'),
                date_of_birth DATE,
                membership_type ENUM('student', 'faculty', 'public') DEFAULT 'student',
                membership_start DATE NOT NULL,
                membership_end DATE NOT NULL,
                status ENUM('active', 'inactive', 'suspended') DEFAULT 'active',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ");

        $this->connection->exec("
            CREATE TABLE IF NOT EXISTS transactions (
                id INT AUTO_INCREMENT PRIMARY KEY,
                book_id INT NOT NULL,
                member_id INT NOT NULL,
                issued_by INT NOT NULL,
                issue_date DATE NOT NULL,
                due_date DATE NOT NULL,
                return_date DATE DEFAULT NULL,
                fine_amount DECIMAL(10,2) DEFAULT 0.00,
                fine_paid TINYINT(1) DEFAULT 0,
                status ENUM('issued', 'returned', 'overdue') DEFAULT 'issued',
                notes TEXT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE,
                FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE CASCADE,
                FOREIGN KEY (issued_by) REFERENCES users(id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ");

        $this->connection->exec("
            CREATE TABLE IF NOT EXISTS categories (
                id INT AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(100) NOT NULL UNIQUE,
                description TEXT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ");

        // Borrow requests table — members request books, admin approves/rejects
        $this->connection->exec("
            CREATE TABLE IF NOT EXISTS borrow_requests (
                id INT AUTO_INCREMENT PRIMARY KEY,
                member_id INT NOT NULL,
                book_id INT NOT NULL,
                requested_by INT NOT NULL,
                status ENUM('pending','approved','rejected') DEFAULT 'pending',
                admin_note TEXT DEFAULT NULL,
                note TEXT DEFAULT NULL,
                document_path VARCHAR(500) DEFAULT NULL,
                requested_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                responded_at TIMESTAMP NULL DEFAULT NULL,
                FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE CASCADE,
                FOREIGN KEY (book_id)   REFERENCES books(id)   ON DELETE CASCADE,
                FOREIGN KEY (requested_by) REFERENCES users(id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ");
        // Add document_path column if it doesn't exist (for existing installs)
        try {
            $this->connection->exec("ALTER TABLE borrow_requests ADD COLUMN IF NOT EXISTS document_path VARCHAR(500) DEFAULT NULL");
            $this->connection->exec("ALTER TABLE borrow_requests ADD COLUMN IF NOT EXISTS note TEXT DEFAULT NULL");
            $this->connection->exec("ALTER TABLE borrow_requests ADD COLUMN IF NOT EXISTS admin_document_path VARCHAR(500) DEFAULT NULL");
            $this->connection->exec("ALTER TABLE borrow_requests ADD COLUMN IF NOT EXISTS responded_at TIMESTAMP NULL DEFAULT NULL");
            $this->connection->exec("ALTER TABLE borrow_requests ADD COLUMN IF NOT EXISTS borrow_days INT DEFAULT 14");
        } catch (PDOException $e) { /* columns already exist */ }

        // Site settings table — key/value pairs for admin-configurable options
        $this->connection->exec("
            CREATE TABLE IF NOT EXISTS settings (
                id         INT AUTO_INCREMENT PRIMARY KEY,
                key_name   VARCHAR(100) NOT NULL UNIQUE,
                value      TEXT DEFAULT NULL,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        // Password reset tokens table
        $this->connection->exec("
            CREATE TABLE IF NOT EXISTS password_resets (
                id INT AUTO_INCREMENT PRIMARY KEY,
                email VARCHAR(150) NOT NULL,
                token VARCHAR(64) NOT NULL UNIQUE,
                expires_at DATETIME NOT NULL,
                used TINYINT(1) DEFAULT 0,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ");

        // Purchase requests table — users request to buy books
        $this->connection->exec("
            CREATE TABLE IF NOT EXISTS purchase_requests (
                id INT AUTO_INCREMENT PRIMARY KEY,
                book_id INT NOT NULL,
                requested_by INT NOT NULL,
                quantity INT NOT NULL DEFAULT 1,
                note TEXT DEFAULT NULL,
                payment_proof VARCHAR(500) DEFAULT NULL,
                status ENUM('pending','approved','rejected') DEFAULT 'pending',
                admin_note TEXT DEFAULT NULL,
                admin_document_path VARCHAR(500) DEFAULT NULL,
                requested_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                responded_at TIMESTAMP NULL DEFAULT NULL,
                FOREIGN KEY (book_id)      REFERENCES books(id) ON DELETE CASCADE,
                FOREIGN KEY (requested_by) REFERENCES users(id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ");

        // Seed default admin user if no users exist (password: password)
        $stmt = $this->connection->query("SELECT COUNT(*) as cnt FROM users");
        $row  = $stmt->fetch();
        if ((int)$row['cnt'] === 0) {
            $this->connection->exec("
                INSERT INTO users (name, email, password, role) VALUES
                ('System Admin', 'admin@library.com',
                 '\$2y\$10\$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
                 'admin')
            ");
        }

        // Seed default categories if none exist
        $stmt = $this->connection->query("SELECT COUNT(*) as cnt FROM categories");
        $row  = $stmt->fetch();
        if ((int)$row['cnt'] === 0) {
            $this->connection->exec("
                INSERT INTO categories (name) VALUES
                ('Fiction'), ('Non-Fiction'), ('Science'), ('Technology'), ('History'),
                ('Biography'), ('Self-Help'), ('Children'), ('Reference'), ('Arts'), ('Academic Books')
            ");
        }

        // Seed sample books if none exist
        $stmt = $this->connection->query("SELECT COUNT(*) as cnt FROM books");
        $row  = $stmt->fetch();
        if ((int)$row['cnt'] === 0) {
            $this->connection->exec("
                INSERT INTO books (isbn, title, author, category, publisher, published_year, total_copies, available_copies, description) VALUES
                ('978-0-06-112008-4', 'To Kill a Mockingbird', 'Harper Lee', 'Fiction', 'J. B. Lippincott & Co.', 1960, 5, 5, 'A novel about racial injustice and moral growth in the American South.'),
                ('978-0-7432-7356-5', '1984', 'George Orwell', 'Fiction', 'Secker & Warburg', 1949, 4, 4, 'A dystopian novel set in a totalitarian society.'),
                ('978-0-14-028329-7', 'The Great Gatsby', 'F. Scott Fitzgerald', 'Fiction', 'Charles Scribner''s Sons', 1925, 3, 3, 'A story of the Jazz Age and the American Dream.'),
                ('978-0-316-76948-0', 'The Catcher in the Rye', 'J.D. Salinger', 'Fiction', 'Little, Brown and Company', 1951, 3, 3, 'A coming-of-age story narrated by Holden Caulfield.'),
                ('978-0-7432-7357-2', 'Brave New World', 'Aldous Huxley', 'Fiction', 'Chatto & Windus', 1932, 2, 2, 'A dystopian novel about a futuristic World State.')
            ");
        }

        // Seed sample members if none exist
        $stmt = $this->connection->query("SELECT COUNT(*) as cnt FROM members");
        $row  = $stmt->fetch();
        if ((int)$row['cnt'] === 0) {
            $this->connection->exec("
                INSERT INTO members (member_id, name, email, phone, gender, membership_type, membership_start, membership_end, status) VALUES
                ('MEM001', 'Alice Johnson', 'alice@example.com', '555-0101', 'female', 'student', '2026-01-01', '2026-12-31', 'active'),
                ('MEM002', 'Bob Smith',     'bob@example.com',   '555-0102', 'male',   'faculty', '2026-01-01', '2026-12-31', 'active'),
                ('MEM003', 'Carol White',   'carol@example.com', '555-0103', 'female', 'public',  '2026-01-01', '2026-06-30', 'active')
            ");
        }
    }

    public static function getInstance(): Database {
        if (self::$instance === null) {
            self::$instance = new Database();
        }
        return self::$instance;
    }

    public function getConnection(): PDO {
        return $this->connection;
    }

    // Prevent cloning
    private function __clone() {}
}

function getDB(): PDO {
    return Database::getInstance()->getConnection();
}
