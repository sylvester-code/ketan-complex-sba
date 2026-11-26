<?php
/**
 * KETAN M/A B COMPLEX — Database Initialiser
 * 
 * Run this ONCE after setting DB environment variables in Vercel.
 * It creates all tables and seeds the default superadmin account.
 * 
 * URL: https://your-app.vercel.app/db-init.php
 * 
 * !! DELETE THIS FILE after successful setup !!
 */

// ─── Simple security token (change this before deploying) ──────────────────
define('INIT_TOKEN', 'KETAN2026INIT');

$token = $_GET['token'] ?? '';
$confirmed = ($_GET['confirm'] ?? '') === 'yes';

// If no token, show form
if ($token !== INIT_TOKEN) {
    ?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>DB Init | KETAN M/A B COMPLEX</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
<style>
body { font-family: 'Plus Jakarta Sans', sans-serif; background: linear-gradient(135deg, #1e1b4b, #3730a3); min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 1.5rem; }
.card { border-radius: 20px; border: none; box-shadow: 0 24px 60px rgba(0,0,0,.35); max-width: 460px; width: 100%; }
.card-header { background: linear-gradient(135deg, #4f46e5, #7c3aed); color: #fff; border-radius: 20px 20px 0 0 !important; padding: 1.5rem; }
.btn-primary { background: linear-gradient(135deg, #4f46e5, #7c3aed); border: none; border-radius: 10px; font-weight: 700; padding: .6rem 1.4rem; }
</style>
</head>
<body>
<div class="card">
    <div class="card-header text-center">
        <h4 class="mb-0 fw-bold">🛠️ DB Initialiser</h4>
        <div style="font-size:.82rem;opacity:.8;">KETAN M/A B COMPLEX</div>
    </div>
    <div class="card-body p-4">
        <div class="alert alert-warning small border-0"><strong>Security:</strong> Enter the init token to proceed. Default: <code>KETAN2026INIT</code></div>
        <form method="GET">
            <div class="mb-3">
                <label class="form-label fw-bold small">Init Token</label>
                <input type="text" name="token" class="form-control" placeholder="Enter token…" required>
            </div>
            <input type="hidden" name="confirm" value="yes">
            <button type="submit" class="btn btn-primary w-100">Run Database Init</button>
        </form>
    </div>
</div>
</body>
</html><?php
    exit;
}

// ─── Load DB config ─────────────────────────────────────────────────────────
$host = getenv('DB_HOST') ?: ($_ENV['DB_HOST'] ?? 'localhost');
$port = getenv('DB_PORT') ?: ($_ENV['DB_PORT'] ?? '3306');
$user = getenv('DB_USER') ?: ($_ENV['DB_USER'] ?? 'root');
$pass = getenv('DB_PASS') ?: ($_ENV['DB_PASS'] ?? '');
$name = getenv('DB_NAME') ?: ($_ENV['DB_NAME'] ?? 'ketan_complex_sba');

// Try DATABASE_URL
$connUrl = getenv('DATABASE_URL') ?: ($_ENV['DATABASE_URL'] ?? '');
if (!empty($connUrl)) {
    $p = parse_url($connUrl);
    $host = $p['host'] ?? $host;
    $port = isset($p['port']) ? (string)$p['port'] : $port;
    $user = isset($p['user']) ? urldecode($p['user']) : $user;
    $pass = isset($p['pass']) ? urldecode($p['pass']) : $pass;
    $name = !empty($p['path']) ? ltrim($p['path'], '/') : $name;
}

$results = [];
$success = true;
$pdo = null;

function logResult(array &$r, string $msg, bool $ok = true): void {
    $r[] = ['msg' => $msg, 'ok' => $ok];
}

// ─── Step 1: Connect ────────────────────────────────────────────────────────
try {
    $pdo = new PDO(
        "mysql:host={$host};port={$port};charset=utf8mb4",
        $user, $pass,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 10]
    );
    logResult($results, "✅ Connected to MySQL at <code>{$host}:{$port}</code>");
} catch (Exception $e) {
    logResult($results, "❌ MySQL connection failed: " . htmlspecialchars($e->getMessage()), false);
    $success = false;
}

// ─── Step 2: Create DB ──────────────────────────────────────────────────────
if ($pdo) {
    try {
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$name}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $pdo->exec("USE `{$name}`");
        logResult($results, "✅ Database <code>{$name}</code> ready");
    } catch (Exception $e) {
        logResult($results, "❌ Create database failed: " . htmlspecialchars($e->getMessage()), false);
        $success = false;
    }
}

// ─── Step 3: Create Tables ──────────────────────────────────────────────────
$tables = [
'users' => "CREATE TABLE IF NOT EXISTS `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `password_hash` VARCHAR(255) NOT NULL,
  `full_name` VARCHAR(100) NOT NULL,
  `role` ENUM('admin','headteacher','teacher') NOT NULL DEFAULT 'teacher',
  `phone` VARCHAR(30) DEFAULT NULL,
  `signature` VARCHAR(255) DEFAULT NULL,
  `status` ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `last_login` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_users_role` (`role`), INDEX `idx_users_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

'classes' => "CREATE TABLE IF NOT EXISTS `classes` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `class_name` VARCHAR(50) NOT NULL UNIQUE,
  `class_code` VARCHAR(20) DEFAULT NULL,
  `display_order` INT NOT NULL DEFAULT 0,
  `status` ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `class_teacher_id` INT DEFAULT NULL,
  `class_teacher_assigned_at` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_classes_status` (`status`), INDEX `idx_classes_order` (`display_order`),
  FOREIGN KEY (`class_teacher_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

'subjects' => "CREATE TABLE IF NOT EXISTS `subjects` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `subject_name` VARCHAR(100) NOT NULL,
  `subject_code` VARCHAR(20) NOT NULL UNIQUE,
  `category` ENUM('core','elective') NOT NULL DEFAULT 'core',
  `status` ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `display_order` INT NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_subjects_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

'academic_years' => "CREATE TABLE IF NOT EXISTS `academic_years` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `year_name` VARCHAR(30) NOT NULL UNIQUE,
  `is_active` TINYINT(1) NOT NULL DEFAULT 0,
  `start_date` DATE DEFAULT NULL,
  `end_date` DATE DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_academic_years_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

'terms' => "CREATE TABLE IF NOT EXISTS `terms` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `academic_year_id` INT NOT NULL,
  `term_name` VARCHAR(30) NOT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 0,
  `next_term_start_date` DATE DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_terms_active` (`is_active`),
  UNIQUE KEY `unique_term_per_year` (`academic_year_id`,`term_name`),
  FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

'teacher_assignments' => "CREATE TABLE IF NOT EXISTS `teacher_assignments` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `teacher_id` INT NOT NULL, `class_id` INT NOT NULL,
  `subject_id` INT NOT NULL, `academic_year_id` INT NOT NULL,
  `is_class_teacher` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `unique_assignment` (`teacher_id`,`class_id`,`subject_id`,`academic_year_id`),
  FOREIGN KEY (`teacher_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`class_id`) REFERENCES `classes`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`subject_id`) REFERENCES `subjects`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

'students' => "CREATE TABLE IF NOT EXISTS `students` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `full_name` VARCHAR(100) NOT NULL,
  `gender` ENUM('Male','Female') NOT NULL,
  `date_of_birth` DATE NOT NULL,
  `class_id` INT NOT NULL,
  `academic_year_id` INT NOT NULL,
  `parent_name` VARCHAR(100) DEFAULT NULL,
  `parent_phone` VARCHAR(30) DEFAULT NULL,
  `address` TEXT DEFAULT NULL,
  `admission_date` DATE DEFAULT NULL,
  `status` ENUM('active','inactive','transferred','graduated') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_students_class` (`class_id`), INDEX `idx_students_status` (`status`),
  FOREIGN KEY (`class_id`) REFERENCES `classes`(`id`) ON DELETE RESTRICT,
  FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

'assessment_submissions' => "CREATE TABLE IF NOT EXISTS `assessment_submissions` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `teacher_id` INT NOT NULL, `class_id` INT NOT NULL,
  `subject_id` INT NOT NULL, `academic_year_id` INT NOT NULL, `term_id` INT NOT NULL,
  `status` ENUM('draft','submitted','approved','reopened') NOT NULL DEFAULT 'draft',
  `submitted_at` DATETIME DEFAULT NULL,
  `reviewed_by` INT DEFAULT NULL, `reviewed_at` DATETIME DEFAULT NULL,
  `review_comments` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY `unique_class_subject_term` (`class_id`,`subject_id`,`academic_year_id`,`term_id`),
  FOREIGN KEY (`teacher_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`class_id`) REFERENCES `classes`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`subject_id`) REFERENCES `subjects`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`term_id`) REFERENCES `terms`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`reviewed_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

'marks' => "CREATE TABLE IF NOT EXISTS `marks` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `submission_id` INT DEFAULT NULL,
  `student_id` INT NOT NULL, `subject_id` INT NOT NULL,
  `class_id` INT NOT NULL, `academic_year_id` INT NOT NULL, `term_id` INT NOT NULL,
  `sba_score` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  `exam_score` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  `total_score` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  `grade` VARCHAR(5) DEFAULT NULL, `remark` VARCHAR(100) DEFAULT NULL,
  `status` ENUM('draft','submitted','approved','reopened') NOT NULL DEFAULT 'draft',
  `entered_by` INT NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY `unique_student_mark` (`student_id`,`subject_id`,`academic_year_id`,`term_id`),
  INDEX `idx_marks_class_term` (`class_id`,`academic_year_id`,`term_id`),
  FOREIGN KEY (`submission_id`) REFERENCES `assessment_submissions`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`subject_id`) REFERENCES `subjects`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`class_id`) REFERENCES `classes`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`term_id`) REFERENCES `terms`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`entered_by`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

'student_term_reports' => "CREATE TABLE IF NOT EXISTS `student_term_reports` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `student_id` INT NOT NULL, `class_id` INT NOT NULL,
  `academic_year_id` INT NOT NULL, `term_id` INT NOT NULL,
  `attendance_present` INT NOT NULL DEFAULT 0,
  `attendance_total` INT NOT NULL DEFAULT 60,
  `conduct` VARCHAR(100) NOT NULL DEFAULT 'Satisfactory',
  `attitude` VARCHAR(100) NOT NULL DEFAULT 'Hardworking',
  `interest` VARCHAR(100) NOT NULL DEFAULT 'Reading, Sports and Art',
  `class_teacher_remark` TEXT DEFAULT NULL,
  `head_teacher_remark` TEXT DEFAULT NULL,
  `class_position` INT DEFAULT NULL, `total_students` INT DEFAULT NULL,
  `total_marks` DECIMAL(7,2) DEFAULT NULL, `average_mark` DECIMAL(5,2) DEFAULT NULL,
  `overall_grade` VARCHAR(5) DEFAULT NULL, `promotion_status` VARCHAR(50) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY `unique_student_term_report` (`student_id`,`academic_year_id`,`term_id`),
  FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`class_id`) REFERENCES `classes`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`term_id`) REFERENCES `terms`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

'grading_scale' => "CREATE TABLE IF NOT EXISTS `grading_scale` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `grade` VARCHAR(5) NOT NULL UNIQUE,
  `min_score` DECIMAL(5,2) NOT NULL,
  `max_score` DECIMAL(5,2) NOT NULL,
  `remark` VARCHAR(50) NOT NULL,
  `display_order` INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

'system_settings' => "CREATE TABLE IF NOT EXISTS `system_settings` (
  `setting_key` VARCHAR(50) PRIMARY KEY,
  `setting_value` TEXT DEFAULT NULL,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

'audit_logs' => "CREATE TABLE IF NOT EXISTS `audit_logs` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT DEFAULT NULL, `username` VARCHAR(50) DEFAULT NULL,
  `role` VARCHAR(30) DEFAULT NULL, `action` VARCHAR(50) NOT NULL,
  `entity_type` VARCHAR(50) DEFAULT NULL, `entity_id` INT DEFAULT NULL,
  `description` TEXT NOT NULL,
  `ip_address` VARCHAR(45) DEFAULT NULL, `user_agent` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_audit_user` (`user_id`), INDEX `idx_audit_action` (`action`), INDEX `idx_audit_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

'class_teachers' => "CREATE TABLE IF NOT EXISTS `class_teachers` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `class_id` INT NOT NULL, `teacher_id` INT NOT NULL, `academic_year_id` INT NOT NULL,
  `assigned_at` DATETIME NOT NULL,
  UNIQUE KEY `unique_class_year` (`class_id`,`academic_year_id`),
  FOREIGN KEY (`class_id`) REFERENCES `classes`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`teacher_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
];

if ($pdo && $success) {
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
    foreach ($tables as $tname => $sql) {
        try {
            $pdo->exec($sql);
            logResult($results, "✅ Table <code>{$tname}</code> ready");
        } catch (Exception $e) {
            logResult($results, "❌ Table <code>{$tname}</code> failed: " . htmlspecialchars($e->getMessage()), false);
            $success = false;
        }
    }
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
}

// ─── Step 4: Seed Data ──────────────────────────────────────────────────────
if ($pdo && $success) {
    $seeds = [
        "Classes" => "INSERT IGNORE INTO `classes` (`id`,`class_name`,`class_code`,`display_order`,`status`) VALUES
            (1,'KG 1','KG1',1,'active'),(2,'KG 2','KG2',2,'active'),
            (3,'Basic 1','B1',3,'active'),(4,'Basic 2','B2',4,'active'),
            (5,'Basic 3','B3',5,'active'),(6,'Basic 4','B4',6,'active'),
            (7,'Basic 5','B5',7,'active'),(8,'Basic 6','B6',8,'active'),
            (9,'JHS 1','JHS1',9,'active'),(10,'JHS 2','JHS2',10,'active'),
            (11,'JHS 3','JHS3',11,'active')",

        "Subjects" => "INSERT IGNORE INTO `subjects` (`id`,`subject_name`,`subject_code`,`category`,`status`,`display_order`) VALUES
            (1,'English Language','ENG','core','active',1),(2,'Mathematics','MTH','core','active',2),
            (3,'Integrated Science','SCI','core','active',3),(4,'Social Studies','SOC','core','active',4),
            (5,'Religious and Moral Education','RME','core','active',5),(6,'Computing','COMP','core','active',6),
            (7,'Creative Arts & Design','CAD','core','active',7),(8,'Career Technology','CTE','core','active',8),
            (9,'French','FRE','elective','active',9),(10,'Ghanaian Language (Fante/Twi)','GHL','elective','active',10),
            (11,'Physical and Health Education','PHE','elective','active',11)",

        "Academic Year" => "INSERT IGNORE INTO `academic_years` (`id`,`year_name`,`is_active`,`start_date`,`end_date`)
            VALUES (1,'2025/2026',1,'2025-09-01','2026-07-31')",

        "Terms" => "INSERT IGNORE INTO `terms` (`id`,`academic_year_id`,`term_name`,`is_active`,`next_term_start_date`) VALUES
            (1,1,'Term 1',1,'2026-01-12'),(2,1,'Term 2',0,'2026-05-04'),(3,1,'Term 3',0,'2026-09-08')",

        "Grading Scale" => "INSERT IGNORE INTO `grading_scale` (`id`,`grade`,`min_score`,`max_score`,`remark`,`display_order`) VALUES
            (1,'A',80.00,100.00,'Excellent',1),(2,'B',70.00,79.99,'Very Good',2),
            (3,'C',60.00,69.99,'Good',3),(4,'D',50.00,59.99,'Credit',4),
            (5,'E',40.00,49.99,'Pass',5),(6,'F',0.00,39.99,'Fail',6)",

        "System Settings" => "INSERT IGNORE INTO `system_settings` (`setting_key`,`setting_value`) VALUES
            ('school_name','KETAN M/A B COMPLEX'),
            ('school_tagline','School-Based Assessment & Performance Management System'),
            ('school_motto','Knowledge, Discipline and Excellence'),
            ('school_address','P.O. Box 450, Ketan, Sekondi-Takoradi, Western Region, Ghana'),
            ('school_phone','+233 (0) 31 204 5678 / +233 (0) 24 412 3456'),
            ('school_email','info@ketancomplexmjhs.edu.gh'),
            ('head_teacher_name','Mr. Emmanuel K. Mensah (B.Ed, M.Ed)'),
            ('max_sba_score','50'),('max_exam_score','50'),('default_pass_mark','50'),
            ('next_term_date','2026-01-12')",

        "Superadmin (sylvester / VESTER442)" => "INSERT INTO `users`
            (`id`,`username`,`email`,`password_hash`,`full_name`,`role`,`phone`,`status`) VALUES
            (1,'sylvester','admin@ketancomplexmjhs.edu.gh','" . password_hash('VESTER442', PASSWORD_BCRYPT) . "',
            'Sylvester (System Administrator)','admin','+233244000111','active')
            ON DUPLICATE KEY UPDATE `username`=VALUES(`username`),`password_hash`=VALUES(`password_hash`),`full_name`=VALUES(`full_name`)",
    ];

    foreach ($seeds as $label => $sql) {
        try {
            $pdo->exec($sql);
            logResult($results, "✅ Seeded: <strong>{$label}</strong>");
        } catch (Exception $e) {
            logResult($results, "⚠️ Seed <strong>{$label}</strong>: " . htmlspecialchars($e->getMessage()), false);
        }
    }
}

?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>DB Init | KETAN M/A B COMPLEX</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
<style>
body { font-family: 'Plus Jakarta Sans', sans-serif; background: linear-gradient(135deg, #1e1b4b, #3730a3); min-height: 100vh; padding: 2rem 1rem; }
.wrap { max-width: 680px; margin: 0 auto; }
.card { border-radius: 20px; border: none; box-shadow: 0 24px 60px rgba(0,0,0,.35); overflow: hidden; }
.card-header { background: linear-gradient(135deg, #4f46e5, #7c3aed); color: #fff; padding: 1.5rem 1.75rem; }
.result-row { padding: .55rem .9rem; border-radius: 8px; margin-bottom: .4rem; font-size: .875rem; }
.result-row.ok  { background: #ecfdf5; color: #064e3b; }
.result-row.err { background: #fff1f2; color: #7f1d1d; }
.btn-home { background: linear-gradient(135deg, #4f46e5, #7c3aed); border: none; color: #fff; border-radius: 10px; font-weight: 700; padding: .6rem 1.4rem; }
</style>
</head>
<body>
<div class="wrap">
    <div class="card">
        <div class="card-header">
            <h4 class="mb-0 fw-bold">🛠️ Database Initialisation</h4>
            <div style="font-size:.82rem;opacity:.85;">KETAN M/A B COMPLEX — Run once after adding DB env vars to Vercel</div>
        </div>
        <div class="card-body p-4">
            <?php if ($success): ?>
            <div class="alert alert-success fw-bold text-center border-0 mb-4" style="background:linear-gradient(135deg,#ecfdf5,#d1fae5);border-radius:12px;">
                🎉 Database initialised successfully! Your data will now persist permanently.
            </div>
            <?php else: ?>
            <div class="alert alert-danger fw-bold border-0 mb-4" style="border-radius:12px;">
                ⚠️ Some steps failed. Check the results below and verify your environment variables in Vercel.
            </div>
            <?php endif; ?>

            <h6 class="fw-bold mb-3" style="color:#1e1b4b;">Results</h6>
            <?php foreach ($results as $r): ?>
                <div class="result-row <?= $r['ok'] ? 'ok' : 'err' ?>"><?= $r['msg'] ?></div>
            <?php endforeach; ?>

            <?php if ($success): ?>
            <div class="alert alert-warning mt-4 border-0 small" style="border-radius:12px;background:#fffbeb;">
                <strong>⚠️ Security:</strong> Please <strong>delete this file</strong> (<code>db-init.php</code>) from your project after successful setup, then commit and push again.
            </div>
            <div class="mt-3 p-3 border rounded-3" style="background:#f5f3ff;border-color:#e0e7ff!important;">
                <div class="fw-bold small mb-1" style="color:#4f46e5;">Login Credentials</div>
                <div class="small">Username: <code>sylvester</code> &nbsp;|&nbsp; Password: <code>VESTER442</code></div>
            </div>
            <div class="text-center mt-4">
                <a href="login.php" class="btn btn-home"><i class="bi bi-box-arrow-in-right me-1"></i> Go to Login</a>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</body>
</html>
