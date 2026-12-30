<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/templates.php';
requireAdminAuth();
getDbConnection();
$admin = currentAdmin();
$allTemplates = array_values(getCertificateTemplates());
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DevCore — Sistem Manajemen Piagam Digital</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Great+Vibes&family=Montserrat:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="public/css/app.css?v=<?= @filemtime(__DIR__ . '/public/css/app.css') ?: 1 ?>">
</head>
<body>
    <header class="topbar">
        <div class="brand">
            <div>
                <h1><span style="font-weight:900;color:#1e3a8a;">Dev</span><span style="font-weight:600;color:#2563eb;">Core</span></h1>
            </div>
        </div>
        <div class="nav-tabs">
            <button class="tab-btn active" onclick="switchTab('list')">📋 Semua Piagam (1 Halaman)</button>
            <button class="tab-btn" onclick="switchTab('quick')">⚡ Tambah Grup / Juara</button>
            <button class="tab-btn" onclick="switchTab('categories')">🗂️ Master Kategori &amp; Ucapan</button>
            <a href="verify.php" class="btn-verify-link">🔍 Cek Keaslian</a>
            <a href="logout.php" class="btn btn-danger" style="padding:9px 14px;border-radius:10px;">Keluar (<?= htmlspecialchars($admin['username']) ?>)</a>
        </div>
    </header>

    <main class="main">
        <div class="stats-grid">
            <div class="stat-card"><div class="label">Total Piagam Terbit</div><div class="value" id="statTotal">0</div></div>
            <div class="stat-card"><div class="label">Status Asli / Valid</div><div class="value" style="color:#059669;" id="statValid">0</div></div>
            <div class="stat-card"><div class="label">Dicabut / Revoked</div><div class="value" style="color:#dc2626;" id="statRevoked">0</div></div>
            <div class="stat-card"><div class="label">Total Scan QR</div><div class="value" id="statScans">0</div></div>
        </div>

        <!-- TAB 1: 1-PAGE GROUPED VIEW -->
        <section id="panel-list" class="panel active">
            <div class="card">
                <div class="card-header">
                    <div class="card-title">Daftar Piagam Terkelompok per Kategori</div>
                    <div style="display:flex;gap:8px;flex-wrap:wrap;">
                        <a href="certificate.php?all=1&amp;autodownload=jpg" target="_blank" class="btn btn-emerald">🖼️ Download Semua JPG</a>
                        <a href="certificate.php?all=1&amp;autodownload=1" target="_blank" class="btn btn-sky">📥 Download Semua PDF</a>
                        <button class="btn btn-primary" onclick="switchTab('quick')">⚡ + Tambah Grup / Juara</button>
                        <button class="btn btn-emerald" onclick="openNewCategory()">+ Tambah Kategori</button>
                        <button class="btn btn-ghost" onclick="switchTab('categories')">🗂️ Edit Ucapan Kategori</button>
                    </div>
                </div>
                <div class="filters">
                    <input type="text" id="filterSearch" class="input" placeholder="Cari nama grup, juara, kode unik, atau nomor..." oninput="loadCertificates()">
                    <select id="filterCategory" class="select" onchange="loadCertificates()"><option value="">Semua Kategori</option></select>
                    <button type="button" class="btn btn-emerald" onclick="downloadSelectedCategory('jpg')">🖼️ Download JPG Kategori</button>
                    <button type="button" class="btn btn-sky" onclick="downloadSelectedCategory('pdf')">📥 Download PDF Kategori</button>
                    <select id="filterStatus" class="select" onchange="loadCertificates()"><option value="">Semua Status</option><option value="VALID">VALID</option><option value="REVOKED">REVOKED</option></select>
                </div>
                <div id="groupedContainer"></div>
            </div>
        </section>

        <!-- TAB 2: QUICK ADD GROUP / JUARA -->
        <section id="panel-quick" class="panel">
            <div class="card">
                <div class="card-header">
                    <div class="card-title">Tambah Penerima / Grup Cepat (Tanpa Isi Ulang Ucapan &amp; TTD)</div>
                </div>
                <form onsubmit="submitQuickAdd(event)" class="form-grid">
                    <div class="form-group full">
                        <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;">
                            <label>Pilih Kategori Master Piagam *</label>
                            <button type="button" class="btn btn-emerald" style="padding:5px 11px;font-size:0.78rem;" onclick="openNewCategory()">+ Tambah Kategori Baru</button>
                        </div>
                        <select id="qCatId" class="select" required onchange="previewSelectedCategory()"></select>
                        <div id="qCatPreview" style="margin-top:8px;padding:12px;background:#eff6ff;border:1px solid #bfdbfe;border-radius:10px;font-size:0.84rem;color:#1e3a8a;"></div>
                    </div>
                    <div class="form-group full">
                        <label>Daftar Nama Grup / STT &amp; Juara Khusus (1 per baris — bisa langsung 3 grup atau lebih) *</label>
                        <textarea id="qLines" class="textarea" rows="5" required placeholder="Contoh format (pisahkan dengan | jika ada Juara/Predikat khusus):&#10;GRUP PUTRI WANA LESTARI | JUARA I FUTSAL PUTRI&#10;GRUP PUTRI DWI TUNGGAL | JUARA II FUTSAL PUTRI&#10;GRUP PUTRI BHAKTIYASA | JUARA III FUTSAL PUTRI"></textarea>
                        <span style="font-size:0.78rem;color:#64748b;">Cukup tulis <strong>Nama Grup</strong> saja, atau <strong>Nama Grup | Juara/Predikat Khusus</strong>. Nomor piagam &amp; Kode QR Keaslian dibuat otomatis untuk setiap baris.</span>
                    </div>
                    <div class="form-group full" style="align-items:flex-end;">
                        <button type="submit" class="btn btn-primary" style="padding:12px 24px;">⚡ Generate Piagam Grup Sekarang</button>
                    </div>
                </form>
            </div>
        </section>

        <!-- TAB 3: MASTER CATEGORIES -->
        <section id="panel-categories" class="panel">
            <div class="card">
                <div class="card-header">
                    <div class="card-title" id="catFormTitle">Master Kategori &amp; Ucapan Piagam</div>
                    <button class="btn btn-emerald" onclick="openNewCategory()">+ Tambah Kategori Baru</button>
                </div>
                <p style="font-size:0.85rem;color:#475569;margin-bottom:16px;">Mengedit ucapan, acara, judul, atau TTD pada kategori di bawah ini akan <strong>otomatis memperbarui seluruh piagam</strong> di dalam kategori tersebut.</p>

                <div class="table-wrap" style="margin-bottom:22px;">
                    <table>
                        <thead><tr><th>Nama Kategori</th><th>Judul &amp; Acara</th><th>Ucapan</th><th>Jumlah Piagam</th><th>Aksi</th></tr></thead>
                        <tbody id="catTableBody"></tbody>
                    </table>
                </div>

                <div class="split-editor">
                    <form id="catForm" onsubmit="saveCategory(event)" class="form-grid">
                        <input type="hidden" id="cId" value="">
                        <div class="form-group"><label>Nama Kategori *</label><input id="cName" class="input" required placeholder="Contoh: Futsal Putri"></div>
                        <div class="form-group"><label>STT Induk</label><select id="cOrg" class="select"></select></div>
                        <div class="form-group full">
                            <label>Pilih Desain &amp; Warna Border Piagam (20 Template Tersedia) *</label>
                            <select id="cTpl" class="select" onchange="renderCatPreview()"></select>
                            <div id="tplSwatches" style="display:flex;flex-wrap:wrap;gap:6px;margin-top:6px;"></div>
                        </div>
                        <div class="form-group"><label>Judul Piagam *</label><input id="cTitle" class="input" value="PIAGAM PENGHARGAAN" required></div>
                        <div class="form-group"><label>Kata Pembuka</label><input id="cIntro" class="input" value="Diberikan Kepada :"></div>
                        <div class="form-group"><label>Label Sebelum Nama (GRUP : / TIM : / STT :)</label><input id="cLabel" class="input" value="GRUP :"></div>
                        <div class="form-group"><label>Kata Penghubung Kegiatan</label><input id="cActLabel" class="input" value="Atas partisipasinya dalam :"></div>
                        <div class="form-group"><label>Tempat Terbit</label><input id="cPlace" class="input" value="Mangguh"></div>
                        <div class="form-group"><label>Tanggal Terbit *</label><input type="date" id="cDate" class="input" required></div>
                        <div class="form-group full"><label>Nama Kegiatan / Acara *</label><textarea id="cEvent" class="textarea" rows="2" required></textarea></div>
                        <div class="form-group full"><label>Ucapan / Redaksi Isi Piagam *</label><textarea id="cDesc" class="textarea" rows="3" required></textarea></div>

                        <div class="form-group"><label>TTD 1 (Mekel - Nama)</label><input id="cS1N" class="input" value="Perbekel Desa Mangguh"></div>
                        <div class="form-group"><label>TTD 1 (Jabatan)</label><input id="cS1T" class="input" value="Mekel"></div>
                        <div class="form-group full"><div class="sig-box"><canvas id="sig1" class="sig-canvas" width="800" height="220"></canvas><div class="sig-tools"><button type="button" class="btn btn-ghost" onclick="pads[1].clear()">Hapus TTD 1</button><label class="btn btn-ghost" style="cursor:pointer;">Upload TTD 1<input type="file" accept="image/*" style="display:none;" onchange="upSig(event,1)"></label></div></div></div>

                        <div class="form-group"><label>TTD 2 (STT - Nama)</label><input id="cS2N" class="input" value="Ketua ST. Satya Dharma Giri"></div>
                        <div class="form-group"><label>TTD 2 (Jabatan)</label><input id="cS2T" class="input" value="STT"></div>
                        <div class="form-group full"><div class="sig-box"><canvas id="sig2" class="sig-canvas" width="800" height="220"></canvas><div class="sig-tools"><button type="button" class="btn btn-ghost" onclick="pads[2].clear()">Hapus TTD 2</button><label class="btn btn-ghost" style="cursor:pointer;">Upload TTD 2<input type="file" accept="image/*" style="display:none;" onchange="upSig(event,2)"></label></div></div></div>

                        <div class="form-group"><label>TTD 3 (Panitia - Nama)</label><input id="cS3N" class="input" value="Ketua Panitia Pelaksana"></div>
                        <div class="form-group"><label>TTD 3 (Jabatan)</label><input id="cS3T" class="input" value="Panitia"></div>
                        <div class="form-group full"><div class="sig-box"><canvas id="sig3" class="sig-canvas" width="800" height="220"></canvas><div class="sig-tools"><button type="button" class="btn btn-ghost" onclick="pads[3].clear()">Hapus TTD 3</button><label class="btn btn-ghost" style="cursor:pointer;">Upload TTD 3<input type="file" accept="image/*" style="display:none;" onchange="upSig(event,3)"></label></div></div></div>

                        <div class="form-group full" style="align-items:flex-end;">
                            <button type="submit" class="btn btn-primary" style="padding:12px 24px;">💾 Simpan Master Kategori &amp; Sinkronkan</button>
                        </div>
                    </form>

                    <div class="sticky-preview">
                        <label style="font-size:0.84rem;font-weight:800;color:#1e3a8a;display:block;margin-bottom:6px;">👁️ Live Preview Piagam (Otomatis Update)</label>
                        <div class="live-preview-wrap">
                            <div class="preview-stage" id="catStage">
                                <div id="catLivePreview" class="live-preview-sheet"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- TAB 4: EDIT SPECIFIC RECIPIENT -->
        <section id="panel-edit-cert" class="panel">
            <div class="card">
                <div class="card-header">
                    <div class="card-title" id="editCertTitle">Edit Data Khusus Penerima / Grup</div>
                    <button class="btn btn-ghost" onclick="switchTab('list')">← Kembali</button>
                </div>
                <div class="split-editor">
                    <form onsubmit="saveSingleRecipient(event)" class="form-grid">
                        <input type="hidden" id="eId">
                        <div class="form-group"><label>Nomor Piagam *</label><input id="eNum" class="input mono" required></div>
                        <div class="form-group"><label>Kode Unik Keamanan *</label><input id="eCode" class="input mono" readonly></div>
                        <div class="form-group"><label>Nama Grup / STT Penerima *</label><input id="eName" class="input" required></div>
                        <div class="form-group"><label>Juara / Predikat Khusus</label><input id="eRole" class="input" placeholder="Kosongkan atau isi JUARA I / dll"></div>
                        <div class="form-group full"><label>Data Khusus / Catatan (Verifikasi QR)</label><textarea id="eImp" class="textarea" rows="2"></textarea></div>
                        <div class="form-group full" style="align-items:flex-end;">
                            <button type="submit" class="btn btn-primary">💾 Simpan Perubahan Penerima</button>
                        </div>
                    </form>
                    <div class="sticky-preview">
                        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;">
                            <label style="font-size:0.84rem;font-weight:800;color:#1e3a8a;">👁️ Live Preview Piagam</label>
                            <a id="eFullPreviewBtn" href="#" target="_blank" class="btn btn-emerald" style="padding:5px 12px;font-size:0.78rem;">🖨️ Buka Preview A4 Penuh</a>
                        </div>
                        <div class="live-preview-wrap">
                            <div class="preview-stage" id="editStage">
                                <div id="editLivePreview" class="live-preview-sheet"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <div id="toast" class="toast"></div>

    <footer style="text-align:center;padding:24px 16px 36px;color:#64748b;font-size:0.82rem;border-top:1px solid #dbeafe;background:#ffffff;margin-top:20px;">
        <span>Powered by <span style="color:#1e3a8a;"><strong style="font-weight:900;">Dev</strong>Core</span></span>
    </footer>

    <script>const TEMPLATES = <?= json_encode($allTemplates, JSON_UNESCAPED_UNICODE) ?>;</script>
    <script src="public/js/app.js?v=<?= @filemtime(__DIR__ . '/public/js/app.js') ?: 1 ?>"></script>
</body>
</html>
