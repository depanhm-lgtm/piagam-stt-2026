<?php
/**
 * Database configuration and auto-migration for Sistem Piagam STT
 */

if (file_exists(__DIR__ . '/config.local.php')) {
    require_once __DIR__ . '/config.local.php';
}

if (!defined('DB_HOST')) define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
if (!defined('DB_NAME')) define('DB_NAME', getenv('DB_NAME') ?: 'piagam_stt');
if (!defined('DB_USER')) define('DB_USER', getenv('DB_USER') ?: 'root');
if (!defined('DB_PASS')) define('DB_PASS', getenv('DB_PASS') ?: '');

function getDbConnection(): PDO {
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    try {
        try {
            $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (PDOException $dbErr) {
            if ((int)$dbErr->getCode() === 1049 || str_contains($dbErr->getMessage(), 'Unknown database')) {
                $initPdo = new PDO('mysql:host=' . DB_HOST . ';charset=utf8mb4', DB_USER, DB_PASS, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                ]);
                $initPdo->exec("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]);
            } else {
                throw $dbErr;
            }
        }

        initializeSchema($pdo);
        return $pdo;
    } catch (PDOException $e) {
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'message' => 'Koneksi database gagal: ' . $e->getMessage()]);
        exit;
    }
}

function initializeSchema(PDO $pdo): void {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS organizations (
            id INT AUTO_INCREMENT PRIMARY KEY,
            code VARCHAR(20) NOT NULL UNIQUE,
            name VARCHAR(120) NOT NULL,
            region VARCHAR(150) DEFAULT 'Desa Mangguh',
            default_leader_name VARCHAR(120) DEFAULT '',
            default_leader_title VARCHAR(120) DEFAULT 'Ketua Sekaa Teruna',
            default_signature LONGTEXT NULL,
            accent_color VARCHAR(20) DEFAULT '#1e3a8a',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS certificates (
            id INT AUTO_INCREMENT PRIMARY KEY,
            unique_code VARCHAR(40) NOT NULL UNIQUE,
            certificate_number VARCHAR(80) NOT NULL UNIQUE,
            organization_id INT NOT NULL,
            recipient_name VARCHAR(180) NOT NULL,
            recipient_role VARCHAR(180) DEFAULT '',
            title VARCHAR(180) NOT NULL DEFAULT 'PIAGAM PENGHARGAAN',
            event_name VARCHAR(255) NOT NULL,
            description TEXT NOT NULL,
            important_data TEXT NULL,
            issue_place VARCHAR(100) DEFAULT 'Mangguh',
            issue_date DATE NOT NULL,
            signer1_name VARCHAR(150) NOT NULL,
            signer1_title VARCHAR(150) NOT NULL,
            signer1_signature LONGTEXT NULL,
            signer2_name VARCHAR(150) DEFAULT '',
            signer2_title VARCHAR(150) DEFAULT '',
            signer2_signature LONGTEXT NULL,
            signer3_name VARCHAR(150) DEFAULT '',
            signer3_title VARCHAR(150) DEFAULT '',
            signer3_signature LONGTEXT NULL,
            watermark_text VARCHAR(180) DEFAULT 'ST. SATYA DHARMA GIRI • DESA MANGGUH',
            cert_type VARCHAR(80) DEFAULT 'Partisipasi',
            intro_text VARCHAR(160) DEFAULT 'Diberikan Kepada :',
            recipient_label VARCHAR(60) DEFAULT 'STT :',
            activity_label VARCHAR(160) DEFAULT 'Atas partisipasinya dalam :',
            status ENUM('VALID', 'REVOKED') DEFAULT 'VALID',
            scan_count INT DEFAULT 0,
            last_scanned_at DATETIME NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            CONSTRAINT fk_cert_org FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE RESTRICT
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS verification_logs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            certificate_id INT NOT NULL,
            ip_address VARCHAR(64) DEFAULT '',
            user_agent VARCHAR(255) DEFAULT '',
            verified_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT fk_log_cert FOREIGN KEY (certificate_id) REFERENCES certificates(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    // Auto-add custom wording & type columns if upgrading existing table
    $cols = $pdo->query("SHOW COLUMNS FROM certificates LIKE 'cert_type'")->fetchAll();
    if (empty($cols)) {
        $pdo->exec("ALTER TABLE certificates
            ADD COLUMN cert_type VARCHAR(80) DEFAULT 'Partisipasi' AFTER watermark_text,
            ADD COLUMN intro_text VARCHAR(160) DEFAULT 'Diberikan Kepada :' AFTER cert_type,
            ADD COLUMN recipient_label VARCHAR(60) DEFAULT 'STT :' AFTER intro_text,
            ADD COLUMN activity_label VARCHAR(160) DEFAULT 'Atas partisipasinya dalam :' AFTER recipient_label
        ");
    }

    if ((int)$pdo->query("SELECT COUNT(*) FROM organizations")->fetchColumn() === 0) {
        $orgs = [
            ['ST-WL', 'ST. WANA LESTARI', 'Desa Mangguh', 'Ketua ST. Wana Lestari', 'Ketua ST. Wana Lestari', '#15803d'],
            ['ST-DT', 'ST. DWI TUNGGAL', 'Desa Mangguh', 'Ketua ST. Dwi Tunggal', 'Ketua ST. Dwi Tunggal', '#0369a1'],
            ['ST-BY', 'ST. BHAKTIYASA', 'Desa Mangguh', 'Ketua ST. Bhaktiyasa', 'Ketua ST. Bhaktiyasa', '#b45309'],
            ['ST-SDG', 'ST. SATYA DHARMA GIRI', 'Desa Mangguh', 'Ketua ST. Satya Dharma Giri', 'Ketua ST. Satya Dharma Giri', '#1e3a8a'],
        ];
        $stmt = $pdo->prepare("INSERT INTO organizations (code, name, region, default_leader_name, default_leader_title, accent_color) VALUES (?, ?, ?, ?, ?, ?)");
        foreach ($orgs as $org) {
            $stmt->execute($org);
        }
    }
}
