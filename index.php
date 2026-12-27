<?php
require_once __DIR__ . '/config/db.php';
getDbConnection();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen &amp; Generator Piagam — ST. Satya Dharma Giri</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg: #f1f5f9;
            --card: #ffffff;
            --border: #dbeafe;
            --text: #0f172a;
            --muted: #64748b;
            --blue: #2563eb;
            --blue-dark: #1e40af;
            --navy: #1e3a8a;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Plus Jakarta Sans', system-ui, sans-serif; background: linear-gradient(180deg, #eff6ff 0%, #f8fafc 40%, #f1f5f9 100%); color: var(--text); min-height: 100vh; }
        .topbar { background: rgba(255,255,255,0.96); border-bottom: 2px solid #dbeafe; padding: 14px 24px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 14px; position: sticky; top: 0; z-index: 40; }
        .brand { display: flex; align-items: center; gap: 12px; }
        .brand img { width: 46px; height: 46px; object-fit: contain; }
        .brand h1 { font-size: 1.1rem; font-weight: 800; color: var(--navy); }
        .brand p { font-size: 0.78rem; color: var(--muted); font-weight: 500; }
        .nav-tabs { display: flex; gap: 8px; flex-wrap: wrap; }
        .tab-btn { background: #f8fafc; border: 1px solid #cbd5e1; color: #475569; padding: 9px 16px; border-radius: 10px; font-weight: 600; font-size: 0.88rem; cursor: pointer; }
        .tab-btn.active { background: linear-gradient(135deg, #2563eb, #1e40af); color: #fff; border-color: transparent; font-weight: 700; }
        .btn-verify-link { text-decoration: none; background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; padding: 9px 14px; border-radius: 10px; font-size: 0.85rem; font-weight: 700; }

        .main { max-width: 1320px; margin: 0 auto; padding: 24px 20px 60px; }
        .stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 14px; margin-bottom: 24px; }
        @media (max-width: 900px) { .stats-grid { grid-template-columns: repeat(2, 1fr); } }
        .stat-card { background: var(--card); border: 1px solid var(--border); border-left: 4px solid var(--blue); border-radius: 14px; padding: 16px 18px; }
        .stat-card .label { font-size: 0.78rem; color: var(--muted); font-weight: 700; text-transform: uppercase; }
        .stat-card .value { font-size: 1.75rem; font-weight: 800; margin-top: 4px; color: var(--navy); }

        .panel { display: none; }
        .panel.active { display: block; }
        .card { background: var(--card); border: 1px solid var(--border); border-radius: 16px; padding: 22px; margin-bottom: 20px; box-shadow: 0 6px 24px rgba(15,23,42,0.04); }
        .card-header { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 18px; }
        .card-title { font-size: 1.15rem; font-weight: 800; color: var(--navy); }

        .filters { display: flex; gap: 10px; flex-wrap: wrap; margin-bottom: 16px; }
        .input, .select, .textarea { background: #f8fafc; border: 1px solid #cbd5e1; color: var(--text); padding: 10px 13px; border-radius: 10px; font-size: 0.9rem; font-family: inherit; outline: none; width: 100%; }
        .input:focus, .select:focus, .textarea:focus { border-color: var(--blue); background: #fff; }
        .filters .input { max-width: 320px; }
        .filters .select { max-width: 240px; }

        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; font-size: 0.88rem; }
        th { text-align: left; padding: 12px 10px; border-bottom: 2px solid #dbeafe; background: #f8fafc; color: #475569; font-size: 0.76rem; text-transform: uppercase; }
        td { padding: 13px 10px; border-bottom: 1px solid #e2e8f0; vertical-align: middle; }
        .badge { display: inline-block; padding: 4px 10px; border-radius: 999px; font-size: 0.74rem; font-weight: 700; }
        .badge-valid { background: #dcfce7; color: #15803d; }
        .badge-revoked { background: #fee2e2; color: #b91c1c; }
        .badge-org { background: #dbeafe; color: #1e40af; }
        .mono { font-family: ui-monospace, monospace; font-size: 0.82rem; color: #1d4ed8; }

        .actions-row { display: flex; gap: 6px; flex-wrap: wrap; }
        .btn { border: none; padding: 7px 12px; border-radius: 8px; font-size: 0.8rem; font-weight: 700; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; gap: 5px; font-family: inherit; }
        .btn-primary { background: linear-gradient(135deg, #2563eb, #1d4ed8); color: #fff; }
        .btn-emerald { background: #059669; color: #fff; }
        .btn-sky { background: #0284c7; color: #fff; }
        .btn-ghost { background: #f1f5f9; color: #334155; border: 1px solid #cbd5e1; }
        .btn-danger { background: #fee2e2; color: #b91c1c; border: 1px solid #fca5a5; }

        .form-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 16px; }
        @media (max-width: 768px) { .form-grid { grid-template-columns: 1fr; } }
        .form-group { display: flex; flex-direction: column; gap: 6px; }
        .form-group.full { grid-column: 1 / -1; }
        .form-group label { font-size: 0.82rem; font-weight: 700; color: #1e293b; }
        .sig-box { background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 12px; padding: 14px; }
        .sig-canvas { background: #fff; border: 1px dashed #94a3b8; border-radius: 8px; width: 100%; height: 130px; cursor: crosshair; touch-action: none; display: block; }
        .sig-tools { display: flex; gap: 8px; flex-wrap: wrap; margin-top: 8px; align-items: center; }
        .toast { position: fixed; bottom: 24px; right: 24px; background: #fff; border: 2px solid #2563eb; color: #0f172a; padding: 14px 18px; border-radius: 12px; box-shadow: 0 15px 40px rgba(15,23,42,0.18); z-index: 100; display: none; font-size: 0.9rem; font-weight: 600; }
    </style>
</head>
<body>
    <header class="topbar">
        <div class="brand">
            <img src="assets/logo-satya-dharma-giri.jpeg" alt="ST. Satya Dharma Giri">
            <div>
                <h1>Sistem Piagam Digital STT</h1>
                <p>ST. Satya Dharma Giri • ST. Wana Lestari • ST. Dwi Tunggal • ST. Bhaktiyasa</p>
            </div>
        </div>
        <div class="nav-tabs">
            <button class="tab-btn active" onclick="switchTab('list')">📋 Daftar Piagam</button>
            <button class="tab-btn" onclick="switchTab('create')">✨ Buat Piagam Baru</button>
            <a href="verify.php" class="btn-verify-link">🔍 Cek Keaslian</a>
        </div>
    </header>

    <main class="main">
        <div class="stats-grid">
            <div class="stat-card"><div class="label">Total Piagam Terbit</div><div class="value" id="statTotal">0</div></div>
            <div class="stat-card"><div class="label">Status Asli / Valid</div><div class="value" style="color:#059669;" id="statValid">0</div></div>
            <div class="stat-card"><div class="label">Dicabut / Revoked</div><div class="value" style="color:#dc2626;" id="statRevoked">0</div></div>
            <div class="stat-card"><div class="label">Total Scan QR</div><div class="value" id="statScans">0</div></div>
        </div>

        <section id="panel-list" class="panel active">
            <div class="card">
                <div class="card-header">
                    <div class="card-title">Daftar Piagam &amp; Manajemen Keaslian</div>
                    <button class="btn btn-primary" onclick="openNewCertificateForm()">+ Generate Piagam Baru</button>
                </div>
                <div class="filters">
                    <input type="text" id="filterSearch" class="input" placeholder="Cari grup/STT, kode unik, nomor, atau acara..." oninput="loadCertificates()">
                    <select id="filterOrg" class="select" onchange="loadCertificates()"><option value="">Semua STT</option></select>
                    <select id="filterCategory" class="select" onchange="loadCertificates()">
                        <option value="">Semua Kategori</option>
                        <option value="Futsal Putri">Futsal Putri</option>
                        <option value="Futsal Putra">Futsal Putra</option>
                        <option value="Futsal Partisipasi">Futsal Partisipasi</option>
                        <option value="Futsal Juara">Futsal Juara</option>
                    </select>
                    <select id="filterStatus" class="select" onchange="loadCertificates()"><option value="">Semua Status</option><option value="VALID">VALID</option><option value="REVOKED">REVOKED</option></select>
                </div>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Kode Unik &amp; Nomor</th><th>Kategori</th><th>Penerima / Grup</th><th>Kegiatan</th><th>Tanggal</th><th>Status</th><th>Scan</th><th>Aksi</th></tr></thead>
                        <tbody id="certTableBody"></tbody>
                    </table>
                </div>
            </div>
        </section>

        <section id="panel-create" class="panel">
            <div class="card">
                <div class="card-header">
                    <div class="card-title" id="formTitle">Generate Piagam Baru</div>
                    <button class="btn btn-ghost" onclick="resetForm()">Reset Form</button>
                </div>
                <form id="certForm" onsubmit="submitCertificate(event)">
                    <input type="hidden" id="certId" value="">
                    <div class="form-grid">
                        <div class="form-group"><label>Pilih STT Penyelenggara / Induk *</label><select id="orgSelect" class="select" required onchange="onOrgChange()"></select></div>
                        <div class="form-group"><label>Kategori Piagam *</label>
                            <select id="certType" class="select" onchange="applyCertTypePreset()">
                                <option value="Futsal Putri">Futsal Putri</option>
                                <option value="Futsal Putra">Futsal Putra</option>
                                <option value="Futsal Partisipasi">Futsal Partisipasi</option>
                                <option value="Futsal Juara">Futsal Juara</option>
                                <option value="Custom">Lainnya / Custom Sendiri</option>
                            </select>
                        </div>
                        <div class="form-group full" id="customCategoryWrap" style="display:none;">
                            <label>Nama Kategori Custom *</label>
                            <input type="text" id="customCategoryInput" class="input" placeholder="Contoh: Panitia Pelaksana / Sponsor / Futsal Umum">
                        </div>
                        <div class="form-group"><label>Tanggal Terbit *</label><input type="date" id="issueDate" class="input" required onchange="refreshNumberPreview()"></div>
                        <div class="form-group"><label>Tempat Terbit</label><input type="text" id="issuePlace" class="input" value="Mangguh"></div>
                        <div class="form-group"><label>Nomor Piagam *</label><input type="text" id="certNumber" class="input mono" required></div>
                        <div class="form-group"><label>Kode Unik Keamanan (QR) *</label><input type="text" id="uniqueCode" class="input mono" required></div>
                        <div class="form-group"><label>Judul Piagam (Custom) *</label><input type="text" id="certTitle" class="input" value="PIAGAM PENGHARGAAN" required></div>
                        <div class="form-group"><label>Kata Pembuka (Custom)</label><input type="text" id="introText" class="input" value="Diberikan Kepada :"></div>
                        <div class="form-group"><label>Label Sebelum Penerima (misal: STT : / GRUP : / TIM : / kosong)</label><input type="text" id="recipientLabel" class="input" value="STT :" placeholder="Kosongkan jika tanpa awalan"></div>
                        <div class="form-group"><label>Peran / Predikat / Juara (Opsional)</label><input type="text" id="recipientRole" class="input" placeholder="Contoh: JUARA I FUTSAL PUTRI / TIM PARTISIPAN"></div>
                        <div class="form-group full" id="singleRecipientWrap">
                            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:4px;">
                                <label>Nama Penerima / Grup / Tim *</label>
                                <label style="font-size:0.8rem;color:#1d4ed8;cursor:pointer;display:flex;align-items:center;gap:6px;">
                                    <input type="checkbox" id="batchMode" onchange="toggleBatchMode()"> Buat Banyak Grup Sekaligus (misal 3 Nama Grup)
                                </label>
                            </div>
                            <input type="text" id="recipientName" class="input" required placeholder="Contoh: TIM FUTSAL PUTRI A">
                        </div>
                        <div class="form-group full" id="batchRecipientWrap" style="display:none;">
                            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:4px;">
                                <label>Daftar Nama Grup / Tim (1 Nama per Baris — misal 3 Grup) *</label>
                                <label style="font-size:0.8rem;color:#1d4ed8;cursor:pointer;display:flex;align-items:center;gap:6px;">
                                    <input type="checkbox" id="batchModeMirror" checked onchange="document.getElementById('batchMode').checked=false;toggleBatchMode()"> Kembali ke 1 Penerima
                                </label>
                            </div>
                            <textarea id="batchRecipients" class="textarea" rows="3" placeholder="GRUP PUTRI 1 - ST. WANA LESTARI&#10;GRUP PUTRI 2 - ST. DWI TUNGGAL&#10;GRUP PUTRI 3 - ST. BHAKTIYASA"></textarea>
                            <span style="font-size:0.75rem;color:#64748b;">Sistem akan otomatis membuat 1 piagam terpisah untuk masing-masing baris dengan Nomor &amp; QR Code unik berbeda.</span>
                        </div>
                        <div class="form-group full"><label>Kata Penghubung Kegiatan (Custom)</label><input type="text" id="activityLabel" class="input" value="Atas partisipasinya dalam :"></div>
                        <div class="form-group full"><label>Nama Kegiatan / Acara *</label><textarea id="eventName" class="textarea" rows="2" required></textarea></div>
                        <div class="form-group full"><label>Deskripsi / Redaksi *</label><textarea id="description" class="textarea" rows="3" required></textarea></div>
                        <div class="form-group full"><label>Data Penting (Tampil di Verifikasi QR)</label><textarea id="importantData" class="textarea" rows="2"></textarea></div>

                        <div class="form-group"><label>Penandatangan 1 (Mekel - Nama) *</label><input type="text" id="signer1Name" class="input" required></div>
                        <div class="form-group"><label>Penandatangan 1 (Jabatan)</label><input type="text" id="signer1Title" class="input" value="Mekel" required></div>
                        <div class="form-group full">
                            <label>TTD 1 (Mekel)</label>
                            <div class="sig-box">
                                <canvas id="sigCanvas1" class="sig-canvas" width="600" height="130"></canvas>
                                <div class="sig-tools">
                                    <button type="button" class="btn btn-ghost" onclick="sigPads[1].clear()">Hapus</button>
                                    <label class="btn btn-ghost" style="cursor:pointer;">Upload TTD<input type="file" accept="image/*" style="display:none;" onchange="uploadSigToCanvas(event, 1)"></label>
                                </div>
                            </div>
                        </div>

                        <div class="form-group"><label>Penandatangan 2 (STT - Nama)</label><input type="text" id="signer2Name" class="input"></div>
                        <div class="form-group"><label>Penandatangan 2 (Jabatan)</label><input type="text" id="signer2Title" class="input" value="STT"></div>
                        <div class="form-group full">
                            <label>TTD 2 (STT)</label>
                            <div class="sig-box">
                                <canvas id="sigCanvas2" class="sig-canvas" width="600" height="130"></canvas>
                                <div class="sig-tools">
                                    <button type="button" class="btn btn-ghost" onclick="sigPads[2].clear()">Hapus</button>
                                    <label class="btn btn-ghost" style="cursor:pointer;">Upload TTD<input type="file" accept="image/*" style="display:none;" onchange="uploadSigToCanvas(event, 2)"></label>
                                </div>
                            </div>
                        </div>

                        <div class="form-group"><label>Penandatangan 3 (Panitia - Nama)</label><input type="text" id="signer3Name" class="input"></div>
                        <div class="form-group"><label>Penandatangan 3 (Jabatan)</label><input type="text" id="signer3Title" class="input" value="Panitia"></div>
                        <div class="form-group full">
                            <label>TTD 3 (Panitia)</label>
                            <div class="sig-box">
                                <canvas id="sigCanvas3" class="sig-canvas" width="600" height="130"></canvas>
                                <div class="sig-tools">
                                    <button type="button" class="btn btn-ghost" onclick="sigPads[3].clear()">Hapus</button>
                                    <label class="btn btn-ghost" style="cursor:pointer;">Upload TTD<input type="file" accept="image/*" style="display:none;" onchange="uploadSigToCanvas(event, 3)"></label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div style="margin-top:20px;display:flex;gap:12px;justify-content:flex-end;">
                        <button type="button" class="btn btn-ghost" onclick="switchTab('list')">Batal</button>
                        <button type="submit" class="btn btn-primary" style="padding:12px 24px;">💾 Simpan &amp; Generate Piagam</button>
                    </div>
                </form>
            </div>
        </section>
    </main>

    <div id="toast" class="toast"></div>

    <script>
        let organizations = [];
        const sigPads = {};
        function showToast(msg, isError = false) {
            const el = document.getElementById('toast');
            el.textContent = msg; el.style.borderColor = isError ? '#dc2626' : '#2563eb'; el.style.display = 'block';
            setTimeout(() => el.style.display = 'none', 3200);
        }
        function switchTab(tab) {
            document.querySelectorAll('.panel').forEach(p => p.classList.remove('active'));
            document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
            document.getElementById('panel-' + tab).classList.add('active');
            document.querySelectorAll('.tab-btn')[tab === 'list' ? 0 : 1].classList.add('active');
        }
        function initSignaturePad(canvasId) {
            const canvas = document.getElementById(canvasId), ctx = canvas.getContext('2d');
            let drawing = false, hasInk = false;
            ctx.lineWidth = 2.5; ctx.lineCap = 'round'; ctx.strokeStyle = '#0f172a';
            const getPos = e => { const r = canvas.getBoundingClientRect(); const cx = e.touches ? e.touches[0].clientX : e.clientX; const cy = e.touches ? e.touches[0].clientY : e.clientY; return { x: (cx - r.left) * (canvas.width / r.width), y: (cy - r.top) * (canvas.height / r.height) }; };
            canvas.addEventListener('mousedown', e => { drawing = true; const p = getPos(e); ctx.beginPath(); ctx.moveTo(p.x, p.y); });
            canvas.addEventListener('mousemove', e => { if (!drawing) return; const p = getPos(e); ctx.lineTo(p.x, p.y); ctx.stroke(); hasInk = true; });
            window.addEventListener('mouseup', () => drawing = false);
            canvas.addEventListener('touchstart', e => { e.preventDefault(); drawing = true; const p = getPos(e); ctx.beginPath(); ctx.moveTo(p.x, p.y); }, { passive: false });
            canvas.addEventListener('touchmove', e => { if (!drawing) return; e.preventDefault(); const p = getPos(e); ctx.lineTo(p.x, p.y); ctx.stroke(); hasInk = true; }, { passive: false });
            window.addEventListener('touchend', () => drawing = false);
            return {
                clear: () => { ctx.clearRect(0, 0, canvas.width, canvas.height); hasInk = false; },
                loadDataUrl: url => { ctx.clearRect(0, 0, canvas.width, canvas.height); if (!url) { hasInk = false; return; } const img = new Image(); img.onload = () => { const s = Math.min(canvas.width/img.width, canvas.height/img.height); ctx.drawImage(img, (canvas.width-img.width*s)/2, (canvas.height-img.height*s)/2, img.width*s, img.height*s); hasInk = true; }; img.src = url; },
                getDataUrl: () => hasInk ? canvas.toDataURL('image/png') : null
            };
        }
        function uploadSigToCanvas(e, num) {
            const f = e.target.files[0]; if (!f) return;
            const r = new FileReader(); r.onload = ev => sigPads[num].loadDataUrl(ev.target.result); r.readAsDataURL(f);
        }
        async function loadOrganizations() {
            const json = await (await fetch('api.php?action=organizations')).json();
            if (!json.success) return;
            organizations = json.data;
            filterOrg.innerHTML = '<option value="">Semua STT</option>' + organizations.map(o => `<option value="${o.id}">${o.name}</option>`).join('');
            orgSelect.innerHTML = organizations.map(o => `<option value="${o.id}">${o.name}</option>`).join('');
        }
        async function loadCertificates() {
            const params = new URLSearchParams({ action: 'certificates', search: filterSearch.value, org_id: filterOrg.value, cert_type: filterCategory.value, status: filterStatus.value });
            const json = await (await fetch('api.php?' + params)).json();
            if (!json.success) return;
            const s = json.stats || {};
            statTotal.textContent = s.total || 0; statValid.textContent = s.valid_count || 0; statRevoked.textContent = s.revoked_count || 0; statScans.textContent = s.total_scans || 0;
            certTableBody.innerHTML = (json.data || []).map(c => `
                <tr>
                    <td><div class="mono"><strong>${escapeHtml(c.unique_code)}</strong></div><div style="font-size:0.78rem;color:#64748b;">${escapeHtml(c.certificate_number)}</div></td>
                    <td><span class="badge badge-org">${escapeHtml(c.cert_type || 'Umum')}</span></td>
                    <td><strong>${escapeHtml(c.recipient_name)}</strong>${c.recipient_role ? `<div style="font-size:0.75rem;color:#059669;font-weight:700;">${escapeHtml(c.recipient_role)}</div>` : ''}</td>
                    <td>${escapeHtml(c.event_name)}</td>
                    <td>${escapeHtml(c.issue_date)}</td>
                    <td><span class="badge ${c.status === 'VALID' ? 'badge-valid' : 'badge-revoked'}">${c.status}</span></td>
                    <td><strong>${c.scan_count}x</strong></td>
                    <td><div class="actions-row">
                        <a href="certificate.php?id=${c.id}" target="_blank" class="btn btn-primary">🖨️ Cetak</a>
                        <a href="verify.php?code=${encodeURIComponent(c.unique_code)}" target="_blank" class="btn btn-emerald">🔍 QR</a>
                        <button class="btn btn-ghost" onclick="editCertificate(${c.id})">✏️</button>
                        <button class="btn btn-sky" onclick="toggleStatus(${c.id}, '${c.status === 'VALID' ? 'REVOKED' : 'VALID'}')">${c.status === 'VALID' ? 'Cabut' : 'Aktifkan'}</button>
                        <button class="btn btn-danger" onclick="deleteCertificate(${c.id})">🗑️</button>
                    </div></td>
                </tr>`).join('') || '<tr><td colspan="8" style="text-align:center;color:#64748b;padding:30px;">Belum ada piagam.</td></tr>';
        }
        async function refreshNumberPreview() {
            if (certId.value || !orgSelect.value) return;
            const j = await (await fetch(`api.php?action=next_number&org_id=${orgSelect.value}&date=${issueDate.value}`)).json();
            if (j.success) { certNumber.value = j.certificate_number; uniqueCode.value = j.unique_code; }
        }
        function onOrgChange() {
            refreshNumberPreview();
            const org = organizations.find(o => o.id == orgSelect.value);
            if (org && !certId.value) {
                recipientName.value = org.name;
                signer1Name.value = 'Perbekel Desa Mangguh'; signer1Title.value = 'Mekel';
                signer2Name.value = 'Ketua ST. Satya Dharma Giri'; signer2Title.value = 'STT';
                signer3Name.value = 'Ketua Panitia Pelaksana'; signer3Title.value = 'Panitia';
            }
        }
        function toggleBatchMode() {
            const isBatch = document.getElementById('batchMode').checked;
            document.getElementById('singleRecipientWrap').style.display = isBatch ? 'none' : 'flex';
            document.getElementById('batchRecipientWrap').style.display = isBatch ? 'flex' : 'none';
            document.getElementById('recipientName').required = !isBatch;
            if (isBatch) document.getElementById('batchModeMirror').checked = true;
        }
        function applyCertTypePreset() {
            const t = certType.value;
            document.getElementById('customCategoryWrap').style.display = (t === 'Custom') ? 'flex' : 'none';
            if (t === 'Futsal Putri') {
                certTitle.value = 'PIAGAM PENGHARGAAN';
                introText.value = 'Diberikan Kepada :';
                recipientLabel.value = 'GRUP :';
                recipientRole.value = 'KATEGORI FUTSAL PUTRI';
                activityLabel.value = 'Atas partisipasinya pada Kategori Futsal Putri dalam :';
                description.value = 'Terima kasih atas semangat, sportivitas, dan kebersamaan tim yang telah ditunjukkan dalam pertandingan Futsal Putri ini.';
            } else if (t === 'Futsal Putra') {
                certTitle.value = 'PIAGAM PENGHARGAAN';
                introText.value = 'Diberikan Kepada :';
                recipientLabel.value = 'TIM :';
                recipientRole.value = 'KATEGORI FUTSAL PUTRA';
                activityLabel.value = 'Atas partisipasinya pada Kategori Futsal Putra dalam :';
                description.value = 'Terima kasih atas semangat, sportivitas, dan kebersamaan yang telah ditunjukkan dalam pertandingan ini.';
            } else if (t === 'Futsal Partisipasi') {
                certTitle.value = 'PIAGAM PARTISIPASI';
                introText.value = 'Diberikan Kepada :';
                recipientLabel.value = 'STT :';
                recipientRole.value = 'PESERTA PARTISIPASI';
                activityLabel.value = 'Atas partisipasinya dalam :';
                description.value = 'Terima kasih atas semangat, sportivitas, dan kebersamaan yang telah ditunjukkan dalam pertandingan ini. Semoga menjadi ajang untuk mempererat persaudaraan dan meningkatkan prestasi.';
            } else if (t === 'Futsal Juara') {
                certTitle.value = 'PIAGAM KEJUARAAN';
                introText.value = 'Dengan Bangga Diberikan Kepada :';
                recipientLabel.value = 'TIM :';
                recipientRole.value = 'JUARA I';
                activityLabel.value = 'Atas prestasi gemilang yang diraih dalam :';
                description.value = 'Selamat atas pencapaian terbaiknya. Semoga prestasi ini menjadi motivasi untuk terus berkarya dan menjunjung tinggi sportivitas.';
            }
        }
        function openNewCertificateForm() { resetForm(); switchTab('create'); }
        function resetForm() {
            certForm.reset(); certId.value = ''; formTitle.textContent = 'Generate Piagam Baru';
            issueDate.value = new Date().toISOString().split('T')[0];
            certType.value = 'Futsal Putri';
            document.getElementById('customCategoryWrap').style.display = 'none';
            document.getElementById('batchMode').checked = false;
            toggleBatchMode();
            applyCertTypePreset();
            issuePlace.value = 'Mangguh';
            eventName.value = "EKSIBISI PERSAHABATAN CUP 1\nST. SATYA DHARMA GIRI";
            sigPads[1].clear(); sigPads[2].clear(); sigPads[3].clear(); onOrgChange();
        }
        async function editCertificate(id) {
            const json = await (await fetch(`api.php?action=certificate&id=${id}`)).json();
            if (!json.success) return showToast(json.message, true);
            const c = json.data;
            certId.value = c.id; formTitle.textContent = 'Edit Piagam: ' + c.unique_code;
            document.getElementById('batchMode').checked = false; toggleBatchMode();
            orgSelect.value = c.organization_id; issueDate.value = c.issue_date;
            const knownTypes = ['Futsal Putri','Futsal Putra','Futsal Partisipasi','Futsal Juara'];
            if (knownTypes.includes(c.cert_type)) {
                certType.value = c.cert_type;
                document.getElementById('customCategoryWrap').style.display = 'none';
            } else {
                certType.value = 'Custom';
                document.getElementById('customCategoryWrap').style.display = 'flex';
                customCategoryInput.value = c.cert_type || '';
            }
            introText.value = c.intro_text || 'Diberikan Kepada :';
            recipientLabel.value = c.recipient_label ?? '';
            activityLabel.value = c.activity_label || 'Atas partisipasinya dalam :';
            certNumber.value = c.certificate_number; uniqueCode.value = c.unique_code;
            certTitle.value = c.title; issuePlace.value = c.issue_place;
            recipientName.value = c.recipient_name; recipientRole.value = c.recipient_role || '';
            eventName.value = c.event_name; description.value = c.description; importantData.value = c.important_data || '';
            signer1Name.value = c.signer1_name; signer1Title.value = c.signer1_title;
            signer2Name.value = c.signer2_name || ''; signer2Title.value = c.signer2_title || '';
            signer3Name.value = c.signer3_name || ''; signer3Title.value = c.signer3_title || '';
            sigPads[1].loadDataUrl(c.signer1_signature); sigPads[2].loadDataUrl(c.signer2_signature); sigPads[3].loadDataUrl(c.signer3_signature);
            switchTab('create');
        }
        async function submitCertificate(e) {
            e.preventDefault();
            const id = certId.value;
            const finalCategory = certType.value === 'Custom' ? (customCategoryInput.value.trim() || 'Custom') : certType.value;
            const isBatch = !id && document.getElementById('batchMode').checked;

            const payload = {
                id: id ? parseInt(id, 10) : null, organization_id: parseInt(orgSelect.value, 10),
                cert_type: finalCategory, intro_text: introText.value, recipient_label: recipientLabel.value, activity_label: activityLabel.value,
                issue_date: issueDate.value, certificate_number: certNumber.value, unique_code: uniqueCode.value,
                title: certTitle.value, issue_place: issuePlace.value, recipient_name: recipientName.value,
                recipient_role: recipientRole.value, event_name: eventName.value, description: description.value,
                important_data: importantData.value,
                signer1_name: signer1Name.value, signer1_title: signer1Title.value, signer1_signature: sigPads[1].getDataUrl(),
                signer2_name: signer2Name.value, signer2_title: signer2Title.value, signer2_signature: sigPads[2].getDataUrl(),
                signer3_name: signer3Name.value, signer3_title: signer3Title.value, signer3_signature: sigPads[3].getDataUrl(),
            };

            let endpoint = id ? 'update_certificate' : 'create_certificate';
            if (isBatch) {
                const lines = batchRecipients.value.split(/\r?\n/).map(s => s.trim()).filter(Boolean);
                if (!lines.length) return showToast('Masukkan minimal 1 nama grup (1 per baris)', true);
                payload.recipients = lines;
                endpoint = 'batch_create_certificates';
            }

            const json = await (await fetch(`api.php?action=${endpoint}`, {
                method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload)
            })).json();
            showToast(json.message, !json.success);
            if (json.success) {
                await loadCertificates(); switchTab('list');
                const tid = id || json.id;
                if (tid && confirm('Piagam berhasil disimpan! Buka halaman cetak piagam sekarang?')) window.open(`certificate.php?id=${tid}`, '_blank');
            }
        }
        async function toggleStatus(id, status) {
            const json = await (await fetch('api.php?action=toggle_status', { method: 'POST', headers: {'Content-Type':'application/json'}, body: JSON.stringify({id, status}) })).json();
            showToast(json.message, !json.success); loadCertificates();
        }
        async function deleteCertificate(id) {
            if (!confirm('Hapus piagam ini?')) return;
            const json = await (await fetch('api.php?action=delete_certificate', { method: 'POST', headers: {'Content-Type':'application/json'}, body: JSON.stringify({id}) })).json();
            showToast(json.message, !json.success); loadCertificates();
        }
        function escapeHtml(s) { return String(s ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m])); }
        window.addEventListener('DOMContentLoaded', async () => {
            sigPads[1] = initSignaturePad('sigCanvas1'); sigPads[2] = initSignaturePad('sigCanvas2'); sigPads[3] = initSignaturePad('sigCanvas3');
            await loadOrganizations(); resetForm(); await loadCertificates();
        });
    </script>
</body>
</html>
