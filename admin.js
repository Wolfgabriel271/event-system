// ============================================================
//  ADMIN DASHBOARD — SCRIPT  (fully rewritten)
// ============================================================

let currentPage = 1;
const PER_PAGE  = 15;
let allRegs     = [];   // current filtered/displayed set
let masterRegs  = [];   // full unfiltered set — never overwrite this on search

// Chart instance registry — destroy before redraw to prevent canvas errors
const charts = {};

// ── INIT ──────────────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
    updateClock();
    setInterval(updateClock, 1000);
    loadOverview();
    loadRegistrations();
    loadEventsAdmin();
    loadAnnouncements();
    loadAnalytics();
    loadLogs();
});

function updateClock() {
    const el = document.getElementById('topbarTime');
    if (el) el.textContent = new Date().toLocaleTimeString('en-US', {
        hour: '2-digit', minute: '2-digit', second: '2-digit'
    });
}

// ── SECTION SWITCHING ─────────────────────────────────────────
function switchSection(name, el) {
    document.querySelectorAll('.section').forEach(s => s.classList.remove('active'));
    const sec = document.getElementById('sec-' + name);
    if (sec) sec.classList.add('active');

    document.querySelectorAll('.nav-item').forEach(n => n.classList.remove('active'));
    if (el) el.classList.add('active');

    const crumb = document.getElementById('currentPageName');
    if (crumb) crumb.textContent = el ? el.textContent.trim() : name;

    if (window.innerWidth <= 768) closeSidebar();
    return false; // prevent anchor navigation
}

function toggleSidebar()  { document.getElementById('sidebar').classList.toggle('open'); }
function closeSidebar()   { document.getElementById('sidebar').classList.remove('open'); }

// ── OVERVIEW ──────────────────────────────────────────────────
function loadOverview() {
    adminFetch('admin_api.php?action=stats').then(d => {
        if (!d) return;
        setText('statTotal',     d.total     ?? 0);
        setText('statConfirmed', d.confirmed ?? 0);
        setText('statPending',   d.pending   ?? 0);
        setText('statToday',     d.today     ?? 0);
        setText('regBadge',      d.total     ?? 0);
    });

    adminFetch('admin_api.php?action=recent').then(d => {
        const wrap = document.getElementById('recentList');
        if (!wrap) return;
        if (!d || !d.length) {
            wrap.innerHTML = '<div class="empty-state"><i class="fa-solid fa-inbox"></i><p>No registrations yet</p></div>';
            return;
        }
        wrap.innerHTML = buildTable(d.slice(0, 8), true);
    });

    adminFetch('admin_api.php?action=chart_by_event').then(d => { if (d) drawEventChart(d); });
    adminFetch('admin_api.php?action=chart_trend').then(d    => { if (d) drawTrendChart(d); });
}

// ── REGISTRATIONS TABLE ───────────────────────────────────────
function loadRegistrations() {
    const event  = document.getElementById('filterEvent')?.value  || '';
    const status = document.getElementById('filterStatus')?.value || '';
    const wrap   = document.getElementById('regTableWrap');
    if (wrap) wrap.innerHTML = '<div class="loading-state"><i class="fa-solid fa-spinner fa-spin"></i> Loading…</div>';

    adminFetch(`admin_api.php?action=registrations&event=${encodeURIComponent(event)}&status=${encodeURIComponent(status)}`)
        .then(d => {
            if (!Array.isArray(d)) return;
            allRegs    = d;
            masterRegs = d;
            renderTable(1);
        });
}

function renderTable(page) {
    currentPage = page;
    const wrap  = document.getElementById('regTableWrap');
    const pag   = document.getElementById('tablePagination');
    const total = allRegs.length;
    const pages = Math.ceil(total / PER_PAGE);
    const slice = allRegs.slice((page - 1) * PER_PAGE, page * PER_PAGE);

    if (!total) {
        wrap.innerHTML = '<div class="empty-state"><i class="fa-solid fa-users"></i><p>No registrations found</p></div>';
        if (pag) pag.innerHTML = '';
        return;
    }

    wrap.innerHTML = buildTable(slice, false);

    if (pag) {
        let html = `<span>${(page - 1) * PER_PAGE + 1}–${Math.min(page * PER_PAGE, total)} of ${total}</span>
                    <div class="pagination-btns">`;
        html += `<button class="page-btn" onclick="renderTable(${page - 1})" ${page <= 1 ? 'disabled' : ''}>‹ Prev</button>`;
        for (let i = 1; i <= pages; i++) {
            if (pages <= 7 || i === 1 || i === pages || Math.abs(i - page) <= 2) {
                html += `<button class="page-btn ${i === page ? 'active' : ''}" onclick="renderTable(${i})">${i}</button>`;
            }
        }
        html += `<button class="page-btn" onclick="renderTable(${page + 1})" ${page >= pages ? 'disabled' : ''}>Next ›</button>`;
        html += '</div>';
        pag.innerHTML = html;
    }
}

function buildTable(data, mini) {
    const EVENT_MAP = {
        quiz_bowl: 'Quiz Bowl', sports_fest: 'Sports Fest',
        cultural_night: 'Cultural Night', science_fair: 'Science Fair',
        leadership: 'Leadership Summit'
    };

    let html = `<table><thead><tr>
        <th>#</th><th>Name</th><th>Student No.</th><th>Course</th>
        <th>Event</th><th>Status</th><th>Registered</th>
        ${mini ? '' : '<th>Actions</th>'}
    </tr></thead><tbody>`;

    data.forEach(r => {
        const date   = new Date(r.registered_at).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
        const avatar = r.profile_photo
            ? `<img src="${esc(r.profile_photo)}" style="width:32px;height:32px;border-radius:50%;object-fit:cover;border:1px solid var(--border-base)">`
            : `<div style="width:32px;height:32px;border-radius:50%;background:var(--surface-3);border:1px solid var(--border-base);display:flex;align-items:center;justify-content:center;color:var(--text-faded);font-size:.8rem"><i class="fa-regular fa-user"></i></div>`;

        html += `<tr>
            <td style="color:var(--text-faded);font-family:var(--font-mono);font-size:.78rem">${esc(r.id)}</td>
            <td>
                <div style="display:flex;align-items:center;gap:10px">
                    ${avatar}
                    <div>
                        <div style="color:var(--text-primary);font-size:.9rem">${esc(r.full_name)}</div>
                        <div style="color:var(--text-faded);font-size:.78rem">${esc(r.email)}</div>
                    </div>
                </div>
            </td>
            <td style="font-family:var(--font-mono);font-size:.78rem;color:var(--crimson)">${esc(r.student_no)}</td>
            <td>${esc(r.course)}</td>
            <td>${esc(EVENT_MAP[r.event] || r.event)}</td>
            <td><span class="badge badge-${r.status}">${esc(r.status)}</span></td>
            <td style="font-size:.82rem;color:var(--text-muted)">${date}</td>
            ${mini ? '' : `<td>
                <button class="btn-icon" onclick="openProfile(${r.id})" title="View"><i class="fa-solid fa-eye"></i></button>
                <button class="btn-icon btn-confirm" onclick="updateStatus(${r.id},'confirmed')" title="Confirm"><i class="fa-solid fa-check"></i></button>
                <button class="btn-icon btn-cancel" onclick="updateStatus(${r.id},'cancelled')" title="Cancel"><i class="fa-solid fa-ban"></i></button>
                <button class="btn-icon" onclick="deleteReg(${r.id})" title="Delete" style="color:#FF6B6B"><i class="fa-solid fa-trash"></i></button>
            </td>`}
        </tr>`;
    });

    html += '</tbody></table>';
    return html;
}

// ── PROFILE MODAL ─────────────────────────────────────────────
function openProfile(id) {
    openModal('profileModal');
    document.getElementById('profileModalBody').innerHTML =
        '<div class="loading-state"><i class="fa-solid fa-spinner fa-spin"></i> Loading profile…</div>';

    const EVENT_MAP = {
        quiz_bowl: 'Academic Quiz Bowl', sports_fest: 'University Sports Fest',
        cultural_night: 'Cultural Night', science_fair: 'Science & Tech Fair',
        leadership: 'Leadership Summit'
    };

    adminFetch(`admin_api.php?action=profile&id=${id}`).then(r => {
        if (!r || r.error) {
            document.getElementById('profileModalBody').innerHTML =
                `<div class="empty-state"><i class="fa-solid fa-circle-xmark"></i><p>${r?.error || 'Failed to load profile.'}</p></div>`;
            return;
        }

        const avatar = r.profile_photo
            ? `<img src="${esc(r.profile_photo)}" class="profile-avatar" alt="Photo">`
            : `<div class="profile-avatar-placeholder"><i class="fa-regular fa-user"></i></div>`;

        document.getElementById('profileModalBody').innerHTML = `
            <div class="profile-header">
                ${avatar}
                <div>
                    <div class="profile-name">${esc(r.full_name)}</div>
                    <div class="profile-code">${esc(r.reg_code)}</div>
                    <span class="badge badge-${r.status}" style="margin-top:6px">${esc(r.status)}</span>
                </div>
            </div>

            <div class="profile-section-title">Personal Information</div>
            <div class="profile-detail-grid">
                <div class="profile-detail-item"><div class="key">Student No.</div><div class="val">${esc(r.student_no)}</div></div>
                <div class="profile-detail-item"><div class="key">Email</div><div class="val">${esc(r.email)}</div></div>
                <div class="profile-detail-item"><div class="key">Year Level</div><div class="val">${esc(r.year_level) || '—'}</div></div>
                <div class="profile-detail-item"><div class="key">Course</div><div class="val">${esc(r.course) || '—'}</div></div>
                <div class="profile-detail-item"><div class="key">Age</div><div class="val">${r.age || '—'}</div></div>
                <div class="profile-detail-item"><div class="key">Sex</div><div class="val">${esc(r.sex) || '—'}</div></div>
                <div class="profile-detail-item"><div class="key">Contact No.</div><div class="val">${esc(r.contact_no) || '—'}</div></div>
                <div class="profile-detail-item"><div class="key">Birthdate</div><div class="val">${r.birthdate || '—'}</div></div>
                <div class="profile-detail-item"><div class="key">Emergency Contact</div><div class="val">${esc(r.emergency_contact) || '—'}</div></div>
                <div class="profile-detail-item"><div class="key">Registered</div><div class="val">${new Date(r.registered_at).toLocaleString()}</div></div>
            </div>

            <div class="profile-section-title">Event Details</div>
            <div class="profile-detail-grid">
                <div class="profile-detail-item"><div class="key">Event</div><div class="val">${esc(EVENT_MAP[r.event] || r.event)}</div></div>
                <div class="profile-detail-item"><div class="key">Accommodations</div><div class="val">${esc(r.accommodations) || 'None'}</div></div>
                ${r.remarks ? `<div class="profile-detail-item" style="grid-column:1/-1"><div class="key">Remarks</div><div class="val">${esc(r.remarks)}</div></div>` : ''}
            </div>

            ${r.facebook || r.instagram || r.tiktok ? `
            <div class="profile-section-title">Social Media</div>
            <div class="profile-detail-grid">
                ${r.facebook  ? `<div class="profile-detail-item"><div class="key">Facebook</div><div class="val" style="color:#1877F2">${esc(r.facebook)}</div></div>`  : ''}
                ${r.instagram ? `<div class="profile-detail-item"><div class="key">Instagram</div><div class="val" style="color:#E1306C">${esc(r.instagram)}</div></div>` : ''}
                ${r.tiktok    ? `<div class="profile-detail-item"><div class="key">TikTok</div><div class="val">${esc(r.tiktok)}</div></div>` : ''}
            </div>` : ''}

            ${r.hobbies || r.about_me ? `
            <div class="profile-section-title">Profile & Interests</div>
            ${r.hobbies  ? `<div class="profile-detail-item" style="margin-bottom:12px"><div class="key">Hobbies</div><div class="val">${esc(r.hobbies)}</div></div>` : ''}
            ${r.about_me ? `<div class="profile-detail-item"><div class="key">About Me</div><div class="val">${esc(r.about_me)}</div></div>` : ''}
            ` : ''}

            <div class="profile-section-title">Update Status</div>
            <div style="display:flex;align-items:center;gap:12px;margin-top:4px;flex-wrap:wrap">
                <select class="status-select" id="statusSelect-${r.id}">
                    <option value="pending"   ${r.status === 'pending'   ? 'selected' : ''}>Pending</option>
                    <option value="confirmed" ${r.status === 'confirmed' ? 'selected' : ''}>Confirmed</option>
                    <option value="attended"  ${r.status === 'attended'  ? 'selected' : ''}>Attended</option>
                    <option value="cancelled" ${r.status === 'cancelled' ? 'selected' : ''}>Cancelled</option>
                </select>
                <button class="btn-primary" onclick="updateStatus(${r.id}, document.getElementById('statusSelect-${r.id}').value)">
                    <i class="fa-solid fa-floppy-disk"></i> Save
                </button>
                <button class="btn-outline btn-cancel" onclick="deleteReg(${r.id})" style="color:#FF6B6B;border-color:rgba(255,107,107,.3)">
                    <i class="fa-solid fa-trash"></i> Delete
                </button>
            </div>`;
    });
}

// ── STATUS UPDATE ─────────────────────────────────────────────
function updateStatus(id, status) {
    const fd = new FormData();
    fd.append('action', 'update_status');
    fd.append('id',     id);
    fd.append('status', status);

    adminFetch('admin_api.php', 'POST', fd).then(d => {
        if (d?.success) {
            showToast('Status updated to: ' + status, 'success');
            closeModal('profileModal');
            loadRegistrations();
            loadOverview();
        } else {
            showToast(d?.error || 'Update failed.', 'error');
        }
    });
}

// ── DELETE REGISTRATION ───────────────────────────────────────
function deleteReg(id) {
    if (!confirm('Delete this registration? This cannot be undone.')) return;
    const fd = new FormData();
    fd.append('action', 'delete_reg');
    fd.append('id',     id);

    adminFetch('admin_api.php', 'POST', fd).then(d => {
        if (d?.success) {
            showToast('Registration deleted.', 'success');
            closeModal('profileModal');
            loadRegistrations();
            loadOverview();
        } else {
            showToast(d?.error || 'Delete failed.', 'error');
        }
    });
}

// ── GLOBAL SEARCH ─────────────────────────────────────────────
let searchTimer = null;
function globalSearchHandler(val) {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
        if (val.length < 2) {
            allRegs = masterRegs;   // restore full list
            renderTable(1);
            return;
        }
        const lc = val.toLowerCase();
        allRegs = masterRegs.filter(r =>
            (r.full_name  || '').toLowerCase().includes(lc) ||
            (r.email      || '').toLowerCase().includes(lc) ||
            (r.student_no || '').includes(val)              ||
            (r.reg_code   || '').toUpperCase().includes(val.toUpperCase())
        );
        renderTable(1);
    }, 300);
}

// ── EVENTS ADMIN ──────────────────────────────────────────────
const EVENT_META = {
    quiz_bowl:      { name: 'Academic Quiz Bowl',    icon: '🏆', date: 'April 15, 2026', location: 'Main Auditorium',  slots: 60  },
    sports_fest:    { name: 'University Sports Fest', icon: '⚽', date: 'April 20, 2026', location: 'University Oval',  slots: 200 },
    cultural_night: { name: 'Cultural Night',         icon: '🎭', date: 'April 25, 2026', location: 'Covered Court',    slots: 150 },
    science_fair:   { name: 'Science & Tech Fair',    icon: '🔬', date: 'April 28, 2026', location: 'Science Building', slots: 80  },
    leadership:     { name: 'Leadership Summit',      icon: '🎤', date: 'May 2, 2026',    location: 'Seminar Hall A',   slots: 50  },
};

function loadEventsAdmin() {
    adminFetch('admin_api.php?action=event_stats').then(d => {
        const grid = document.getElementById('eventsAdminGrid');
        if (!grid) return;
        grid.innerHTML = '';
        Object.entries(EVENT_META).forEach(([key, ev]) => {
            const count = d?.[key] ?? 0;
            const pct   = Math.min(100, Math.round((count / ev.slots) * 100));
            const div   = document.createElement('div');
            div.className = 'event-admin-card';
            div.innerHTML = `
                <div class="eac-top">
                    <div class="eac-icon">${ev.icon}</div>
                    <div>
                        <div class="eac-name">${ev.name}</div>
                        <div class="eac-date">${ev.date} · ${ev.location}</div>
                    </div>
                </div>
                <div class="eac-body">
                    <div class="eac-stat-row">
                        <div class="eac-stat"><strong>${count}</strong>Registered</div>
                        <div class="eac-stat"><strong>${ev.slots - count}</strong>Remaining</div>
                        <div class="eac-stat"><strong>${ev.slots}</strong>Total Slots</div>
                    </div>
                    <div class="slots-mini"><div class="slots-mini-fill" style="width:${pct}%"></div></div>
                    <div style="font-size:.75rem;color:var(--text-muted);font-family:var(--font-mono)">${pct}% filled</div>
                </div>`;
            grid.appendChild(div);
        });
    });
}

// ── ANNOUNCEMENTS ─────────────────────────────────────────────
function loadAnnouncements() {
    adminFetch('admin_api.php?action=announcements_admin').then(d => {
        const wrap = document.getElementById('announcementsWrap');
        if (!wrap) return;
        if (!d || !d.length) {
            wrap.innerHTML = '<div class="empty-state"><i class="fa-solid fa-bullhorn"></i><p>No announcements yet</p></div>';
            return;
        }
        const badgeClass = p => p === 'urgent' ? 'cancelled' : p === 'important' ? 'pending' : 'attended';
        wrap.innerHTML = d.map(a => `
            <div class="announcement-item">
                <div class="ann-priority-dot ${esc(a.priority)}"></div>
                <div style="flex:1">
                    <div class="ann-title">${esc(a.title)}</div>
                    <div class="ann-body">${esc(a.body)}</div>
                    <div class="ann-meta">
                        <span class="badge badge-${badgeClass(a.priority)}">${esc(a.priority)}</span>
                        · ${new Date(a.created_at).toLocaleDateString()}
                    </div>
                </div>
                <div class="ann-actions">
                    <button class="btn-icon btn-cancel" onclick="deleteAnnouncement(${a.id})" title="Delete">
                        <i class="fa-solid fa-trash"></i>
                    </button>
                </div>
            </div>`).join('');
    });
}

function openAnnouncementModal() {
    document.getElementById('annTitle').value    = '';
    document.getElementById('annBody').value     = '';
    document.getElementById('annPriority').value = 'normal';
    openModal('announcementModal');
}

function saveAnnouncement() {
    const title    = document.getElementById('annTitle').value.trim();
    const body     = document.getElementById('annBody').value.trim();
    const priority = document.getElementById('annPriority').value;

    if (!title || !body) { showToast('Title and message are required.', 'error'); return; }

    const fd = new FormData();
    fd.append('action',   'save_announcement');
    fd.append('title',    title);
    fd.append('body',     body);
    fd.append('priority', priority);

    adminFetch('admin_api.php', 'POST', fd).then(d => {
        if (d?.success) {
            showToast('Announcement posted!', 'success');
            closeModal('announcementModal');
            loadAnnouncements();
        } else {
            showToast(d?.error || 'Failed to post.', 'error');
        }
    });
}

function deleteAnnouncement(id) {
    if (!confirm('Delete this announcement?')) return;
    const fd = new FormData();
    fd.append('action', 'delete_announcement');
    fd.append('id',     id);
    adminFetch('admin_api.php', 'POST', fd).then(d => {
        if (d?.success) { showToast('Deleted.', 'success'); loadAnnouncements(); }
    });
}

// ── ANALYTICS ─────────────────────────────────────────────────
function loadAnalytics() {
    adminFetch('admin_api.php?action=analytics').then(d => {
        if (!d) return;
        if (d.courses)  drawCourseChart(d.courses);
        if (d.years)    drawYearChart(d.years);
        if (d.statuses) drawStatusChart(d.statuses);
    });
}

// ── LOGS ──────────────────────────────────────────────────────
function loadLogs() {
    adminFetch('admin_api.php?action=logs').then(d => {
        const panel = document.getElementById('logsPanel');
        if (!panel) return;
        if (!d || !d.length) {
            panel.innerHTML = '<div class="empty-state"><i class="fa-solid fa-clock"></i><p>No activity logs yet.</p></div>';
            return;
        }
        panel.innerHTML = d.map(l => {
            const dot = l.action === 'LOGIN' ? 'login' : l.action.includes('FAIL') ? 'failed' : 'default';
            return `<div class="log-item">
                <div class="log-dot ${dot}"></div>
                <div class="log-action">${esc(l.action)}</div>
                <div class="log-detail">${l.details ? esc(l.details) : (l.admin_name ? 'by ' + esc(l.admin_name) : '')}</div>
                <div class="log-time">${new Date(l.created_at).toLocaleString()}</div>
                <div class="log-detail" style="font-family:var(--font-mono);font-size:.7rem;color:var(--text-faded)">${esc(l.ip_address || '')}</div>
            </div>`;
        }).join('');
    });
}

// ── CSV EXPORT ────────────────────────────────────────────────
function exportCSV() {
    window.location.href = 'admin_api.php?action=export_csv';
}

// ── CHARTS ────────────────────────────────────────────────────
Chart.defaults.color       = '#886878';
Chart.defaults.font.family = 'Crimson Pro';

const COLORS = ['#8B0000','#DC143C','#800020','#5C0A0A','#9B111E','#B71C1C','#C62828'];

function destroyChart(id) {
    if (charts[id]) { charts[id].destroy(); delete charts[id]; }
    return document.getElementById(id);
}

function drawEventChart(data) {
    const ctx = destroyChart('chartByEvent');
    if (!ctx) return;
    const labels = Object.keys(data);
    const vals   = Object.values(data);
    charts['chartByEvent'] = new Chart(ctx, {
        type: 'bar',
        data: { labels, datasets: [{ label: 'Registrations', data: vals, backgroundColor: COLORS, borderRadius: 6 }] },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                x: { ticks: { color: '#886878' }, grid: { color: 'rgba(220,20,60,0.08)' } },
                y: { ticks: { color: '#886878' }, grid: { color: 'rgba(220,20,60,0.08)' }, beginAtZero: true }
            }
        }
    });
}

function drawTrendChart(data) {
    const ctx = destroyChart('chartTrend');
    if (!ctx) return;
    charts['chartTrend'] = new Chart(ctx, {
        type: 'line',
        data: {
            labels: data.labels,
            datasets: [{
                label: 'Registrations', data: data.values,
                borderColor: '#DC143C', backgroundColor: 'rgba(220,20,60,0.1)',
                fill: true, tension: 0.4, pointBackgroundColor: '#DC143C', pointRadius: 4
            }]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                x: { ticks: { color: '#886878' }, grid: { color: 'rgba(220,20,60,0.08)' } },
                y: { ticks: { color: '#886878' }, grid: { color: 'rgba(220,20,60,0.08)' }, beginAtZero: true }
            }
        }
    });
}

function drawCourseChart(data) {
    const ctx = destroyChart('chartCourse');
    if (!ctx) return;
    charts['chartCourse'] = new Chart(ctx, {
        type: 'bar',
        data: { labels: Object.keys(data), datasets: [{ label: 'Students', data: Object.values(data), backgroundColor: COLORS, borderRadius: 6 }] },
        options: {
            responsive: true, maintainAspectRatio: false, indexAxis: 'y',
            plugins: { legend: { display: false } },
            scales: {
                x: { ticks: { color: '#886878' }, grid: { color: 'rgba(220,20,60,0.08)' }, beginAtZero: true },
                y: { ticks: { color: '#886878' }, grid: { color: 'rgba(220,20,60,0.08)' } }
            }
        }
    });
}

function drawYearChart(data) {
    const ctx = destroyChart('chartYear');
    if (!ctx) return;
    charts['chartYear'] = new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: Object.keys(data).map(k => k + ' Year'),
            datasets: [{ data: Object.values(data), backgroundColor: COLORS, borderWidth: 0 }]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom', labels: { color: '#C8A0A8', padding: 16 } } }
        }
    });
}

function drawStatusChart(data) {
    const ctx = destroyChart('chartStatus');
    if (!ctx) return;
    const colorMap = { pending: '#FF9800', confirmed: '#4CAF50', attended: '#2196F3', cancelled: '#DC143C' };
    charts['chartStatus'] = new Chart(ctx, {
        type: 'pie',
        data: {
            labels: Object.keys(data),
            datasets: [{ data: Object.values(data), backgroundColor: Object.keys(data).map(k => colorMap[k] || '#888'), borderWidth: 0 }]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom', labels: { color: '#C8A0A8', padding: 16 } } }
        }
    });
}

// ── HELPERS ───────────────────────────────────────────────────
function adminFetch(url, method = 'GET', body = null) {
    const opts = { method };
    if (body) opts.body = body;
    return fetch(url, opts)
        .then(r => r.text())
        .then(text => {
            try   { return JSON.parse(text); }
            catch { console.error('Non-JSON from', url, ':', text.substring(0, 200)); return null; }
        })
        .catch(e => { console.error('Fetch error:', url, e); return null; });
}

function openModal(id)  { document.getElementById(id)?.classList.add('open'); }
function closeModal(id) { document.getElementById(id)?.classList.remove('open'); }

function showToast(msg, type = 'info') {
    const t = document.getElementById('toast');
    if (!t) return;
    t.textContent = msg;
    t.className   = `toast show ${type}`;
    clearTimeout(t._timer);
    t._timer = setTimeout(() => { t.className = 'toast'; }, 3500);
}

function setText(id, val) {
    const el = document.getElementById(id);
    if (el) el.textContent = val;
}

function esc(str) {
    if (str == null) return '';
    return String(str)
        .replace(/&/g,  '&amp;')
        .replace(/</g,  '&lt;')
        .replace(/>/g,  '&gt;')
        .replace(/"/g,  '&quot;');
}
