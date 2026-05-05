/* ============================================================
   SCMS – main.js
   ============================================================ */

// ── Auto-classify description ─────────────────────────────────
const KEYWORDS = {
  Academic: ['grade','enrollment','curriculum','subject','thesis','professor','class','exam','course','schedule','academic','faculty','dean','scholarship','credit','unit','section','clearance','registration','transcript'],
  Financial: ['tuition','fee','payment','billing','refund','scholarship','allowance','loan','voucher','receipt','finance','cashier','account','balance','charge','overdue','assessment','installment'],
  Welfare: ['mental','stress','bully','health','safety','counseling','harassment','discrimination','anxiety','depression','accommodation','disability','crisis','threat','violence','welfare','support','emotional']
};

const URGENCY_WORDS = {
  Critical: ['urgent','emergency','crisis','immediate','severe','critical','danger','threat'],
  High:     ['asap','important','serious','significant','major','deadline','expiring'],
  Low:      ['minor','small','simple','whenever','low priority','not urgent']
};

function classifyText(text) {
  const lower = text.toLowerCase();
  const scores = { Academic:0, Financial:0, Welfare:0 };
  for (const [cat, words] of Object.entries(KEYWORDS)) {
    for (const w of words) if (lower.includes(w)) scores[cat]++;
  }
  const best = Object.entries(scores).sort((a,b)=>b[1]-a[1])[0];
  return best[1] > 0 ? best[0] : null;
}

function detectUrgency(text) {
  const lower = text.toLowerCase();
  for (const [level, words] of Object.entries(URGENCY_WORDS)) {
    for (const w of words) if (lower.includes(w)) return level;
  }
  return 'Medium';
}

function initAutoClassify() {
  const desc  = document.getElementById('description');
  const catEl = document.getElementById('category');
  const urgEl = document.getElementById('urgency');
  const box   = document.getElementById('ai-suggestions');
  if (!desc || !catEl) return;

  let timer;
  desc.addEventListener('input', () => {
    clearTimeout(timer);
    timer = setTimeout(() => {
      const text = desc.value.trim();
      if (text.length < 20) { if(box) box.innerHTML=''; return; }
      const cat = classifyText(text);
      const urg = detectUrgency(text);
      if (!box) return;
      box.innerHTML = '';
      if (cat) {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'ai-suggestion';
        btn.innerHTML = `<i class="fa-solid fa-robot"></i> Auto-fill: ${cat} / ${urg}`;
        btn.onclick = () => {
          if (catEl) catEl.value = cat;
          if (urgEl) urgEl.value = urg;
          box.innerHTML = `<span style="font-size:.75rem;color:var(--success);"><i class="fa fa-check"></i> Applied</span>`;
        };
        box.appendChild(btn);
      }
    }, 400);
  });
}

// ── File drop zone ─────────────────────────────────────────────
function initFileDropzone() {
  const zone  = document.getElementById('file-zone');
  const input = document.getElementById('file-input');
  const list  = document.getElementById('file-list');
  if (!zone || !input) return;

  zone.addEventListener('click', () => input.click());
  zone.addEventListener('dragover', e => { e.preventDefault(); zone.classList.add('drag-over'); });
  zone.addEventListener('dragleave', () => zone.classList.remove('drag-over'));
  zone.addEventListener('drop', e => {
    e.preventDefault(); zone.classList.remove('drag-over');
    addFiles(e.dataTransfer.files);
  });
  input.addEventListener('change', () => addFiles(input.files));

  let dt = new DataTransfer();
  function addFiles(files) {
    for (const f of files) {
      if (f.size > 5*1024*1024) { alert(`${f.name} exceeds 5MB limit.`); continue; }
      dt.items.add(f);
    }
    input.files = dt.files;
    renderList();
  }
  function renderList() {
    if (!list) return;
    list.innerHTML = '';
    for (let i = 0; i < dt.files.length; i++) {
      const f = dt.files[i];
      const div = document.createElement('div');
      div.className = 'file-item';
      const ext = f.name.split('.').pop().toLowerCase();
      const icon = ext==='pdf' ? 'fa-file-pdf' : ext.match(/png|jpg|jpeg|gif/) ? 'fa-file-image' : 'fa-file';
      div.innerHTML = `<i class="fa ${icon}"></i><span>${f.name}</span><small class="text-muted">${(f.size/1024).toFixed(0)}KB</small><button class="remove-file" data-i="${i}"><i class="fa fa-times"></i></button>`;
      list.appendChild(div);
    }
    list.querySelectorAll('.remove-file').forEach(btn => {
      btn.addEventListener('click', () => {
        const idx = parseInt(btn.dataset.i);
        const newDt = new DataTransfer();
        for (let j = 0; j < dt.files.length; j++) if (j!==idx) newDt.items.add(dt.files[j]);
        dt = newDt; input.files = dt.files; renderList();
      });
    });
  }
}

// ── Anonymity toggle ──────────────────────────────────────────
function initAnonToggle() {
  const toggle = document.getElementById('is_anonymous');
  const fields = document.getElementById('identity-fields');
  if (!toggle || !fields) return;
  toggle.addEventListener('change', () => {
    fields.style.display = toggle.checked ? 'none' : 'block';
    fields.querySelectorAll('input').forEach(i => i.required = !toggle.checked);
  });
}

// ── Modal helpers ─────────────────────────────────────────────
function openModal(id) { document.getElementById(id)?.classList.add('open'); }
function closeModal(id) { document.getElementById(id)?.classList.remove('open'); }
document.addEventListener('click', e => {
  if (e.target.classList.contains('modal-overlay')) e.target.classList.remove('open');
  if (e.target.classList.contains('modal-close')) e.target.closest('.modal-overlay')?.classList.remove('open');
});

// ── Confirm actions ────────────────────────────────────────────
document.addEventListener('click', e => {
  const el = e.target.closest('[data-confirm]');
  if (el) { if (!confirm(el.dataset.confirm)) e.preventDefault(); }
});

// ── Flash dismiss ─────────────────────────────────────────────
document.querySelectorAll('.alert').forEach(a => {
  setTimeout(() => { a.style.opacity='0'; a.style.transition='opacity .5s'; setTimeout(()=>a.remove(),500); }, 5000);
});

// ── Sidebar active link ───────────────────────────────────────
document.querySelectorAll('.sidebar-link').forEach(l => {
  if (l.href === location.href) l.classList.add('active');
});

// ── Form submit loading state ─────────────────────────────────
document.querySelectorAll('form[data-loading]').forEach(f => {
  f.addEventListener('submit', () => {
    const btn = f.querySelector('[type=submit]');
    if (btn) { btn.disabled=true; btn.innerHTML='<span class="spinner"></span> Processing…'; }
  });
});

// ── Char counter ───────────────────────────────────────────────
document.querySelectorAll('[data-maxlength]').forEach(el => {
  const max  = parseInt(el.dataset.maxlength);
  const hint = el.parentElement?.querySelector('.char-count');
  if (!hint) return;
  el.addEventListener('input', () => {
    const left = max - el.value.length;
    hint.textContent = `${left} characters remaining`;
    hint.style.color = left < 50 ? 'var(--danger)' : 'var(--muted)';
  });
});

// ── Realtime bell polling & notifications ────────────────────────
let pollInterval, notifDropdown;
function startBellPolling() {
  const bellIcon = document.querySelector('.fa-bell');
  const badge = document.querySelector('.badge');
  if (!bellIcon) return;

  function pollBell() {
    fetch('/scms/admin/api/pending_concerns.php', { credentials: 'same-origin' })
      .then(r => r.json())
      .then(data => {
        const count = data.overdue_count;
        if (badge) {
          if (count > 0) {
            badge.textContent = count;
            badge.style.display = 'inline-block';
            bellIcon.classList.add('bell-warning');
          } else {
            badge.style.display = 'none';
            bellIcon.classList.remove('bell-warning');
          }
        }
      })
      .catch(() => {});  
  }

  pollInterval = setInterval(pollBell, 300000); // 5min
  setTimeout(pollBell, 1000);
}

function toggleBellDropdown(e) {
  e.preventDefault();
  e.stopPropagation();
  
  if (!notifDropdown) {
    notifDropdown = document.getElementById('bell-dropdown');
    if (!notifDropdown) return;
  }
  
  const isOpen = notifDropdown.classList.contains('show');
  
  // Close all other dropdowns
  document.querySelectorAll('.bell-dropdown.show').forEach(d => d.classList.remove('show'));
  
  if (!isOpen) {
    notifDropdown.classList.add('show');
    
    // Load notifications instantly - NO loading text, show immediately or empty
    fetch('/scms/admin/api/notifications.php', { credentials: 'same-origin' })
      .then(r => r.json())
      .then(data => loadNotifications(data.notifications))
      .catch(() => loadNotifications([]));
  } else {
    notifDropdown.classList.remove('show');
  }
}

function loadNotifications(notifs) {
  const list = document.querySelector('.bell-list');
  if (!list) return;
  
  if (notifs.length === 0) {
    list.innerHTML = '<div class="bell-item text-muted text-center py-4">No new notifications</div>';
    return;
  }
  
  // Play ring sound
  const audio = new Audio('data:audio/wav;base64,UklGRnoGAABXQVZFZm10IBAAAAABAAEAQB8AAEAfAAABAAgAZGF0YQoGAACBhYqFbF9vAAA...'); // Short beep
  audio.volume = 0.3; audio.play().catch(() => {});
  
  list.innerHTML = notifs.map(n => {
    const ago = n.mins_ago ? `${n.mins_ago}min ago` : 'just now';
    const dept = n.department || 'All Depts';
    const queueLink = `/scms/admin/my_concerns.php#${n.concern_id}`;
    return `
      <a href="${queueLink}" class="bell-item" onclick="markNotificationRead(${n.id});">
        <div><strong>🎫 ${n.ticket_no} • ${n.category} (${dept})</strong></div>
        <div>${n.subject || 'SLA Alert'} • ${n.status} • ${ago}</div>
        ${n.staff_name ? `<div style="font-size:.75rem;color:var(--muted);">${n.staff_name}</div>` : ''}
      </a>
    `;
  }).join('') + '<div class="bell-item more">View all...</div>';
}

function markNotificationRead(id) {
  fetch('/scms/admin/api/mark_read.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/json'},
    body: JSON.stringify({id}),
    credentials: 'same-origin'
  }).then(() => {
    // Update badge
    const badge = document.querySelector('.badge');
    if (badge) {
      const count = parseInt(badge.textContent) - 1;
      if (count > 0) {
        badge.textContent = count;
      } else {
        badge.style.display = 'none';
        document.querySelector('.fa-bell')?.classList.remove('bell-warning');
      }
    }
  });
}

document.addEventListener('click', e => {
  if (!e.target.closest('.bell-link')) {
    document.querySelector('.bell-dropdown')?.classList.remove('show');
  }
});

document.addEventListener('visibilitychange', () => {
  if (!document.hidden) startBellPolling();
});

// ── Init ──────────────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
  initAutoClassify();
  initFileDropzone();
  initAnonToggle();
  startBellPolling();
});
