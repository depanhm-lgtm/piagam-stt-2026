<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/templates.php';
$pdo = getDbConnection();

$code = trim($_GET['code'] ?? '');
$cert = null;
$searched = ($code !== '');

if ($searched) {
    $stmt = $pdo->prepare("
        SELECT c.*, o.name AS organization_name, o.code AS organization_code, o.region AS organization_region, o.accent_color
        FROM certificates c
        JOIN organizations o ON o.id = c.organization_id
        WHERE c.unique_code = ? OR c.certificate_number = ?
        LIMIT 1
    ");
    $stmt->execute([$code, $code]);
    $cert = $stmt->fetch();

    if ($cert) {
        $upd = $pdo->prepare("UPDATE certificates SET scan_count = scan_count + 1, last_scanned_at = NOW() WHERE id = ?");
        $upd->execute([$cert['id']]);
        $cert['scan_count'] = (int)$cert['scan_count'] + 1;

        $log = $pdo->prepare("INSERT INTO verification_logs (certificate_id, ip_address, user_agent) VALUES (?, ?, ?)");
        $log->execute([
            $cert['id'],
            $_SERVER['REMOTE_ADDR'] ?? '',
            substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 250)
        ]);
    }
}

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

$tpl = $cert ? getCertificateTemplate((int)($cert['template_id'] ?? 1)) : getCertificateTemplate(1);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Keaslian Piagam — DevCore</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Great+Vibes&family=Montserrat:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg: #f1f5f9;
            --card: #ffffff;
            --border: #dbeafe;
            --text: #0f172a;
            --muted: #64748b;
            --green: #059669;
            --red: #dc2626;
            --blue: #2563eb;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
            background: linear-gradient(180deg, #eff6ff 0%, #f8fafc 50%, #f1f5f9 100%);
            color: var(--text);
            min-height: 100vh;
            padding: 24px 16px 40px;
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        .container { width: 100%; max-width: 880px; }
        .header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 18px;
            gap: 12px;
        }
        .brand h1 { font-size: 1.35rem; letter-spacing: -0.02em; }
        .brand p { font-size: 0.82rem; color: var(--muted); font-weight: 600; }
        .trust-pill {
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            color: #1e3a8a;
            padding: 7px 14px;
            border-radius: 999px;
            font-size: 0.78rem;
            font-weight: 700;
        }

        .search-box {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 14px;
            margin-bottom: 20px;
            display: flex;
            gap: 10px;
            box-shadow: 0 4px 16px rgba(15, 23, 42, 0.04);
        }
        .search-box input {
            flex: 1;
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            color: var(--text);
            padding: 12px 14px;
            border-radius: 10px;
            font-size: 0.94rem;
            outline: none;
        }
        .search-box input:focus { border-color: var(--blue); background: #fff; }
        .search-box button {
            background: linear-gradient(135deg, #2563eb, #1e40af);
            color: #fff;
            font-weight: 700;
            border: none;
            padding: 0 22px;
            border-radius: 10px;
            cursor: pointer;
            font-size: 0.94rem;
            font-family: inherit;
        }

        .status-card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 18px 45px rgba(30, 64, 175, 0.08);
        }
        .status-banner { padding: 22px 24px; display: flex; align-items: center; gap: 16px; }
        .status-banner.valid { background: linear-gradient(135deg, #ecfdf5, #d1fae5); border-bottom: 1px solid #a7f3d0; }
        .status-banner.revoked, .status-banner.notfound { background: linear-gradient(135deg, #fef2f2, #fee2e2); border-bottom: 1px solid #fecaca; }
        .badge-icon {
            width: 54px; height: 54px; border-radius: 16px;
            display: flex; align-items: center; justify-content: center;
            font-size: 26px; font-weight: 800; flex-shrink: 0;
        }
        .valid .badge-icon { background: #10b981; color: #fff; }
        .revoked .badge-icon, .notfound .badge-icon { background: #ef4444; color: #fff; }
        .status-banner h2 { font-size: 1.2rem; font-weight: 800; margin-bottom: 3px; color: #0f172a; }
        .status-banner p { font-size: 0.88rem; color: #334155; }

        /* Visual Certificate Display */
        .cert-display-wrap {
            padding: 20px 24px;
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
        }
        .cert-display-label {
            font-size: 0.78rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: #1e3a8a;
            margin-bottom: 10px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .preview-stage { width: 100%; position: relative; overflow: hidden; margin: 0 auto; }
        .cert-sheet {
            width: 1122px;
            height: 794px;
            background: #ffffff;
            position: relative;
            overflow: hidden;
            padding: 24px;
            transform-origin: top left;
            box-shadow: 0 12px 32px rgba(15, 23, 42, 0.14);
            font-family: 'Montserrat', sans-serif;
            color: #0f172a;
            pointer-events: none;
            user-select: none;
        }
        .svg-border-overlay { position: absolute; top: 18px; left: 18px; width: 1086px; height: 758px; z-index: 5; }
        .inner-frame { width: 100%; height: 100%; padding: 38px 60px 34px; position: relative; display: flex; flex-direction: column; justify-content: space-between; overflow: hidden; }
        .bg-luxury-security { position: absolute; inset: 0; width: 100%; height: 100%; z-index: 0; opacity: 0.42; }
        .watermark-wreath { position: absolute; top: 52%; left: 50%; transform: translate(-50%,-50%); width: 640px; height: 520px; opacity: 0.11; z-index: 1; }
        .watermark-logo { position: absolute; top: 50%; left: 50%; transform: translate(-50%,-50%); width: 345px; height: 345px; opacity: 0.085; z-index: 1; border-radius: 50%; }
        .cert-header { display: flex; justify-content: space-between; align-items: center; position: relative; z-index: 3; padding: 0 14px; }
        .header-logo { width: 96px; height: 96px; object-fit: contain; mix-blend-mode: multiply; }
        .cert-body { text-align: center; position: relative; z-index: 3; padding: 0 28px; margin-top: -26px; }
        .script-title { font-family: 'Great Vibes', cursive; font-size: 56pt; line-height: 1.15; margin-bottom: 2px; }
        .recipient-name { font-family: 'Montserrat', sans-serif; font-size: 32pt; font-weight: 800; color: #0f172a; letter-spacing: 0.07em; text-transform: uppercase; margin-bottom: 2px; }
        .recipient-role { display: inline-block; font-size: 10pt; font-weight: 700; background: rgba(245,158,11,0.08); border: 1px solid; padding: 3px 14px; border-radius: 999px; letter-spacing: 0.08em; text-transform: uppercase; margin-bottom: 8px; }
        .signatures-3 { display: grid; grid-template-columns: repeat(3, 1fr); gap: 56px; padding: 0 52px; margin-bottom: 8px; position: relative; z-index: 3; text-align: center; align-items: end; }
        .sig-image-wrap { height: 64px; display: flex; align-items: center; justify-content: center; }
        .sig-image-wrap img { max-height: 60px; max-width: 165px; object-fit: contain; mix-blend-mode: multiply; }

        .details { padding: 24px; }
        .org-pill {
            display: inline-flex; align-items: center; gap: 8px;
            padding: 6px 14px; border-radius: 999px;
            font-size: 0.84rem; font-weight: 700;
            background: #eff6ff; color: #1e40af; border: 1px solid #bfdbfe;
            margin-bottom: 16px;
        }
        .grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 14px; }
        @media (max-width: 600px) { .grid { grid-template-columns: 1fr; } }
        .field { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 12px 14px; }
        .field.full { grid-column: 1 / -1; }
        .field label { display: block; font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.06em; color: var(--muted); margin-bottom: 4px; font-weight: 700; }
        .field .val { font-size: 0.96rem; font-weight: 600; color: var(--text); word-break: break-word; }
        .field .val.mono { font-family: ui-monospace, monospace; color: #1d4ed8; }
        .sig-preview { margin-top: 8px; max-height: 54px; background: #fff; border: 1px solid #e2e8f0; padding: 4px 8px; border-radius: 8px; }
        .footer-actions {
            padding: 16px 24px; border-top: 1px solid #e2e8f0; background: #f8fafc;
            display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px;
            font-size: 0.82rem; color: var(--muted);
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="brand">
                <h1><span style="font-weight:900;color:#1e3a8a;">Dev</span><span style="font-weight:600;color:#2563eb;">Core</span></h1>
                <p>Portal Verifikasi Keaslian Piagam Resmi</p>
            </div>
            <div class="trust-pill">🔒 Dokumen Terverifikasi Digital</div>
        </div>

        <form class="search-box" method="GET" action="verify.php">
            <input type="text" name="code" value="<?= e($code) ?>" placeholder="Masukkan Kode Unik atau Nomor Piagam..." required>
            <button type="submit">Cek Keaslian</button>
        </form>

        <?php if ($searched && $cert): ?>
            <div class="status-card">
                <?php if ($cert['status'] === 'VALID'): ?>
                    <div class="status-banner valid">
                        <div class="badge-icon">✓</div>
                        <div>
                            <h2>DOKUMEN ASLI &amp; TERVERIFIKASI</h2>
                            <p>Piagam penghargaan ini resmi diterbitkan dan terdaftar sah dalam sistem verifikasi digital.</p>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="status-banner revoked">
                        <div class="badge-icon">!</div>
                        <div>
                            <h2>DOKUMEN DICABUT / TIDAK BERLAKU</h2>
                            <p>Piagam ini ditemukan dalam sistem namun statusnya telah dinonaktifkan (REVOKED).</p>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Tampilan Visual Piagam Asli (Read-Only) -->
                <div class="cert-display-wrap">
                    <div class="cert-display-label">
                        <span>📜 Tampilan Piagam Resmi</span>
                        <span style="font-family:monospace;color:#64748b;"><?= e($cert['unique_code']) ?></span>
                    </div>
                    <div class="preview-stage" id="verifyStage">
                        <div id="verifySheet" class="cert-sheet">
                            <svg class="svg-border-overlay" viewBox="0 0 1000 700" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg">
                                <defs>
                                    <linearGradient id="vGoldFoil" x1="0%" y1="0%" x2="100%" y2="100%">
                                        <stop offset="0%" stop-color="<?= e($tpl['primary']) ?>"/>
                                        <stop offset="35%" stop-color="<?= e($tpl['light']) ?>"/>
                                        <stop offset="70%" stop-color="<?= e($tpl['primary']) ?>"/>
                                        <stop offset="100%" stop-color="<?= e($tpl['secondary']) ?>"/>
                                    </linearGradient>
                                    <pattern id="vGuilloche" width="24" height="24" patternUnits="userSpaceOnUse">
                                        <rect width="24" height="24" fill="#fffdf7"/>
                                        <?= getTemplatePatternSvg($tpl, 'vGoldFoil') ?>
                                    </pattern>
                                </defs>
                                <rect x="6" y="6" width="988" height="688" fill="none" stroke="url(#vGoldFoil)" stroke-width="4"/>
                                <path d="M8,8 H992 V692 H8 Z M26,26 V674 H974 V26 Z" fill="url(#vGuilloche)" fill-rule="evenodd"/>
                                <rect x="26" y="26" width="948" height="648" fill="none" stroke="<?= e($tpl['primary']) ?>" stroke-width="2.2"/>
                                <rect x="31" y="31" width="938" height="638" fill="none" stroke="<?= e($tpl['secondary']) ?>" stroke-width="0.9" opacity="0.7"/>
                                <g id="vCornerTL" transform="translate(8,8)">
                                    <path d="M0,0 L56,0 C40,6 28,16 24,24 C16,28 6,40 0,56 Z" fill="url(#vGoldFoil)" stroke="<?= e($tpl['primary']) ?>" stroke-width="1"/>
                                    <path d="M6,6 L38,6 C26,12 18,20 12,32 L6,38 Z" fill="<?= e($tpl['secondary']) ?>" opacity="0.9"/>
                                    <circle cx="16" cy="16" r="5" fill="<?= e($tpl['light']) ?>" stroke="<?= e($tpl['primary']) ?>" stroke-width="1"/>
                                </g>
                                <use href="#vCornerTL" transform="translate(1000,0) scale(-1,1)"/>
                                <use href="#vCornerTL" transform="translate(0,700) scale(1,-1)"/>
                                <use href="#vCornerTL" transform="translate(1000,700) scale(-1,-1)"/>
                            </svg>

                            <div class="inner-frame" style="background:<?= $tpl['bg'] ?>;">
                                <svg class="bg-luxury-security" viewBox="0 0 1000 700" preserveAspectRatio="none">
                                    <defs><pattern id="vMicroDots" width="16" height="16" patternUnits="userSpaceOnUse"><circle cx="4" cy="4" r="0.85" fill="<?= e($tpl['primary']) ?>" opacity="0.32"/><circle cx="12" cy="12" r="0.7" fill="<?= e($tpl['secondary']) ?>" opacity="0.24"/></pattern></defs>
                                    <rect width="1000" height="700" fill="url(#vMicroDots)"/>
                                    <path d="M0,120 Q250,40 500,120 T1000,120" fill="none" stroke="<?= e($tpl['primary']) ?>" stroke-width="0.9" stroke-dasharray="3 2" opacity="0.38"/>
                                    <path d="M0,565 Q250,645 500,565 T1000,565" fill="none" stroke="<?= e($tpl['primary']) ?>" stroke-width="0.9" stroke-dasharray="3 2" opacity="0.38"/>
                                    <circle cx="500" cy="350" r="215" fill="none" stroke="<?= e($tpl['primary']) ?>" stroke-width="0.8" stroke-dasharray="2 4" opacity="0.32"/>
                                </svg>
                                <svg class="watermark-wreath" viewBox="0 0 600 450" fill="none">
                                    <path d="M165 360 C110 310, 95 210, 145 110" stroke="#64748b" stroke-width="4"/><path d="M435 360 C490 310, 505 210, 455 110" stroke="#64748b" stroke-width="4"/>
                                    <g fill="#64748b"><ellipse cx="118" cy="300" rx="18" ry="8" transform="rotate(-25 118 300)"/><ellipse cx="103" cy="220" rx="18" ry="8"/><ellipse cx="122" cy="142" rx="18" ry="8" transform="rotate(30 122 142)"/><ellipse cx="482" cy="300" rx="18" ry="8" transform="rotate(25 482 300)"/><ellipse cx="497" cy="220" rx="18" ry="8"/><ellipse cx="478" cy="142" rx="18" ry="8" transform="rotate(-30 478 142)"/></g>
                                    <polygon points="300,378 306,392 321,392 309,401 313,416 300,407 287,416 291,401 279,392 294,392" fill="#64748b"/>
                                </svg>
                                <img class="watermark-logo" src="assets/logo-satya-dharma-giri.jpeg" alt="">

                                <div class="cert-header">
                                    <img class="header-logo" src="assets/logo-satya-dharma-giri.jpeg" alt="Logo">
                                    <div style="text-align:right;">
                                        <span style="display:inline-block;padding:6px 14px;border-radius:999px;font-size:8.5pt;font-weight:800;background:<?= $cert['status'] === 'VALID' ? '#dcfce7' : '#fee2e2' ?>;color:<?= $cert['status'] === 'VALID' ? '#15803d' : '#b91c1c' ?>;border:1.5px solid <?= $cert['status'] === 'VALID' ? '#86efac' : '#fca5a5' ?>;">
                                            <?= $cert['status'] === 'VALID' ? '✓ TERVERIFIKASI ASLI' : '✕ DICABUT' ?>
                                        </span>
                                        <div style="font-family:monospace;font-size:7.5pt;color:#475569;margin-top:4px;"><?= e($cert['unique_code']) ?></div>
                                    </div>
                                </div>

                                <div class="cert-body">
                                    <div class="script-title" style="color:<?= e($tpl['primary']) ?>;"><?= e(ucwords(strtolower($cert['title']))) ?></div>
                                    <div style="font-size:11pt;font-weight:600;color:#475569;letter-spacing:0.04em;margin-bottom:8px;">Nomor Piagam : <strong style="color:#0f172a;"><?= e($cert['certificate_number']) ?></strong></div>
                                    <div style="font-size:12pt;color:#475569;margin-bottom:4px;"><?= e($cert['intro_text'] ?: 'Diberikan Kepada :') ?></div>
                                    <div class="recipient-name">
                                        <?php if (!empty($cert['recipient_label'])): ?>
                                            <span style="font-weight:600;color:#475569;font-size:21pt;"><?= e($cert['recipient_label']) ?></span>
                                        <?php endif; ?>
                                        <?= e($cert['recipient_name']) ?>
                                    </div>
                                    <div style="width:490px;height:2px;margin:5px auto 8px;background:linear-gradient(90deg,transparent,<?= e($tpl['primary']) ?>,<?= e($tpl['secondary']) ?>,<?= e($tpl['primary']) ?>,transparent);"></div>
                                    <?php if (!empty($cert['recipient_role'])): ?>
                                        <div><span class="recipient-role" style="color:<?= e($tpl['primary']) ?>;border-color:<?= e($tpl['primary']) ?>;"><?= e($cert['recipient_role']) ?></span></div>
                                    <?php endif; ?>
                                    <div style="font-size:11pt;color:#475569;font-weight:600;margin-bottom:4px;"><?= e($cert['activity_label'] ?: 'Atas partisipasinya dalam :') ?></div>
                                    <div style="font-size:15.5pt;font-weight:800;line-height:1.35;margin-bottom:6px;color:#0f172a;"><?= nl2br(e($cert['event_name'])) ?></div>
                                    <div style="font-size:11pt;line-height:1.5;color:#334155;font-style:italic;max-width:775px;margin:0 auto 8px;"><?= nl2br(e($cert['description'])) ?></div>
                                    <div style="font-size:11.5pt;font-weight:700;color:<?= e($tpl['secondary']) ?>;"><?= e($cert['issue_place']) ?>, <?= e(formatIndoDate($cert['issue_date'])) ?></div>
                                </div>

                                <div class="signatures-3">
                                    <div><div style="font-size:10.5pt;font-weight:700;color:<?= e($tpl['secondary']) ?>;text-transform:uppercase;"><?= e($cert['signer1_title'] ?: 'Mekel') ?></div><div class="sig-image-wrap"><?php if (!empty($cert['signer1_signature'])): ?><img src="<?= e($cert['signer1_signature']) ?>" alt="TTD 1"><?php endif; ?></div><div style="border-top:1.3px solid #1e293b;padding-top:4px;font-size:10.5pt;font-weight:700;">( <?= e($cert['signer1_name']) ?> )</div></div>
                                    <div><div style="font-size:10.5pt;font-weight:700;color:<?= e($tpl['secondary']) ?>;text-transform:uppercase;"><?= e($cert['signer2_title'] ?: 'STT') ?></div><div class="sig-image-wrap"><?php if (!empty($cert['signer2_signature'])): ?><img src="<?= e($cert['signer2_signature']) ?>" alt="TTD 2"><?php endif; ?></div><div style="border-top:1.3px solid #1e293b;padding-top:4px;font-size:10.5pt;font-weight:700;">( <?= e($cert['signer2_name'] ?: '................') ?> )</div></div>
                                    <div><div style="font-size:10.5pt;font-weight:700;color:<?= e($tpl['secondary']) ?>;text-transform:uppercase;"><?= e($cert['signer3_title'] ?: 'Panitia') ?></div><div class="sig-image-wrap"><?php if (!empty($cert['signer3_signature'])): ?><img src="<?= e($cert['signer3_signature']) ?>" alt="TTD 3"><?php endif; ?></div><div style="border-top:1.3px solid #1e293b;padding-top:4px;font-size:10.5pt;font-weight:700;">( <?= e($cert['signer3_name'] ?: '................') ?> )</div></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Rincian Data Keaslian -->
                <div class="details">
                    <div class="org-pill">
                        <span>🏛️</span>
                        <span>Penerbit: <?= e($cert['organization_name']) ?> (<?= e($cert['organization_code']) ?>)</span>
                    </div>

                    <div class="grid">
                        <div class="field">
                            <label>Kode Unik Keamanan</label>
                            <div class="val mono"><?= e($cert['unique_code']) ?></div>
                        </div>
                        <div class="field">
                            <label>Nomor Piagam Resmi</label>
                            <div class="val mono"><?= e($cert['certificate_number']) ?></div>
                        </div>
                        <div class="field">
                            <label>Nama Penerima / Tim / STT</label>
                            <div class="val" style="font-size:1.12rem;color:#1e3a8a;"><?= e($cert['recipient_name']) ?></div>
                        </div>
                        <div class="field">
                            <label>Predikat / Penghargaan</label>
                            <div class="val"><?= e($cert['recipient_role'] ?: ($cert['cert_type'] ?: '-')) ?></div>
                        </div>
                        <div class="field full">
                            <label>Jenis Piagam &amp; Kegiatan</label>
                            <div class="val"><?= e($cert['title']) ?> — <?= nl2br(e($cert['event_name'])) ?></div>
                        </div>
                        <div class="field full">
                            <label>Keterangan / Ucapan Penghargaan</label>
                            <div class="val" style="font-weight:400;line-height:1.5;"><?= nl2br(e($cert['description'])) ?></div>
                        </div>
                        <?php if (!empty($cert['important_data'])): ?>
                        <div class="field full">
                            <label>Data Penting / Catatan Resmi</label>
                            <div class="val" style="font-weight:500;color:#334155;"><?= nl2br(e($cert['important_data'])) ?></div>
                        </div>
                        <?php endif; ?>
                        <div class="field">
                            <label>Tempat &amp; Tanggal Terbit</label>
                            <div class="val"><?= e($cert['issue_place']) ?>, <?= e(formatIndoDate($cert['issue_date'])) ?></div>
                        </div>
                        <div class="field">
                            <label>Penandatangan Resmi</label>
                            <div class="val" style="font-size:0.86rem;line-height:1.5;">
                                1. <?= e($cert['signer1_name']) ?> (<?= e($cert['signer1_title']) ?>)<br>
                                <?php if (!empty($cert['signer2_name'])): ?>2. <?= e($cert['signer2_name']) ?> (<?= e($cert['signer2_title']) ?>)<br><?php endif; ?>
                                <?php if (!empty($cert['signer3_name'])): ?>3. <?= e($cert['signer3_name']) ?> (<?= e($cert['signer3_title']) ?>)<?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="footer-actions">
                    <div>Total verifikasi scan: <strong><?= (int)$cert['scan_count'] ?>x</strong></div>
                    <div>Diverifikasi pada: <strong><?= date('d/m/Y H:i') ?> WITA</strong></div>
                </div>
            </div>
        <?php elseif ($searched): ?>
            <div class="status-card">
                <div class="status-banner notfound">
                    <div class="badge-icon">✕</div>
                    <div>
                        <h2>PIAGAM TIDAK DITEMUKAN</h2>
                        <p>Kode <strong><?= e($code) ?></strong> tidak terdaftar pada sistem. Harap periksa kembali kode unik atau nomor piagam.</p>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="status-card" style="padding:32px;text-align:center;color:var(--muted);">
                <p>Scan QR Code pada piagam atau masukkan Kode Unik / Nomor Piagam di atas untuk melihat piagam dan memeriksa keaslian dokumen.</p>
            </div>
        <?php endif; ?>
    </div>

    <footer style="margin-top:28px;color:#64748b;font-size:0.8rem;font-weight:600;">
        <span>Powered by <span style="color:#1e3a8a;"><strong style="font-weight:900;">Dev</strong>Core</span></span>
    </footer>

    <script>
        function scaleVerifySheet() {
            const stage = document.getElementById('verifyStage');
            const sheet = document.getElementById('verifySheet');
            if (!stage || !sheet) return;
            const w = stage.parentElement.clientWidth - 48;
            if (w <= 0) return;
            const s = Math.min(1, w / 1122);
            sheet.style.transform = `scale(${s})`;
            stage.style.height = Math.round(794 * s) + 'px';
        }
        window.addEventListener('DOMContentLoaded', scaleVerifySheet);
        window.addEventListener('resize', scaleVerifySheet);
    </script>
</body>
</html>
