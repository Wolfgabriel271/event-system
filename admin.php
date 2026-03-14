<?php
session_start();
require_once 'config.php';
if (!isAdminLoggedIn()) {
    header('Location: admin_login.php');
    exit;
}
$adminName = $_SESSION['admin_name'] ?? 'Admin';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard — OSA Event Portal</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@400;600;700;900&family=Crimson+Pro:wght@300;400;600&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        :root {
            --blood: #8B0000; --crimson: #DC143C; --cherry: #800020;
            --maroon: #5C0A0A; --dark-red: #3B0000; --ruby: #9B111E;
            --surface-0: #080000; --surface-1: #120000;
            --surface-2: #1C0808; --surface-3: #261010; --surface-4: #301818;
            --border-base: rgba(220,20,60,0.12); --border-strong: rgba(220,20,60,0.3);
            --accent-glow: rgba(220,20,60,0.35); --text-primary: #F5E6E8;
            --text-secondary: #C8A0A8; --text-muted: #886878; --text-faded: #5A4050;
            --font-display: 'Cinzel', serif; --font-body: 'Crimson Pro', serif;
            --font-mono: 'JetBrains Mono', monospace;
            --sidebar-w: 260px; --topbar-h: 60px;
            --t300: all 0.3s cubic-bezier(0.4,0,0.2,1);
        }
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body { background: var(--surface-0); color: var(--text-primary); font-family: var(--font-body); display: flex; min-height: 100vh; overflow-x: hidden; }
        a { text-decoration: none; color: inherit; }
        input, select, textarea, button { font-family: var(--font-body); }
        ::-webkit-scrollbar { width: 5px; height: 5px; }
        ::-webkit-scrollbar-track { background: var(--surface-1); }
        ::-webkit-scrollbar-thumb { background: var(--blood); border-radius: 3px; }
        ::-webkit-scrollbar-thumb:hover { background: var(--crimson); }

        /* SIDEBAR */
        .sidebar { width: var(--sidebar-w); min-height: 100vh; background: var(--surface-1); border-right: 1px solid var(--border-base); display: flex; flex-direction: column; position: fixed; left: 0; top: 0; z-index: 100; transition: var(--t300); }
        .sidebar-brand { padding: 20px; border-bottom: 1px solid var(--border-base); display: flex; align-items: center; gap: 12px; }
        .brand-icon { width: 40px; height: 40px; background: linear-gradient(135deg, var(--blood), var(--dark-red)); border: 1px solid var(--border-strong); border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 1.1rem; color: var(--crimson); box-shadow: 0 0 15px var(--accent-glow); flex-shrink: 0; }
        .brand-name { font-family: var(--font-display); font-size: 0.85rem; font-weight: 700; color: var(--text-primary); letter-spacing: 1px; }
        .brand-role { font-size: 0.72rem; color: var(--text-muted); letter-spacing: 0.5px; }
        .sidebar-close { display: none; background: none; border: none; color: var(--text-muted); cursor: pointer; margin-left: auto; font-size: 1rem; }
        .sidebar-nav { flex: 1; padding: 16px 12px; display: flex; flex-direction: column; gap: 4px; overflow-y: auto; }
        .nav-item { display: flex; align-items: center; gap: 12px; padding: 11px 14px; border-radius: 8px; font-family: var(--font-display); font-size: 0.72rem; letter-spacing: 1px; color: var(--text-muted); border: 1px solid transparent; transition: var(--t300); cursor: pointer; }
        .nav-item:hover { color: var(--text-primary); background: var(--surface-2); border-color: var(--border-base); }
        .nav-item.active { background: var(--blood); border-color: var(--crimson); color: white; box-shadow: 0 0 15px var(--accent-glow); }
        .nav-item i { width: 16px; text-align: center; }
        .nav-badge { margin-left: auto; background: var(--crimson); color: white; border-radius: 100px; padding: 2px 8px; font-size: 0.7rem; font-family: var(--font-mono); }
        .nav-divider { height: 1px; background: var(--border-base); margin: 8px 0; }
        .nav-logout { color: #FF6B6B; }
        .nav-logout:hover { background: rgba(220,20,60,0.1); border-color: rgba(220,20,60,0.2); }
        .sidebar-user { padding: 16px 20px; border-top: 1px solid var(--border-base); display: flex; align-items: center; gap: 12px; }
        .user-avatar { width: 36px; height: 36px; border-radius: 50%; background: var(--surface-3); border: 1px solid var(--border-base); display: flex; align-items: center; justify-content: center; font-size: 0.9rem; color: var(--crimson); }
        .user-name { font-family: var(--font-display); font-size: 0.78rem; color: var(--text-primary); }
        .user-role { font-size: 0.7rem; color: var(--text-muted); text-transform: capitalize; }

        /* MAIN AREA */
        .main-area { margin-left: var(--sidebar-w); flex: 1; display: flex; flex-direction: column; min-height: 100vh; transition: var(--t300); }
        .topbar { height: var(--topbar-h); background: var(--surface-1); border-bottom: 1px solid var(--border-base); display: flex; align-items: center; padding: 0 24px; gap: 16px; position: sticky; top: 0; z-index: 50; }
        .topbar-left { display: flex; align-items: center; gap: 16px; flex: 1; }
        .menu-toggle { background: none; border: none; color: var(--text-muted); cursor: pointer; font-size: 1rem; padding: 6px; transition: var(--t300); display: none; }
        .menu-toggle:hover { color: var(--crimson); }
        .page-breadcrumb { display: flex; align-items: center; gap: 8px; font-family: var(--font-display); font-size: 0.68rem; letter-spacing: 1px; color: var(--text-muted); }
        .page-breadcrumb i { font-size: 0.5rem; }
        .page-breadcrumb span:last-child { color: var(--text-primary); }
        .topbar-right { display: flex; align-items: center; gap: 12px; }
        .search-wrap { position: relative; display: flex; align-items: center; }
        .search-wrap i { position: absolute; left: 10px; color: var(--text-muted); font-size: 0.8rem; pointer-events: none; }
        .search-wrap input { padding: 7px 12px 7px 32px; background: var(--surface-2); border: 1px solid var(--border-base); border-radius: 6px; color: var(--text-primary); font-size: 0.85rem; width: 220px; outline: none; transition: var(--t300); }
        .search-wrap input:focus { border-color: var(--crimson); width: 280px; }
        .topbar-time { font-family: var(--font-mono); font-size: 0.75rem; color: var(--text-muted); }
        .topbar-link { display: flex; align-items: center; gap: 6px; padding: 7px 14px; background: var(--surface-2); border: 1px solid var(--border-base); border-radius: 6px; font-size: 0.78rem; color: var(--text-secondary); transition: var(--t300); }
        .topbar-link:hover { border-color: var(--crimson); color: var(--crimson); }

        /* CONTENT */
        .content-area { padding: 30px 24px; flex: 1; }
        .section { display: none; animation: fadeIn 0.3s ease both; }
        .section.active { display: block; }
        @keyframes fadeIn { from{opacity:0;transform:translateY(10px)} to{opacity:1;transform:translateY(0)} }
        .sec-header { display: flex; align-items: flex-start; justify-content: space-between; margin-bottom: 30px; flex-wrap: wrap; gap: 16px; }
        .sec-header h2 { font-family: var(--font-display); font-size: 1.4rem; color: var(--text-primary); letter-spacing: 0.5px; }
        .sec-header p { font-size: 0.9rem; color: var(--text-muted); margin-top: 4px; }
        .sec-actions { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }

        /* STAT CARDS */
        .stats-row { display: grid; grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); gap: 16px; margin-bottom: 28px; }
        .stat-card { background: var(--surface-1); border: 1px solid var(--border-base); border-radius: 12px; padding: 20px; display: flex; align-items: center; gap: 16px; transition: var(--t300); position: relative; overflow: hidden; }
        .stat-card::before { content: ''; position: absolute; top: 0; left: 0; width: 100%; height: 3px; }
        .stat-card[data-color="crimson"]::before { background: linear-gradient(90deg, var(--blood), var(--crimson)); }
        .stat-card[data-color="green"]::before { background: linear-gradient(90deg, #1B5E20, #4CAF50); }
        .stat-card[data-color="orange"]::before { background: linear-gradient(90deg, #E65100, #FF9800); }
        .stat-card[data-color="blue"]::before { background: linear-gradient(90deg, #0D47A1, #2196F3); }
        .stat-card[data-color="purple"]::before { background: linear-gradient(90deg, #4A148C, #9C27B0); }
        .stat-card:hover { transform: translateY(-2px); border-color: var(--border-strong); }
        .stat-icon { width: 44px; height: 44px; border-radius: 10px; background: var(--surface-2); display: flex; align-items: center; justify-content: center; font-size: 1.1rem; color: var(--crimson); flex-shrink: 0; }
        .stat-num { font-family: var(--font-display); font-size: 1.6rem; font-weight: 700; color: var(--text-primary); line-height: 1; }
        .stat-label { font-size: 0.75rem; color: var(--text-muted); margin-top: 4px; }

        /* CHARTS */
        .charts-row { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 28px; }
        .chart-card { background: var(--surface-1); border: 1px solid var(--border-base); border-radius: 12px; padding: 24px; }
        .chart-card.full-width { grid-column: 1 / -1; }
        .chart-title { font-family: var(--font-display); font-size: 0.78rem; letter-spacing: 1.5px; color: var(--crimson); text-transform: uppercase; margin-bottom: 20px; }

        /* PANEL */
        .panel { background: var(--surface-1); border: 1px solid var(--border-base); border-radius: 12px; padding: 0; margin-bottom: 24px; overflow: hidden; }
        .panel-header { padding: 16px 24px; border-bottom: 1px solid var(--border-base); display: flex; align-items: center; justify-content: space-between; }
        .panel-header h3 { font-family: var(--font-display); font-size: 0.82rem; letter-spacing: 1px; color: var(--text-secondary); display: flex; align-items: center; gap: 8px; }

        /* TABLE */
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; font-size: 0.88rem; }
        th { padding: 12px 16px; background: var(--surface-2); border-bottom: 1px solid var(--border-base); font-family: var(--font-display); font-size: 0.65rem; letter-spacing: 2px; color: var(--text-muted); text-align: left; white-space: nowrap; }
        td { padding: 14px 16px; border-bottom: 1px solid var(--border-base); color: var(--text-secondary); vertical-align: middle; }
        tr:last-child td { border-bottom: none; }
        tr:hover td { background: var(--surface-2); }

        /* BADGES */
        .badge { display: inline-flex; align-items: center; gap: 5px; padding: 3px 10px; border-radius: 100px; font-family: var(--font-display); font-size: 0.62rem; letter-spacing: 1px; white-space: nowrap; }
        .badge-pending  { background: rgba(255,165,0,0.1); color: orange; border: 1px solid rgba(255,165,0,0.3); }
        .badge-confirmed{ background: rgba(76,175,80,0.1); color: #4CAF50; border: 1px solid rgba(76,175,80,0.3); }
        .badge-attended { background: rgba(33,150,243,0.1); color: #2196F3; border: 1px solid rgba(33,150,243,0.3); }
        .badge-cancelled{ background: rgba(220,20,60,0.1); color: var(--crimson); border: 1px solid var(--border-base); }

        /* BUTTONS */
        .btn-primary { display: inline-flex; align-items: center; gap: 7px; padding: 9px 20px; background: linear-gradient(135deg, var(--blood), var(--crimson)); border: none; border-radius: 6px; color: white; font-family: var(--font-display); font-size: 0.7rem; letter-spacing: 1.5px; cursor: pointer; transition: var(--t300); box-shadow: 0 4px 12px var(--accent-glow); }
        .btn-primary:hover { transform: translateY(-1px); box-shadow: 0 6px 20px var(--accent-glow); }
        .btn-outline { display: inline-flex; align-items: center; gap: 7px; padding: 9px 16px; background: transparent; border: 1px solid var(--border-base); border-radius: 6px; color: var(--text-secondary); font-family: var(--font-display); font-size: 0.7rem; letter-spacing: 1.5px; cursor: pointer; transition: var(--t300); }
        .btn-outline:hover { border-color: var(--border-strong); color: var(--text-primary); }
        .btn-sm { padding: 6px 14px; background: var(--surface-2); border: 1px solid var(--border-base); border-radius: 6px; color: var(--text-muted); font-family: var(--font-display); font-size: 0.65rem; letter-spacing: 1px; cursor: pointer; transition: var(--t300); }
        .btn-sm:hover { color: var(--text-primary); border-color: var(--border-strong); }
        .btn-icon { background: none; border: none; color: var(--text-muted); cursor: pointer; padding: 5px 8px; border-radius: 4px; transition: var(--t300); font-size: 0.85rem; }
        .btn-icon:hover { color: var(--crimson); background: var(--surface-2); }
        .btn-confirm { color: #4CAF50; }
        .btn-confirm:hover { color: white; background: rgba(76,175,80,0.2); }
        .btn-cancel { color: var(--crimson); }
        .btn-cancel:hover { color: white; background: rgba(220,20,60,0.2); }

        /* FORM */
        .sec-actions select { padding: 8px 32px 8px 12px; background: var(--surface-2); border: 1px solid var(--border-base); border-radius: 6px; color: var(--text-secondary); font-family: var(--font-body); font-size: 0.9rem; appearance: none; cursor: pointer; outline: none; background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='10' height='6'%3E%3Cpath d='M0 0l5 6 5-6z' fill='%23886878'/%3E%3C/svg%3E"); background-repeat: no-repeat; background-position: right 10px center; }
        .form-label { display: block; font-family: var(--font-display); font-size: 0.65rem; letter-spacing: 2px; color: var(--text-secondary); text-transform: uppercase; margin-bottom: 8px; }
        .form-input, .form-select, .form-textarea { width: 100%; padding: 11px 14px; background: var(--surface-2); border: 1px solid var(--border-base); border-radius: 8px; color: var(--text-primary); font-family: var(--font-body); font-size: 1rem; outline: none; transition: var(--t300); }
        .form-input:focus, .form-select:focus, .form-textarea:focus { border-color: var(--crimson); box-shadow: 0 0 0 3px rgba(220,20,60,0.1); }
        .form-textarea { min-height: 100px; resize: vertical; }
        .form-select { appearance: none; cursor: pointer; }
        .field-group { margin-bottom: 16px; }

        /* PAGINATION */
        .table-pagination { padding: 16px 24px; border-top: 1px solid var(--border-base); display: flex; align-items: center; justify-content: space-between; font-size: 0.82rem; color: var(--text-muted); }
        .pagination-btns { display: flex; gap: 6px; }
        .page-btn { padding: 5px 12px; background: var(--surface-2); border: 1px solid var(--border-base); border-radius: 4px; color: var(--text-secondary); cursor: pointer; font-size: 0.8rem; transition: var(--t300); }
        .page-btn:hover { border-color: var(--crimson); color: var(--crimson); }
        .page-btn.active { background: var(--blood); border-color: var(--crimson); color: white; }
        .page-btn:disabled { opacity: 0.4; cursor: not-allowed; }

        /* STATES */
        .loading-state { text-align: center; padding: 40px; color: var(--text-muted); font-family: var(--font-display); font-size: 0.8rem; letter-spacing: 1px; display: flex; align-items: center; justify-content: center; gap: 10px; }
        .empty-state { text-align: center; padding: 60px 40px; color: var(--text-muted); }
        .empty-state i { font-size: 3rem; margin-bottom: 16px; opacity: 0.3; display: block; }
        .mini-table-wrap table { font-size: 0.85rem; }

        /* EVENTS */
        .events-admin-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 20px; }
        .event-admin-card { background: var(--surface-1); border: 1px solid var(--border-base); border-radius: 12px; overflow: hidden; }
        .eac-top { padding: 20px 24px; border-bottom: 1px solid var(--border-base); display: flex; align-items: center; gap: 16px; }
        .eac-icon { font-size: 2rem; }
        .eac-name { font-family: var(--font-display); font-size: 0.9rem; color: var(--text-primary); }
        .eac-date { font-size: 0.8rem; color: var(--text-muted); margin-top: 3px; }
        .eac-body { padding: 16px 24px; }
        .eac-stat-row { display: flex; gap: 20px; margin-bottom: 12px; }
        .eac-stat { font-size: 0.82rem; color: var(--text-muted); }
        .eac-stat strong { color: var(--text-primary); display: block; font-size: 1.1rem; }
        .slots-mini { background: var(--surface-3); border-radius: 100px; height: 4px; margin-bottom: 8px; overflow: hidden; }
        .slots-mini-fill { height: 100%; background: linear-gradient(90deg, var(--blood), var(--crimson)); border-radius: 100px; }

        /* ANNOUNCEMENTS */
        .announcement-item { background: var(--surface-1); border: 1px solid var(--border-base); border-radius: 12px; padding: 20px 24px; margin-bottom: 12px; display: flex; align-items: flex-start; gap: 16px; }
        .ann-priority-dot { width: 10px; height: 10px; border-radius: 50%; flex-shrink: 0; margin-top: 5px; }
        .ann-priority-dot.normal { background: #888; }
        .ann-priority-dot.important { background: orange; box-shadow: 0 0 6px rgba(255,165,0,0.5); }
        .ann-priority-dot.urgent { background: var(--crimson); box-shadow: 0 0 6px var(--accent-glow); }
        .ann-title { font-family: var(--font-display); font-size: 0.9rem; color: var(--text-primary); margin-bottom: 6px; }
        .ann-body { font-size: 0.9rem; color: var(--text-secondary); margin-bottom: 8px; }
        .ann-meta { font-size: 0.75rem; color: var(--text-faded); }
        .ann-actions { margin-left: auto; display: flex; gap: 6px; }

        /* LOGS */
        .log-item { padding: 12px 24px; border-bottom: 1px solid var(--border-base); display: flex; align-items: center; gap: 14px; font-size: 0.85rem; }
        .log-item:last-child { border-bottom: none; }
        .log-dot { width: 8px; height: 8px; border-radius: 50%; flex-shrink: 0; }
        .log-dot.login { background: #4CAF50; }
        .log-dot.failed { background: var(--crimson); }
        .log-dot.default { background: var(--text-faded); }
        .log-action { color: var(--text-primary); font-family: var(--font-display); font-size: 0.72rem; letter-spacing: 1px; }
        .log-detail { color: var(--text-muted); flex: 1; }
        .log-time { color: var(--text-faded); font-family: var(--font-mono); font-size: 0.72rem; white-space: nowrap; }

        /* MODAL */
        .modal-overlay { position: fixed; inset: 0; z-index: 200; background: rgba(0,0,0,0.8); display: flex; align-items: center; justify-content: center; padding: 20px; opacity: 0; pointer-events: none; transition: opacity 0.3s ease; backdrop-filter: blur(4px); }
        .modal-overlay.open { opacity: 1; pointer-events: auto; }
        .modal-card { background: var(--surface-1); border: 1px solid var(--border-strong); border-radius: 16px; padding: 36px; width: 100%; max-width: 680px; max-height: 90vh; overflow-y: auto; position: relative; box-shadow: 0 30px 80px rgba(0,0,0,0.8); animation: modalSlide 0.3s cubic-bezier(0.34,1.56,0.64,1) both; }
        @keyframes modalSlide { from{opacity:0;transform:scale(0.9)} to{opacity:1;transform:scale(1)} }
        .modal-close { position: absolute; top: 16px; right: 16px; background: var(--surface-2); border: 1px solid var(--border-base); border-radius: 6px; color: var(--text-muted); cursor: pointer; padding: 6px 10px; transition: var(--t300); }
        .modal-close:hover { color: var(--crimson); border-color: var(--crimson); }
        .modal-title { font-family: var(--font-display); font-size: 1.1rem; color: var(--text-primary); margin-bottom: 24px; letter-spacing: 0.5px; }
        .modal-actions { display: flex; gap: 12px; justify-content: flex-end; margin-top: 24px; }

        /* PROFILE MODAL */
        .profile-header { display: flex; align-items: center; gap: 20px; margin-bottom: 24px; padding-bottom: 24px; border-bottom: 1px solid var(--border-base); }
        .profile-avatar { width: 80px; height: 80px; border-radius: 50%; border: 3px solid var(--border-strong); object-fit: cover; flex-shrink: 0; }
        .profile-avatar-placeholder { width: 80px; height: 80px; border-radius: 50%; background: var(--surface-3); border: 3px solid var(--border-base); display: flex; align-items: center; justify-content: center; font-size: 2rem; color: var(--text-faded); flex-shrink: 0; }
        .profile-name { font-family: var(--font-display); font-size: 1.2rem; color: var(--text-primary); margin-bottom: 4px; }
        .profile-code { font-family: var(--font-mono); font-size: 0.8rem; color: var(--crimson); margin-bottom: 6px; }
        .profile-detail-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin-bottom: 24px; }
        .profile-detail-item .key { font-size: 0.75rem; color: var(--text-muted); margin-bottom: 3px; }
        .profile-detail-item .val { font-size: 0.95rem; color: var(--text-primary); }
        .profile-section-title { font-family: var(--font-display); font-size: 0.68rem; letter-spacing: 2px; color: var(--crimson); text-transform: uppercase; margin-bottom: 12px; margin-top: 20px; }
        .status-select { padding: 8px 12px; background: var(--surface-2); border: 1px solid var(--border-base); border-radius: 6px; color: var(--text-primary); font-family: var(--font-body); font-size: 0.9rem; cursor: pointer; outline: none; }

        /* TOAST */
        .toast { position: fixed; bottom: 30px; right: 30px; background: var(--surface-2); border: 1px solid var(--border-strong); border-radius: 10px; padding: 14px 24px; font-family: var(--font-display); font-size: 0.78rem; letter-spacing: 1px; color: var(--text-primary); z-index: 999; opacity: 0; transform: translateY(10px); transition: all 0.3s ease; pointer-events: none; max-width: 360px; box-shadow: 0 10px 30px rgba(0,0,0,0.5); }
        .toast.show { opacity: 1; transform: translateY(0); }
        .toast.success { border-left: 4px solid #4CAF50; }
        .toast.error { border-left: 4px solid var(--crimson); }
        .toast.info { border-left: 4px solid #2196F3; }

        /* RESPONSIVE */
        @media (max-width: 1024px) { .charts-row { grid-template-columns: 1fr; } }
        @media (max-width: 768px) {
            .sidebar { transform: translateX(-100%); }
            .sidebar.open { transform: translateX(0); }
            .sidebar-close { display: block; }
            .main-area { margin-left: 0; }
            .menu-toggle { display: block; }
            .stats-row { grid-template-columns: repeat(2, 1fr); }
            .content-area { padding: 20px 16px; }
            .search-wrap input { width: 160px; }
            .search-wrap input:focus { width: 180px; }
        }
    </style>
</head>
<body>

<!-- SIDEBAR -->
<aside class="sidebar" id="sidebar">
    <div class="sidebar-brand">
        <div class="brand-icon"><i class="fa-solid fa-shield-halved"></i></div>
        <div>
            <div class="brand-name">OSA Portal</div>
            <div class="brand-role">Admin Dashboard</div>
        </div>
        <button class="sidebar-close" onclick="toggleSidebar()"><i class="fa-solid fa-xmark"></i></button>
    </div>

    <nav class="sidebar-nav">
        <a href="#" class="nav-item active" data-section="overview" onclick="switchSection('overview',this);return false;">
            <i class="fa-solid fa-gauge-high"></i> Overview
        </a>
        <a href="#" class="nav-item" data-section="registrations" onclick="switchSection('registrations',this);return false;">
            <i class="fa-solid fa-users"></i> Registrations
            <span class="nav-badge" id="regBadge">—</span>
        </a>
        <a href="#" class="nav-item" data-section="events" onclick="switchSection('events',this);return false;">
            <i class="fa-solid fa-calendar-days"></i> Events
        </a>
        <a href="#" class="nav-item" data-section="announcements" onclick="switchSection('announcements',this);return false;">
            <i class="fa-solid fa-bullhorn"></i> Announcements
        </a>
        <a href="#" class="nav-item" data-section="analytics" onclick="switchSection('analytics',this);return false;">
            <i class="fa-solid fa-chart-bar"></i> Analytics
        </a>
        <a href="#" class="nav-item" data-section="logs" onclick="switchSection('logs',this);return false;">
            <i class="fa-solid fa-clock-rotate-left"></i> Activity Logs
        </a>
        <div class="nav-divider"></div>
        <a href="admin_api.php?logout=1" class="nav-item nav-logout">
            <i class="fa-solid fa-right-from-bracket"></i> Sign Out
        </a>
    </nav>

    <div class="sidebar-user">
        <div class="user-avatar"><i class="fa-solid fa-user-tie"></i></div>
        <div>
            <div class="user-name"><?= htmlspecialchars($adminName) ?></div>
            <div class="user-role"><?= htmlspecialchars($_SESSION['admin_role'] ?? 'admin') ?></div>
        </div>
    </div>
</aside>

<!-- MAIN CONTENT -->
<div class="main-area" id="mainArea">

    <!-- TOP BAR -->
    <header class="topbar">
        <div class="topbar-left">
            <button class="menu-toggle" onclick="toggleSidebar()"><i class="fa-solid fa-bars"></i></button>
            <div class="page-breadcrumb" id="pageBreadcrumb">
                <span>Dashboard</span> <i class="fa-solid fa-chevron-right"></i> <span id="currentPageName">Overview</span>
            </div>
        </div>
        <div class="topbar-right">
            <div class="search-wrap">
                <i class="fa-solid fa-search"></i>
                <input type="text" placeholder="Search registrations..." id="globalSearch" oninput="globalSearchHandler(this.value)">
            </div>
            <div class="topbar-time" id="topbarTime"></div>
            <a href="index.html" class="topbar-link" target="_blank"><i class="fa-solid fa-external-link"></i> View Site</a>
        </div>
    </header>

    <!-- SECTIONS -->
    <div class="content-area">

        <!-- ═══ OVERVIEW ═══ -->
        <section id="sec-overview" class="section active">
            <div class="sec-header">
                <h2>Dashboard Overview</h2>
                <p>Real-time snapshot of event registrations</p>
            </div>

            <div class="stats-row" id="statsRow">
                <div class="stat-card" data-color="crimson">
                    <div class="stat-icon"><i class="fa-solid fa-users"></i></div>
                    <div class="stat-info">
                        <div class="stat-num" id="statTotal">—</div>
                        <div class="stat-label">Total Registrations</div>
                    </div>
                </div>
                <div class="stat-card" data-color="green">
                    <div class="stat-icon"><i class="fa-solid fa-circle-check"></i></div>
                    <div class="stat-info">
                        <div class="stat-num" id="statConfirmed">—</div>
                        <div class="stat-label">Confirmed</div>
                    </div>
                </div>
                <div class="stat-card" data-color="orange">
                    <div class="stat-icon"><i class="fa-solid fa-clock"></i></div>
                    <div class="stat-info">
                        <div class="stat-num" id="statPending">—</div>
                        <div class="stat-label">Pending</div>
                    </div>
                </div>
                <div class="stat-card" data-color="blue">
                    <div class="stat-icon"><i class="fa-solid fa-calendar-days"></i></div>
                    <div class="stat-info">
                        <div class="stat-num" id="statEvents">5</div>
                        <div class="stat-label">Active Events</div>
                    </div>
                </div>
                <div class="stat-card" data-color="purple">
                    <div class="stat-icon"><i class="fa-solid fa-user-check"></i></div>
                    <div class="stat-info">
                        <div class="stat-num" id="statToday">—</div>
                        <div class="stat-label">Registered Today</div>
                    </div>
                </div>
            </div>

            <!-- Charts Row -->
            <div class="charts-row">
                <div class="chart-card">
                    <div class="chart-title">Registrations by Event</div>
                    <canvas id="chartByEvent" height="250"></canvas>
                </div>
                <div class="chart-card">
                    <div class="chart-title">Registration Trend (Last 7 Days)</div>
                    <canvas id="chartTrend" height="250"></canvas>
                </div>
            </div>

            <!-- Recent Registrations -->
            <div class="panel">
                <div class="panel-header">
                    <h3><i class="fa-solid fa-clock-rotate-left"></i> Recent Registrations</h3>
                    <button class="btn-sm" onclick="switchSection('registrations', document.querySelector('[data-section=registrations]'));return false;">View All</button>
                </div>
                <div id="recentList" class="mini-table-wrap">
                    <div class="loading-state"><i class="fa-solid fa-spinner fa-spin"></i> Loading...</div>
                </div>
            </div>
        </section>

        <!-- ═══ REGISTRATIONS ═══ -->
        <section id="sec-registrations" class="section">
            <div class="sec-header">
                <h2>All Registrations</h2>
                <div class="sec-actions">
                    <select id="filterEvent" onchange="loadRegistrations()">
                        <option value="">All Events</option>
                        <option value="quiz_bowl">Quiz Bowl</option>
                        <option value="sports_fest">Sports Fest</option>
                        <option value="cultural_night">Cultural Night</option>
                        <option value="science_fair">Science Fair</option>
                        <option value="leadership">Leadership Summit</option>
                    </select>
                    <select id="filterStatus" onchange="loadRegistrations()">
                        <option value="">All Statuses</option>
                        <option value="pending">Pending</option>
                        <option value="confirmed">Confirmed</option>
                        <option value="attended">Attended</option>
                        <option value="cancelled">Cancelled</option>
                    </select>
                    <button class="btn-outline" onclick="exportCSV()"><i class="fa-solid fa-file-csv"></i> Export CSV</button>
                    <button class="btn-primary" onclick="loadRegistrations()"><i class="fa-solid fa-rotate"></i> Refresh</button>
                </div>
            </div>

            <div class="panel">
                <div class="table-wrap" id="regTableWrap">
                    <div class="loading-state"><i class="fa-solid fa-spinner fa-spin"></i> Loading registrations...</div>
                </div>
                <div class="table-pagination" id="tablePagination"></div>
            </div>
        </section>

        <!-- ═══ EVENTS ═══ -->
        <section id="sec-events" class="section">
            <div class="sec-header">
                <h2>Events Management</h2>
            </div>
            <div class="events-admin-grid" id="eventsAdminGrid">
                <div class="loading-state"><i class="fa-solid fa-spinner fa-spin"></i> Loading...</div>
            </div>
        </section>

        <!-- ═══ ANNOUNCEMENTS ═══ -->
        <section id="sec-announcements" class="section">
            <div class="sec-header">
                <h2>Announcements</h2>
                <button class="btn-primary" onclick="openAnnouncementModal()"><i class="fa-solid fa-plus"></i> New Announcement</button>
            </div>
            <div id="announcementsWrap">
                <div class="loading-state"><i class="fa-solid fa-spinner fa-spin"></i> Loading...</div>
            </div>
        </section>

        <!-- ═══ ANALYTICS ═══ -->
        <section id="sec-analytics" class="section">
            <div class="sec-header">
                <h2>Analytics & Reports</h2>
            </div>
            <div class="charts-row">
                <div class="chart-card full-width">
                    <div class="chart-title">Course Distribution</div>
                    <canvas id="chartCourse" height="200"></canvas>
                </div>
            </div>
            <div class="charts-row">
                <div class="chart-card">
                    <div class="chart-title">Year Level Breakdown</div>
                    <canvas id="chartYear" height="250"></canvas>
                </div>
                <div class="chart-card">
                    <div class="chart-title">Status Distribution</div>
                    <canvas id="chartStatus" height="250"></canvas>
                </div>
            </div>
        </section>

        <!-- ═══ LOGS ═══ -->
        <section id="sec-logs" class="section">
            <div class="sec-header">
                <h2>Activity Logs</h2>
                <button class="btn-outline" onclick="loadLogs()"><i class="fa-solid fa-rotate"></i> Refresh</button>
            </div>
            <div class="panel" id="logsPanel">
                <div class="loading-state"><i class="fa-solid fa-spinner fa-spin"></i> Loading logs...</div>
            </div>
        </section>

    </div><!-- end .content-area -->
</div><!-- end .main-area -->

<!-- ═══ PROFILE MODAL ═══ -->
<div class="modal-overlay" id="profileModal" onclick="closeModal('profileModal')">
    <div class="modal-card" onclick="event.stopPropagation()">
        <button class="modal-close" onclick="closeModal('profileModal')"><i class="fa-solid fa-xmark"></i></button>
        <div id="profileModalBody">Loading...</div>
    </div>
</div>

<!-- ═══ ANNOUNCEMENT MODAL ═══ -->
<div class="modal-overlay" id="announcementModal" onclick="closeModal('announcementModal')">
    <div class="modal-card" onclick="event.stopPropagation()" style="max-width:550px">
        <button class="modal-close" onclick="closeModal('announcementModal')"><i class="fa-solid fa-xmark"></i></button>
        <h3 class="modal-title">New Announcement</h3>
        <div class="field-group">
            <label class="form-label">Title</label>
            <input type="text" id="annTitle" class="form-input" placeholder="Announcement title">
        </div>
        <div class="field-group">
            <label class="form-label">Message</label>
            <textarea id="annBody" class="form-textarea" placeholder="Write your announcement..."></textarea>
        </div>
        <div class="field-group">
            <label class="form-label">Priority</label>
            <select id="annPriority" class="form-select">
                <option value="normal">Normal</option>
                <option value="important">Important</option>
                <option value="urgent">Urgent</option>
            </select>
        </div>
        <div class="modal-actions">
            <button class="btn-outline" onclick="closeModal('announcementModal')">Cancel</button>
            <button class="btn-primary" onclick="saveAnnouncement()"><i class="fa-solid fa-paper-plane"></i> Post</button>
        </div>
    </div>
</div>

<!-- TOAST -->
<div class="toast" id="toast"></div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
<script src="admin.js"></script>
</body>
</html>