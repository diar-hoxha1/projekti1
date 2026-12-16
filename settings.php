
<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: index.php");
    exit;
}

$name = $_SESSION["full_name"] ?? "Përdorues";
$email = $_SESSION["email"] ?? "Email nuk është i disponueshëm";
$role = $_SESSION["role"] ?? "worker";
$isAdmin = ($role === "admin");
$initial = strtoupper(substr($name, 0, 1));
?>
<!DOCTYPE html>
<html lang="sq">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>TaskFlow | Cilësimet</title>

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style>
:root {
    --bg:#090e1b;
    --sidebar:#0e1526;
    --card:#131d32;
    --field:#0d172b;
    --text:#f1f5ff;
    --muted:#8492ad;
    --accent:#7775ff;
    --border:rgba(255,255,255,.08);
}

:root[data-theme="light"] {
    --bg:#f3f5fb;
    --sidebar:#fff;
    --card:#fff;
    --field:#f7f8fc;
    --text:#172033;
    --muted:#68748b;
    --accent:#6966ed;
    --border:rgba(20,30,55,.10);
}

* {
    margin:0;
    padding:0;
    box-sizing:border-box;
}

body {
    font-family:Inter,sans-serif;
    background:var(--bg);
    color:var(--text);
    min-height:100vh;
    transition:.25s;
}

.sidebar {
    width:260px;
    position:fixed;
    top:0;
    left:0;
    height:100vh;
    background:var(--sidebar);
    border-right:1px solid var(--border);
    padding:28px 20px;
    display:flex;
    flex-direction:column;
    z-index:10;
}

.brand {
    display:flex;
    align-items:center;
    gap:12px;
    margin-bottom:40px;
    padding-left:8px;
}

.brand-icon {
    width:42px;
    height:42px;
    display:grid;
    place-items:center;
    border-radius:13px;
    color:white;
    background:linear-gradient(135deg,#7775ff,#b18cff);
    font-size:19px;
}

.brand h2 {
    font-size:21px;
    font-weight:800;
}

.brand span {
    color:#a78bfa;
}

.menu-label {
    color:var(--muted);
    font-size:10px;
    font-weight:700;
    letter-spacing:2px;
    margin:18px 10px 12px;
}

.nav-link {
    display:flex;
    align-items:center;
    gap:13px;
    padding:14px;
    color:var(--muted);
    text-decoration:none;
    border-radius:11px;
    margin-bottom:6px;
    font-size:13px;
    font-weight:600;
    transition:.2s;
}

.nav-link i {
    width:18px;
    text-align:center;
}

.nav-link:hover,
.nav-link.active {
    color:var(--text);
    background:#7775ff20;
}

.sidebar-bottom {
    margin-top:auto;
}

.profile-mini {
    display:flex;
    align-items:center;
    gap:12px;
    padding:15px 5px;
    border-top:1px solid var(--border);
}

.avatar {
    width:40px;
    height:40px;
    border-radius:50%;
    display:grid;
    place-items:center;
    background:linear-gradient(135deg,#7775ff,#c084fc);
    color:white;
    font-weight:800;
}

.profile-mini strong {
    font-size:12px;
    display:block;
}

.profile-mini small {
    color:var(--muted);
    font-size:10px;
}

.logout {
    display:flex;
    gap:12px;
    padding:13px;
    color:#fb7185;
    text-decoration:none;
    font-size:13px;
    border-radius:10px;
}

.logout:hover {
    background:#fb718515;
}

.main {
    margin-left:260px;
    padding:35px 45px;
    max-width:1600px;
}

.topbar {
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:35px;
}

.topbar small {
    color:var(--muted);
}

.topbar h2 {
    font-size:22px;
    margin-top:5px;
}

.icon-btn {
    width:42px;
    height:42px;
    border:1px solid var(--border);
    border-radius:12px;
    background:var(--card);
    color:var(--text);
    cursor:pointer;
}

.page-intro {
    margin-bottom:28px;
}

.page-intro h1 {
    font-size:30px;
    margin-bottom:10px;
}

.page-intro p {
    color:var(--muted);
    font-size:13px;
    line-height:1.7;
}

.settings-layout {
    display:grid;
    grid-template-columns:230px minmax(0,1fr);
    gap:20px;
    align-items:start;
}

.settings-nav,
.settings-panel {
    background:var(--card);
    border:1px solid var(--border);
    border-radius:17px;
    padding:20px;
}

.settings-nav-title {
    color:var(--muted);
    font-size:10px;
    font-weight:700;
    letter-spacing:1.5px;
    margin-bottom:15px;
}

.settings-tab {
    display:flex;
    align-items:center;
    gap:12px;
    width:100%;
    padding:13px 12px;
    background:transparent;
    border:0;
    border-radius:10px;
    color:var(--muted);
    cursor:pointer;
    text-align:left;
    font:600 12px Inter,sans-serif;
    margin-bottom:5px;
}

.settings-tab i {
    color:#a78bfa;
    width:17px;
}

.settings-tab:hover,
.settings-tab.active {
    background:#7775ff20;
    color:var(--text);
}

.panel-heading {
    border-bottom:1px solid var(--border);
    padding-bottom:18px;
    margin-bottom:20px;
}

.panel-heading h3 {
    font-size:16px;
    margin-bottom:7px;
}

.panel-heading p {
    color:var(--muted);
    font-size:12px;
    line-height:1.6;
}

.profile-card {
    display:flex;
    align-items:center;
    gap:15px;
    padding:18px;
    background:var(--field);
    border:1px solid var(--border);
    border-radius:13px;
    margin-bottom:20px;
}

.profile-avatar {
    width:55px;
    height:55px;
    display:grid;
    place-items:center;
    border-radius:15px;
    background:linear-gradient(135deg,#7775ff,#c084fc);
    color:white;
    font-size:20px;
    font-weight:800;
}

.profile-card strong {
    display:block;
    font-size:13px;
    margin-bottom:5px;
}

.profile-card span {
    color:var(--muted);
    font-size:11px;
}

.info-grid {
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:13px;
}

.info-box {
    background:var(--field);
    border:1px solid var(--border);
    border-radius:12px;
    padding:16px;
    min-width:0;
}

.info-box small {
    display:block;
    color:var(--muted);
    font-size:10px;
    margin-bottom:8px;
}

.info-box strong {
    font-size:12px;
    overflow-wrap:anywhere;
}

.role-pill {
    display:inline-block;
    background:#7775ff20;
    color:#a78bfa;
    padding:6px 10px;
    border-radius:20px;
    font-size:10px;
}

.setting-row {
    display:flex;
    justify-content:space-between;
    align-items:center;
    gap:15px;
    padding:18px 0;
    border-bottom:1px solid var(--border);
}

.setting-row:last-child {
    border-bottom:0;
}

.setting-copy strong {
    display:block;
    font-size:12px;
    margin-bottom:6px;
}

.setting-copy p {
    font-size:11px;
    color:var(--muted);
    line-height:1.6;
}

.switch {
    position:relative;
    width:46px;
    height:26px;
    flex-shrink:0;
}

.switch input {
    opacity:0;
    width:0;
    height:0;
}

.slider {
    position:absolute;
    inset:0;
    background:#35415a;
    border-radius:30px;
    cursor:pointer;
    transition:.25s;
}

.slider:before {
    content:"";
    position:absolute;
    width:18px;
    height:18px;
    left:4px;
    top:4px;
    background:white;
    border-radius:50%;
    transition:.25s;
}

.switch input:checked + .slider {
    background:var(--accent);
}

.switch input:checked + .slider:before {
    transform:translateX(20px);
}

.theme-options {
    display:flex;
    gap:10px;
    flex-wrap:wrap;
}

.theme-option {
    border:1px solid var(--border);
    background:var(--field);
    color:var(--text);
    padding:11px 14px;
    border-radius:10px;
    cursor:pointer;
    font:600 11px Inter,sans-serif;
}

.theme-option.active {
    border-color:var(--accent);
    color:#a78bfa;
}

.notice {
    display:none;
    margin-top:15px;
    padding:12px;
    border-radius:10px;
    background:#22c55e18;
    color:#4ade80;
    font-size:11px;
}

.notice.show {
    display:block;
}

.security-note {
    display:flex;
    gap:12px;
    padding:15px;
    border-radius:12px;
    background:#7775ff12;
    border:1px solid #7775ff30;
    margin-top:20px;
}

.security-note i {
    color:#a78bfa;
}

.security-note p {
    font-size:11px;
    color:var(--muted);
    line-height:1.7;
}

.tab-content {
    display:none;
}

.tab-content.active {
    display:block;
    animation:fadeIn .3s ease;
}

@keyframes fadeIn {
    from {opacity:0;transform:translateY(8px)}
    to {opacity:1;transform:translateY(0)}
}

@media(max-width:900px) {
    .sidebar {
        width:210px;
    }
    .main {
        margin-left:210px;
        padding:25px;
    }
    .settings-layout {
        grid-template-columns:1fr;
    }
}

@media(max-width:600px) {
    .sidebar {
        position:relative;
        width:100%;
        height:auto;
        padding:15px;
    }
    .sidebar .menu-label,
    .sidebar .nav-link,
    .sidebar-bottom {
        display:none;
    }
    .brand {
        margin-bottom:0;
    }
    .main {
        margin-left:0;
        padding:20px 15px;
    }
    .info-grid {
        grid-template-columns:1fr;
    }
    .topbar {
        margin-bottom:25px;
    }
}

/* TASKFLOW LUXURY UI — settings refinement */
:root{--accent:#8b7cff;--accent-2:#b49aff;--surface-shadow:0 22px 70px rgba(0,0,0,.18)}
body{background:radial-gradient(ellipse at 82% -8%,rgba(125,105,255,.14),transparent 36%),var(--bg);letter-spacing:-.012em}
.sidebar{background:color-mix(in srgb,var(--sidebar) 92%,transparent);backdrop-filter:blur(22px);box-shadow:12px 0 45px rgba(0,0,0,.08)}
.brand-icon{box-shadow:0 10px 28px rgba(119,117,255,.28);border:1px solid rgba(255,255,255,.18)}
.nav-link{border:1px solid transparent;transition:background .22s,border-color .22s,transform .22s}
.nav-link:hover{transform:translateX(3px);border-color:var(--border)}
.nav-link.active{background:linear-gradient(110deg,rgba(119,117,255,.22),rgba(177,140,255,.08));border-color:rgba(139,124,255,.18)}
.main{width:calc(100% - 260px);padding:42px clamp(20px,3vw,52px);max-width:none}
.topbar{padding-bottom:22px;border-bottom:1px solid var(--border)}
.page-intro h1{font-size:clamp(28px,3vw,37px);letter-spacing:-1.4px}
.page-intro p{font-size:13px;max-width:680px}
.settings-nav,.settings-panel{border-radius:19px;box-shadow:var(--surface-shadow);backdrop-filter:blur(16px)}
.settings-nav{position:sticky;top:24px}
.settings-tab{padding:14px;border:1px solid transparent;transition:.2s}
.settings-tab:hover{transform:translateX(2px);border-color:var(--border)}
.settings-tab.active{background:linear-gradient(110deg,rgba(119,117,255,.22),rgba(177,140,255,.08));border-color:rgba(139,124,255,.2)}
.settings-panel{padding:clamp(20px,3vw,30px)}
.panel-heading h3{font-size:18px;letter-spacing:-.4px}
.profile-card{border-radius:16px;padding:21px;background:linear-gradient(115deg,rgba(119,117,255,.10),var(--field))}
.profile-avatar{border-radius:17px;box-shadow:0 9px 24px rgba(119,117,255,.22)}
.info-box{border-radius:14px;transition:transform .2s,border-color .2s}
.info-box:hover{transform:translateY(-2px);border-color:rgba(139,124,255,.35)}
.setting-row{padding:21px 0}
.theme-option{border-radius:12px;transition:.2s}
.theme-option:hover{transform:translateY(-2px);border-color:var(--accent)}
.theme-option.active{background:rgba(139,124,255,.12)}
.notice{border-radius:12px;padding:13px 15px}
.security-note{border-radius:14px;padding:17px}
.icon-btn{transition:.2s}
.icon-btn:hover{transform:rotate(12deg);border-color:var(--accent)}
@media(max-width:900px){.main{width:calc(100% - 210px);padding:28px 22px}.settings-layout{grid-template-columns:1fr}.settings-nav{position:static;display:flex;gap:7px;flex-wrap:wrap}.settings-nav-title{width:100%;margin-bottom:5px}.settings-tab{flex:1;min-width:120px;justify-content:center}}
@media(max-width:600px){
 .sidebar{position:relative;width:100%;height:auto;padding:14px 16px;gap:12px}
 .brand{margin-bottom:2px}
 .sidebar .menu-label{display:none}
 .sidebar .nav-link{display:inline-flex;padding:10px 11px;margin:0;font-size:11px}
 .sidebar{flex-direction:row;align-items:center;flex-wrap:wrap}
 .sidebar-bottom{display:flex;align-items:center;gap:8px;margin:0 0 0 auto}
 .profile-mini{display:none}
 .logout{padding:10px;font-size:11px}
 .main{width:100%;margin:0;padding:23px 15px}
 .topbar{margin-bottom:24px}
 .settings-nav{padding:12px}
 .settings-tab{min-width:calc(50% - 5px);font-size:11px}
 .settings-panel{padding:18px}
 .profile-card{padding:15px}
 .info-grid{grid-template-columns:1fr 1fr;gap:9px}
 .info-box{padding:13px}
}
@media(max-width:380px){.info-grid{grid-template-columns:1fr}.settings-tab{min-width:100%}}
@media(prefers-reduced-motion:reduce){*,*::before,*::after{transition:none!important;animation:none!important}}


/* TASKFLOW LUXURY BLACK & CHAMPAGNE THEME */
:root{--bg:#090909;--sidebar:#101010;--card:#151515;--card2:#1c1a16;--field:#101010;--text:#f5f1e8;--muted:#a39b8d;--line:rgba(218,183,112,.16);--accent:#d6b574;--accent2:#a98443;--good:#73c9a0;--warn:#e7b968;--danger:#e77b7b;--primary:#d6b574;--primary-dark:#a98443;--background:#090909;--white:#151515;--border:rgba(218,183,112,.16)}
*{scrollbar-color:#80683f #101010;scrollbar-width:thin}
body{background:radial-gradient(ellipse at 78% -12%,rgba(214,181,116,.10),transparent 34%),var(--bg)!important;color:var(--text)!important}
a{transition:color .2s ease,background .2s ease}
.sidebar{background:rgba(15,15,15,.96)!important;border-right:1px solid var(--line)!important;backdrop-filter:blur(18px)}
.brand-icon,.logo-icon,.avatar,.profile-avatar,.user-avatar,.small-avatar{background:linear-gradient(145deg,#e7cb8e,#99733a)!important;color:#17130c!important;box-shadow:0 8px 26px rgba(214,181,116,.15)}
.brand h2,.brand{color:var(--text)!important}.brand span,.brand-highlight{color:var(--accent)!important}
.menu-label,.settings-nav-title{color:#8e826d!important;letter-spacing:1.8px!important}
.nav-link{color:#a9a092!important;border:1px solid transparent;transition:all .22s ease}
.nav-link:hover,.nav-link.active{color:#f6e7c5!important;background:linear-gradient(100deg,rgba(214,181,116,.16),rgba(214,181,116,.035))!important;border-color:rgba(214,181,116,.16)!important;box-shadow:inset 3px 0 #d6b574}
.logout{color:#e58b85!important}.profile-mini,.profile-card{border-color:var(--line)!important}.main{color:var(--text)!important}
.topbar h2,.page-heading h1,.page-intro h1,.welcome h1,.section-title h2,.panel-heading h3{color:var(--text)!important}
.topbar small,.page-heading p,.page-intro p,.setting-copy p,.panel-heading p{color:var(--muted)!important}
.icon-btn,.top-icon{background:linear-gradient(145deg,#1b1a17,#111)!important;border:1px solid var(--line)!important;color:var(--accent)!important;border-radius:13px!important}
.icon-btn:hover,.top-icon:hover{border-color:rgba(214,181,116,.42)!important;transform:translateY(-2px)}
.welcome,.panel,.stat-card,.settings-nav,.settings-panel,.modal-content{background:linear-gradient(145deg,rgba(27,26,23,.98),rgba(17,17,17,.98))!important;border:1px solid var(--line)!important;box-shadow:0 20px 60px rgba(0,0,0,.24)!important}
.welcome{position:relative}.welcome:after{content:"";position:absolute;inset:0 0 auto;height:1px;background:linear-gradient(90deg,transparent,#d6b57488,transparent);pointer-events:none}
.stat-card,.panel,.settings-panel,.settings-nav,.login-card,.mini-dashboard{border-radius:18px!important}
.stat-icon,.activity-icon,.card-icon,.mini-symbol,.feature-icon{background:rgba(214,181,116,.13)!important;color:var(--accent)!important;border:1px solid rgba(214,181,116,.18)!important}
.stat-card strong,.stat-card h3,.panel h3,.task-name,.task-title,.user-cell strong,.profile-mini strong{color:var(--text)!important}
.stat-card small,.task-date,.user-cell small{color:var(--muted)!important}
button,.btn,.primary-btn,.submit-button,.filter-btn{font-weight:700;transition:all .22s ease}
.btn-primary,.primary-btn,.submit-button,button[type=submit]{background:linear-gradient(135deg,#e3c787,#b18b4d)!important;color:#17130c!important;border:1px solid #e2c788!important;box-shadow:0 9px 24px rgba(214,181,116,.15)!important}
.btn-primary:hover,.primary-btn:hover,.submit-button:hover,button[type=submit]:hover{transform:translateY(-2px);filter:brightness(1.06)}
.btn-secondary,.filter-btn,.cancel-btn{background:#1a1916!important;color:#d9c59d!important;border:1px solid var(--line)!important}
.btn-danger,.action-btn.delete{background:rgba(180,65,65,.13)!important;color:#f08c8c!important;border:1px solid rgba(240,120,120,.22)!important}
input,select,textarea,.filter-select,.search-box input,.search-form input{background:#0d0d0d!important;color:var(--text)!important;border:1px solid rgba(214,181,116,.20)!important;border-radius:10px!important}
input:focus,select:focus,textarea:focus{outline:none!important;border-color:#d6b574!important;box-shadow:0 0 0 3px rgba(214,181,116,.10)!important}label{color:#d8c9aa!important}
table{color:var(--text)!important}th{color:#bba77f!important;background:rgba(214,181,116,.07)!important}td{border-color:var(--line)!important}tr:hover td{background:rgba(214,181,116,.035)!important}
.role,.badge{border:1px solid var(--line)!important}.role.admin,.badge.priority-high{background:rgba(214,181,116,.13)!important;color:#e8ca8c!important}.role.worker,.badge.priority-medium{background:rgba(255,255,255,.06)!important;color:#c7c0b3!important}
.alert.success{background:rgba(83,180,130,.10)!important;border-color:rgba(83,180,130,.25)!important}.alert.error{background:rgba(210,90,90,.10)!important;border-color:rgba(210,90,90,.25)!important}
.progress,.progress-bar,.slider{background:#30291e!important}.progress-fill{background:linear-gradient(90deg,#9e793e,#e4c98e)!important}
a{color:inherit}.empty-state,.empty{color:var(--muted)!important}.footer{color:var(--muted)!important;border-color:var(--line)!important}.divider span{background:var(--line)!important}
.welcome-section h1 span,.welcome-tag,.progress-tag,.card-eyebrow{color:var(--accent)!important}.welcome-badge{background:rgba(214,181,116,.08)!important;border-color:var(--line)!important;color:#e0c58e!important}
.feature p,.welcome-description,.card-description{color:var(--muted)!important}.login-card{color:var(--text)!important}.page{background:radial-gradient(ellipse at 15% 30%,rgba(214,181,116,.08),transparent 36%),#090909!important}.navbar{border-color:var(--line)!important}.brand-logo{background:linear-gradient(145deg,#e7cb8e,#99733a)!important;color:#17130c!important}.nav-link,.nav-right a{color:#d6b574}.show-password{color:var(--accent)!important}
@media(max-width:900px){.sidebar{width:230px!important}.main{margin-left:230px!important;padding:26px 22px!important}.main-content{grid-template-columns:1fr!important;gap:35px!important}.welcome-section{max-width:100%!important}}
@media(max-width:680px){.sidebar{position:relative!important;width:100%!important;height:auto!important;inset:auto!important;padding:15px!important}.sidebar .brand{margin-bottom:14px!important}.sidebar .menu-label{display:none!important}.sidebar .nav-link{display:inline-flex!important;padding:9px 11px!important;margin:3px!important}.sidebar-bottom{margin-top:12px!important}.main{margin-left:0!important;width:100%!important;padding:22px 15px!important}.topbar{align-items:flex-start!important;flex-wrap:wrap!important}.stats{grid-template-columns:1fr 1fr!important}.content-grid,.settings-layout{grid-template-columns:1fr!important}.main-content{width:calc(100% - 32px)!important;padding:35px 0!important}.login-card{padding:25px!important}.navbar{width:calc(100% - 32px)!important;min-height:72px!important}.table-wrap,.table-scroll{overflow-x:auto!important}}


/* OPTIONAL LIGHT MODE - same champagne accent */
html[data-theme="light"],:root[data-theme="light"]{--bg:#f5f2eb;--sidebar:#fffdf8;--card:#fffdf8;--card2:#f4efe4;--field:#fff;--text:#242018;--muted:#766f61;--line:rgba(125,96,45,.18);--accent:#a77d35;--accent2:#866027;--border:rgba(125,96,45,.18);--background:#f5f2eb;--white:#fffdf8}
html[data-theme="light"] body,:root[data-theme="light"] body{background:radial-gradient(ellipse at 78% -12%,rgba(214,181,116,.16),transparent 34%),#f5f2eb!important;color:#242018!important}
html[data-theme="light"] .sidebar,:root[data-theme="light"] .sidebar{background:rgba(255,253,248,.96)!important}
html[data-theme="light"] .welcome,html[data-theme="light"] .panel,html[data-theme="light"] .stat-card,html[data-theme="light"] .settings-nav,html[data-theme="light"] .settings-panel,html[data-theme="light"] .modal-content,:root[data-theme="light"] .welcome,:root[data-theme="light"] .panel,:root[data-theme="light"] .stat-card,:root[data-theme="light"] .settings-nav,:root[data-theme="light"] .settings-panel,:root[data-theme="light"] .modal-content{background:#fffdf8!important;color:#242018!important}
html[data-theme="light"] input,html[data-theme="light"] select,html[data-theme="light"] textarea,html[data-theme="light"] .filter-select,html[data-theme="light"] .search-box input,html[data-theme="light"] .search-form input,:root[data-theme="light"] input,:root[data-theme="light"] select,:root[data-theme="light"] textarea{background:#fff!important;color:#242018!important}
html[data-theme="light"] .topbar h2,html[data-theme="light"] .page-heading h1,html[data-theme="light"] .page-intro h1,html[data-theme="light"] .welcome h1,html[data-theme="light"] .panel-heading h3,html[data-theme="light"] .stat-card strong,html[data-theme="light"] .task-name,html[data-theme="light"] .task-title,html[data-theme="light"] .user-cell strong,:root[data-theme="light"] .topbar h2,:root[data-theme="light"] .page-heading h1,:root[data-theme="light"] .page-intro h1,:root[data-theme="light"] .welcome h1,:root[data-theme="light"] .panel-heading h3{color:#242018!important}
html[data-theme="light"] th,:root[data-theme="light"] th{background:#f2ead9!important;color:#72572c!important}html[data-theme="light"] td,:root[data-theme="light"] td{color:#4b4438!important}
html[data-theme="light"] .nav-link,:root[data-theme="light"] .nav-link{color:#746b5b!important}html[data-theme="light"] .nav-link.active,:root[data-theme="light"] .nav-link.active{color:#735326!important;background:rgba(214,181,116,.17)!important}

</style>
<link rel="stylesheet" href="agency-os.css?v=agency20261216">
</head>

<body>

<aside class="sidebar">

    <div class="brand">
        <div class="brand-icon">
            <i class="fa-solid fa-layer-group"></i>
        </div>
        <h2>Task<span>Flow</span></h2>
    </div>

    <div class="menu-label">MENUJA KRYESORE</div>

    <a href="dashboard.php" class="nav-link">
        <i class="fa-solid fa-house"></i> Dashboard
    </a>

    <a href="tasks.php" class="nav-link">
        <i class="fa-solid fa-list-check"></i> Detyrat
    </a>

    <?php if ($isAdmin): ?>
    <a href="users.php" class="nav-link">
        <i class="fa-solid fa-users"></i> Përdoruesit
    </a>

    <a href="reports.php" class="nav-link">
        <i class="fa-solid fa-chart-line"></i> Raportet
    </a>
    <?php endif; ?>

    <div class="menu-label">LLOGARIA</div>

    <a href="profile.php" class="nav-link">
        <i class="fa-solid fa-user"></i> Profili im
    </a>

    <a href="settings.php" class="nav-link active">
        <i class="fa-solid fa-gear"></i> Cilësimet
    </a>

    <div class="sidebar-bottom">

        <div class="profile-mini">
            <div class="avatar">
                <?= htmlspecialchars($initial) ?>
            </div>
            <div>
                <strong><?= htmlspecialchars($name) ?></strong>
                <small><?= htmlspecialchars($role) ?></small>
            </div>
        </div>

        <a href="logout.php" class="logout">
            <i class="fa-solid fa-right-from-bracket"></i>
            Dil nga llogaria
        </a>

    </div>
</aside>

<main class="main">

    <div class="topbar">
        <div>
            <small>Menaxhimi i llogarisë</small>
            <h2>Cilësimet</h2>
        </div>

        <button class="icon-btn" id="themeIcon" title="Ndrysho temën">
            <i class="fa-solid fa-moon"></i>
        </button>
    </div>

    <div class="page-intro">
        <h1>Cilësimet e tua ⚙️</h1>
        <p>Personalizo përvojën tënde në TaskFlow dhe menaxho preferencat e llogarisë.</p>
    </div>

    <div class="settings-layout">

        <div class="settings-nav">

            <div class="settings-nav-title">CILËSIMET</div>

            <button class="settings-tab active" data-tab="account">
                <i class="fa-solid fa-user"></i> Llogaria
            </button>

            <button class="settings-tab" data-tab="appearance">
                <i class="fa-solid fa-palette"></i> Pamja
            </button>

            <button class="settings-tab" data-tab="notifications">
                <i class="fa-solid fa-bell"></i> Njoftimet
            </button>

            <button class="settings-tab" data-tab="security">
                <i class="fa-solid fa-shield-halved"></i> Siguria
            </button>

        </div>

        <div class="settings-panel">

            <!-- ACCOUNT -->
            <section class="tab-content active" id="account">

                <div class="panel-heading">
                    <h3>Informacionet e llogarisë</h3>
                    <p>Informacionet aktuale të profilit tënd në TaskFlow.</p>
                </div>

                <div class="profile-card">
                    <div class="profile-avatar">
                        <?= htmlspecialchars($initial) ?>
                    </div>

                    <div>
                        <strong><?= htmlspecialchars($name) ?></strong>
                        <span><?= htmlspecialchars($email) ?></span>
                    </div>
                </div>

                <div class="info-grid">

                    <div class="info-box">
                        <small>Emri i plotë</small>
                        <strong><?= htmlspecialchars($name) ?></strong>
                    </div>

                    <div class="info-box">
                        <small>Email adresa</small>
                        <strong><?= htmlspecialchars($email) ?></strong>
                    </div>

                    <div class="info-box">
                        <small>Roli</small>
                        <span class="role-pill">
                            <?= htmlspecialchars($role) ?>
                        </span>
                    </div>

                    <div class="info-box">
                        <small>Statusi</small>
                        <strong style="color:#4ade80">Aktiv</strong>
                    </div>

                </div>

                <div class="security-note">
                    <i class="fa-solid fa-circle-info"></i>
                    <p>
                        Këtu mund të shikosh informacionet e llogarisë.
                        Për momentin ndryshimi i emrit dhe emailit nuk është
                        aktivizuar, sepse kërkon lidhje me databazën.
                    </p>
                </div>

            </section>

            <!-- APPEARANCE -->
            <section class="tab-content" id="appearance">

                <div class="panel-heading">
                    <h3>Personalizimi i pamjes</h3>
                    <p>Zgjidh temën që dëshiron të përdorësh në TaskFlow.</p>
                </div>

                <div class="setting-row">
                    <div class="setting-copy">
                        <strong>Tema e aplikacionit</strong>
                        <p>Ndrysho ndërmjet pamjes së errët dhe asaj të ndritshme.</p>
                    </div>
                </div>

                <div class="theme-options">
                    <button class="theme-option" data-theme-choice="dark">
                        <i class="fa-solid fa-moon"></i> Dark Mode
                    </button>

                    <button class="theme-option" data-theme-choice="light">
                        <i class="fa-solid fa-sun"></i> Light Mode
                    </button>
                </div>

                <div class="notice" id="themeNotice">
                    Tema u ndryshua me sukses!
                </div>

            </section>

            <!-- NOTIFICATIONS -->
            <section class="tab-content" id="notifications">

                <div class="panel-heading">
                    <h3>Preferencat e njoftimeve</h3>
                    <p>Kontrollo se cilat njoftime dëshiron të aktivizosh.</p>
                </div>

                <div class="setting-row">
                    <div class="setting-copy">
                        <strong>Njoftimet për detyrat</strong>
                        <p>Njoftohu për detyrat dhe përditësimet e tyre.</p>
                    </div>

                    <label class="switch">
                        <input type="checkbox" id="taskNotifications" checked>
                        <span class="slider"></span>
                    </label>
                </div>

                <div class="setting-row">
                    <div class="setting-copy">
                        <strong>Njoftimet për afatet</strong>
                        <p>Merr njoftime për detyrat që kanë afat të afërt.</p>
                    </div>

                    <label class="switch">
                        <input type="checkbox" id="deadlineNotifications" checked>
                        <span class="slider"></span>
                    </label>
                </div>

                <div class="setting-row">
                    <div class="setting-copy">
                        <strong>Njoftimet e sistemit</strong>
                        <p>Njoftime për ndryshimet dhe aktivitetet e sistemit.</p>
                    </div>

                    <label class="switch">
                        <input type="checkbox" id="systemNotifications">
                        <span class="slider"></span>
                    </label>
                </div>

                <div class="notice" id="notificationNotice">
                    Preferencat u ruajtën!
                </div>

            </section>

            <!-- SECURITY -->
            <section class="tab-content" id="security">

                <div class="panel-heading">
                    <h3>Siguria e llogarisë</h3>
                    <p>Menaxho sesionin dhe mbrojtjen e llogarisë tënde.</p>
                </div>

                <div class="setting-row">
                    <div class="setting-copy">
                        <strong>Sesioni aktual</strong>
                        <p>Je i kyçur në TaskFlow me llogarinë tënde.</p>
                    </div>

                    <span class="role-pill">Aktiv</span>
                </div>

                <div class="setting-row">
                    <div class="setting-copy">
                        <strong>Dil nga llogaria</strong>
                        <p>Mbylle sesionin aktual në këtë pajisje.</p>
                    </div>

                    <a href="logout.php" class="theme-option" style="text-decoration:none">
                        <i class="fa-solid fa-right-from-bracket"></i>
                        Dil
                    </a>
                </div>

                <div class="security-note">
                    <i class="fa-solid fa-shield-halved"></i>
                    <p>
                        Mos e ndaj fjalëkalimin me persona të tjerë.
                        Përdor gjithmonë një fjalëkalim të sigurt.
                    </p>
                </div>

            </section>

        </div>
    </div>

</main>

<script>
const tabs = document.querySelectorAll(".settings-tab");
const sections = document.querySelectorAll(".tab-content");

tabs.forEach(tab => {
    tab.addEventListener("click", () => {
        tabs.forEach(item => item.classList.remove("active"));
        sections.forEach(section => section.classList.remove("active"));

        tab.classList.add("active");

        const target = document.getElementById(tab.dataset.tab);

        if (target) {
            target.classList.add("active");
        }
    });
});

// Theme
const root = document.documentElement;
const themeButtons = document.querySelectorAll("[data-theme-choice]");
const themeIcon = document.getElementById("themeIcon");

function applyTheme(theme) {
    root.setAttribute("data-theme", theme);
    localStorage.setItem("taskflow_theme", theme);

    themeButtons.forEach(button => {
        button.classList.toggle(
            "active",
            button.dataset.themeChoice === theme
        );
    });

    themeIcon.innerHTML = theme === "dark"
        ? '<i class="fa-solid fa-moon"></i>'
        : '<i class="fa-solid fa-sun"></i>';
}

const savedTheme = localStorage.getItem("taskflow_theme") || "dark";
applyTheme(savedTheme);

themeButtons.forEach(button => {
    button.addEventListener("click", () => {
        applyTheme(button.dataset.themeChoice);

        const notice = document.getElementById("themeNotice");
        notice.classList.add("show");

        setTimeout(() => notice.classList.remove("show"), 2500);
    });
});

themeIcon.addEventListener("click", () => {
    const current = root.getAttribute("data-theme");
    applyTheme(current === "dark" ? "light" : "dark");
});

// Notifications
const notificationIds = [
    "taskNotifications",
    "deadlineNotifications",
    "systemNotifications"
];

notificationIds.forEach(id => {
    const checkbox = document.getElementById(id);
    const saved = localStorage.getItem("taskflow_" + id);

    if (saved !== null) {
        checkbox.checked = saved === "true";
    }

    checkbox.addEventListener("change", () => {
        localStorage.setItem(
            "taskflow_" + id,
            checkbox.checked
        );

        const notice = document.getElementById("notificationNotice");
        notice.classList.add("show");

        setTimeout(() => notice.classList.remove("show"), 2500);
    });
});
</script>

</body>
</html>
