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
    <title>Manajemen &amp; Generator Piagam — ST. Satya Dharma Giri</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Great+Vibes&family=Montserrat:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root { --bg:#f1f5f9; --card:#ffffff; --border:#dbeafe; --text:#0f172a; --muted:#64748b; --blue:#2563eb; --navy:#1e3a8a; }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Plus Jakarta Sans', system-ui, sans-serif; background: linear-gradient(180deg, #eff6ff 0%, #f8fafc 40%, #f1f5f9 100%); color: var(--text); min-height: 100vh; }
        .topbar { background: rgba(255,255,255,0.96); border-bottom: 2px solid #dbeafe; padding: 14px 24px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 14px; position: sticky; top: 0; z-index: 40; }
        .brand { display: flex; align-items: center; gap: 12px; }
        .brand img { width: 46px; height: 46px; object-fit: contain; }
        .brand h1 { font-size: 1.1rem; font-weight: 800; color: var(--navy); }
        .brand p { font-size: 0.78rem; color: var(--muted); font-weight: 500; }
        .nav-tabs { display: flex; gap: 8px; flex-wrap: wrap; }
        .tab-btn { background: #f8fafc; border: 1px solid #cbd5e1; color: #475569; padding: 9px 15px; border-radius: 10px; font-weight: 600; font-size: 0.86rem; cursor: pointer; font-family: inherit; }
        .tab-btn.active { background: linear-gradient(135deg, #2563eb, #1e40af); color: #fff; border-color: transparent; font-weight: 700; }
        .btn-verify-link { text-decoration: none; background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; padding: 9px 14px; border-radius: 10px; font-size: 0.85rem; font-weight: 700; }

        .main { max-width: 1360px; margin: 0 auto; padding: 24px 20px 60px; }
        .stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 14px; margin-bottom: 24px; }
        @media (max-width: 900px) { .stats-grid { grid-template-columns: repeat(2, 1fr); } }
        .stat-card { background: var(--card); border: 1px solid var(--border); border-left: 4px solid var(--blue); border-radius: 14px; padding: 16px 18px; }
        .stat-card .label { font-size: 0.76rem; color: var(--muted); font-weight: 700; text-transform: uppercase; }
        .stat-card .value { font-size: 1.7rem; font-weight: 800; margin-top: 4px; color: var(--navy); }

        .panel { display: none; }
        .panel.active { display: block; }
        .card { background: var(--card); border: 1px solid var(--border); border-radius: 16px; padding: 22px; margin-bottom: 20px; box-shadow: 0 6px 24px rgba(15,23,42,0.04); }
        .card-header { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 16px; }
        .card-title { font-size: 1.12rem; font-weight: 800; color: var(--navy); }

        .filters { display: flex; gap: 10px; flex-wrap: wrap; margin-bottom: 16px; }
        .input, .select, .textarea { background: #f8fafc; border: 1px solid #cbd5e1; color: var(--text); padding: 10px 13px; border-radius: 10px; font-size: 0.9rem; font-family: inherit; outline: none; width: 100%; }
        .input:focus, .select:focus, .textarea:focus { border-color: var(--blue); background: #fff; }
        .filters .input { max-width: 340px; }
        .filters .select { max-width: 230px; }

        .group-block { border: 1px solid #dbeafe; border-radius: 14px; overflow: hidden; margin-bottom: 20px; background: #fff; }
        .group-head { background: linear-gradient(90deg, #eff6ff, #f8fafc); border-bottom: 1px solid #dbeafe; padding: 14px 18px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; }
        .group-head h3 { font-size: 1.02rem; font-weight: 800; color: var(--navy); }
        .group-ucapan { font-size: 0.82rem; color: #475569; margin-top: 2px; font-style: italic; }

        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; font-size: 0.87rem; }
        th { text-align: left; padding: 10px 12px; border-bottom: 1px solid #dbeafe; background: #f8fafc; color: #475569; font-size: 0.74rem; text-transform: uppercase; }
        td { padding: 12px; border-bottom: 1px solid #e2e8f0; vertical-align: middle; }
        .badge { display: inline-block; padding: 3px 10px; border-radius: 999px; font-size: 0.73rem; font-weight: 700; }
        .badge-valid { background: #dcfce7; color: #15803d; }
        .badge-revoked { background: #fee2e2; color: #b91c1c; }
        .badge-blue { background: #dbeafe; color: #1e40af; }
        .mono { font-family: ui-monospace, monospace; font-size: 0.81rem; color: #1d4ed8; }

        .actions-row { display: flex; gap: 6px; flex-wrap: wrap; }
        .btn { border: none; padding: 7px 12px; border-radius: 8px; font-size: 0.8rem; font-weight: 700; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; gap: 5px; font-family: inherit; }
        .btn-primary { background: linear-gradient(135deg, #2563eb, #1d4ed8); color: #fff; }
        .btn-emerald { background: #059669; color: #fff; }
        .btn-sky { background: #0284c7; color: #fff; }
        .btn-ghost { background: #f1f5f9; color: #334155; border: 1px solid #cbd5e1; }
        .btn-danger { background: #fee2e2; color: #b91c1c; border: 1px solid #fca5a5; }

        .form-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 15px; }
        .split-editor { display: grid; grid-template-columns: 1fr 1.15fr; gap: 22px; align-items: start; border-top: 2px solid #dbeafe; padding-top: 18px; }
        .sticky-preview { position: sticky; top: 84px; }
        @media (max-width: 1080px) { .split-editor { grid-template-columns: 1fr; } .sticky-preview { position: static; } }
        @media (max-width: 768px) { .form-grid { grid-template-columns: 1fr; } }
        .form-group { display: flex; flex-direction: column; gap: 6px; }
        .form-group.full { grid-column: 1 / -1; }
        .form-group label { font-size: 0.82rem; font-weight: 700; color: #1e293b; }
        .sig-box { background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 12px; padding: 12px; }
        .sig-canvas { background: #fff; border: 1.5px dashed #94a3b8; border-radius: 10px; width: 100%; height: 220px; cursor: crosshair; touch-action: none; display: block; }
        .sig-tools { display: flex; gap: 8px; flex-wrap: wrap; margin-top: 8px; }
        .live-preview-wrap { background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 14px; padding: 16px; margin-top: 8px; overflow: hidden; }
        .preview-stage { width: 100%; position: relative; margin: 0 auto; overflow: hidden; }
        .live-preview-sheet {
            width: 1122px;
            height: 793px;
            background: #ffffff;
            position: relative;
            overflow: hidden;
            padding: 19px;
            transform-origin: top left;
            box-shadow: 0 15px 40px rgba(15,23,42,0.16);
            font-family: 'Montserrat', sans-serif;
            color: #0f172a;
        }
        .lp-inner {
            width: 100%;
            height: 100%;
            padding: 48px 72px 40px;
            position: relative;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            overflow: hidden;
            background: radial-gradient(circle at 50% 45%, #ffffff 0%, #fefdf9 75%, #faf6eb 100%);
        }
        .lp-border-svg { position: absolute; inset: 15px; width: calc(100% - 30px); height: calc(100% - 30px); pointer-events: none; z-index: 5; }
        .lp-bg-sec { position: absolute; inset: 0; width: 100%; height: 100%; pointer-events: none; z-index: 0; opacity: 0.42; }
        .lp-wreath { position: absolute; top: 52%; left: 50%; transform: translate(-50%,-50%); width: 640px; height: 520px; opacity: 0.11; pointer-events: none; z-index: 1; }
        .lp-wm { position: absolute; top: 50%; left: 50%; transform: translate(-50%,-50%); width: 345px; height: 345px; opacity: 0.085; pointer-events: none; z-index: 1; border-radius: 50%; }
        .lp-head { display: flex; justify-content: space-between; align-items: center; position: relative; z-index: 3; padding: 0 14px; }
        .lp-head img { width: 96px; height: 96px; object-fit: contain; mix-blend-mode: multiply; }
        .lp-body { text-align: center; position: relative; z-index: 3; padding: 0 28px; margin-top: -26px; }
        .lp-title {
            font-family: 'Great Vibes', cursive;
            font-size: 56pt;
            font-weight: 400;
            line-height: 1.15;
            background: linear-gradient(135deg, #1c1917 0%, #854d0e 45%, #ca8a04 75%, #78350f 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 2px;
        }
        .lp-name { font-family: 'Montserrat', sans-serif; font-size: 32pt; font-weight: 800; color: #0f172a; letter-spacing: 0.07em; text-transform: uppercase; margin-bottom: 2px; }
        .lp-role { display: inline-block; font-size: 10pt; font-weight: 700; color: #92400e; background: rgba(245,158,11,0.1); border: 1px solid rgba(217,119,6,0.35); padding: 3px 14px; border-radius: 999px; letter-spacing: 0.08em; text-transform: uppercase; margin-bottom: 8px; }
        .lp-sigs { display: grid; grid-template-columns: repeat(3, 1fr); gap: 56px; padding: 0 52px; margin-bottom: 8px; position: relative; z-index: 3; text-align: center; align-items: end; }
        .lp-sigs img { max-height: 60px; max-width: 165px; object-fit: contain; mix-blend-mode: multiply; margin: 0 auto; display: block; }
        .toast { position: fixed; bottom: 24px; right: 24px; background: #fff; border: 2px solid #2563eb; color: #0f172a; padding: 14px 18px; border-radius: 12px; box-shadow: 0 15px 40px rgba(15,23,42,0.18); z-index: 100; display: none; font-size: 0.9rem; font-weight: 600; }
    </style>
</head>
<body>
    <header class="topbar">
        <div class="brand">
            <div>
                <h1 style="font-size:1.35rem;letter-spacing:-0.02em;"><span style="font-weight:900;color:#1e3a8a;">Dev</span><span style="font-weight:600;color:#2563eb;">Core</span></h1>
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
                        <button class="btn btn-primary" onclick="switchTab('quick')">⚡ + Tambah Grup / Juara</button>
                        <button class="btn btn-emerald" onclick="openNewCategory()">+ Tambah Kategori</button>
                        <button class="btn btn-ghost" onclick="switchTab('categories')">🗂️ Edit Ucapan Kategori</button>
                    </div>
                </div>
                <div class="filters">
                    <input type="text" id="filterSearch" class="input" placeholder="Cari nama grup, juara, kode unik, atau nomor..." oninput="loadCertificates()">
                    <select id="filterCategory" class="select" onchange="loadCertificates()"><option value="">Semua Kategori</option></select>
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

        <!-- TAB 3: MASTER CATEGORIES & EDIT INDIVIDUAL -->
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
                        <div class="live-preview-wrap" style="margin-top:0;">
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
                        <div class="live-preview-wrap" style="margin-top:0;">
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

    <script>
        const TEMPLATES = <?= json_encode($allTemplates, JSON_UNESCAPED_UNICODE) ?>;
        let categories = [], orgs = [], editCertCache = null;
        const pads = {};
        function showToast(msg, err = false) {
            const t = document.getElementById('toast');
            t.textContent = msg; t.style.borderColor = err ? '#dc2626' : '#2563eb'; t.style.display = 'block';
            setTimeout(() => t.style.display = 'none', 3200);
        }
        function esc(s) { return String(s ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m])); }
        function switchTab(tab) {
            document.querySelectorAll('.panel').forEach(p => p.classList.remove('active'));
            document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
            document.getElementById('panel-' + tab).classList.add('active');
            const idx = tab === 'list' ? 0 : (tab === 'quick' ? 1 : (tab === 'categories' ? 2 : -1));
            if (idx >= 0) document.querySelectorAll('.tab-btn')[idx].classList.add('active');
            setTimeout(() => { scalePreview('catStage', 'catLivePreview'); scalePreview('editStage', 'editLivePreview'); }, 20);
        }
        function initPad(id) {
            const c = document.getElementById(id), ctx = c.getContext('2d');
            let draw = false, ink = false;
            ctx.lineWidth = 2.5; ctx.lineCap = 'round'; ctx.strokeStyle = '#0f172a';
            const pos = e => { const r = c.getBoundingClientRect(); const x = (e.touches?e.touches[0].clientX:e.clientX)-r.left; const y = (e.touches?e.touches[0].clientY:e.clientY)-r.top; return {x:x*(c.width/r.width), y:y*(c.height/r.height)}; };
            c.addEventListener('mousedown', e => { draw=true; ctx.beginPath(); const p=pos(e); ctx.moveTo(p.x,p.y); });
            c.addEventListener('mousemove', e => { if(!draw)return; const p=pos(e); ctx.lineTo(p.x,p.y); ctx.stroke(); ink=true; });
            window.addEventListener('mouseup', () => { if(draw){ draw=false; renderCatPreview(); } });
            c.addEventListener('touchstart', e => { e.preventDefault(); draw=true; ctx.beginPath(); const p=pos(e); ctx.moveTo(p.x,p.y); }, { passive: false });
            c.addEventListener('touchmove', e => { if(!draw)return; e.preventDefault(); const p=pos(e); ctx.lineTo(p.x,p.y); ctx.stroke(); ink=true; }, { passive: false });
            window.addEventListener('touchend', () => { if(draw){ draw=false; renderCatPreview(); } });
            return {
                clear: () => { ctx.clearRect(0,0,c.width,c.height); ink=false; renderCatPreview(); },
                load: url => { ctx.clearRect(0,0,c.width,c.height); if(!url){ink=false;renderCatPreview();return;} const i=new Image(); i.onload=()=>{ const s=Math.min(c.width/i.width,c.height/i.height); ctx.drawImage(i,(c.width-i.width*s)/2,(c.height-i.height*s)/2,i.width*s,i.height*s); ink=true; renderCatPreview(); }; i.src=url; },
                get: () => ink ? c.toDataURL('image/png') : null
            };
        }
        function upSig(e, n) { const f=e.target.files[0]; if(!f)return; const r=new FileReader(); r.onload=ev=>pads[n].load(ev.target.result); r.readAsDataURL(f); }

        async function loadOrgs() {
            const j = await (await fetch('api.php?action=organizations')).json();
            orgs = j.data || [];
            cOrg.innerHTML = orgs.map(o => `<option value="${o.id}">${esc(o.name)}</option>`).join('');
            const sdg = orgs.find(o => o.code === 'ST-SDG');
            if (sdg) cOrg.value = sdg.id;
        }

        async function loadCategories() {
            const j = await (await fetch('api.php?action=categories')).json();
            categories = j.data || [];
            filterCategory.innerHTML = '<option value="">Semua Kategori</option>' + categories.map(c => `<option value="${c.id}">${esc(c.name)} (${c.total_certs})</option>`).join('');
            qCatId.innerHTML = categories.map(c => `<option value="${c.id}">${esc(c.name)}</option>`).join('');
            previewSelectedCategory();

            catTableBody.innerHTML = categories.map(c => `
                <tr>
                    <td><strong>${esc(c.name)}</strong><div style="font-size:0.75rem;color:#64748b;">Label: ${esc(c.recipient_label || '-')}</div></td>
                    <td><strong>${esc(c.title)}</strong><div style="font-size:0.78rem;color:#475569;">${esc(c.event_name)}</div></td>
                    <td style="max-width:280px;font-size:0.8rem;color:#475569;">${esc(c.description)}</td>
                    <td><span class="badge badge-blue">${c.total_certs} Piagam</span></td>
                    <td><div class="actions-row">
                        <button class="btn btn-primary" onclick="editCategory(${c.id})">✏️ Edit Master</button>
                        <button class="btn btn-danger" onclick="deleteCategory(${c.id})">🗑️</button>
                    </div></td>
                </tr>`).join('');
        }

        function previewSelectedCategory() {
            const cat = categories.find(c => c.id == qCatId.value);
            if (!cat) { qCatPreview.innerHTML = ''; return; }
            qCatPreview.innerHTML = `<strong>Template Aktif (${esc(cat.name)}):</strong> ${esc(cat.title)} • ${esc(cat.event_name)}<br><em>Ucapan: "${esc(cat.description)}"</em>`;
        }

        async function editCategory(id) {
            const j = await (await fetch(`api.php?action=category&id=${id}`)).json();
            if (!j.success) return;
            const c = j.data;
            cId.value = c.id; catFormTitle.textContent = 'Edit Master Kategori: ' + c.name;
            cTpl.value = c.template_id || 1;
            cName.value = c.name; cOrg.value = c.organization_id; cTitle.value = c.title;
            cIntro.value = c.intro_text; cLabel.value = c.recipient_label; cActLabel.value = c.activity_label;
            cPlace.value = c.issue_place; cDate.value = c.issue_date; cEvent.value = c.event_name; cDesc.value = c.description;
            cS1N.value = c.signer1_name; cS1T.value = c.signer1_title; pads[1].load(c.signer1_signature);
            cS2N.value = c.signer2_name; cS2T.value = c.signer2_title; pads[2].load(c.signer2_signature);
            cS3N.value = c.signer3_name; cS3T.value = c.signer3_title; pads[3].load(c.signer3_signature);
            cName.scrollIntoView({ behavior: 'smooth' });
        }

        function openNewCategory() {
            switchTab('categories');
            resetCatForm();
            catForm.scrollIntoView({ behavior: 'smooth' });
            setTimeout(() => cName.focus(), 250);
        }
        function resetCatForm() {
            catForm.reset(); cId.value = ''; catFormTitle.textContent = 'Buat Master Kategori Baru';
            cTpl.value = '1';
            cDate.value = new Date().toISOString().split('T')[0]; cPlace.value = 'Mangguh';
            cTitle.value = 'PIAGAM PENGHARGAAN'; cIntro.value = 'Diberikan Kepada :'; cLabel.value = 'GRUP :'; cActLabel.value = 'Atas partisipasinya dalam :';
            cEvent.value = "EKSIBISI PERSAHABATAN CUP 1\nST. SATYA DHARMA GIRI";
            cS1N.value = 'Perbekel Desa Mangguh'; cS1T.value = 'Mekel';
            cS2N.value = 'Ketua ST. Satya Dharma Giri'; cS2T.value = 'STT';
            cS3N.value = 'Ketua Panitia Pelaksana'; cS3T.value = 'Panitia';
            pads[1].clear(); pads[2].clear(); pads[3].clear();
        }

        async function saveCategory(e) {
            e.preventDefault();
            const j = await (await fetch('api.php?action=save_category', {
                method:'POST', headers:{'Content-Type':'application/json'},
                body:JSON.stringify({
                    id: cId.value ? parseInt(cId.value,10) : 0, template_id: parseInt(cTpl.value,10) || 1,
                    name: cName.value, organization_id: cOrg.value,
                    title: cTitle.value, intro_text: cIntro.value, recipient_label: cLabel.value, activity_label: cActLabel.value,
                    issue_place: cPlace.value, issue_date: cDate.value, event_name: cEvent.value, description: cDesc.value,
                    signer1_name: cS1N.value, signer1_title: cS1T.value, signer1_signature: pads[1].get(),
                    signer2_name: cS2N.value, signer2_title: cS2T.value, signer2_signature: pads[2].get(),
                    signer3_name: cS3N.value, signer3_title: cS3T.value, signer3_signature: pads[3].get(),
                })
            })).json();
            showToast(j.message, !j.success);
            if (j.success) { await loadCategories(); await loadCertificates(); }
        }

        async function deleteCategory(id) {
            if (!confirm('Hapus kategori ini?')) return;
            const j = await (await fetch('api.php?action=delete_category', { method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify({id}) })).json();
            showToast(j.message, !j.success); loadCategories(); loadCertificates();
        }

        async function submitQuickAdd(e) {
            e.preventDefault();
            const rawLines = qLines.value.split(/\r?\n/).map(s => s.trim()).filter(Boolean);
            if (!rawLines.length) return showToast('Masukkan minimal 1 nama grup/penerima', true);
            const items = rawLines.map(line => {
                const parts = line.split('|');
                return { recipient_name: (parts[0] || '').trim(), recipient_role: (parts[1] || '').trim(), important_data: (parts[2] || '').trim() };
            });
            const j = await (await fetch('api.php?action=quick_add_recipients', {
                method:'POST', headers:{'Content-Type':'application/json'},
                body:JSON.stringify({ category_id: parseInt(qCatId.value,10), items })
            })).json();
            showToast(j.message, !j.success);
            if (j.success) { qLines.value = ''; await loadCategories(); await loadCertificates(); switchTab('list'); }
        }

        async function loadCertificates() {
            const params = new URLSearchParams({ action:'certificates', search: filterSearch.value, category_id: filterCategory.value, status: filterStatus.value });
            const json = await (await fetch('api.php?' + params)).json();
            if (!json.success) return;
            const s = json.stats || {};
            statTotal.textContent = s.total || 0; statValid.textContent = s.valid_count || 0; statRevoked.textContent = s.revoked_count || 0; statScans.textContent = s.total_scans || 0;

            const rows = json.data || [];
            if (!rows.length) { groupedContainer.innerHTML = '<p style="text-align:center;color:#64748b;padding:30px;">Belum ada piagam ditemukan.</p>'; return; }

            const groups = {};
            rows.forEach(r => {
                const key = r.category_name || 'Lainnya';
                if (!groups[key]) groups[key] = { catId: r.category_id, desc: r.description, items: [] };
                groups[key].items.push(r);
            });

            groupedContainer.innerHTML = Object.entries(groups).map(([catName, grp]) => `
                <div class="group-block">
                    <div class="group-head">
                        <div>
                            <h3>📂 Kategori: ${esc(catName)} <span class="badge badge-blue">${grp.items.length} Piagam</span></h3>
                            <div class="group-ucapan">Ucapan: "${esc(grp.desc)}"</div>
                        </div>
                        ${grp.catId ? `<button class="btn btn-ghost" onclick="switchTab('categories');editCategory(${grp.catId})">✏️ Edit Ucapan &amp; TTD Kategori Ini</button>` : ''}
                    </div>
                    <div class="table-wrap">
                        <table>
                            <thead><tr><th>Nomor Piagam &amp; Kode Keaslian</th><th>Nama Grup / STT</th><th>Juara / Predikat Khusus</th><th>Status</th><th>Scan</th><th>Aksi</th></tr></thead>
                            <tbody>
                                ${grp.items.map(c => `
                                    <tr>
                                        <td><div class="mono"><strong>${esc(c.certificate_number)}</strong></div><div class="mono" style="font-size:0.75rem;color:#475569;">${esc(c.unique_code)}</div></td>
                                        <td><strong>${esc(c.recipient_name)}</strong></td>
                                        <td>${c.recipient_role ? `<span class="badge badge-blue">${esc(c.recipient_role)}</span>` : '<span style="color:#94a3b8;">-</span>'}</td>
                                        <td><span class="badge ${c.status === 'VALID' ? 'badge-valid' : 'badge-revoked'}">${c.status}</span></td>
                                        <td><strong>${c.scan_count}x</strong></td>
                                        <td><div class="actions-row">
                                            <a href="certificate.php?id=${c.id}" target="_blank" class="btn btn-primary">🖨️ Cetak</a>
                                            <a href="verify.php?code=${encodeURIComponent(c.unique_code)}" target="_blank" class="btn btn-emerald">🔍 Keaslian</a>
                                            <button class="btn btn-ghost" onclick="openEditRecipient(${c.id})">✏️</button>
                                            <button class="btn btn-sky" onclick="toggleStatus(${c.id}, '${c.status === 'VALID' ? 'REVOKED' : 'VALID'}')">${c.status === 'VALID' ? 'Cabut' : 'Aktifkan'}</button>
                                            <button class="btn btn-danger" onclick="delCert(${c.id})">🗑️</button>
                                        </div></td>
                                    </tr>`).join('')}
                            </tbody>
                        </table>
                    </div>
                </div>`).join('');
        }

        function fmtIndoDate(str) {
            if (!str) return '';
            const m = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
            const p = str.split('-');
            if (p.length !== 3) return str;
            return `${p[2]} ${m[parseInt(p[1],10)-1] || p[1]} ${p[0]}`;
        }
        function titleWords(str) {
            return String(str || '').toLowerCase().replace(/\b\w/g, c => c.toUpperCase());
        }
        function scalePreview(stageId, sheetId) {
            const stage = document.getElementById(stageId), sheet = document.getElementById(sheetId);
            if (!stage || !sheet) return;
            const w = stage.parentElement.clientWidth - 32;
            if (w <= 0) return;
            const s = Math.min(1, w / 1122);
            sheet.style.transform = `scale(${s})`;
            stage.style.height = Math.round(793 * s) + 'px';
        }
        function buildMiniPreviewHtml(d) {
            const tpl = TEMPLATES.find(t => t.id == (d.tplId || 1)) || TEMPLATES[0];
            let pat = '';
            if (tpl.pattern === 'diamond') {
                pat = `<polygon points="12,2 22,12 12,22 2,12" fill="none" stroke="url(#goldFoilP)" stroke-width="1.5"/><polygon points="12,6 18,12 12,18 6,12" fill="none" stroke="${tpl.secondary}" stroke-width="1"/><circle cx="12" cy="12" r="1.8" fill="${tpl.primary}"/>`;
            } else if (tpl.pattern === 'geo' || tpl.pattern === 'artdeco') {
                pat = `<rect x="2" y="2" width="20" height="20" fill="none" stroke="${tpl.primary}" stroke-width="1.3"/><path d="M2,12 H22 M12,2 V22" stroke="${tpl.secondary}" stroke-width="0.9" opacity="0.6"/><circle cx="12" cy="12" r="3" fill="none" stroke="${tpl.primary}" stroke-width="1.1"/>`;
            } else if (tpl.pattern === 'wave') {
                pat = `<path d="M0,8 Q6,2 12,8 T24,8" fill="none" stroke="${tpl.primary}" stroke-width="1.6"/><path d="M0,16 Q6,10 12,16 T24,16" fill="none" stroke="${tpl.secondary}" stroke-width="1.2" opacity="0.75"/>`;
            } else if (tpl.pattern === 'floral') {
                pat = `<circle cx="12" cy="12" r="8" fill="none" stroke="${tpl.primary}" stroke-width="1.2"/><ellipse cx="12" cy="5" rx="2.5" ry="4" fill="${tpl.light}" stroke="${tpl.primary}" stroke-width="0.8"/><ellipse cx="12" cy="19" rx="2.5" ry="4" fill="${tpl.light}" stroke="${tpl.primary}" stroke-width="0.8"/><circle cx="12" cy="12" r="2" fill="${tpl.secondary}"/>`;
            } else if (tpl.pattern === 'double-ornate') {
                pat = `<rect x="1" y="1" width="22" height="22" fill="none" stroke="${tpl.primary}" stroke-width="2"/><line x1="0" y1="12" x2="24" y2="12" stroke="${tpl.secondary}" stroke-width="1" stroke-dasharray="3 2"/>`;
            } else {
                pat = `<path d="M0,12 C6,2 18,22 24,12" fill="none" stroke="url(#goldFoilP)" stroke-width="1.6"/><path d="M0,12 C6,22 18,2 24,12" fill="none" stroke="${tpl.primary}" stroke-width="1.1" opacity="0.75"/><polygon points="12,7 17,12 12,17 7,12" fill="none" stroke="${tpl.secondary}" stroke-width="0.9"/><circle cx="12" cy="12" r="1.6" fill="${tpl.secondary}" opacity="0.75"/>`;
            }
            return `
                <svg class="lp-border-svg" viewBox="0 0 1000 700" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg">
                    <defs>
                        <linearGradient id="goldFoilP" x1="0%" y1="0%" x2="100%" y2="100%">
                            <stop offset="0%" stop-color="${tpl.primary}"/><stop offset="35%" stop-color="${tpl.light}"/>
                            <stop offset="70%" stop-color="${tpl.primary}"/><stop offset="100%" stop-color="${tpl.secondary}"/>
                        </linearGradient>
                        <pattern id="guillocheP" width="24" height="24" patternUnits="userSpaceOnUse">
                            <rect width="24" height="24" fill="#fffdf7"/>${pat}
                        </pattern>
                    </defs>
                    <rect x="3" y="3" width="994" height="694" fill="none" stroke="url(#goldFoilP)" stroke-width="4"/>
                    <path d="M5,5 H995 V695 H5 Z M24,24 V676 H976 V24 Z" fill="url(#guillocheP)" fill-rule="evenodd"/>
                    <rect x="24" y="24" width="952" height="652" fill="none" stroke="${tpl.primary}" stroke-width="2.2"/>
                    <rect x="29" y="29" width="942" height="642" fill="none" stroke="${tpl.secondary}" stroke-width="0.9" opacity="0.7"/>
                    <g id="cTLP" transform="translate(5,5)">
                        <path d="M0,0 L56,0 C40,6 28,16 24,24 C16,28 6,40 0,56 Z" fill="url(#goldFoilP)" stroke="${tpl.primary}" stroke-width="1"/>
                        <path d="M6,6 L38,6 C26,12 18,20 12,32 L6,38 Z" fill="${tpl.secondary}" opacity="0.9"/>
                        <circle cx="16" cy="16" r="5" fill="${tpl.light}" stroke="${tpl.primary}" stroke-width="1"/>
                    </g>
                    <use href="#cTLP" transform="translate(1000,0) scale(-1,1)"/>
                    <use href="#cTLP" transform="translate(0,700) scale(1,-1)"/>
                    <use href="#cTLP" transform="translate(1000,700) scale(-1,-1)"/>
                </svg>
                <div class="lp-inner" style="background:${tpl.bg};">
                    <svg class="lp-bg-sec" viewBox="0 0 1000 700" preserveAspectRatio="none">
                        <defs><pattern id="mDotsP" width="16" height="16" patternUnits="userSpaceOnUse"><circle cx="4" cy="4" r="0.85" fill="${tpl.primary}" opacity="0.32"/><circle cx="12" cy="12" r="0.7" fill="${tpl.secondary}" opacity="0.24"/></pattern></defs>
                        <rect width="1000" height="700" fill="url(#mDotsP)"/>
                        <path d="M0,120 Q250,40 500,120 T1000,120" fill="none" stroke="${tpl.primary}" stroke-width="0.9" stroke-dasharray="3 2" opacity="0.38"/>
                        <path d="M0,565 Q250,645 500,565 T1000,565" fill="none" stroke="${tpl.primary}" stroke-width="0.9" stroke-dasharray="3 2" opacity="0.38"/>
                        <circle cx="500" cy="350" r="215" fill="none" stroke="${tpl.primary}" stroke-width="0.8" stroke-dasharray="2 4" opacity="0.32"/>
                    </svg>
                    <svg class="lp-wreath" viewBox="0 0 600 450" fill="none">
                        <path d="M165 360 C110 310, 95 210, 145 110" stroke="#64748b" stroke-width="4"/><path d="M435 360 C490 310, 505 210, 455 110" stroke="#64748b" stroke-width="4"/>
                        <g fill="#64748b"><ellipse cx="118" cy="300" rx="18" ry="8" transform="rotate(-25 118 300)"/><ellipse cx="103" cy="220" rx="18" ry="8"/><ellipse cx="122" cy="142" rx="18" ry="8" transform="rotate(30 122 142)"/><ellipse cx="482" cy="300" rx="18" ry="8" transform="rotate(25 482 300)"/><ellipse cx="497" cy="220" rx="18" ry="8"/><ellipse cx="478" cy="142" rx="18" ry="8" transform="rotate(-30 478 142)"/></g>
                        <polygon points="300,378 306,392 321,392 309,401 313,416 300,407 287,416 291,401 279,392 294,392" fill="#64748b"/>
                    </svg>
                    <img class="lp-wm" src="assets/logo-satya-dharma-giri.jpeg" alt="">
                    <div class="lp-head">
                        <img src="assets/logo-satya-dharma-giri.jpeg" alt="Logo">
                        <div style="display:flex;align-items:center;gap:10px;">
                            <div style="text-align:right;font-size:6.8pt;font-weight:700;color:#475569;line-height:1.35;">SCAN KEASLIAN<br><span style="font-family:monospace;color:${tpl.secondary};">${esc(d.code)}</span></div>
                            <img src="https://api.qrserver.com/v1/create-qr-code/?size=120x120&data=${encodeURIComponent(location.origin + '/verify.php?code=' + d.code)}" style="width:62px;height:62px;mix-blend-mode:normal;" alt="QR">
                        </div>
                    </div>
                    <div class="lp-body">
                        <div class="lp-title" style="background:${tpl.title_grad};-webkit-background-clip:text;-webkit-text-fill-color:transparent;">${esc(titleWords(d.title || 'Piagam Penghargaan'))}</div>
                        <div style="font-size:11pt;font-weight:600;color:#475569;letter-spacing:0.04em;margin-bottom:8px;">Nomor Piagam : <strong style="color:#0f172a;">${esc(d.num)}</strong></div>
                        <div style="font-size:12pt;font-weight:500;color:#475569;margin-bottom:4px;">${esc(d.intro)}</div>
                        <div class="lp-name"><span style="font-weight:600;color:#475569;font-size:21pt;letter-spacing:0.04em;">${esc(d.label)}</span> ${esc(d.name)}</div>
                        <div style="width:490px;height:2px;margin:5px auto 8px;background:linear-gradient(90deg,transparent,${tpl.primary},${tpl.secondary},${tpl.primary},transparent);"></div>
                        ${d.role ? `<div><span class="lp-role" style="color:${tpl.primary};border-color:${tpl.primary};">${esc(d.role)}</span></div>` : ''}
                        <div style="font-size:11pt;color:#475569;font-weight:600;margin-bottom:4px;">${esc(d.actLabel)}</div>
                        <div style="font-size:15.5pt;font-weight:800;line-height:1.35;margin-bottom:6px;color:#0f172a;white-space:pre-line;">${esc(d.event)}</div>
                        <div style="font-size:11pt;line-height:1.5;color:#334155;font-style:italic;max-width:775px;margin:0 auto 8px;">${esc(d.desc)}</div>
                        <div style="font-size:11.5pt;font-weight:700;color:${tpl.secondary};">${esc(d.place)}, ${esc(fmtIndoDate(d.date))}</div>
                    </div>
                    <div class="lp-sigs">
                        <div><div style="font-size:10.5pt;font-weight:700;color:${tpl.secondary};text-transform:uppercase;">${esc(d.s1t)}</div><div style="height:64px;display:flex;align-items:center;justify-content:center;">${d.s1s ? `<img src="${d.s1s}">` : ''}</div><div style="border-top:1.3px solid #1e293b;padding-top:4px;font-size:10.5pt;font-weight:700;">( ${esc(d.s1n)} )</div></div>
                        <div><div style="font-size:10.5pt;font-weight:700;color:${tpl.secondary};text-transform:uppercase;">${esc(d.s2t)}</div><div style="height:64px;display:flex;align-items:center;justify-content:center;">${d.s2s ? `<img src="${d.s2s}">` : ''}</div><div style="border-top:1.3px solid #1e293b;padding-top:4px;font-size:10.5pt;font-weight:700;">( ${esc(d.s2n)} )</div></div>
                        <div><div style="font-size:10.5pt;font-weight:700;color:${tpl.secondary};text-transform:uppercase;">${esc(d.s3t)}</div><div style="height:64px;display:flex;align-items:center;justify-content:center;">${d.s3s ? `<img src="${d.s3s}">` : ''}</div><div style="border-top:1.3px solid #1e293b;padding-top:4px;font-size:10.5pt;font-weight:700;">( ${esc(d.s3n)} )</div></div>
                    </div>
                </div>
            `;
        }
        function renderCatPreview() {
            const el = document.getElementById('catLivePreview');
            if (!el) return;
            el.innerHTML = buildMiniPreviewHtml({
                tplId: cTpl.value,
                code: 'SDG-PREVIEW-2026', num: '001/PIAGAM/ST/XII/2026',
                title: cTitle.value, intro: cIntro.value, label: cLabel.value,
                name: 'CONTOH NAMA GRUP / STT', role: cName.value || '',
                actLabel: cActLabel.value, event: cEvent.value, desc: cDesc.value,
                place: cPlace.value, date: cDate.value,
                s1t: cS1T.value, s1n: cS1N.value, s1s: pads[1] ? pads[1].get() : null,
                s2t: cS2T.value, s2n: cS2N.value, s2s: pads[2] ? pads[2].get() : null,
                s3t: cS3T.value, s3n: cS3N.value, s3s: pads[3] ? pads[3].get() : null,
            });
            scalePreview('catStage', 'catLivePreview');
        }
        function renderEditPreview() {
            const el = document.getElementById('editLivePreview');
            if (!el || !editCertCache) return;
            el.innerHTML = buildMiniPreviewHtml({
                tplId: editCertCache.template_id || 1,
                code: eCode.value, num: eNum.value,
                title: editCertCache.title, intro: editCertCache.intro_text, label: editCertCache.recipient_label,
                name: eName.value, role: eRole.value,
                actLabel: editCertCache.activity_label, event: editCertCache.event_name, desc: editCertCache.description,
                place: editCertCache.issue_place, date: editCertCache.issue_date,
                s1t: editCertCache.signer1_title, s1n: editCertCache.signer1_name, s1s: editCertCache.signer1_signature,
                s2t: editCertCache.signer2_title, s2n: editCertCache.signer2_name, s2s: editCertCache.signer2_signature,
                s3t: editCertCache.signer3_title, s3n: editCertCache.signer3_name, s3s: editCertCache.signer3_signature,
            });
            scalePreview('editStage', 'editLivePreview');
        }

        async function openEditRecipient(id) {
            const j = await (await fetch(`api.php?action=certificate&id=${id}`)).json();
            if (!j.success) return;
            editCertCache = j.data;
            eId.value = editCertCache.id; eNum.value = editCertCache.certificate_number; eCode.value = editCertCache.unique_code;
            eName.value = editCertCache.recipient_name; eRole.value = editCertCache.recipient_role || ''; eImp.value = editCertCache.important_data || '';
            eFullPreviewBtn.href = 'certificate.php?id=' + editCertCache.id;
            renderEditPreview();
            switchTab('edit-cert');
        }
        async function saveSingleRecipient(e) {
            e.preventDefault();
            const p = { ...editCertCache, certificate_number: eNum.value, recipient_name: eName.value, recipient_role: eRole.value, important_data: eImp.value };
            const j = await (await fetch('api.php?action=update_certificate', { method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify(p) })).json();
            showToast(j.message, !j.success);
            if (j.success) { loadCertificates(); switchTab('list'); }
        }
        async function toggleStatus(id, status) {
            const j = await (await fetch('api.php?action=toggle_status', { method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify({id, status}) })).json();
            showToast(j.message, !j.success); loadCertificates();
        }
        async function delCert(id) {
            if (!confirm('Hapus piagam ini?')) return;
            await fetch('api.php?action=delete_certificate', { method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify({id}) });
            loadCategories(); loadCertificates();
        }

        window.addEventListener('DOMContentLoaded', async () => {
            cTpl.innerHTML = TEMPLATES.map(t => `<option value="${t.id}">${esc(t.name)}</option>`).join('');
            tplSwatches.innerHTML = TEMPLATES.map(t => `<button type="button" onclick="cTpl.value=${t.id};renderCatPreview()" title="${esc(t.name)}" style="width:32px;height:24px;border-radius:6px;border:2px solid ${t.secondary};background:linear-gradient(135deg,${t.primary} 50%,${t.light} 50%);cursor:pointer;font-size:0.68rem;font-weight:800;color:#fff;text-shadow:0 1px 2px #000;">${t.id}</button>`).join('');
            pads[1] = initPad('sig1'); pads[2] = initPad('sig2'); pads[3] = initPad('sig3');
            ['cName','cTitle','cIntro','cLabel','cActLabel','cPlace','cDate','cEvent','cDesc','cS1N','cS1T','cS2N','cS2T','cS3N','cS3T'].forEach(id => {
                document.getElementById(id).addEventListener('input', renderCatPreview);
            });
            ['eNum','eName','eRole'].forEach(id => {
                document.getElementById(id).addEventListener('input', renderEditPreview);
            });
            window.addEventListener('resize', () => { scalePreview('catStage', 'catLivePreview'); scalePreview('editStage', 'editLivePreview'); });
            await loadOrgs(); resetCatForm(); renderCatPreview(); await loadCategories(); await loadCertificates();
        });
    </script>
</body>
</html>
