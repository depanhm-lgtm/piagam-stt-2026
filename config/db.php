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
        CREATE TABLE IF NOT EXISTS certificate_categories (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(120) NOT NULL,
            template_id INT DEFAULT 1,
            organization_id INT NOT NULL DEFAULT 4,
            title VARCHAR(180) NOT NULL DEFAULT 'PIAGAM PENGHARGAAN',
            intro_text VARCHAR(160) DEFAULT 'Diberikan Kepada :',
            recipient_label VARCHAR(60) DEFAULT 'GRUP :',
            activity_label VARCHAR(160) DEFAULT 'Atas partisipasinya dalam :',
            event_name VARCHAR(255) NOT NULL,
            description TEXT NOT NULL,
            issue_place VARCHAR(100) DEFAULT 'Mangguh',
            issue_date DATE NOT NULL,
            signer1_name VARCHAR(150) NOT NULL DEFAULT 'Perbekel Desa Mangguh',
            signer1_title VARCHAR(150) NOT NULL DEFAULT 'Mekel',
            signer1_signature LONGTEXT NULL,
            signer2_name VARCHAR(150) DEFAULT 'Ketua ST. Satya Dharma Giri',
            signer2_title VARCHAR(150) DEFAULT 'STT',
            signer2_signature LONGTEXT NULL,
            signer3_name VARCHAR(150) DEFAULT 'Ketua Panitia Pelaksana',
            signer3_title VARCHAR(150) DEFAULT 'Panitia',
            signer3_signature LONGTEXT NULL,
            watermark_text VARCHAR(180) DEFAULT 'ST. SATYA DHARMA GIRI • DESA MANGGUH',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS certificates (
            id INT AUTO_INCREMENT PRIMARY KEY,
            category_id INT NULL,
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

    $colsCat = $pdo->query("SHOW COLUMNS FROM certificates LIKE 'category_id'")->fetchAll();
    if (empty($colsCat)) {
        $pdo->exec("ALTER TABLE certificates ADD COLUMN category_id INT NULL AFTER id");
    }
    $colsTplCat = $pdo->query("SHOW COLUMNS FROM certificate_categories LIKE 'template_id'")->fetchAll();
    if (empty($colsTplCat)) {
        $pdo->exec("ALTER TABLE certificate_categories ADD COLUMN template_id INT DEFAULT 1 AFTER name");
    }
    $colsTplCert = $pdo->query("SHOW COLUMNS FROM certificates LIKE 'template_id'")->fetchAll();
    if (empty($colsTplCert)) {
        $pdo->exec("ALTER TABLE certificates ADD COLUMN template_id INT DEFAULT 1 AFTER category_id");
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

    // Seed 4 Master Categories if empty
    if ((int)$pdo->query("SELECT COUNT(*) FROM certificate_categories")->fetchColumn() === 0) {
        $sig1 = 'data:image/svg+xml;base64,' . base64_encode('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 260 90"><path d="M22 62 C35 20, 52 18, 48 60 C46 72, 62 32, 78 44 C88 52, 76 68, 92 52 C108 36, 118 28, 114 58 C112 68, 132 42, 148 48 C162 54, 175 30, 192 42 C202 49, 218 38, 240 44 M28 70 Q130 62 232 68" fill="none" stroke="#0f172a" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/></svg>');
        $sig2 = 'data:image/svg+xml;base64,' . base64_encode('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 260 90"><path d="M30 56 C44 16, 68 22, 58 60 C54 74, 82 28, 96 46 C106 58, 120 34, 132 46 C144 58, 160 22, 170 52 C176 68, 195 36, 212 48 C222 55, 232 42, 242 40 M35 66 Q140 58 238 64" fill="none" stroke="#0f172a" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/></svg>');
        $sig3 = 'data:image/svg+xml;base64,' . base64_encode('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 260 90"><path d="M26 50 C40 12, 62 18, 55 56 C50 70, 78 24, 92 48 C104 64, 124 28, 138 44 C150 58, 168 30, 186 48 C198 60, 216 34, 234 44 M32 64 Q134 56 236 62" fill="none" stroke="#0f172a" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/></svg>');

        $sdgId = (int)($pdo->query("SELECT id FROM organizations WHERE code='ST-SDG'")->fetchColumn() ?: 4);
        $event = "EKSIBISI PERSAHABATAN CUP 1\nST. SATYA DHARMA GIRI";

        $catStmt = $pdo->prepare("INSERT INTO certificate_categories (name, organization_id, title, intro_text, recipient_label, activity_label, event_name, description, issue_place, issue_date, signer1_name, signer1_title, signer1_signature, signer2_name, signer2_title, signer2_signature, signer3_name, signer3_title, signer3_signature) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Mangguh', '2026-12-26', 'Perbekel Desa Mangguh', 'Mekel', ?, 'Ketua ST. Satya Dharma Giri', 'STT', ?, 'Ketua Panitia Pelaksana', 'Panitia', ?)");

        $catStmt->execute(['Futsal Putri', $sdgId, 'PIAGAM PENGHARGAAN', 'Diberikan Kepada :', 'GRUP :', 'Atas partisipasinya pada Kategori Futsal Putri dalam :', $event, 'Terima kasih atas semangat, sportivitas, dan kebersamaan tim yang telah ditunjukkan dalam pertandingan Futsal Putri ini.', $sig1, $sig2, $sig3]);
        $catStmt->execute(['Futsal Putra', $sdgId, 'PIAGAM PENGHARGAAN', 'Diberikan Kepada :', 'TIM :', 'Atas partisipasinya pada Kategori Futsal Putra dalam :', $event, 'Terima kasih atas semangat, sportivitas, dan kebersamaan tim yang telah ditunjukkan dalam pertandingan Futsal Putra ini.', $sig1, $sig2, $sig3]);
        $catStmt->execute(['Futsal Partisipasi', $sdgId, 'PIAGAM PARTISIPASI', 'Diberikan Kepada :', 'STT :', 'Atas partisipasinya dalam :', $event, 'Terima kasih atas semangat, sportivitas, dan kebersamaan yang telah ditunjukkan dalam pertandingan ini. Semoga menjadi ajang untuk mempererat persaudaraan dan meningkatkan prestasi.', $sig1, $sig2, $sig3]);
        $catStmt->execute(['Futsal Juara', $sdgId, 'PIAGAM KEJUARAAN', 'Dengan Bangga Diberikan Kepada :', 'TIM :', 'Atas prestasi gemilang yang diraih dalam :', $event, 'Selamat atas pencapaian terbaiknya. Semoga prestasi ini menjadi motivasi untuk terus berkarya dan menjunjung tinggi sportivitas.', $sig1, $sig2, $sig3]);

        // Link any existing certificates without category_id to Futsal Partisipasi (id 3)
        $partId = (int)($pdo->query("SELECT id FROM certificate_categories WHERE name='Futsal Partisipasi'")->fetchColumn() ?: 1);
        $pdo->prepare("UPDATE certificates SET category_id = ?, cert_type = 'Futsal Partisipasi' WHERE category_id IS NULL")->execute([$partId]);
    }

    // Admins table for system authentication
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS admins (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(120) NOT NULL DEFAULT 'Administrator',
            username VARCHAR(60) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    if ((int)$pdo->query("SELECT COUNT(*) FROM admins")->fetchColumn() === 0) {
        $stmt = $pdo->prepare("INSERT INTO admins (name, username, password_hash) VALUES (?, ?, ?)");
        $stmt->execute(['Administrator Sistem', 'admin', password_hash('admin', PASSWORD_DEFAULT)]);
    }

    // Seed 3 sample certificates matching local mode if certificates table is empty
    if ((int)$pdo->query("SELECT COUNT(*) FROM certificates")->fetchColumn() === 0) {
        $cat = $pdo->query("SELECT * FROM certificate_categories WHERE name='Futsal Partisipasi' LIMIT 1")->fetch();
        if ($cat) {
            $orgs = $pdo->query("SELECT id, code FROM organizations")->fetchAll();
            $orgMap = [];
            foreach ($orgs as $o) $orgMap[$o['code']] = (int)$o['id'];

            $ins = $pdo->prepare("INSERT INTO certificates (category_id, unique_code, certificate_number, organization_id, recipient_name, recipient_role, title, event_name, description, important_data, issue_place, issue_date, signer1_name, signer1_title, signer1_signature, signer2_name, signer2_title, signer2_signature, signer3_name, signer3_title, signer3_signature, watermark_text, cert_type, intro_text, recipient_label, activity_label, status) VALUES (?, ?, ?, ?, ?, '', ?, ?, ?, 'Kegiatan: Eksibisi Persahabatan Cup 1 | Penyelenggara: ST. Satya Dharma Giri, Desa Mangguh', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'VALID')");
            $samples = [
                ['SDG-STWL-2026-A91F2C', '001/PIAGAM/ST-WL/XII/2026', $orgMap['ST-WL'] ?? 1, 'ST. WANA LESTARI'],
                ['SDG-STDT-2026-B48D1E', '001/PIAGAM/ST-DT/XII/2026', $orgMap['ST-DT'] ?? 2, 'ST. DWI TUNGGAL'],
                ['SDG-STBY-2026-C73E9A', '001/PIAGAM/ST-BY/XII/2026', $orgMap['ST-BY'] ?? 3, 'ST. BHAKTIYASA'],
            ];
            foreach ($samples as $s) {
                $ins->execute([
                    $cat['id'], $s[0], $s[1], $s[2], $s[3],
                    $cat['title'], $cat['event_name'], $cat['description'],
                    $cat['issue_place'], $cat['issue_date'],
                    $cat['signer1_name'], $cat['signer1_title'], $cat['signer1_signature'],
                    $cat['signer2_name'], $cat['signer2_title'], $cat['signer2_signature'],
                    $cat['signer3_name'], $cat['signer3_title'], $cat['signer3_signature'],
                    $cat['watermark_text'], $cat['name'], $cat['intro_text'], $cat['recipient_label'], $cat['activity_label']
                ]);
            }
        }
    }
}
