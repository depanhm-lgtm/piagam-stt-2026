<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/config/db.php';

$pdo = getDbConnection();
$action = $_GET['action'] ?? $_POST['action'] ?? '';

function jsonResponse(array $data, int $statusCode = 200): void {
    http_response_code($statusCode);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function getJsonBody(): array {
    $raw = file_get_contents('php://input');
    if (!$raw) return $_POST;
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : $_POST;
}

function toRomanMonth(int $month): string {
    $romans = [1=>'I',2=>'II',3=>'III',4=>'IV',5=>'V',6=>'VI',7=>'VII',8=>'VIII',9=>'IX',10=>'X',11=>'XI',12=>'XII'];
    return $romans[$month] ?? 'I';
}

function generateUniqueCode(PDO $pdo, string $orgCode): string {
    $cleanOrg = preg_replace('/[^A-Z0-9]/', '', strtoupper($orgCode));
    $year = date('Y');
    for ($i = 0; $i < 10; $i++) {
        $rand = strtoupper(bin2hex(random_bytes(3)));
        $code = "SDG-{$cleanOrg}-{$year}-{$rand}";
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM certificates WHERE unique_code = ?");
        $stmt->execute([$code]);
        if ((int)$stmt->fetchColumn() === 0) return $code;
    }
    return "SDG-{$cleanOrg}-{$year}-" . strtoupper(uniqid());
}

function generateNextCertificateNumber(PDO $pdo, int $orgId, string $dateStr): string {
    $stmt = $pdo->prepare("SELECT code FROM organizations WHERE id = ?");
    $stmt->execute([$orgId]);
    $orgCode = $stmt->fetchColumn() ?: 'ST';
    $ts = strtotime($dateStr) ?: time();
    $monthRoman = toRomanMonth((int)date('n', $ts));
    $year = date('Y', $ts);

    $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM certificates WHERE organization_id = ? AND YEAR(issue_date) = ?");
    $stmtCount->execute([$orgId, $year]);
    $seq = (int)$stmtCount->fetchColumn() + 1;

    while (true) {
        $numFormatted = str_pad((string)$seq, 3, '0', STR_PAD_LEFT);
        $candidate = "{$numFormatted}/PIAGAM/{$orgCode}/{$monthRoman}/{$year}";
        $check = $pdo->prepare("SELECT COUNT(*) FROM certificates WHERE certificate_number = ?");
        $check->execute([$candidate]);
        if ((int)$check->fetchColumn() === 0) return $candidate;
        $seq++;
    }
}

try {
    switch ($action) {
        case 'organizations': {
            $stmt = $pdo->query("SELECT o.*, COUNT(c.id) AS total_certificates FROM organizations o LEFT JOIN certificates c ON c.organization_id = o.id GROUP BY o.id ORDER BY o.id ASC");
            jsonResponse(['success' => true, 'data' => $stmt->fetchAll()]);
        }

        case 'next_number': {
            $orgId = (int)($_GET['org_id'] ?? 1);
            $dateStr = $_GET['date'] ?? date('Y-m-d');
            $stmt = $pdo->prepare("SELECT code FROM organizations WHERE id = ?");
            $stmt->execute([$orgId]);
            $orgCode = $stmt->fetchColumn() ?: 'ST';
            jsonResponse([
                'success' => true,
                'certificate_number' => generateNextCertificateNumber($pdo, $orgId, $dateStr),
                'unique_code' => generateUniqueCode($pdo, $orgCode),
            ]);
        }

        case 'certificates': {
            $orgId = (int)($_GET['org_id'] ?? 0);
            $status = trim($_GET['status'] ?? '');
            $certType = trim($_GET['cert_type'] ?? '');
            $search = trim($_GET['search'] ?? '');
            $where = ['1=1'];
            $params = [];
            if ($orgId > 0) { $where[] = 'c.organization_id = ?'; $params[] = $orgId; }
            if ($status === 'VALID' || $status === 'REVOKED') { $where[] = 'c.status = ?'; $params[] = $status; }
            if ($certType !== '') { $where[] = 'c.cert_type = ?'; $params[] = $certType; }
            if ($search !== '') {
                $where[] = '(c.recipient_name LIKE ? OR c.unique_code LIKE ? OR c.certificate_number LIKE ? OR c.event_name LIKE ? OR c.cert_type LIKE ?)';
                $like = "%{$search}%";
                array_push($params, $like, $like, $like, $like, $like);
            }
            $sql = "SELECT c.*, o.name AS organization_name, o.code AS organization_code FROM certificates c JOIN organizations o ON o.id = c.organization_id WHERE " . implode(' AND ', $where) . " ORDER BY c.id DESC";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $stats = $pdo->query("SELECT COUNT(*) AS total, SUM(CASE WHEN status='VALID' THEN 1 ELSE 0 END) AS valid_count, SUM(CASE WHEN status='REVOKED' THEN 1 ELSE 0 END) AS revoked_count, COALESCE(SUM(scan_count),0) AS total_scans FROM certificates")->fetch();
            jsonResponse(['success' => true, 'data' => $stmt->fetchAll(), 'stats' => $stats]);
        }

        case 'certificate': {
            $id = (int)($_GET['id'] ?? 0);
            $stmt = $pdo->prepare("SELECT c.*, o.name AS organization_name, o.code AS organization_code FROM certificates c JOIN organizations o ON o.id = c.organization_id WHERE c.id = ?");
            $stmt->execute([$id]);
            $cert = $stmt->fetch();
            if (!$cert) jsonResponse(['success' => false, 'message' => 'Piagam tidak ditemukan'], 404);
            jsonResponse(['success' => true, 'data' => $cert]);
        }

        case 'create_certificate': {
            $body = getJsonBody();
            $orgId = (int)($body['organization_id'] ?? 0);
            $recipientName = trim($body['recipient_name'] ?? '');
            $eventName = trim($body['event_name'] ?? '');
            $description = trim($body['description'] ?? '');
            $issueDate = trim($body['issue_date'] ?? date('Y-m-d'));
            $signer1Name = trim($body['signer1_name'] ?? '');

            if ($orgId <= 0 || $recipientName === '' || $eventName === '' || $description === '' || $signer1Name === '') {
                jsonResponse(['success' => false, 'message' => 'Harap lengkapi semua data wajib.'], 400);
            }
            $org = $pdo->prepare("SELECT * FROM organizations WHERE id = ?");
            $org->execute([$orgId]);
            $orgRow = $org->fetch();
            if (!$orgRow) jsonResponse(['success' => false, 'message' => 'STT tidak ditemukan'], 404);

            $uniqueCode = trim($body['unique_code'] ?? '') ?: generateUniqueCode($pdo, $orgRow['code']);
            $certNumber = trim($body['certificate_number'] ?? '') ?: generateNextCertificateNumber($pdo, $orgId, $issueDate);

            $stmt = $pdo->prepare("INSERT INTO certificates (unique_code, certificate_number, organization_id, recipient_name, recipient_role, title, event_name, description, important_data, issue_place, issue_date, signer1_name, signer1_title, signer1_signature, signer2_name, signer2_title, signer2_signature, signer3_name, signer3_title, signer3_signature, watermark_text, cert_type, intro_text, recipient_label, activity_label, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'VALID')");
            $stmt->execute([
                $uniqueCode, $certNumber, $orgId, $recipientName, trim($body['recipient_role'] ?? ''),
                trim($body['title'] ?? 'PIAGAM PENGHARGAAN'), $eventName, $description, trim($body['important_data'] ?? ''),
                trim($body['issue_place'] ?? 'Mangguh'), $issueDate,
                $signer1Name, trim($body['signer1_title'] ?? 'Mekel'), $body['signer1_signature'] ?? null,
                trim($body['signer2_name'] ?? ''), trim($body['signer2_title'] ?? 'STT'), $body['signer2_signature'] ?? null,
                trim($body['signer3_name'] ?? ''), trim($body['signer3_title'] ?? 'Panitia'), $body['signer3_signature'] ?? null,
                trim($body['watermark_text'] ?? 'ST. SATYA DHARMA GIRI • DESA MANGGUH'),
                trim($body['cert_type'] ?? 'Partisipasi'),
                trim($body['intro_text'] ?? 'Diberikan Kepada :'),
                trim($body['recipient_label'] ?? ''),
                trim($body['activity_label'] ?? 'Atas partisipasinya dalam :'),
            ]);
            jsonResponse(['success' => true, 'message' => 'Piagam berhasil dibuat!', 'id' => (int)$pdo->lastInsertId()]);
        }

        case 'batch_create_certificates': {
            $body = getJsonBody();
            $orgId = (int)($body['organization_id'] ?? 0);
            $recipients = $body['recipients'] ?? [];
            $eventName = trim($body['event_name'] ?? '');
            $description = trim($body['description'] ?? '');
            $issueDate = trim($body['issue_date'] ?? date('Y-m-d'));
            $signer1Name = trim($body['signer1_name'] ?? '');

            if ($orgId <= 0 || !is_array($recipients) || count($recipients) === 0 || $eventName === '' || $description === '' || $signer1Name === '') {
                jsonResponse(['success' => false, 'message' => 'Harap isi minimal 1 nama grup/tim dan lengkapi data wajib.'], 400);
            }

            $org = $pdo->prepare("SELECT * FROM organizations WHERE id = ?");
            $org->execute([$orgId]);
            $orgRow = $org->fetch();
            if (!$orgRow) jsonResponse(['success' => false, 'message' => 'STT tidak ditemukan'], 404);

            $createdIds = [];
            $stmt = $pdo->prepare("INSERT INTO certificates (unique_code, certificate_number, organization_id, recipient_name, recipient_role, title, event_name, description, important_data, issue_place, issue_date, signer1_name, signer1_title, signer1_signature, signer2_name, signer2_title, signer2_signature, signer3_name, signer3_title, signer3_signature, watermark_text, cert_type, intro_text, recipient_label, activity_label, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'VALID')");

            foreach ($recipients as $recNameRaw) {
                $recName = trim((string)$recNameRaw);
                if ($recName === '') continue;
                $uniqueCode = generateUniqueCode($pdo, $orgRow['code']);
                $certNumber = generateNextCertificateNumber($pdo, $orgId, $issueDate);
                $stmt->execute([
                    $uniqueCode, $certNumber, $orgId, $recName, trim($body['recipient_role'] ?? ''),
                    trim($body['title'] ?? 'PIAGAM PENGHARGAAN'), $eventName, $description, trim($body['important_data'] ?? ''),
                    trim($body['issue_place'] ?? 'Mangguh'), $issueDate,
                    $signer1Name, trim($body['signer1_title'] ?? 'Mekel'), $body['signer1_signature'] ?? null,
                    trim($body['signer2_name'] ?? ''), trim($body['signer2_title'] ?? 'STT'), $body['signer2_signature'] ?? null,
                    trim($body['signer3_name'] ?? ''), trim($body['signer3_title'] ?? 'Panitia'), $body['signer3_signature'] ?? null,
                    trim($body['watermark_text'] ?? 'ST. SATYA DHARMA GIRI • DESA MANGGUH'),
                    trim($body['cert_type'] ?? 'Futsal Partisipasi'),
                    trim($body['intro_text'] ?? 'Diberikan Kepada :'),
                    trim($body['recipient_label'] ?? ''),
                    trim($body['activity_label'] ?? 'Atas partisipasinya dalam :'),
                ]);
                $createdIds[] = (int)$pdo->lastInsertId();
            }

            jsonResponse([
                'success' => true,
                'message' => count($createdIds) . ' piagam grup berhasil dibuat sekaligus!',
                'ids' => $createdIds,
                'id' => $createdIds[0] ?? 0
            ]);
        }

        case 'update_certificate': {
            $body = getJsonBody();
            $id = (int)($body['id'] ?? 0);
            if ($id <= 0) jsonResponse(['success' => false, 'message' => 'ID tidak valid'], 400);
            $stmt = $pdo->prepare("UPDATE certificates SET organization_id=?, certificate_number=?, recipient_name=?, recipient_role=?, title=?, event_name=?, description=?, important_data=?, issue_place=?, issue_date=?, signer1_name=?, signer1_title=?, signer1_signature=?, signer2_name=?, signer2_title=?, signer2_signature=?, signer3_name=?, signer3_title=?, signer3_signature=?, cert_type=?, intro_text=?, recipient_label=?, activity_label=? WHERE id=?");
            $stmt->execute([
                (int)$body['organization_id'], trim($body['certificate_number']), trim($body['recipient_name']),
                trim($body['recipient_role'] ?? ''), trim($body['title'] ?? 'PIAGAM PENGHARGAAN'),
                trim($body['event_name']), trim($body['description']), trim($body['important_data'] ?? ''),
                trim($body['issue_place'] ?? 'Mangguh'), trim($body['issue_date']),
                trim($body['signer1_name']), trim($body['signer1_title']), $body['signer1_signature'] ?? null,
                trim($body['signer2_name'] ?? ''), trim($body['signer2_title'] ?? ''), $body['signer2_signature'] ?? null,
                trim($body['signer3_name'] ?? ''), trim($body['signer3_title'] ?? ''), $body['signer3_signature'] ?? null,
                trim($body['cert_type'] ?? 'Partisipasi'),
                trim($body['intro_text'] ?? 'Diberikan Kepada :'),
                trim($body['recipient_label'] ?? ''),
                trim($body['activity_label'] ?? 'Atas partisipasinya dalam :'),
                $id
            ]);
            jsonResponse(['success' => true, 'message' => 'Data piagam berhasil diperbarui']);
        }

        case 'toggle_status': {
            $body = getJsonBody();
            $status = ($body['status'] ?? '') === 'REVOKED' ? 'REVOKED' : 'VALID';
            $pdo->prepare("UPDATE certificates SET status = ? WHERE id = ?")->execute([$status, (int)($body['id'] ?? 0)]);
            jsonResponse(['success' => true, 'message' => 'Status piagam diperbarui menjadi ' . $status]);
        }

        case 'delete_certificate': {
            $body = getJsonBody();
            $pdo->prepare("DELETE FROM certificates WHERE id = ?")->execute([(int)($body['id'] ?? 0)]);
            jsonResponse(['success' => true, 'message' => 'Piagam berhasil dihapus']);
        }

        default:
            jsonResponse(['success' => false, 'message' => 'Endpoint tidak dikenal'], 404);
    }
} catch (Throwable $e) {
    jsonResponse(['success' => false, 'message' => 'Error: ' . $e->getMessage()], 500);
}
