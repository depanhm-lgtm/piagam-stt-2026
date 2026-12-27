<?php
require_once __DIR__ . '/config/db.php';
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
        // Record scan verification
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
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Keaslian Piagam — Satya Dharma Giri</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg: #f1f5f9;
            --card: #ffffff;
            --border: #dbeafe;
            --text: #0f172a;
            --muted: #64748b;
            --green: #059669;
            --red: #dc2626;
            --gold: #2563eb;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
            background: linear-gradient(180deg, #eff6ff 0%, #f8fafc 50%, #f1f5f9 100%);
            color: var(--text);
            min-height: 100vh;
            padding: 24px 16px;
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        .container {
            width: 100%;
            max-width: 720px;
        }
        .header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 20px;
            gap: 12px;
        }
        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .brand img {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            object-fit: cover;
            background: #fff;
            border: 2px solid #2563eb;
        }
        .brand h1 { font-size: 1.05rem; font-weight: 800; color: #1e3a8a; }
        .brand p { font-size: 0.8rem; color: var(--muted); }
        .btn-back {
            text-decoration: none;
            color: #1d4ed8;
            background: #ffffff;
            border: 1px solid #bfdbfe;
            padding: 8px 14px;
            border-radius: 10px;
            font-size: 0.85rem;
            font-weight: 700;
        }
        .btn-back:hover { background: #eff6ff; }

        .search-box {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 16px;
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
            font-size: 0.95rem;
            outline: none;
        }
        .search-box input:focus { border-color: #2563eb; background: #ffffff; }
        .search-box button {
            background: linear-gradient(135deg, #2563eb, #1e40af);
            color: #ffffff;
            font-weight: 700;
            border: none;
            padding: 0 20px;
            border-radius: 10px;
            cursor: pointer;
            font-size: 0.95rem;
        }

        .status-card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 15px 40px rgba(30, 64, 175, 0.08);
        }
        .status-banner {
            padding: 24px;
            display: flex;
            align-items: center;
            gap: 16px;
        }
        .status-banner.valid {
            background: linear-gradient(135deg, #ecfdf5, #d1fae5);
            border-bottom: 1px solid #a7f3d0;
        }
        .status-banner.revoked, .status-banner.notfound {
            background: linear-gradient(135deg, #fef2f2, #fee2e2);
            border-bottom: 1px solid #fecaca;
        }
        .badge-icon {
            width: 56px;
            height: 56px;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            flex-shrink: 0;
        }
        .valid .badge-icon { background: #10b981; color: #ffffff; }
        .revoked .badge-icon, .notfound .badge-icon { background: #ef4444; color: #ffffff; }
        .status-banner h2 { font-size: 1.25rem; font-weight: 800; margin-bottom: 4px; color: #0f172a; }
        .status-banner p { font-size: 0.9rem; color: #334155; }

        .details {
            padding: 24px;
        }
        .org-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 6px 14px;
            border-radius: 999px;
            font-size: 0.85rem;
            font-weight: 700;
            background: #eff6ff;
            color: #1e40af;
            border: 1px solid #bfdbfe;
            margin-bottom: 18px;
        }
        .grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 16px;
        }
        @media (max-width: 600px) {
            .grid { grid-template-columns: 1fr; }
        }
        .field {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 12px 14px;
        }
        .field.full { grid-column: 1 / -1; }
        .field label {
            display: block;
            font-size: 0.72rem;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: var(--muted);
            margin-bottom: 4px;
            font-weight: 700;
        }
        .field .val {
            font-size: 0.98rem;
            font-weight: 600;
            color: var(--text);
            word-break: break-word;
        }
        .field .val.mono {
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            color: #1d4ed8;
        }
        .sig-preview {
            margin-top: 8px;
            max-height: 64px;
            background: #fff;
            border: 1px solid #e2e8f0;
            padding: 4px 8px;
            border-radius: 8px;
        }
        .footer-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            justify-content: space-between;
            align-items: center;
            padding: 18px 24px;
            border-top: 1px solid #e2e8f0;
            background: #f8fafc;
        }
        .scan-meta {
            font-size: 0.82rem;
            color: var(--muted);
        }
        .btn-view {
            text-decoration: none;
            background: linear-gradient(135deg, #2563eb, #1e40af);
            color: #fff;
            font-weight: 700;
            padding: 10px 18px;
            border-radius: 10px;
            font-size: 0.9rem;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="brand">
                <svg width="46" height="46" viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <rect width="64" height="64" rx="14" fill="#1e3a8a"/>
                    <path d="M18 22L28 32L18 42M32 42H46" stroke="#ffffff" stroke-width="4.5" stroke-linecap="round" stroke-linejoin="round"/>
                    <circle cx="45" cy="22" r="4" fill="#60a5fa"/>
                </svg>
                <div>
                    <h1>DEVCORE IT • Verifikasi Piagam</h1>
                    <p>Sistem Validasi Keaslian Dokumen Digital</p>
                </div>
            </div>
            <a href="login.php" class="btn-back">Login Admin</a>
        </div>

        <form class="search-box" method="GET" action="verify.php">
            <input type="text" name="code" value="<?= e($code) ?>" placeholder="Masukkan Kode Unik (contoh: SDG-STWL-2026-...) atau Nomor Piagam" required>
            <button type="submit">Verifikasi</button>
        </form>

        <?php if ($searched && $cert): ?>
            <div class="status-card">
                <?php if ($cert['status'] === 'VALID'): ?>
                    <div class="status-banner valid">
                        <div class="badge-icon">✓</div>
                        <div>
                            <h2>DOKUMEN ASLI &amp; TERVERIFIKASI</h2>
                            <p>Piagam ini resmi diterbitkan oleh <strong><?= e($cert['organization_name']) ?></strong> dan tercatat sah dalam sistem manajemen.</p>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="status-banner revoked">
                        <div class="badge-icon">!</div>
                        <div>
                            <h2>DOKUMEN DICABUT / TIDAK BERLAKU</h2>
                            <p>Piagam ini ditemukan di database namun statusnya telah dinonaktifkan (REVOKED) oleh admin.</p>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="details">
                    <div class="org-pill">
                        <span>🏛️</span>
                        <span><?= e($cert['organization_name']) ?> (<?= e($cert['organization_code']) ?>)</span>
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
                            <label>Nama Penerima</label>
                            <div class="val" style="font-size:1.15rem;color:#1e3a8a;"><?= e($cert['recipient_name']) ?></div>
                        </div>
                        <div class="field">
                            <label>Peran / Predikat</label>
                            <div class="val"><?= e($cert['recipient_role'] ?: '-') ?></div>
                        </div>
                        <div class="field full">
                            <label>Jenis Piagam &amp; Kegiatan</label>
                            <div class="val"><?= e($cert['title']) ?> — <?= e($cert['event_name']) ?></div>
                        </div>
                        <div class="field full">
                            <label>Keterangan / Dasar Penghargaan</label>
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
                            <label>Watermark Keamanan</label>
                            <div class="val" style="font-size:0.85rem;color:#94a3b8;"><?= e($cert['watermark_text']) ?></div>
                        </div>
                        <div class="field">
                            <label>Penandatangan 1</label>
                            <div class="val"><?= e($cert['signer1_name']) ?></div>
                            <div style="font-size:0.82rem;color:#94a3b8;"><?= e($cert['signer1_title']) ?></div>
                            <?php if (!empty($cert['signer1_signature'])): ?>
                                <img class="sig-preview" src="<?= e($cert['signer1_signature']) ?>" alt="TTD 1">
                            <?php endif; ?>
                        </div>
                        <?php if (!empty($cert['signer2_name'])): ?>
                        <div class="field">
                            <label>Penandatangan 2</label>
                            <div class="val"><?= e($cert['signer2_name']) ?></div>
                            <div style="font-size:0.82rem;color:#94a3b8;"><?= e($cert['signer2_title']) ?></div>
                            <?php if (!empty($cert['signer2_signature'])): ?>
                                <img class="sig-preview" src="<?= e($cert['signer2_signature']) ?>" alt="TTD 2">
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="footer-actions">
                    <div class="scan-meta">
                        Total verifikasi scan: <strong><?= (int)$cert['scan_count'] ?>x</strong> • Diverifikasi pada <?= date('d/m/Y H:i') ?>
                    </div>
                    <a href="certificate.php?id=<?= (int)$cert['id'] ?>" class="btn-view">Lihat &amp; Cetak Piagam</a>
                </div>
            </div>
        <?php elseif ($searched): ?>
            <div class="status-card">
                <div class="status-banner notfound">
                    <div class="badge-icon">✕</div>
                    <div>
                        <h2>PIAGAM TIDAK DITEMUKAN</h2>
                        <p>Kode <strong><?= e($code) ?></strong> tidak terdaftar pada sistem Satya Dharma Giri. Harap periksa kembali kode unik atau nomor piagam.</p>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="status-card" style="padding:28px;text-align:center;color:var(--muted);">
                <p>Scan QR Code pada piagam atau masukkan Kode Unik / Nomor Piagam di atas untuk memeriksa keaslian dokumen.</p>
            </div>
        <?php endif; ?>
    </div>

    <footer style="margin-top:28px;display:flex;align-items:center;gap:8px;color:#64748b;font-size:0.8rem;font-weight:600;">
        <svg width="20" height="20" viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
            <rect width="64" height="64" rx="14" fill="#1e3a8a"/>
            <path d="M18 22L28 32L18 42M32 42H46" stroke="#ffffff" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
        <span>Powered by <strong style="color:#1e3a8a;">DEVCORE IT</strong> • Digital Certificate Verification</span>
    </footer>
</body>
</html>
