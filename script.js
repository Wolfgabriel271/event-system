// ============================================================
//  OSA EVENT PORTAL — MAIN SCRIPT  (fully rewritten)
// ============================================================

const EVENTS_DATA = {
    quiz_bowl:      { name: 'Academic Quiz Bowl',    date: 'April 15, 2026', time: '8:00 AM', location: 'Main Auditorium',  slots: 60,  icon: '🏆' },
    sports_fest:    { name: 'University Sports Fest', date: 'April 20, 2026', time: '7:00 AM', location: 'University Oval',  slots: 200, icon: '⚽' },
    cultural_night: { name: 'Cultural Night',         date: 'April 25, 2026', time: '6:00 PM', location: 'Covered Court',    slots: 150, icon: '🎭' },
    science_fair:   { name: 'Science & Tech Fair',    date: 'April 28, 2026', time: '9:00 AM', location: 'Science Building', slots: 80,  icon: '🔬' },
    leadership:     { name: 'Leadership Summit',      date: 'May 2, 2026',    time: '8:00 AM', location: 'Seminar Hall A',   slots: 50,  icon: '🎤' },
};

let currentStep = 1;

// ── INIT ──────────────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
    loadAnnouncements();
    loadStats();
    renderEventCards();
    initYearPills();
    initSexToggle();
    initHobbies();
    initPhotoUpload();
    initCourseSelect();
    initEventSelect();
    initAboutMeCounter();
    initFormSubmit();
});

// ── ANNOUNCEMENTS ─────────────────────────────────────────────
function loadAnnouncements() {
    fetch('api.php?action=announcements')
        .then(r => r.json())
        .then(data => {
            if (Array.isArray(data) && data.length) {
                document.getElementById('tickerContent').textContent =
                    data.map(a => `🔴 ${a.title}: ${a.body}`).join('   ·   ');
            }
        })
        .catch(() => {
            document.getElementById('tickerContent').textContent =
                '🔴 Welcome to S.Y. 2026–2027 Event Registration! Limited slots — register early!   ·   ' +
                '🔴 Bring your school ID to all events.';
        });
}

// ── STATS ─────────────────────────────────────────────────────
function loadStats() {
    fetch('api.php?action=stats')
        .then(r => r.json())
        .then(data => {
            animateCount('statRegistered', data.total   || 0);
            animateCount('statSlots',      data.slots_left || 0);
        })
        .catch(() => {});
}

function animateCount(id, target) {
    const el = document.getElementById(id);
    if (!el) return;
    let cur = 0;
    const step = Math.max(1, Math.ceil(target / 40));
    const t = setInterval(() => {
        cur = Math.min(cur + step, target);
        el.textContent = cur;
        if (cur >= target) clearInterval(t);
    }, 30);
}

// ── EVENT CARDS ───────────────────────────────────────────────
function renderEventCards() {
    const grid = document.getElementById('eventsGrid');
    if (!grid) return;
    grid.innerHTML = '';
    Object.entries(EVENTS_DATA).forEach(([key, ev]) => {
        const card = document.createElement('div');
        card.className = 'event-card';
        card.innerHTML = `
            <div class="event-card-icon">${ev.icon}</div>
            <div class="event-card-name">${ev.name}</div>
            <div class="event-card-meta">
                <span><i class="fa-solid fa-calendar"></i> ${ev.date}</span>
                <span><i class="fa-solid fa-clock"></i> ${ev.time}</span>
                <span><i class="fa-solid fa-location-dot"></i> ${ev.location}</span>
            </div>
            <span class="event-card-status status-open">
                <i class="fa-solid fa-circle" style="font-size:.5rem"></i> OPEN
            </span>`;
        card.addEventListener('click', () => selectEvent(key));
        grid.appendChild(card);
    });
}

function selectEvent(key) {
    const sel = document.getElementById('eventSelect');
    if (sel) {
        sel.value = key;
        sel.dispatchEvent(new Event('change'));
    }
    document.getElementById('mainForm').scrollIntoView({ behavior: 'smooth' });
}

// ── YEAR PILLS ────────────────────────────────────────────────
function initYearPills() {
    const input = document.getElementById('yearLevel');
    document.querySelectorAll('.year-pill').forEach(pill => {
        pill.addEventListener('click', () => {
            document.querySelectorAll('.year-pill').forEach(p => p.classList.remove('active'));
            pill.classList.add('active');
            input.value = pill.dataset.val;
        });
    });
}

// ── SEX TOGGLE ────────────────────────────────────────────────
function initSexToggle() {
    const input = document.getElementById('sex');
    document.querySelectorAll('.sex-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('.sex-btn').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            input.value = btn.dataset.val;
        });
    });
}

// ── HOBBIES ───────────────────────────────────────────────────
function initHobbies() {
    const input = document.getElementById('hobbies');
    document.querySelectorAll('.hobby-tag').forEach(tag => {
        tag.addEventListener('click', () => {
            tag.classList.toggle('selected');
            const selected = [...document.querySelectorAll('.hobby-tag.selected')]
                .map(t => t.dataset.val);
            input.value = selected.join(',');
        });
    });
}

// ── PHOTO UPLOAD ─────────────────────────────────────────────
function initPhotoUpload() {
    const fileInput = document.getElementById('profilePhoto');
    const preview   = document.getElementById('photoPreview');
    if (!fileInput) return;

    fileInput.addEventListener('change', e => {
        const file = e.target.files[0];
        if (!file) return;
        if (file.size > 5 * 1024 * 1024) {
            alert('Photo must be under 5 MB.');
            fileInput.value = '';
            return;
        }
        const reader = new FileReader();
        reader.onload = ev => {
            preview.innerHTML = `<img src="${ev.target.result}" alt="Preview" style="width:100%;height:100%;object-fit:cover;border-radius:50%">`;
        };
        reader.readAsDataURL(file);
    });
}

// ── COURSE SELECT ─────────────────────────────────────────────
function initCourseSelect() {
    const sel  = document.getElementById('courseSelect');
    const wrap = document.getElementById('otherCourseWrap');
    if (!sel || !wrap) return;
    sel.addEventListener('change', () => {
        wrap.classList.toggle('show', sel.value === 'OTHER');
    });
}

// ── EVENT SELECT DETAIL ───────────────────────────────────────
function initEventSelect() {
    const sel  = document.getElementById('eventSelect');
    const card = document.getElementById('eventDetailCard');
    if (!sel || !card) return;
    sel.addEventListener('change', () => {
        const ev = EVENTS_DATA[sel.value];
        if (!ev) { card.style.display = 'none'; return; }
        document.getElementById('edcTitle').textContent    = ev.name;
        document.getElementById('edcDate').textContent     = ev.date;
        document.getElementById('edcTime').textContent     = ev.time;
        document.getElementById('edcLocation').textContent = ev.location;
        const used = Math.floor(Math.random() * (ev.slots * 0.7));
        const pct  = Math.round((used / ev.slots) * 100);
        document.getElementById('edcSlotsFill').style.width = pct + '%';
        document.getElementById('edcSlotsText').textContent =
            `${ev.slots - used} of ${ev.slots} slots remaining`;
        card.style.display = 'block';
    });
}

// ── ABOUT ME COUNTER ──────────────────────────────────────────
function initAboutMeCounter() {
    const ta      = document.getElementById('aboutMe');
    const counter = document.getElementById('aboutMeCount');
    if (!ta || !counter) return;
    ta.addEventListener('input', () => { counter.textContent = ta.value.length; });
}

// ── MULTI-STEP NAV ────────────────────────────────────────────
function nextStep(from) {
    if (!validateStep(from)) return;
    currentStep = from + 1;
    if (currentStep === 4) buildReview();
    showStep(currentStep);
}

function prevStep(from) {
    currentStep = from - 1;
    showStep(currentStep);
}

function showStep(num) {
    document.querySelectorAll('.form-step').forEach(s => s.classList.remove('active'));
    document.getElementById('step' + num).classList.add('active');

    document.querySelectorAll('.step-item').forEach((item, i) => {
        item.classList.remove('active', 'done');
        if (i + 1 === num)      item.classList.add('active');
        else if (i + 1 < num)   item.classList.add('done');
    });

    document.querySelectorAll('.step-line').forEach((line, i) => {
        line.classList.toggle('done', i < num - 1);
    });

    document.getElementById('mainForm').scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function resetForm() {
    currentStep = 1;
    document.getElementById('regForm').reset();
    showStep(1);
    document.getElementById('photoPreview').innerHTML =
        '<i class="fa-solid fa-camera"></i><span>Upload Photo</span>';
    document.querySelectorAll('.hobby-tag').forEach(t => t.classList.remove('selected'));
    document.querySelectorAll('.year-pill').forEach(p => p.classList.remove('active'));
    document.querySelectorAll('.sex-btn').forEach((b, i) => {
        b.classList.toggle('active', i === 0); // reset to Male
    });
    document.getElementById('sex').value = 'Male';
}

// ── VALIDATION ────────────────────────────────────────────────
function setError(id, msg) {
    const el = document.getElementById('err-' + id);
    if (el) el.textContent = msg;
}
function clearError(id) {
    const el = document.getElementById('err-' + id);
    if (el) el.textContent = '';
}

function validateStep(step) {
    let valid = true;
    const fail = (id, msg) => { setError(id, msg); valid = false; };

    if (step === 1) {
        clearError('fullName'); clearError('studentNo');
        clearError('email');    clearError('yearLevel'); clearError('course');

        const name      = document.getElementById('fullName').value.trim();
        const studentNo = document.getElementById('studentNo').value.trim();
        const email     = document.getElementById('email').value.trim();
        const yearLevel = document.getElementById('yearLevel').value;
        const course    = document.getElementById('courseSelect').value;

        if (!name || name.length < 3)              fail('fullName',  'Please enter your full name (at least 3 characters).');
        if (!studentNo)                             fail('studentNo', 'Student number is required.');
        else if (!/^\d{4}-\d{4,}$/.test(studentNo)) fail('studentNo', 'Format must be: 2024-0012');
        if (!email)                                 fail('email',     'Email address is required.');
        else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) fail('email', 'Enter a valid email address.');
        if (!yearLevel)                             fail('yearLevel', 'Please select your year level.');
        if (!course)                                fail('course',    'Please select your course.');
        else if (course === 'OTHER' && !document.getElementById('otherCourse').value.trim())
                                                    fail('course',    'Please specify your course.');
    }

    if (step === 3) {
        clearError('event');
        if (!document.getElementById('eventSelect').value)
            fail('event', 'Please select an event to join.');
    }

    return valid;
}

// ── BUILD REVIEW ──────────────────────────────────────────────
function buildReview() {
    const course = document.getElementById('courseSelect').value === 'OTHER'
        ? document.getElementById('otherCourse').value
        : document.getElementById('courseSelect').value;

    const eventKey  = document.getElementById('eventSelect').value;
    const eventName = EVENTS_DATA[eventKey]?.name ?? eventKey;

    const accommodations = [...document.querySelectorAll('input[name="accommodation"]:checked')]
        .map(c => c.value).join(', ') || 'None';

    const hobbies    = document.getElementById('hobbies').value || 'Not specified';
    const photoSrc   = document.getElementById('profilePhoto').files[0]
        ? document.getElementById('photoPreview').querySelector('img')?.src
        : null;
    const photoHTML  = photoSrc
        ? `<img src="${photoSrc}" class="review-photo-img" alt="Photo">`
        : `<div class="review-photo-placeholder"><i class="fa-regular fa-user"></i></div>`;

    document.getElementById('reviewCard').innerHTML = `
        <div class="review-section">
            <div class="review-section-title">Personal Information</div>
            <div class="review-photo">
                ${photoHTML}
                <div>
                    <strong>${esc(document.getElementById('fullName').value)}</strong><br>
                    <span style="font-size:.85rem;color:var(--text-muted)">${esc(document.getElementById('email').value)}</span>
                </div>
            </div>
            <div class="review-grid">
                <div class="review-item"><div class="review-key">Student No.</div><div class="review-val">${esc(document.getElementById('studentNo').value)}</div></div>
                <div class="review-item"><div class="review-key">Year Level</div><div class="review-val">${esc(document.getElementById('yearLevel').value) || '—'}</div></div>
                <div class="review-item"><div class="review-key">Course</div><div class="review-val">${esc(course)}</div></div>
                <div class="review-item"><div class="review-key">Sex</div><div class="review-val">${esc(document.getElementById('sex').value)}</div></div>
                <div class="review-item"><div class="review-key">Contact</div><div class="review-val">${esc(document.getElementById('contactNo').value) || '—'}</div></div>
                <div class="review-item"><div class="review-key">Birthdate</div><div class="review-val">${esc(document.getElementById('birthdate').value) || '—'}</div></div>
            </div>
        </div>
        <div class="review-section">
            <div class="review-section-title">Event Details</div>
            <div class="review-grid">
                <div class="review-item"><div class="review-key">Event</div><div class="review-val">${esc(eventName)}</div></div>
                <div class="review-item"><div class="review-key">Accommodations</div><div class="review-val">${esc(accommodations)}</div></div>
            </div>
            ${document.getElementById('remarks').value ? `<div class="review-item" style="margin-top:10px"><div class="review-key">Remarks</div><div class="review-val">${esc(document.getElementById('remarks').value)}</div></div>` : ''}
        </div>
        <div class="review-section">
            <div class="review-section-title">Profile & Interests</div>
            <div class="review-item"><div class="review-key">Hobbies</div><div class="review-val">${esc(hobbies)}</div></div>
            ${document.getElementById('aboutMe').value ? `<div class="review-item" style="margin-top:10px"><div class="review-key">About Me</div><div class="review-val">${esc(document.getElementById('aboutMe').value)}</div></div>` : ''}
        </div>`;
}

// ── FORM SUBMIT ───────────────────────────────────────────────
function initFormSubmit() {
    const form      = document.getElementById('regForm');
    const submitBtn = document.getElementById('submitBtn');
    if (!form) return;

    form.addEventListener('submit', e => {
        e.preventDefault();

        if (!document.getElementById('termsCheck').checked) {
            alert('Please accept the Terms and Conditions to proceed.');
            return;
        }

        // Disable button, show loader
        document.getElementById('submitBtnText').style.display = 'none';
        document.getElementById('submitBtnLoader').style.display = 'inline-flex';
        submitBtn.disabled = true;

        const course = document.getElementById('courseSelect').value === 'OTHER'
            ? document.getElementById('otherCourse').value
            : document.getElementById('courseSelect').value;

        const accommodations = [...document.querySelectorAll('input[name="accommodation"]:checked')]
            .map(c => c.value).join(',');

        const fd = new FormData();
        fd.append('action',           'register');
        fd.append('fullName',          document.getElementById('fullName').value);
        fd.append('email',             document.getElementById('email').value);
        fd.append('studentNo',         document.getElementById('studentNo').value);
        fd.append('yearLevel',         document.getElementById('yearLevel').value);
        fd.append('course',            course);
        fd.append('event',             document.getElementById('eventSelect').value);
        fd.append('accommodations',    accommodations);
        fd.append('remarks',           document.getElementById('remarks').value);
        fd.append('age',               document.getElementById('age').value);
        fd.append('contactNo',         document.getElementById('contactNo').value);
        fd.append('sex',               document.getElementById('sex').value);
        fd.append('birthdate',         document.getElementById('birthdate').value);
        fd.append('emergencyContact',  document.getElementById('emergencyContact').value);
        fd.append('facebook',          document.getElementById('facebook').value);
        fd.append('instagram',         document.getElementById('instagram').value);
        fd.append('tiktok',            document.getElementById('tiktok').value);
        fd.append('hobbies',           document.getElementById('hobbies').value);
        fd.append('aboutMe',           document.getElementById('aboutMe').value);

        const photoFile = document.getElementById('profilePhoto').files[0];
        if (photoFile) fd.append('profilePhoto', photoFile);

        fetch('api.php', { method: 'POST', body: fd })
            .then(r => r.text())
            .then(text => {
                let data;
                try {
                    data = JSON.parse(text);
                } catch (err) {
                    throw new Error(
                        'The server returned an unexpected response.\n\n' +
                        'Make sure XAMPP (Apache + MySQL) is running and the database has been imported.\n\n' +
                        'Server response: ' + text.substring(0, 300)
                    );
                }

                if (data.success) {
                    form.style.display = 'none';
                    const prog = document.querySelector('.step-progress');
                    if (prog) prog.style.display = 'none';
                    document.getElementById('regCodeDisplay').textContent = data.reg_code;
                    document.getElementById('successPanel').style.display = 'block';
                } else {
                    alert('Error: ' + (data.error || 'Submission failed. Please try again.'));
                }
            })
            .catch(err => {
                alert(err.message || 'Network error. Make sure XAMPP is running.');
            })
            .finally(() => {
                document.getElementById('submitBtnText').style.display = 'inline-flex';
                document.getElementById('submitBtnLoader').style.display = 'none';
                submitBtn.disabled = false;
            });
    });
}

// ── HELPERS ───────────────────────────────────────────────────
function esc(str) {
    if (str == null) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}
