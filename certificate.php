<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/templates.php';
$pdo = getDbConnection();

$id = (int)($_GET['id'] ?? 0);
$code = trim($_GET['code'] ?? '');
$all = (int)($_GET['all'] ?? 0);
$categoryId = (int)($_GET['category_id'] ?? 0);

$categoryName = '';
if ($all === 1) {
    $stmt = $pdo->query("
        SELECT c.*, o.name AS organization_name, o.code AS organization_code, o.region AS organization_region, o.accent_color
        FROM certificates c
        JOIN organizations o ON o.id = c.organization_id
        WHERE c.status = 'VALID'
        ORDER BY COALESCE(c.category_id, 999) ASC, c.id ASC
    ");
    $certs = $stmt->fetchAll();
} elseif ($categoryId > 0) {
    $catNameStmt = $pdo->prepare("SELECT name FROM certificate_categories WHERE id = ?");
    $catNameStmt->execute([$categoryId]);
    $categoryName = (string)($catNameStmt->fetchColumn() ?: 'Kategori');

    $stmt = $pdo->prepare("
        SELECT c.*, o.name AS organization_name, o.code AS organization_code, o.region AS organization_region, o.accent_color
        FROM certificates c
        JOIN organizations o ON o.id = c.organization_id
        WHERE c.category_id = ? AND c.status = 'VALID'
        ORDER BY c.id ASC
    ");
    $stmt->execute([$categoryId]);
    $certs = $stmt->fetchAll();
} elseif ($id > 0) {
    $stmt = $pdo->prepare("
        SELECT c.*, o.name AS organization_name, o.code AS organization_code, o.region AS organization_region, o.accent_color
        FROM certificates c
        JOIN organizations o ON o.id = c.organization_id
        WHERE c.id = ?
    ");
    $stmt->execute([$id]);
    $certs = $stmt->fetchAll();
} elseif ($code !== '') {
    $stmt = $pdo->prepare("
        SELECT c.*, o.name AS organization_name, o.code AS organization_code, o.region AS organization_region, o.accent_color
        FROM certificates c
        JOIN organizations o ON o.id = c.organization_id
        WHERE c.unique_code = ? OR c.certificate_number = ?
        LIMIT 1
    ");
    $stmt->execute([$code, $code]);
    $certs = $stmt->fetchAll();
} else {
    $stmt = $pdo->query("
        SELECT c.*, o.name AS organization_name, o.code AS organization_code, o.region AS organization_region, o.accent_color
        FROM certificates c
        JOIN organizations o ON o.id = c.organization_id
        ORDER BY c.id ASC LIMIT 1
    ");
    $certs = $stmt->fetchAll();
}

if (empty($certs)) {
    die('Piagam tidak ditemukan di database.');
}
$cert = $certs[0];
$isBatch = count($certs) > 1;

function e(?string $str): string {
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

function formatIndoDate(string $dateStr): string {
    $months = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
    ];
    $ts = strtotime($dateStr);
    if (!$ts) return $dateStr;
    return date('d', $ts) . ' ' . $months[(int)date('n', $ts)] . ' ' . date('Y', $ts);
}

$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
$scheme = $isHttps ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$verifyHost = ($host === 'download.piagamfutsalstsdg.devcoreit.tech') ? 'piagamfutsalstsdg.devcoreit.tech' : $host;
$dir = rtrim(str_replace('\\', '/', dirname($_SERVER['PHP_SELF'])), '/');
$verifyUrl = $scheme . '://' . $verifyHost . $dir . '/verify.php?code=' . urlencode($cert['unique_code']);

$accent = $cert['accent_color'] ?: '#1e3a8a';
$tpl = getCertificateTemplate((int)($cert['template_id'] ?? 1));
$watermarkPattern = trim($cert['watermark_text'] ?: 'SATYA DHARMA GIRI • DOKUMEN RESMI') . ' • ' . $cert['unique_code'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($cert['title']) ?> — <?= e($cert['recipient_name']) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Great+Vibes&family=Montserrat:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="public/js/vendor/qrcode.min.js"></script>
    <script src="public/js/vendor/html2canvas.min.js"></script>
    <script src="public/js/vendor/html2pdf.bundle.min.js"></script>
    <script src="public/js/vendor/jszip.min.js"></script>
    <style>
        @page {
            size: A4 landscape;
            margin: 0;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            background: #eff6ff;
            font-family: 'Montserrat', sans-serif;
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 20px;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        .toolbar {
            width: 297mm;
            max-width: 100%;
            background: #ffffff;
            border: 1px solid #bfdbfe;
            border-radius: 14px;
            padding: 12px 18px;
            margin-bottom: 18px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
            color: #0f172a;
            box-shadow: 0 6px 20px rgba(30, 64, 175, 0.08);
        }
        .toolbar-actions { display: flex; gap: 10px; flex-wrap: wrap; }
        .btn {
            border: none;
            padding: 9px 16px;
            border-radius: 8px;
            font-weight: 700;
            font-size: 0.85rem;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-family: inherit;
        }
        .btn-blue { background: linear-gradient(135deg, #2563eb, #1d4ed8); color: #ffffff; }
        .btn-green { background: #059669; color: #ffffff; }
        .btn-light { background: #f1f5f9; color: #334155; border: 1px solid #cbd5e1; }

        /* A4 Landscape Sheet */
        .sheet {
            width: 1122px;
            height: 794px;
            background: #ffffff;
            position: relative;
            overflow: hidden;
            box-shadow: 0 25px 60px rgba(15, 23, 42, 0.22);
            padding: 24px;
            color: #0f172a;
            margin-bottom: 24px;
            page-break-after: always;
            break-after: page;
        }
        .sheet:last-of-type {
            page-break-after: auto;
            break-after: auto;
        }

        /* True SVG Gold Braided Rope Frame */
        .svg-border-overlay {
            position: absolute;
            top: 18px;
            left: 18px;
            width: 1086px;
            height: 758px;
            pointer-events: none;
            z-index: 5;
        }

        .inner-frame {
            width: 100%;
            height: 100%;
            padding: 38px 60px 34px;
            position: relative;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            overflow: hidden;
            background: <?= $tpl['bg'] ?>;
        }

        /* WATERMARK 1: Laurel Wreath + Stars SVG in Center */
        .watermark-wreath {
            position: absolute;
            top: 52%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 170mm;
            height: 138mm;
            opacity: 0.11;
            pointer-events: none;
            z-index: 1;
        }

        /* WATERMARK 2: Center Emblem Logo */
        .watermark-logo {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 92mm;
            height: 92mm;
            opacity: 0.085;
            pointer-events: none;
            z-index: 1;
            border-radius: 50%;
        }

        /* WATERMARK 0: Luxury Security Lines & Micro-Dots SVG */
        .bg-luxury-security {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: 0;
            opacity: 0.42;
        }

        /* WATERMARK 3: Luxury Security Line & Dot Microtext with Authenticity Code */
        .watermark-pattern {
            position: absolute;
            inset: -35mm;
            z-index: 1;
            pointer-events: none;
            display: flex;
            flex-direction: column;
            justify-content: space-around;
            transform: rotate(-18deg);
            opacity: 0.085;
            user-select: none;
        }
        .watermark-row {
            white-space: nowrap;
            font-size: 7.5pt;
            font-weight: 700;
            letter-spacing: 0.18em;
            color: #1e3a8a;
            text-transform: uppercase;
            border-top: 1px dotted #b45309;
            border-bottom: 1px dotted #1e3a8a;
            padding: 3px 0;
        }

        /* TOP HEADER */
        .cert-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: relative;
            z-index: 3;
            padding: 0 4mm;
        }
        .header-left {
            display: flex;
            align-items: center;
            gap: 10px;
            min-width: 68mm;
        }
        .header-logo {
            width: 96px;
            height: 96px;
            object-fit: contain;
            border: none;
            box-shadow: none;
            background: transparent;
            mix-blend-mode: multiply;
        }
        .header-center {
            text-align: center;
            flex: 1;
        }
        .org-umbrella {
            font-size: 8pt;
            font-weight: 700;
            letter-spacing: 0.22em;
            color: #64748b;
            text-transform: uppercase;
        }
        .org-name {
            font-size: 13.5pt;
            font-weight: 800;
            color: #1e3a8a;
            letter-spacing: 0.1em;
            margin-top: 2px;
        }
        .cert-number {
            font-size: 8.5pt;
            font-weight: 600;
            color: #475569;
            margin-top: 2px;
        }
        .header-right {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 10px;
            min-width: 68mm;
        }

        /* MAIN BODY */
        .cert-body {
            text-align: center;
            position: relative;
            z-index: 3;
            margin-top: -1mm;
        }
        .script-title {
            font-family: 'Great Vibes', cursive;
            font-size: 48pt;
            font-weight: 400;
            line-height: 1.15;
            color: <?= e($tpl['primary']) ?>;
            margin-bottom: 4px;
            padding: 0 12px;
        }
        .subtitle {
            font-size: 11.5pt;
            font-weight: 500;
            color: #475569;
            margin-bottom: 10px;
        }
        .recipient-name {
            font-family: 'Montserrat', sans-serif;
            font-size: 27pt;
            font-weight: 800;
            color: #0f172a;
            letter-spacing: 0.07em;
            text-transform: uppercase;
            margin-bottom: 6px;
        }
        .recipient-role {
            display: inline-block;
            font-size: 10pt;
            font-weight: 700;
            color: #92400e;
            background: rgba(245, 158, 11, 0.1);
            border: 1px solid rgba(217, 119, 6, 0.35);
            padding: 3px 14px;
            border-radius: 999px;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            margin-bottom: 8px;
        }
        .description {
            font-size: 10.5pt;
            line-height: 1.5;
            color: #334155;
            max-width: 195mm;
            margin: 0 auto 6px;
        }
        .event-name {
            font-size: 13pt;
            font-weight: 800;
            color: #0f172a;
            letter-spacing: 0.03em;
            margin-bottom: 4px;
        }
        .issue-date-line {
            font-size: 10.5pt;
            color: #475569;
            font-weight: 500;
        }

        /* FOOTER */
        .cert-footer {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            gap: 10mm;
            position: relative;
            z-index: 3;
            padding: 0 4mm;
        }
        .signatures-3 {
            flex: 1;
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 8mm;
            align-items: end;
        }
        .sig-col {
            text-align: center;
            position: relative;
        }
        .sig-top-title {
            font-size: 10.5pt;
            font-weight: 700;
            color: #1e3a8a;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            margin-bottom: 1px;
        }
        .sig-image-wrap {
            height: 17mm;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
        }
        .sig-image-wrap img {
            max-height: 16mm;
            max-width: 44mm;
            object-fit: contain;
            mix-blend-mode: multiply;
            position: relative;
            z-index: 2;
        }
        .seal-stamp {
            position: absolute;
            right: -4px;
            top: -4px;
            width: 54px;
            height: 54px;
            opacity: 0.34;
            z-index: 1;
            pointer-events: none;
            transform: rotate(-10deg);
        }
        .sig-line {
            border-top: 1.3px solid #1e293b;
            padding-top: 4px;
            font-size: 10.5pt;
            font-weight: 700;
            color: #0f172a;
        }

        /* Center QR Verification */
        .qr-center {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            gap: 3px;
        }
        .qr-box {
            padding: 0;
            background: transparent;
            border: none;
            box-shadow: none;
        }
        #qrcode {
            width: 64px;
            height: 64px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .qr-code-text {
            font-family: ui-monospace, monospace;
            font-size: 7.5pt;
            font-weight: 700;
            color: #0f172a;
        }
        .qr-label {
            font-size: 6.8pt;
            font-weight: 700;
            color: #1d4ed8;
            letter-spacing: 0.06em;
            text-transform: uppercase;
        }

        .revoked-stamp {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-18deg);
            border: 6px solid #dc2626;
            color: #dc2626;
            font-size: 32pt;
            font-weight: 900;
            padding: 10px 28px;
            border-radius: 12px;
            background: rgba(255,255,255,0.92);
            z-index: 20;
        }

        @media print {
            body { background: none; padding: 0; }
            .toolbar { display: none !important; }
            .sheet { width: 297mm; height: 210mm; padding: 6mm; box-shadow: none; margin: 0; }
            .svg-border-overlay { top: 5mm; left: 5mm; width: 287mm; height: 200mm; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <div>
            <strong style="color:#1e3a8a;"><?= $categoryId > 0 ? 'Download / Cetak Kategori: ' . e($categoryName) . ' (' . count($certs) . ' Lembar A4)' : ($isBatch ? 'Download / Cetak Semua Piagam (' . count($certs) . ' Lembar A4)' : 'Preview Piagam A4 Landscape') ?></strong> •
            <span style="color:#64748b;font-size:0.85rem;"><?= $isBatch ? 'Pilih "Save as PDF" pada dialog cetak untuk menyimpan semua sekaligus' : e($cert['unique_code']) ?></span>
        </div>
        <div class="toolbar-actions">
            <button id="btnDownloadJpg" class="btn btn-green" onclick="downloadJpg()">🖼️ <?= $isBatch ? 'Download Semua JPG (ZIP)' : 'Download JPG' ?></button>
            <button id="btnDownloadPdf" class="btn btn-blue" onclick="downloadPdf()">📥 <?= $isBatch ? 'Download Semua PDF (' . count($certs) . ')' : 'Download PDF' ?></button>
            <button class="btn btn-light" onclick="window.print()">🖨️ Cetak</button>
            <?php if (!$isBatch): ?>
                <a class="btn btn-light" href="verify.php?code=<?= urlencode($cert['unique_code']) ?>" target="_blank">🔍 Uji Scan Verifikasi</a>
            <?php endif; ?>
            <a class="btn btn-light" href="index.php">← Kembali ke Dashboard</a>
        </div>
    </div>

    <div id="sheetsWrapper">
    <?php
    $qrItems = [];
    foreach ($certs as $idx => $cert):
        $tpl = getCertificateTemplate((int)($cert['template_id'] ?? 1));
        $certVerifyUrl = $scheme . '://' . $verifyHost . $dir . '/verify.php?code=' . urlencode($cert['unique_code']);
        $qrId = 'qrcode_' . $idx;
        $qrItems[] = ['id' => $qrId, 'url' => $certVerifyUrl];
        $gId = 'goldFoil_' . $idx;
        $pId = 'guilloche_' . $idx;
        $cId = 'cornerTL_' . $idx;
        $mId = 'microDots_' . $idx;
    ?>
    <div class="sheet" data-filename="<?= e(preg_replace('/[^A-Za-z0-9_-]/', '-', $cert['recipient_name'] . '-' . $cert['unique_code'])) ?>">
        <!-- SVG Luxury Guilloché & Ornate Filigree Border -->
        <svg class="svg-border-overlay" viewBox="0 0 1000 700" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg">
            <defs>
                <linearGradient id="<?= $gId ?>" x1="0%" y1="0%" x2="100%" y2="100%">
                    <stop offset="0%" stop-color="<?= e($tpl['primary']) ?>"/>
                    <stop offset="35%" stop-color="<?= e($tpl['light']) ?>"/>
                    <stop offset="70%" stop-color="<?= e($tpl['primary']) ?>"/>
                    <stop offset="100%" stop-color="<?= e($tpl['secondary']) ?>"/>
                </linearGradient>
                <pattern id="<?= $pId ?>" width="24" height="24" patternUnits="userSpaceOnUse">
                    <rect width="24" height="24" fill="#fffdf7"/>
                    <?= getTemplatePatternSvg($tpl, $gId) ?>
                </pattern>
            </defs>

            <rect x="6" y="6" width="988" height="688" fill="none" stroke="url(#<?= $gId ?>)" stroke-width="4"/>
            <path d="M8,8 H992 V692 H8 Z M26,26 V674 H974 V26 Z" fill="url(#<?= $pId ?>)" fill-rule="evenodd"/>
            <rect x="26" y="26" width="948" height="648" fill="none" stroke="<?= e($tpl['primary']) ?>" stroke-width="2.2"/>
            <rect x="31" y="31" width="938" height="638" fill="none" stroke="<?= e($tpl['secondary']) ?>" stroke-width="0.9" opacity="0.7"/>

            <g id="<?= $cId ?>" transform="translate(8,8)">
                <path d="M0,0 L56,0 C40,6 28,16 24,24 C16,28 6,40 0,56 Z" fill="url(#<?= $gId ?>)" stroke="<?= e($tpl['primary']) ?>" stroke-width="1"/>
                <path d="M6,6 L38,6 C26,12 18,20 12,32 L6,38 Z" fill="<?= e($tpl['secondary']) ?>" opacity="0.9"/>
                <circle cx="16" cy="16" r="5" fill="<?= e($tpl['light']) ?>" stroke="<?= e($tpl['primary']) ?>" stroke-width="1"/>
                <path d="M26,14 Q40,14 48,6 M14,26 Q14,40 6,48" fill="none" stroke="<?= e($tpl['light']) ?>" stroke-width="1.3"/>
            </g>
            <use href="#<?= $cId ?>" transform="translate(1000,0) scale(-1,1)"/>
            <use href="#<?= $cId ?>" transform="translate(0,700) scale(1,-1)"/>
            <use href="#<?= $cId ?>" transform="translate(1000,700) scale(-1,-1)"/>
        </svg>

        <div class="inner-frame" style="background:<?= $tpl['bg'] ?>;">
            <svg class="bg-luxury-security" viewBox="0 0 1000 700" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg">
                <defs>
                    <pattern id="<?= $mId ?>" width="16" height="16" patternUnits="userSpaceOnUse">
                        <circle cx="4" cy="4" r="0.85" fill="<?= e($tpl['primary']) ?>" opacity="0.32"/>
                        <circle cx="12" cy="12" r="0.7" fill="<?= e($tpl['secondary']) ?>" opacity="0.24"/>
                        <line x1="0" y1="8" x2="16" y2="8" stroke="<?= e($tpl['primary']) ?>" stroke-width="0.25" stroke-dasharray="1 3" opacity="0.3"/>
                    </pattern>
                </defs>
                <rect width="1000" height="700" fill="url(#<?= $mId ?>)"/>
                <path d="M0,120 Q250,40 500,120 T1000,120" fill="none" stroke="<?= e($tpl['primary']) ?>" stroke-width="0.9" stroke-dasharray="3 2" opacity="0.38"/>
                <path d="M0,132 Q250,52 500,132 T1000,132" fill="none" stroke="<?= e($tpl['secondary']) ?>" stroke-width="0.6" opacity="0.25"/>
                <path d="M0,565 Q250,645 500,565 T1000,565" fill="none" stroke="<?= e($tpl['primary']) ?>" stroke-width="0.9" stroke-dasharray="3 2" opacity="0.38"/>
                <path d="M0,577 Q250,657 500,577 T1000,577" fill="none" stroke="<?= e($tpl['secondary']) ?>" stroke-width="0.6" opacity="0.25"/>
                <circle cx="500" cy="350" r="215" fill="none" stroke="<?= e($tpl['primary']) ?>" stroke-width="0.8" stroke-dasharray="2 4" opacity="0.32"/>
                <circle cx="500" cy="350" r="228" fill="none" stroke="<?= e($tpl['secondary']) ?>" stroke-width="0.6" stroke-dasharray="1 5" opacity="0.25"/>
            </svg>

            <svg class="watermark-wreath" viewBox="0 0 600 450" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M165 360 C110 310, 95 210, 145 110" stroke="#64748b" stroke-width="4" fill="none"/>
                <g fill="#64748b">
                    <ellipse cx="135" cy="335" rx="18" ry="8" transform="rotate(-35 135 335)"/>
                    <ellipse cx="118" cy="300" rx="18" ry="8" transform="rotate(-25 118 300)"/>
                    <ellipse cx="106" cy="260" rx="18" ry="8" transform="rotate(-15 106 260)"/>
                    <ellipse cx="103" cy="220" rx="18" ry="8" transform="rotate(0 103 220)"/>
                    <ellipse cx="108" cy="180" rx="18" ry="8" transform="rotate(15 108 180)"/>
                    <ellipse cx="122" cy="142" rx="18" ry="8" transform="rotate(30 122 142)"/>
                    <ellipse cx="145" cy="108" rx="16" ry="7" transform="rotate(45 145 108)"/>
                </g>
                <path d="M435 360 C490 310, 505 210, 455 110" stroke="#64748b" stroke-width="4" fill="none"/>
                <g fill="#64748b">
                    <ellipse cx="465" cy="335" rx="18" ry="8" transform="rotate(35 465 335)"/>
                    <ellipse cx="482" cy="300" rx="18" ry="8" transform="rotate(25 482 300)"/>
                    <ellipse cx="494" cy="260" rx="18" ry="8" transform="rotate(15 494 260)"/>
                    <ellipse cx="497" cy="220" rx="18" ry="8" transform="rotate(0 497 220)"/>
                    <ellipse cx="492" cy="180" rx="18" ry="8" transform="rotate(-15 492 180)"/>
                    <ellipse cx="478" cy="142" rx="18" ry="8" transform="rotate(-30 478 142)"/>
                    <ellipse cx="455" cy="108" rx="16" ry="7" transform="rotate(-45 455 108)"/>
                </g>
                <polygon points="300,378 306,392 321,392 309,401 313,416 300,407 287,416 291,401 279,392 294,392" fill="#64748b"/>
                <polygon points="245,375 249,385 260,385 251,391 254,401 245,395 236,401 239,391 230,385 241,385" fill="#64748b"/>
                <polygon points="355,375 359,385 370,385 361,391 364,401 355,395 346,401 349,391 340,385 351,385" fill="#64748b"/>
            </svg>

            <img class="watermark-logo" src="assets/logo-satya-dharma-giri.jpeg" alt="Watermark Logo">

            <?php if ($cert['status'] === 'REVOKED'): ?>
                <div class="revoked-stamp">TIDAK BERLAKU / DICABUT</div>
            <?php endif; ?>

            <div class="cert-header">
                <div class="header-left">
                    <img class="header-logo" src="assets/logo-satya-dharma-giri.jpeg" alt="ST. Satya Dharma Giri">
                </div>
                <div class="header-right">
                    <div style="text-align:right;font-size:6.8pt;font-weight:700;color:#475569;line-height:1.35;">
                        SCAN KEASLIAN<br>
                        <span style="font-family:monospace;color:<?= e($tpl['secondary']) ?>;"><?= e($cert['unique_code']) ?></span>
                    </div>
                    <div class="qr-box">
                        <div id="<?= $qrId ?>" class="qrcode-el"></div>
                    </div>
                </div>
            </div>

            <div class="cert-body" style="padding:0 8mm;margin-top:-7mm;">
                <div class="script-title" style="font-size:56pt;margin-bottom:2px;color:<?= e($tpl['primary']) ?>;"><?= e(ucwords(strtolower($cert['title']))) ?></div>
                <div style="font-size:11pt;font-weight:600;color:#475569;letter-spacing:0.04em;margin-bottom:8px;">Nomor Piagam : <strong style="color:#0f172a;"><?= e($cert['certificate_number']) ?></strong></div>
                <div class="subtitle" style="font-size:12pt;margin-bottom:4px;"><?= e($cert['intro_text'] ?: 'Diberikan Kepada :') ?></div>
                <div class="recipient-name" style="font-size:32pt;margin-bottom:2px;">
                    <?php if (!empty($cert['recipient_label'])): ?>
                        <span style="font-weight:600;color:#475569;font-size:21pt;letter-spacing:0.04em;"><?= e($cert['recipient_label']) ?></span>
                    <?php endif; ?>
                    <?= e($cert['recipient_name']) ?>
                </div>
                <div style="width:130mm;height:2px;margin:5px auto 8px;background:linear-gradient(90deg,transparent,<?= e($tpl['primary']) ?>,<?= e($tpl['secondary']) ?>,<?= e($tpl['primary']) ?>,transparent);"></div>
                <?php if (!empty($cert['recipient_role'])): ?>
                    <div><span class="recipient-role" style="color:<?= e($tpl['primary']) ?>;border-color:<?= e($tpl['primary']) ?>;"><?= e($cert['recipient_role']) ?></span></div>
                <?php endif; ?>
                <div style="font-size:11pt;color:#475569;font-weight:600;margin-bottom:4px;"><?= e($cert['activity_label'] ?: 'Atas partisipasinya dalam :') ?></div>
                <div class="event-name" style="font-size:15.5pt;line-height:1.35;margin-bottom:6px;color:#0f172a;"><?= nl2br(e($cert['event_name'])) ?></div>
                <div class="description" style="font-style:italic;font-size:11pt;line-height:1.5;max-width:205mm;margin-bottom:8px;"><?= nl2br(e($cert['description'])) ?></div>
                <div class="issue-date-line" style="font-size:11.5pt;font-weight:700;color:<?= e($tpl['secondary']) ?>;"><?= e($cert['issue_place']) ?>, <?= e(formatIndoDate($cert['issue_date'])) ?></div>
            </div>

            <div class="cert-footer" style="padding: 0 14mm; margin-bottom: 2mm;">
                <div class="signatures-3" style="gap: 16mm;">
                    <div class="sig-col">
                        <div class="sig-top-title" style="color:<?= e($tpl['secondary']) ?>;"><?= e($cert['signer1_title'] ?: 'Mekel') ?></div>
                        <div class="sig-image-wrap"><?php if (!empty($cert['signer1_signature'])): ?><img src="<?= e($cert['signer1_signature']) ?>" alt="TTD 1"><?php endif; ?></div>
                        <div class="sig-line">( <?= e($cert['signer1_name']) ?> )</div>
                    </div>
                    <div class="sig-col">
                        <div class="sig-top-title" style="color:<?= e($tpl['secondary']) ?>;"><?= e($cert['signer2_title'] ?: 'STT') ?></div>
                        <div class="sig-image-wrap"><?php if (!empty($cert['signer2_signature'])): ?><img src="<?= e($cert['signer2_signature']) ?>" alt="TTD 2"><?php endif; ?></div>
                        <div class="sig-line">( <?= e($cert['signer2_name'] ?: '................') ?> )</div>
                    </div>
                    <div class="sig-col">
                        <div class="sig-top-title" style="color:<?= e($tpl['secondary']) ?>;"><?= e($cert['signer3_title'] ?: 'Panitia') ?></div>
                        <div class="sig-image-wrap"><?php if (!empty($cert['signer3_signature'])): ?><img src="<?= e($cert['signer3_signature']) ?>" alt="TTD 3"><?php endif; ?></div>
                        <div class="sig-line">( <?= e($cert['signer3_name'] ?: '................') ?> )</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
    </div>

    <script>
        (function() {
            const items = <?= json_encode($qrItems) ?>;
            items.forEach(item => {
                const qrContainer = document.getElementById(item.id);
                if (!qrContainer) return;
                if (typeof QRCode !== 'undefined') {
                    new QRCode(qrContainer, {
                        text: item.url,
                        width: 62,
                        height: 62,
                        colorDark: '#0f172a',
                        colorLight: '#ffffff',
                        correctLevel: QRCode.CorrectLevel.M
                    });
                } else {
                    const img = document.createElement('img');
                    img.src = 'https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=' + encodeURIComponent(item.url);
                    img.style.width = '62px';
                    img.style.height = '62px';
                    qrContainer.appendChild(img);
                }
            });
        })();

        async function downloadPdf() {
            const btn = document.getElementById('btnDownloadPdf');
            const wrapper = document.getElementById('sheetsWrapper');
            if (!wrapper || typeof html2pdf === 'undefined') {
                window.print();
                return;
            }
            const origText = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '⏳ Menyiapkan PDF...';

            const sheets = wrapper.querySelectorAll('.sheet');
            sheets.forEach(s => { s.style.marginBottom = '0'; s.style.boxShadow = 'none'; });

            const filename = <?= json_encode($categoryId > 0 ? ('Piagam-' . preg_replace('/[^A-Za-z0-9_-]/', '-', $categoryName) . '.pdf') : ($isBatch ? 'Semua-Piagam-STT-2026.pdf' : ('Piagam-' . preg_replace('/[^A-Za-z0-9_-]/', '-', $cert['recipient_name']) . '.pdf'))) ?>;
            try {
                await html2pdf().set({
                    margin: 0,
                    filename: filename,
                    image: { type: 'jpeg', quality: 0.98 },
                    html2canvas: { scale: 2, useCORS: true, logging: false },
                    jsPDF: { unit: 'mm', format: 'a4', orientation: 'landscape' },
                    pagebreak: { mode: ['css', 'legacy'] }
                }).from(wrapper).save();
            } finally {
                sheets.forEach(s => { s.style.marginBottom = '24px'; s.style.boxShadow = '0 25px 60px rgba(15, 23, 42, 0.22)'; });
                btn.disabled = false;
                btn.innerHTML = origText;
            }
        }

        async function downloadJpg() {
            const btn = document.getElementById('btnDownloadJpg');
            const wrapper = document.getElementById('sheetsWrapper');
            if (!wrapper || typeof html2canvas === 'undefined') {
                alert('Library JPG sedang dimuat, silakan coba lagi sebentar.');
                return;
            }
            const origText = btn.innerHTML;
            btn.disabled = true;
            const sheets = Array.from(wrapper.querySelectorAll('.sheet'));

            try {
                if (sheets.length === 1) {
                    btn.innerHTML = '⏳ Membuat JPG...';
                    const s = sheets[0];
                    s.style.boxShadow = 'none';
                    const canvas = await html2canvas(s, { scale: 2.5, width: 1122, height: 794, scrollX: 0, scrollY: 0, useCORS: true, logging: false });
                    s.style.boxShadow = '0 25px 60px rgba(15, 23, 42, 0.22)';
                    const a = document.createElement('a');
                    a.href = canvas.toDataURL('image/jpeg', 0.96);
                    a.download = 'Piagam-' + (s.dataset.filename || 'STT') + '.jpg';
                    a.click();
                } else if (typeof JSZip !== 'undefined') {
                    const zip = new JSZip();
                    for (let i = 0; i < sheets.length; i++) {
                        btn.innerHTML = `⏳ Membuat JPG (${i + 1}/${sheets.length})...`;
                        const s = sheets[i];
                        s.style.boxShadow = 'none';
                        const canvas = await html2canvas(s, { scale: 2.5, width: 1122, height: 794, scrollX: 0, scrollY: 0, useCORS: true, logging: false });
                        s.style.boxShadow = '0 25px 60px rgba(15, 23, 42, 0.22)';
                        const dataUrl = canvas.toDataURL('image/jpeg', 0.95);
                        const base64 = dataUrl.split(',')[1];
                        const numPrefix = String(i + 1).padStart(2, '0');
                        zip.file(`${numPrefix}-Piagam-${s.dataset.filename || i}.jpg`, base64, { base64: true });
                    }
                    btn.innerHTML = '⏳ Mengemas ZIP...';
                    const blob = await zip.generateAsync({ type: 'blob' });
                    const a = document.createElement('a');
                    a.href = URL.createObjectURL(blob);
                    const zipName = <?= json_encode($categoryId > 0 ? ('Piagam-' . preg_replace('/[^A-Za-z0-9_-]/', '-', $categoryName) . '-JPG.zip') : 'Semua-Piagam-STT-2026-JPG.zip') ?>;
                    a.download = zipName;
                    a.click();
                }
            } finally {
                btn.disabled = false;
                btn.innerHTML = origText;
            }
        }

        const autoDl = new URLSearchParams(location.search).get('autodownload');
        if (autoDl === '1' || autoDl === 'pdf') {
            window.addEventListener('load', () => setTimeout(downloadPdf, 800));
        } else if (autoDl === 'jpg') {
            window.addEventListener('load', () => setTimeout(downloadJpg, 800));
        }
    </script>
</body>
</html>
