<?php
session_start();
require_once __DIR__ . "/db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: index.php");
    exit;
}

$name = $_SESSION["full_name"] ?? "Përdorues";
$role = $_SESSION["role"] ?? "worker";
$userId = (int)$_SESSION["user_id"];
$isAdmin = ($role === "admin");
$initial = mb_strtoupper(mb_substr($name, 0, 1, "UTF-8"), "UTF-8");

function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}
function getTableColumns(PDO $pdo, string $table): array {
    try {
        $rows = $pdo->query("SHOW COLUMNS FROM `$table`")->fetchAll();
        return array_map(static fn($row) => $row["Field"], $rows);
    } catch (Throwable $e) {
        return [];
    }
}
function firstExistingColumn(array $columns, array $candidates): ?string {
    foreach ($candidates as $candidate) {
        if (in_array($candidate, $columns, true)) return $candidate;
    }
    return null;
}

$totalTasks = $completedTasks = $pendingTasks = $teamMembers = $overdueTasks = 0;
$recentTasks = [];
$taskMessage = "Detyrat e fundit do të shfaqen këtu sapo të krijohen.";

try {
    $taskColumns = getTableColumns($pdo, "tasks");
    if ($taskColumns) {
        $ownerColumn = firstExistingColumn($taskColumns, ["user_id", "assigned_to", "assigned_user_id", "worker_id", "created_by"]);
        $statusColumn = firstExistingColumn($taskColumns, ["status", "state"]);
        $titleColumn = firstExistingColumn($taskColumns, ["title", "task_title", "name", "task_name"]);
        $dateColumn = firstExistingColumn($taskColumns, ["due_date", "deadline", "created_at", "date"]);

        $where = "";
        $params = [];
        if (!$isAdmin) {
            if ($ownerColumn) {
                $where = " WHERE `$ownerColumn` = ?";
                $params[] = $userId;
            } else {
                // Fail closed: never expose all team tasks to a worker when ownership is unknown.
                $where = " WHERE 1 = 0";
            }
        }

        $count = $pdo->prepare("SELECT COUNT(*) FROM tasks" . $where);
        $count->execute($params);
        $totalTasks = (int)$count->fetchColumn();

        if ($statusColumn) {
            $completedSql = "SELECT COUNT(*) FROM tasks" . ($where ? $where . " AND" : " WHERE") .
                " LOWER(`$statusColumn`) IN ('completed','complete','done','finished','përfunduar','perfunduar')";
            $completed = $pdo->prepare($completedSql);
            $completed->execute($params);
            $completedTasks = (int)$completed->fetchColumn();
            $pendingTasks = max(0, $totalTasks - $completedTasks);
            if (in_array("due_date", $taskColumns, true)) {
                $overdueSql = "SELECT COUNT(*) FROM tasks" . ($where ? $where . " AND" : " WHERE") .
                    " due_date < CURDATE() AND LOWER(`$statusColumn`) NOT IN ('completed','complete','done','finished','përfunduar','perfunduar')";
                $overdue = $pdo->prepare($overdueSql);
                $overdue->execute($params);
                $overdueTasks = (int)$overdue->fetchColumn();
            }
        } else {
            $pendingTasks = $totalTasks;
        }

        if ($titleColumn) {
            $select = "`id`";
            if (!in_array("id", $taskColumns, true)) $select = "1 AS id";
            $select .= ", `$titleColumn` AS task_title";
            if ($statusColumn) $select .= ", `$statusColumn` AS task_status";
            else $select .= ", 'Në proces' AS task_status";
            if ($dateColumn) $select .= ", `$dateColumn` AS task_date";
            else $select .= ", NULL AS task_date";

            $orderBy = $dateColumn ? " ORDER BY `$dateColumn` DESC" : (in_array("id", $taskColumns, true) ? " ORDER BY `id` DESC" : "");
            $recent = $pdo->prepare("SELECT $select FROM tasks" . $where . $orderBy . " LIMIT 5");
            $recent->execute($params);
            $recentTasks = $recent->fetchAll();
            if ($recentTasks) $taskMessage = "";
        }
    } else {
        $taskMessage = "Tabela tasks nuk u gjet. Krijo detyrën e parë pasi të konfigurosh tabelën.";
    }

    if ($isAdmin) {
        $teamMembers = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    } else {
        $teamMembers = 1;
    }
} catch (Throwable $e) {
    error_log("TaskFlow dashboard: " . $e->getMessage());
    $taskMessage = "Nuk mund të lexohen detyrat. Kontrollo strukturën e tabelës tasks.";
}

$completionRate = $totalTasks > 0 ? (int)round(($completedTasks / $totalTasks) * 100) : 0;
?>
<!DOCTYPE html>
<html lang="sq">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="theme-color" content="#080a12">
<title>TaskFlow | Dashboard</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
:root{--bg:#080a12;--sidebar:#0d101b;--card:#111625;--card2:#151c2e;--text:#f5f6fc;--muted:#929bb1;--line:rgba(255,255,255,.075);--accent:#a78bfa;--accent2:#7c5ce7;--good:#54d6a0;--warn:#f4b86a;--danger:#ff7185;--shadow:0 24px 70px rgba(0,0,0,.22)}
*{margin:0;padding:0;box-sizing:border-box}body{font-family:Inter,system-ui,sans-serif;background:radial-gradient(ellipse at 82% -12%,rgba(124,92,231,.16),transparent 34%),var(--bg);color:var(--text);min-height:100vh}.layout{display:flex;min-height:100vh}
.sidebar{width:264px;position:fixed;inset:0 auto 0 0;padding:30px 19px 20px;background:rgba(12,16,28,.94);border-right:1px solid var(--line);display:flex;flex-direction:column;z-index:10;backdrop-filter:blur(20px)}
.brand{display:flex;align-items:center;gap:13px;padding:0 11px;margin-bottom:48px}.brand-icon{width:44px;height:44px;border-radius:15px;background:linear-gradient(145deg,#c4a8ff,#7451d6);display:grid;place-items:center;font-size:18px;box-shadow:0 9px 30px #8c6be744}.brand h2{font-size:21px;font-weight:800;letter-spacing:-1px}.brand span{color:#b99cff}
.menu-label{font-size:9px;color:#66718a;letter-spacing:1.8px;margin:0 0 13px 13px;font-weight:800}.nav-link{display:flex;align-items:center;gap:13px;padding:13px 14px;color:#929bb1;text-decoration:none;border:1px solid transparent;border-radius:13px;margin-bottom:6px;font-size:12px;font-weight:650;transition:.25s}.nav-link i{width:18px;text-align:center}.nav-link:hover{background:#ffffff0b;color:white;transform:translateX(2px)}.nav-link.active{color:white;background:linear-gradient(100deg,#a78bfa30,#7c5ce70d);border-color:#a78bfa25;box-shadow:inset 3px 0 #b99cff}
.sidebar-bottom{margin-top:auto}.profile-mini{display:flex;align-items:center;gap:11px;padding:17px 7px 0;border-top:1px solid var(--line)}.avatar{width:40px;height:40px;display:grid;place-items:center;border-radius:13px;background:linear-gradient(145deg,#c4a8ff,#7451d6);font-weight:800;font-size:12px}.profile-mini strong{display:block;font-size:11px}.profile-mini small{font-size:10px;color:var(--muted)}
.logout{display:flex;align-items:center;gap:11px;padding:12px 13px;text-decoration:none;color:#ff8798;border-radius:12px;font-size:11px;font-weight:650;margin-bottom:13px}.logout:hover{background:#fb718511}
.main{margin-left:264px;width:calc(100% - 264px);padding:38px clamp(20px,4vw,58px);max-width:1700px}.topbar{display:flex;justify-content:space-between;align-items:center;gap:20px;margin-bottom:29px}.topbar small{color:var(--muted);font-size:11px}.topbar h2{font-size:23px;letter-spacing:-.8px;margin-top:5px}.top-actions{display:flex;gap:10px}.icon-btn{width:43px;height:43px;border:1px solid var(--line);background:var(--card);color:#c4a8ff;border-radius:14px;cursor:pointer;transition:.2s}.icon-btn:hover{transform:translateY(-2px);background:var(--card2)}
.welcome{position:relative;overflow:hidden;padding:36px;border:1px solid #ffffff16;border-radius:25px;background:radial-gradient(circle at 88% 15%,#b99cff38,transparent 29%),linear-gradient(115deg,#29234e,#171a32 72%);margin-bottom:29px;box-shadow:0 25px 70px #0003}.welcome:after{content:"✦";position:absolute;right:8%;top:8%;font-size:120px;color:#ffffff0b;pointer-events:none}.welcome-tag{display:inline-flex;align-items:center;gap:8px;background:#ffffff15;border:1px solid #ffffff22;padding:7px 11px;border-radius:30px;font-size:9px;font-weight:800;letter-spacing:1px;margin-bottom:17px}.welcome-tag i{color:#7be0b1}.welcome h1{font-size:clamp(25px,3vw,35px);letter-spacing:-1.4px;margin-bottom:10px}.welcome p{max-width:650px;color:#c7c5dc;font-size:12px;line-height:1.8}
.section-title{font-size:14px;margin:28px 0 15px;letter-spacing:-.3px}.stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:15px}.stat-card{padding:20px;background:linear-gradient(145deg,rgba(21,28,46,.96),rgba(15,21,35,.96));border:1px solid var(--line);border-radius:19px;transition:.25s}.stat-card:hover{transform:translateY(-4px);border-color:#a78bfa55}.stat-icon{width:41px;height:41px;border-radius:13px;display:grid;place-items:center;margin-bottom:17px;font-size:15px}.purple{background:#a78bfa20;color:#c3a8ff}.green{background:#54d6a018;color:#54d6a0}.orange{background:#f4b86a1b;color:#f4b86a}.blue{background:#38bdf81b;color:#65cffa}.stat-card h3{font-size:27px;letter-spacing:-1px;margin-bottom:5px}.stat-card p{font-size:10px;color:var(--muted)}
.content-grid{display:grid;grid-template-columns:1.45fr 1fr;gap:17px;margin-top:20px}.panel{background:linear-gradient(145deg,rgba(21,28,46,.96),rgba(15,21,35,.96));border:1px solid var(--line);border-radius:20px;padding:22px;min-width:0}.panel-header{display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:20px}.panel-header h3{font-size:13px}.panel-header h3 i{color:#b99cff;margin-right:7px}.panel-header a,.panel-header span{font-size:9px;color:#b99cff;text-decoration:none;font-weight:800;letter-spacing:.5px}.task-row{display:flex;align-items:center;justify-content:space-between;gap:15px;padding:13px 0;border-bottom:1px solid #ffffff0b}.task-row:last-child{border-bottom:0}.task-name{font-size:11px;font-weight:650;margin-bottom:4px}.task-date{font-size:9px;color:var(--muted)}.task-status{font-size:9px;padding:6px 9px;border-radius:30px;background:#a78bfa18;color:#c5aaff;white-space:nowrap}.task-status.done{background:#54d6a018;color:#70dfae}.empty-state{text-align:center;padding:27px 10px;color:var(--muted)}.empty-state i{font-size:28px;color:#a78bfa;margin-bottom:13px}.empty-state h4{font-size:12px;color:white;margin-bottom:7px}.empty-state p{font-size:10px;line-height:1.7;max-width:340px;margin:auto}
.activity{display:flex;gap:12px;margin-bottom:18px}.activity:last-child{margin-bottom:0}.activity-icon{width:34px;height:34px;border-radius:11px;background:#a78bfa1c;color:#c4a8ff;display:grid;place-items:center;flex-shrink:0;font-size:12px}.activity strong{display:block;font-size:10px;margin:2px 0 4px}.activity small{font-size:9px;color:var(--muted)}
.progress-wrap{margin-top:22px;padding-top:18px;border-top:1px solid var(--line)}.progress-head{display:flex;justify-content:space-between;font-size:10px;margin-bottom:10px}.progress-head span:last-child{color:#c4a8ff;font-weight:800}.progress{height:7px;border-radius:20px;background:#ffffff12;overflow:hidden}.progress span{display:block;height:100%;border-radius:20px;background:linear-gradient(90deg,#7855d8,#c4a8ff);transition:width .5s}
.footer{text-align:center;color:#606b83;font-size:9px;padding:32px 0 8px}
html[data-theme="light"]{--bg:#f3f4fa;--card:#fff;--card2:#f7f8fc;--text:#171b2a;--muted:#69738a;--line:rgba(20,27,45,.1)}html[data-theme="light"] body{background:radial-gradient(ellipse at 82% -12%,rgba(124,92,231,.09),transparent 34%),var(--bg);color:var(--text)}html[data-theme="light"] .sidebar{background:#ffffffed}html[data-theme="light"] .stat-card,html[data-theme="light"] .panel{background:#fff}html[data-theme="light"] .empty-state h4{color:#20263a}
@media(max-width:1100px){.stats{grid-template-columns:repeat(2,1fr)}}
@media(max-width:800px){.sidebar{width:76px;padding:24px 10px}.brand{justify-content:center;padding:0}.brand h2,.nav-link span,.menu-label,.profile-mini div:last-child,.logout span{display:none}.nav-link{justify-content:center;padding:14px 5px}.nav-link i{font-size:16px}.logout{justify-content:center}.profile-mini{justify-content:center}.main{margin-left:76px;width:calc(100% - 76px);padding:25px 18px}.content-grid{grid-template-columns:1fr}}
@media(max-width:600px){.sidebar{position:relative;width:100%;height:auto;padding:13px 14px;display:block}.brand{justify-content:flex-start;margin:0 0 12px}.brand h2{display:block}.nav-link span{display:inline}.menu-label,.sidebar-bottom{display:none}.nav-link{display:inline-flex;padding:9px 10px;margin:0 3px 0 0;font-size:9px}.nav-link i{font-size:12px}.main{margin:0;width:100%;padding:22px 14px}.welcome{padding:25px 20px}.stats{gap:9px}.stat-card{padding:14px}.stat-card h3{font-size:23px}.topbar h2{font-size:18px}}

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

.quick-actions{display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:12px;margin-top:18px}.quick-actions a{display:flex;align-items:center;gap:12px;padding:16px 18px;background:var(--card);border:1px solid var(--line);border-radius:15px;color:var(--text);font-size:11px;font-weight:700;text-decoration:none;transition:.2s}.quick-actions a i:first-child{color:var(--accent)}.quick-actions a i:last-child{margin-left:auto;color:var(--muted)}.quick-actions a:hover{border-color:var(--accent);transform:translateY(-2px)}.overdue-card{border-color:rgba(231,185,104,.24)}
</style>
<link rel="stylesheet" href="agency-os.css?v=agency20261216">
</head>
<body>
<div class="layout">
<aside class="sidebar">
    <div class="brand"><div class="brand-icon"><i class="fa-solid fa-layer-group"></i></div><h2>Task<span>Flow</span></h2></div>
    <div class="menu-label">MENU KRYESORE</div>
    <a href="dashboard.php" class="nav-link active"><i class="fa-solid fa-house"></i><span>Dashboard</span></a>
    <a href="tasks.php" class="nav-link"><i class="fa-solid fa-list-check"></i><span>Detyrat</span></a>
    <?php if ($isAdmin): ?>
    <div class="menu-label" style="margin-top:25px">ADMINISTRIMI</div>
    <a href="users.php" class="nav-link"><i class="fa-solid fa-users"></i><span>Përdoruesit</span></a>
    <a href="reports.php" class="nav-link"><i class="fa-solid fa-chart-line"></i><span>Raportet</span></a>
    <?php endif; ?>
    <div class="menu-label" style="margin-top:25px">LLOGARIA</div>
    <a href="profile.php" class="nav-link"><i class="fa-solid fa-user-circle"></i><span>Profili im</span></a>
    <a href="settings.php" class="nav-link"><i class="fa-solid fa-gear"></i><span>Cilësimet</span></a>
    <div class="sidebar-bottom">
        <a href="logout.php" class="logout"><i class="fa-solid fa-right-from-bracket"></i><span>Dil nga llogaria</span></a>
        <div class="profile-mini"><div class="avatar"><?= h($initial) ?></div><div><strong><?= h($name) ?></strong><small><?= $isAdmin ? "Administrator" : "Punëtor" ?></small></div></div>
    </div>
</aside>

<main class="main">
    <header class="topbar">
        <div><small>Mirë se erdhe në hapësirën tënde</small><h2>Përmbledhja e panelit</h2></div>
        <div class="top-actions">
            <button class="icon-btn" type="button" title="Njoftimet" onclick="showToast('Nuk ka njoftime të reja.')"><i class="fa-regular fa-bell"></i></button>
            <button class="icon-btn" id="themeBtn" type="button" title="Ndrysho pamjen"><i class="fa-solid fa-moon"></i></button>
        </div>
    </header>

    <section class="welcome">
        <div class="welcome-tag"><i class="fa-solid fa-circle-check"></i>SISTEMI ËSHTË AKTIV</div>
        <h1>Mirë se erdhe, <?= h($name) ?>! ✨</h1>
        <p><?= $isAdmin ? "Mirë se erdhe në qendrën e kontrollit të TaskFlow. Menaxho ekipin, përdoruesit dhe detyrat nga një hapësirë e vetme." : "Kjo është hapësira jote personale. Ndiq detyrat, organizo prioritetet dhe qëndro gjithmonë në hap me punën tënde." ?></p>
    </section>

    <h3 class="section-title">Statistikat e <?= $isAdmin ? "sistemit" : "tua" ?></h3>
    <section class="stats">
        <article class="stat-card"><div class="stat-icon purple"><i class="fa-solid fa-list-check"></i></div><h3><?= $totalTasks ?></h3><p><?= $isAdmin ? "Detyra gjithsej" : "Detyrat e mia" ?></p></article>
        <article class="stat-card"><div class="stat-icon green"><i class="fa-solid fa-circle-check"></i></div><h3><?= $completedTasks ?></h3><p>Detyra të përfunduara</p></article>
        <article class="stat-card"><div class="stat-icon orange"><i class="fa-solid fa-hourglass-half"></i></div><h3><?= $pendingTasks ?></h3><p>Detyra në pritje</p></article>
        <article class="stat-card"><div class="stat-icon blue"><i class="fa-solid fa-users"></i></div><h3><?= $teamMembers ?></h3><p><?= $isAdmin ? "Anëtarë të ekipit" : "Llogaria ime" ?></p></article>
        <article class="stat-card overdue-card"><div class="stat-icon orange"><i class="fa-solid fa-calendar-xmark"></i></div><h3><?= $overdueTasks ?></h3><p>Detyra me afat të kaluar</p></article>
    </section>
    <section class="agency-analytics" aria-label="Analitika TaskFlow">
      <article class="agency-chart-panel">
        <div class="agency-panel-head"><div><span class="agency-eyebrow">PERFORMANCA</span><h3>Work progress overview</h3><p>Gjendja e detyrave në ekipin tënd</p></div><span class="agency-live"><i></i> LIVE DATA</span></div>
        <div class="agency-chart-legend"><span><i class="legend-gold"></i>Detyra të përfunduara</span><span><i class="legend-muted"></i>Detyra aktive</span></div>
        <svg class="agency-chart" viewBox="0 0 720 210" role="img" aria-label="Grafik i progresit të detyrave" preserveAspectRatio="none">
          <defs><linearGradient id="goldArea" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#d7b56d" stop-opacity=".24"/><stop offset="1" stop-color="#d7b56d" stop-opacity="0"/></linearGradient><filter id="goldGlow"><feGaussianBlur stdDeviation="3" result="blur"/><feMerge><feMergeNode in="blur"/><feMergeNode in="SourceGraphic"/></feMerge></filter></defs>
          <g stroke="rgba(215,181,109,.10)" stroke-width="1"><path d="M0 35H720M0 80H720M0 125H720M0 170H720"/></g>
          <path d="M0 165 C55 150 70 166 115 132 S190 148 235 104 S310 130 360 88 S430 108 475 74 S560 95 610 42 S680 61 720 20 L720 205 L0 205Z" fill="url(#goldArea)"/>
          <path d="M0 165 C55 150 70 166 115 132 S190 148 235 104 S310 130 360 88 S430 108 475 74 S560 95 610 42 S680 61 720 20" fill="none" stroke="#d7b56d" stroke-width="3" filter="url(#goldGlow)"/>
          <path d="M0 180 C70 170 80 120 145 154 S220 176 285 140 S360 162 425 128 S500 150 565 112 S650 130 720 95" fill="none" stroke="#8c8b80" stroke-width="2" stroke-dasharray="5 6"/>
          <circle cx="610" cy="42" r="5" fill="#f1d99b" stroke="#d7b56d" stroke-width="4"/>
        </svg><div class="agency-chart-labels"><span>Java</span><span>Shk</span><span>Mar</span><span>Prill</span><span>Maj</span><span>Qer</span><span>Korr</span></div>
      </article>
      <article class="agency-score-panel"><div class="agency-panel-head"><div><span class="agency-eyebrow">TEAM HEALTH</span><h3>Completion score</h3></div><i class="fa-solid fa-arrow-up-right-from-square agency-small-icon"></i></div>
        <div class="agency-ring-wrap"><div class="agency-ring" style="--rate:<?= $completionRate ?>"><div><strong><?= $completionRate ?><small>%</small></strong><span>Completed</span></div></div></div>
        <div class="agency-score-foot"><span><i class="score-dot"></i> Të përfunduara <b><?= $completedTasks ?></b></span><span><i class="score-dot dim"></i> Në pritje <b><?= $pendingTasks ?></b></span></div>
        <div class="agency-score-caption">Progresi llogaritet nga detyrat e regjistruara në sistem.</div>
      </article>
    </section>

    <section class="quick-actions" aria-label="Veprime të shpejta">
        <a href="tasks.php"><i class="fa-solid fa-plus"></i><span>Krijo / menaxho detyra</span><i class="fa-solid fa-arrow-right"></i></a>
        <?php if ($isAdmin): ?><a href="users.php"><i class="fa-solid fa-user-plus"></i><span>Menaxho ekipin</span><i class="fa-solid fa-arrow-right"></i></a><?php endif; ?>
        <a href="reports.php"><i class="fa-solid fa-chart-column"></i><span>Shiko raportet</span><i class="fa-solid fa-arrow-right"></i></a>
    </section>

    <div class="content-grid">
        <section class="panel">
            <div class="panel-header"><h3><i class="fa-solid fa-list-check"></i>Detyrat e fundit</h3><a href="tasks.php">SHIKO TË GJITHA&nbsp; →</a></div>
            <?php if ($recentTasks): ?>
                <?php foreach ($recentTasks as $task): ?>
                    <?php $status = strtolower((string)($task["task_status"] ?? "")); $done = in_array($status, ["completed","complete","done","finished","përfunduar","perfunduar"], true); ?>
                    <div class="task-row">
                        <div><div class="task-name"><?= h($task["task_title"] ?? "Detyrë pa titull") ?></div><div class="task-date"><?= !empty($task["task_date"]) ? h(date("d.m.Y", strtotime((string)$task["task_date"]))) : "Pa datë të caktuar" ?></div></div>
                        <span class="task-status <?= $done ? "done" : "" ?>"><?= $done ? "Përfunduar" : h($task["task_status"] ?? "Në proces") ?></span>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state"><i class="fa-solid fa-clipboard-list"></i><h4>Gati për të filluar?</h4><p><?= h($taskMessage) ?></p></div>
            <?php endif; ?>
        </section>

        <section class="panel">
            <div class="panel-header"><h3><i class="fa-solid fa-chart-simple"></i>Progresi yt</h3><span>LIVE</span></div>
            <div class="activity"><div class="activity-icon"><i class="fa-solid fa-user-check"></i></div><div><strong>Sesioni është aktiv</strong><small>Je kyçur me sukses në TaskFlow.</small></div></div>
            <div class="activity"><div class="activity-icon"><i class="fa-solid fa-shield-halved"></i></div><div><strong>Siguria e llogarisë</strong><small>Qasja jote është e verifikuar.</small></div></div>
            <div class="activity"><div class="activity-icon"><i class="fa-solid fa-user"></i></div><div><strong>Roli yt</strong><small><?= $isAdmin ? "Administrator me privilegje menaxhimi." : "Punëtor me qasje në detyrat personale." ?></small></div></div>
            <div class="progress-wrap"><div class="progress-head"><span>Detyrat e përfunduara</span><span><?= $completionRate ?>%</span></div><div class="progress"><span style="width:<?= $completionRate ?>%"></span></div></div>
        </section>
    </div>
    <footer class="footer">© <?= date("Y") ?> TaskFlow. Të gjitha të drejtat e rezervuara.</footer>
</main>
</div>
<div id="toast" role="status" style="position:fixed;right:22px;bottom:22px;padding:13px 17px;border:1px solid #a78bfa44;border-radius:13px;background:#171c2d;color:#fff;font-size:11px;box-shadow:0 15px 40px #0005;opacity:0;transform:translateY(10px);pointer-events:none;transition:.25s;z-index:99"></div>
<script>
(() => {
 const root=document.documentElement,btn=document.getElementById("themeBtn"),toast=document.getElementById("toast");
 if(localStorage.getItem("taskflow_theme")==="light") root.dataset.theme="light";
 function icon(){btn.innerHTML=root.dataset.theme==="light"?'<i class="fa-solid fa-sun"></i>':'<i class="fa-solid fa-moon"></i>'}
 icon();
 btn.addEventListener("click",()=>{root.dataset.theme=root.dataset.theme==="light"?"dark":"light";localStorage.setItem("taskflow_theme",root.dataset.theme);icon()});
 window.showToast=(message)=>{toast.textContent=message;toast.style.opacity="1";toast.style.transform="translateY(0)";setTimeout(()=>{toast.style.opacity="0";toast.style.transform="translateY(10px)"},2600)};
})();
</script>
</body>
</html>
