let categories = [], orgs = [], editCertCache = null;
const pads = {};

function showToast(msg, err = false) {
    const t = document.getElementById('toast');
    t.textContent = msg;
    t.style.borderColor = err ? '#dc2626' : '#2563eb';
    t.style.display = 'block';
    setTimeout(() => (t.style.display = 'none'), 3200);
}

function esc(s) {
    return String(s ?? '').replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));
}

function switchTab(tab) {
    document.querySelectorAll('.panel').forEach(p => p.classList.remove('active'));
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    document.getElementById('panel-' + tab).classList.add('active');
    const idx = tab === 'list' ? 0 : tab === 'quick' ? 1 : tab === 'categories' ? 2 : -1;
    if (idx >= 0) document.querySelectorAll('.tab-btn')[idx].classList.add('active');
    setTimeout(() => {
        scalePreview('catStage', 'catLivePreview');
        scalePreview('editStage', 'editLivePreview');
    }, 30);
}

function initPad(id) {
    const c = document.getElementById(id), ctx = c.getContext('2d');
    let draw = false, ink = false;
    ctx.lineWidth = 2.5;
    ctx.lineCap = 'round';
    ctx.strokeStyle = '#0f172a';
    const pos = e => {
        const r = c.getBoundingClientRect();
        const x = (e.touches ? e.touches[0].clientX : e.clientX) - r.left;
        const y = (e.touches ? e.touches[0].clientY : e.clientY) - r.top;
        return { x: x * (c.width / r.width), y: y * (c.height / r.height) };
    };
    c.addEventListener('mousedown', e => { draw = true; ctx.beginPath(); const p = pos(e); ctx.moveTo(p.x, p.y); });
    c.addEventListener('mousemove', e => { if (!draw) return; const p = pos(e); ctx.lineTo(p.x, p.y); ctx.stroke(); ink = true; });
    window.addEventListener('mouseup', () => { if (draw) { draw = false; renderCatPreview(); } });
    c.addEventListener('touchstart', e => { e.preventDefault(); draw = true; ctx.beginPath(); const p = pos(e); ctx.moveTo(p.x, p.y); }, { passive: false });
    c.addEventListener('touchmove', e => { if (!draw) return; e.preventDefault(); const p = pos(e); ctx.lineTo(p.x, p.y); ctx.stroke(); ink = true; }, { passive: false });
    window.addEventListener('touchend', () => { if (draw) { draw = false; renderCatPreview(); } });
    return {
        clear: () => { ctx.clearRect(0, 0, c.width, c.height); ink = false; renderCatPreview(); },
        load: url => {
            ctx.clearRect(0, 0, c.width, c.height);
            if (!url) { ink = false; renderCatPreview(); return; }
            const i = new Image();
            i.onload = () => {
                const s = Math.min(c.width / i.width, c.height / i.height);
                ctx.drawImage(i, (c.width - i.width * s) / 2, (c.height - i.height * s) / 2, i.width * s, i.height * s);
                ink = true;
                renderCatPreview();
            };
            i.src = url;
        },
        get: () => (ink ? c.toDataURL('image/png') : null),
    };
}

function upSig(e, n) {
    const f = e.target.files[0];
    if (!f) return;
    const r = new FileReader();
    r.onload = ev => pads[n].load(ev.target.result);
    r.readAsDataURL(f);
}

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
                ${c.total_certs > 0 ? `<a href="certificate.php?category_id=${c.id}&amp;autodownload=jpg" target="_blank" class="btn btn-emerald">🖼️ JPG</a><a href="certificate.php?category_id=${c.id}&amp;autodownload=1" target="_blank" class="btn btn-sky">📥 PDF</a>` : ''}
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
    cId.value = c.id;
    catFormTitle.textContent = 'Edit Master Kategori: ' + c.name;
    cTpl.value = c.template_id || 1;
    cName.value = c.name;
    cOrg.value = c.organization_id;
    cTitle.value = c.title;
    cIntro.value = c.intro_text;
    cLabel.value = c.recipient_label;
    cActLabel.value = c.activity_label;
    cPlace.value = c.issue_place;
    cDate.value = c.issue_date;
    cEvent.value = c.event_name;
    cDesc.value = c.description;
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
    catForm.reset();
    cId.value = '';
    catFormTitle.textContent = 'Buat Master Kategori Baru';
    cTpl.value = '1';
    cDate.value = new Date().toISOString().split('T')[0];
    cPlace.value = 'Mangguh';
    cTitle.value = 'PIAGAM PENGHARGAAN';
    cIntro.value = 'Diberikan Kepada :';
    cLabel.value = 'GRUP :';
    cActLabel.value = 'Atas partisipasinya dalam :';
    cEvent.value = "EKSIBISI PERSAHABATAN CUP 1\nST. SATYA DHARMA GIRI";
    cS1N.value = 'Perbekel Desa Mangguh'; cS1T.value = 'Mekel';
    cS2N.value = 'Ketua ST. Satya Dharma Giri'; cS2T.value = 'STT';
    cS3N.value = 'Ketua Panitia Pelaksana'; cS3T.value = 'Panitia';
    pads[1].clear(); pads[2].clear(); pads[3].clear();
}

async function saveCategory(e) {
    e.preventDefault();
    const j = await (await fetch('api.php?action=save_category', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            id: cId.value ? parseInt(cId.value, 10) : 0,
            template_id: parseInt(cTpl.value, 10) || 1,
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
    const j = await (await fetch('api.php?action=delete_category', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ id }) })).json();
    showToast(j.message, !j.success);
    loadCategories();
    loadCertificates();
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
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ category_id: parseInt(qCatId.value, 10), items })
    })).json();
    showToast(j.message, !j.success);
    if (j.success) { qLines.value = ''; await loadCategories(); await loadCertificates(); switchTab('list'); }
}

function downloadSelectedCategory(fmt = 'pdf') {
    const catId = filterCategory.value;
    const dl = fmt === 'jpg' ? 'jpg' : '1';
    const url = catId
        ? `certificate.php?category_id=${encodeURIComponent(catId)}&autodownload=${dl}`
        : `certificate.php?all=1&autodownload=${dl}`;
    window.open(url, '_blank');
}

async function loadCertificates() {
    const params = new URLSearchParams({ action: 'certificates', search: filterSearch.value, category_id: filterCategory.value, status: filterStatus.value });
    const json = await (await fetch('api.php?' + params)).json();
    if (!json.success) return;
    const s = json.stats || {};
    statTotal.textContent = s.total || 0;
    statValid.textContent = s.valid_count || 0;
    statRevoked.textContent = s.revoked_count || 0;
    statScans.textContent = s.total_scans || 0;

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
                <div style="display:flex;gap:8px;flex-wrap:wrap;">
                    ${grp.catId ? `<a href="certificate.php?category_id=${grp.catId}&amp;autodownload=jpg" target="_blank" class="btn btn-emerald">🖼️ Download JPG Kategori Ini</a>` : ''}
                    ${grp.catId ? `<a href="certificate.php?category_id=${grp.catId}&amp;autodownload=1" target="_blank" class="btn btn-sky">📥 Download PDF Kategori Ini</a>` : ''}
                    ${grp.catId ? `<button class="btn btn-ghost" onclick="switchTab('categories');editCategory(${grp.catId})">✏️ Edit Ucapan &amp; TTD Kategori Ini</button>` : ''}
                </div>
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
    return `${p[2]} ${m[parseInt(p[1], 10) - 1] || p[1]} ${p[0]}`;
}

function titleWords(str) {
    return String(str || '').toLowerCase().replace(/\b\w/g, c => c.toUpperCase());
}

function scalePreview(stageId, sheetId) {
    const stage = document.getElementById(stageId), sheet = document.getElementById(sheetId);
    if (!stage || !sheet) return;
    const w = stage.parentElement.clientWidth - 28;
    if (w <= 0) return;
    const s = Math.min(1, w / 1122);
    sheet.style.transform = `scale(${s})`;
    stage.style.height = Math.round(793 * s) + 'px';
}

function getBorderPatternJs(tpl) {
    const p = tpl.primary, s = tpl.secondary, l = tpl.light;
    switch (tpl.pattern) {
        case 'diamond':
            return `<polygon points="12,1 23,12 12,23 1,12" fill="none" stroke="url(#goldFoilP)" stroke-width="1.2"/>
                    <polygon points="12,5 19,12 12,19 5,12" fill="none" stroke="${s}" stroke-width="0.8" opacity="0.8"/>
                    <line x1="0" y1="12" x2="24" y2="12" stroke="${p}" stroke-width="0.45" opacity="0.45"/>
                    <line x1="12" y1="0" x2="12" y2="24" stroke="${p}" stroke-width="0.45" opacity="0.45"/>
                    <circle cx="12" cy="12" r="1.5" fill="${p}"/>`;
        case 'geo':
            return `<rect x="2" y="2" width="20" height="20" fill="none" stroke="${p}" stroke-width="0.9" opacity="0.85"/>
                    <rect x="6" y="6" width="12" height="12" fill="none" stroke="${s}" stroke-width="0.75" opacity="0.7"/>
                    <path d="M2,2 L6,6 M22,2 L18,6 M2,22 L6,18 M22,22 L18,18" stroke="url(#goldFoilP)" stroke-width="0.9"/>
                    <circle cx="12" cy="12" r="1.6" fill="${s}"/>`;
        case 'artdeco':
            return `<path d="M0,24 A12,12 0 0,1 24,24" fill="none" stroke="url(#goldFoilP)" stroke-width="1.2"/>
                    <path d="M4,24 A8,8 0 0,1 20,24" fill="none" stroke="${s}" stroke-width="0.85" opacity="0.8"/>
                    <path d="M12,12 L12,24 M6,14 L12,24 M18,14 L12,24" stroke="${p}" stroke-width="0.6" opacity="0.55"/>
                    <circle cx="12" cy="6" r="1.3" fill="${s}" opacity="0.75"/>`;
        case 'wave':
            return `<path d="M0,6 Q6,1 12,6 T24,6" fill="none" stroke="url(#goldFoilP)" stroke-width="1.3"/>
                    <path d="M0,12 Q6,7 12,12 T24,12" fill="none" stroke="${s}" stroke-width="0.9" opacity="0.75"/>
                    <path d="M0,18 Q6,13 12,18 T24,18" fill="none" stroke="${p}" stroke-width="1.1" opacity="0.85"/>`;
        case 'floral':
            return `<circle cx="12" cy="12" r="9" fill="none" stroke="url(#goldFoilP)" stroke-width="1"/>
                    <ellipse cx="12" cy="5.5" rx="2" ry="3.8" fill="${l}" stroke="${p}" stroke-width="0.65"/>
                    <ellipse cx="12" cy="18.5" rx="2" ry="3.8" fill="${l}" stroke="${p}" stroke-width="0.65"/>
                    <ellipse cx="5.5" cy="12" rx="3.8" ry="2" fill="${l}" stroke="${p}" stroke-width="0.65"/>
                    <ellipse cx="18.5" cy="12" rx="3.8" ry="2" fill="${l}" stroke="${p}" stroke-width="0.65"/>
                    <circle cx="12" cy="12" r="1.8" fill="${s}"/>`;
        case 'double-ornate':
            return `<path d="M0,4 H24 M0,20 H24 M4,0 V24 M20,0 V24" stroke="${p}" stroke-width="0.65" opacity="0.65"/>
                    <path d="M4,12 L12,4 L20,12 L12,20 Z" fill="none" stroke="url(#goldFoilP)" stroke-width="1.1"/>
                    <circle cx="12" cy="12" r="2.2" fill="none" stroke="${s}" stroke-width="0.9"/>
                    <circle cx="12" cy="12" r="0.9" fill="${p}"/>`;
        default:
            return `<path d="M0,12 C6,2 18,22 24,12" fill="none" stroke="url(#goldFoilP)" stroke-width="1.4"/>
                    <path d="M0,12 C6,22 18,2 24,12" fill="none" stroke="${p}" stroke-width="1.0" opacity="0.75"/>
                    <path d="M12,0 C2,6 22,18 12,24" fill="none" stroke="url(#goldFoilP)" stroke-width="1.1" opacity="0.65"/>
                    <polygon points="12,7 17,12 12,17 7,12" fill="none" stroke="${s}" stroke-width="0.8"/>
                    <circle cx="12" cy="12" r="1.5" fill="${s}" opacity="0.8"/>`;
    }
}

function buildMiniPreviewHtml(d) {
    const tpl = TEMPLATES.find(t => t.id == (d.tplId || 1)) || TEMPLATES[0];
    const pat = getBorderPatternJs(tpl);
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
    eId.value = editCertCache.id;
    eNum.value = editCertCache.certificate_number;
    eCode.value = editCertCache.unique_code;
    eName.value = editCertCache.recipient_name;
    eRole.value = editCertCache.recipient_role || '';
    eImp.value = editCertCache.important_data || '';
    eFullPreviewBtn.href = 'certificate.php?id=' + editCertCache.id;
    renderEditPreview();
    switchTab('edit-cert');
}

async function saveSingleRecipient(e) {
    e.preventDefault();
    const p = { ...editCertCache, certificate_number: eNum.value, recipient_name: eName.value, recipient_role: eRole.value, important_data: eImp.value };
    const j = await (await fetch('api.php?action=update_certificate', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(p) })).json();
    showToast(j.message, !j.success);
    if (j.success) { loadCertificates(); switchTab('list'); }
}

async function toggleStatus(id, status) {
    const j = await (await fetch('api.php?action=toggle_status', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ id, status }) })).json();
    showToast(j.message, !j.success);
    loadCertificates();
}

async function delCert(id) {
    if (!confirm('Hapus piagam ini?')) return;
    await fetch('api.php?action=delete_certificate', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ id }) });
    loadCategories();
    loadCertificates();
}

window.addEventListener('DOMContentLoaded', async () => {
    cTpl.innerHTML = TEMPLATES.map(t => `<option value="${t.id}">${esc(t.name)}</option>`).join('');
    tplSwatches.innerHTML = TEMPLATES.map(t => `<button type="button" onclick="cTpl.value=${t.id};renderCatPreview()" title="${esc(t.name)}" style="width:32px;height:24px;border-radius:6px;border:2px solid ${t.secondary};background:linear-gradient(135deg,${t.primary} 50%,${t.light} 50%);cursor:pointer;font-size:0.68rem;font-weight:800;color:#fff;text-shadow:0 1px 2px #000;">${t.id}</button>`).join('');
    pads[1] = initPad('sig1');
    pads[2] = initPad('sig2');
    pads[3] = initPad('sig3');
    ['cName', 'cTitle', 'cIntro', 'cLabel', 'cActLabel', 'cPlace', 'cDate', 'cEvent', 'cDesc', 'cS1N', 'cS1T', 'cS2N', 'cS2T', 'cS3N', 'cS3T'].forEach(id => {
        document.getElementById(id).addEventListener('input', renderCatPreview);
    });
    ['eNum', 'eName', 'eRole'].forEach(id => {
        document.getElementById(id).addEventListener('input', renderEditPreview);
    });
    window.addEventListener('resize', () => { scalePreview('catStage', 'catLivePreview'); scalePreview('editStage', 'editLivePreview'); });
    await loadOrgs();
    resetCatForm();
    renderCatPreview();
    await loadCategories();
    await loadCertificates();
});
