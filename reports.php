
<?php
session_start();
require_once __DIR__ . "/db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: index.php");
    exit;
}

if (($_SESSION["role"] ?? "") !== "admin") {
    header("Location: dashboard.php");
    exit;
}

function e($value) {
    return htmlspecialchars((string)($value ?? ""), ENT_QUOTES, "UTF-8");
}

try {
    // Statistikat kryesore
    $taskStats = $pdo->query("
        SELECT
            COUNT(*) AS total,
            COALESCE(SUM(status = 'pending'), 0) AS pending,
            COALESCE(SUM(status = 'in_progress'), 0) AS in_progress,
            COALESCE(SUM(status = 'completed'), 0) AS completed,
            COALESCE(SUM(priority = 'high'), 0) AS priority_high,
            COALESCE(SUM(priority = 'medium'), 0) AS priority_medium,
            COALESCE(SUM(priority = 'low'), 0) AS priority_low,
            COALESCE(SUM(
                due_date IS NOT NULL
                AND due_date < CURDATE()
                AND status != 'completed'
            ), 0) AS overdue
        FROM tasks
    ")->fetch(PDO::FETCH_ASSOC);

    // Statistikat e përdoruesve
    $userStats = $pdo->query("
        SELECT
            COUNT(*) AS total,
            COALESCE(SUM(role = 'admin'), 0) AS admins,
            COALESCE(SUM(role = 'worker'), 0) AS workers
        FROM users
    ")->fetch(PDO::FETCH_ASSOC);

    // Performanca e punëtorëve
    $workers = $pdo->query("
        SELECT
            u.id,
            u.full_name,
            u.email,
            COUNT(t.id) AS total_tasks,
            COALESCE(SUM(t.status = 'completed'), 0) AS completed_tasks,
            COALESCE(SUM(t.status = 'pending'), 0) AS pending_tasks,
            COALESCE(SUM(t.status = 'in_progress'), 0) AS active_tasks
        FROM users u
        LEFT JOIN tasks t ON t.assigned_to = u.id
        WHERE u.role = 'worker'
        GROUP BY u.id, u.full_name, u.email
        ORDER BY completed_tasks DESC
    ")->fetchAll(PDO::FETCH_ASSOC);

    // Detyrat e fundit
    $recentTasks = $pdo->query("
        SELECT
            t.id,
            t.title,
            t.status,
            t.priority,
            t.due_date,
            t.created_at,
            u.full_name AS worker_name
        FROM tasks t
        LEFT JOIN users u ON u.id = t.assigned_to
        ORDER BY t.created_at DESC, t.id DESC
        LIMIT 8
    ")->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $ex) {
    error_log("Reports SQL error: " . $ex->getMessage());

    die(
        "<div style='background:#101827;color:white;padding:30px;
        margin:30px;border-radius:15px;font-family:Arial'>
        <h2>Gabim në raportet e TaskFlow</h2>
        <p>" . e($ex->getMessage()) . "</p>
        <p>Kontrollo databazën dhe kolonat e tabelave.</p>
        </div>"
    );
}

$total = (int)$taskStats["total"];
$completed = (int)$taskStats["completed"];

$completionRate = $total > 0
    ? round(($completed / $total) * 100)
    : 0;

$fullName = $_SESSION["full_name"] ?? "Administrator";
$initial = strtoupper(substr($fullName, 0, 1));
?>

<!DOCTYPE html>
<html lang="sq">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#080b10">

<title>Raportet | TaskFlow</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<style>

:root{--bg:#080b10;--sidebar:#0d1118;--card:#111821;--card2:#151f29;--border:rgba(226,190,120,.14);--text:#f5f1e8;--muted:#9299a5;--gold:#d8b878;--gold2:#f0d8a6;--green:#56d6a0;--orange:#e8b66e;--red:#ff7c88}
*{margin:0;padding:0;box-sizing:border-box}
body{font-family:Inter,system-ui,sans-serif;background:radial-gradient(ellipse at 80% -15%,rgba(216,184,120,.08),transparent 34%),var(--bg);color:var(--text);min-height:100vh}
.sidebar{position:fixed;inset:0 auto 0 0;width:255px;height:100vh;background:linear-gradient(180deg,#101720,#0b1017);border-right:1px solid var(--border);padding:27px 17px;display:flex;flex-direction:column;z-index:10}
.logo{display:flex;align-items:center;gap:12px;padding:0 10px;margin-bottom:43px}
.logo-icon{width:43px;height:43px;border-radius:14px;display:grid;place-items:center;background:linear-gradient(145deg,#e7cd98,#a98042);color:#17130d;font-size:18px;box-shadow:0 8px 25px rgba(216,184,120,.17)}
.logo h2{font-size:21px;font-weight:800;letter-spacing:-1px;color:#f7f2e8}.logo h2 span{color:var(--gold)}
.nav-label{color:#727c88;font-size:9px;font-weight:800;letter-spacing:1.7px;padding:0 12px;margin-bottom:13px}
.nav-links{display:flex;flex-direction:column;gap:7px}
.nav-links a{color:var(--muted);text-decoration:none;padding:13px;border:1px solid transparent;border-radius:11px;display:flex;align-items:center;gap:13px;font-size:12px;font-weight:600;transition:.22s}
.nav-links a i{width:20px;text-align:center;color:#89919d}
.nav-links a:hover,.nav-links a.active{background:rgba(216,184,120,.09);border-color:rgba(216,184,120,.12);color:var(--gold2)}
.nav-links a.active i,.nav-links a:hover i{color:var(--gold)}
.sidebar-bottom{margin-top:auto;border-top:1px solid var(--border);padding-top:20px}
.user-box{display:flex;align-items:center;gap:11px;padding:0 7px}
.avatar{width:40px;height:40px;border-radius:13px;background:linear-gradient(145deg,#e7cd98,#a98042);color:#17130d;display:grid;place-items:center;font-weight:800}
.user-info strong{display:block;font-size:11px}.user-info small{color:var(--muted);font-size:9px}
.main{margin-left:255px;padding:35px clamp(18px,3vw,44px);max-width:1750px}
.topbar{display:flex;align-items:center;justify-content:space-between;gap:20px;margin-bottom:30px}
.topbar h1{font-size:clamp(24px,2.2vw,31px);letter-spacing:-1.2px;font-weight:800}
.topbar p{color:var(--muted);font-size:11px;margin-top:8px}
.actions{display:flex;gap:9px;flex-wrap:wrap}
.btn{display:inline-flex;align-items:center;gap:9px;padding:11px 15px;background:linear-gradient(145deg,#17212b,#111821);border:1px solid var(--border);border-radius:10px;color:#eee9df;font-family:inherit;font-size:10px;font-weight:750;text-decoration:none;cursor:pointer;transition:.22s}
.btn:hover{border-color:var(--gold);transform:translateY(-2px);color:var(--gold2)}
.btn.primary{background:linear-gradient(110deg,#e6cc98,#b38b50);border-color:#c8a66b;color:#19150e}
.stats{display:grid;grid-template-columns:repeat(4,1fr);gap:15px;margin-bottom:19px}
.stat{position:relative;overflow:hidden;background:linear-gradient(145deg,#151f29,#101720);border:1px solid var(--border);border-radius:16px;padding:20px;transition:.22s}
.stat:after{content:"";position:absolute;width:100px;height:100px;border-radius:50%;right:-48px;top:-55px;border:1px solid rgba(216,184,120,.08);box-shadow:0 0 0 14px rgba(216,184,120,.018)}
.stat:hover{transform:translateY(-3px);border-color:rgba(216,184,120,.32)}
.stat-head{display:flex;align-items:center;justify-content:space-between;margin-bottom:18px}
.stat-icon{width:40px;height:40px;border-radius:12px;display:grid;place-items:center;font-size:15px}
.purple{background:rgba(216,184,120,.12);color:var(--gold)}.green{background:rgba(86,214,160,.12);color:var(--green)}.orange{background:rgba(232,182,110,.12);color:var(--orange)}.red{background:rgba(255,124,136,.12);color:var(--red)}
.stat small{color:var(--muted);font-size:10px;font-weight:650}.stat h2{font-size:30px;letter-spacing:-1px;margin-bottom:6px}.stat p{color:var(--muted);font-size:10px}
.grid{display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:18px}
.panel{background:linear-gradient(145deg,#141d27,#101720);border:1px solid var(--border);border-radius:16px;padding:21px;min-width:0;box-shadow:0 14px 35px rgba(0,0,0,.1)}
.panel-header{display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:20px}
.panel-header h3{font-size:13px;font-weight:750}.panel-header p{color:var(--muted);font-size:10px;margin-top:6px}.panel-header>i{color:var(--gold);font-size:17px}
.chart-box{height:240px;position:relative}
.progress-content{display:flex;align-items:center;gap:25px;min-height:145px}
.progress-circle{width:125px;height:125px;flex-shrink:0;border-radius:50%;display:grid;place-items:center;background:conic-gradient(var(--gold) <?= $completionRate ?>%,#2b3540 <?= $completionRate ?>%)}
.progress-inner{width:98px;height:98px;border-radius:50%;background:#131c26;display:grid;place-items:center;text-align:center}
.progress-inner strong{display:block;font-size:23px}.progress-inner small{color:var(--muted);font-size:9px}
.progress-info h2{font-size:22px;margin-bottom:8px;color:var(--gold2)}.progress-info p{color:var(--muted);font-size:11px;line-height:1.7}
.user-stats{display:flex;flex-direction:column;gap:16px;margin-top:19px}
.user-stat{display:flex;align-items:center;justify-content:space-between;font-size:11px}.user-stat span{display:flex;align-items:center;gap:10px;color:var(--muted)}
.dot{width:9px;height:9px;border-radius:50%}
.table-panel{margin-bottom:18px}.table-wrap{width:100%;overflow-x:auto}
table{width:100%;border-collapse:collapse;min-width:640px}
th{text-align:left;color:#818b97;font-size:9px;text-transform:uppercase;letter-spacing:.9px;padding:13px 11px;border-bottom:1px solid var(--border)}
td{padding:14px 11px;border-bottom:1px solid rgba(255,255,255,.045);font-size:10px;color:#e0ded8}
tr:last-child td{border-bottom:0}tbody tr:hover{background:rgba(216,184,120,.025)}
.worker-name{font-weight:750}.worker-email{color:var(--muted);font-size:9px;margin-top:5px}
.badge{display:inline-flex;align-items:center;padding:6px 9px;border-radius:7px;font-size:9px;font-weight:750}
.completed{background:rgba(86,214,160,.11);color:var(--green)}.pending{background:rgba(232,182,110,.11);color:var(--orange)}.progress{background:rgba(216,184,120,.12);color:var(--gold2)}
.high{color:var(--red)}.medium{color:var(--orange)}.low{color:var(--green)}
.empty{text-align:center;padding:32px;color:var(--muted)}
.footer{text-align:center;padding:20px;color:#6e7884;font-size:9px}
@media(max-width:1100px){.stats{grid-template-columns:repeat(2,1fr)}}
@media(max-width:850px){.sidebar{width:72px;padding:22px 9px}.logo{justify-content:center;padding:0}.logo h2,.nav-label,.nav-links a span,.user-info{display:none}.nav-links a{justify-content:center;padding:14px 5px}.user-box{justify-content:center;padding:0}.main{margin-left:72px;padding:25px 18px}}
@media(max-width:600px){.grid{grid-template-columns:1fr}.stats{gap:10px}.stat{padding:15px}.stat h2{font-size:24px}.topbar{align-items:flex-start;flex-direction:column}.topbar h1{font-size:23px}.main{padding:22px 12px}.progress-content{gap:17px}.progress-circle{width:105px;height:105px}.progress-inner{width:83px;height:83px}}
@media print{.sidebar,.actions{display:none!important}.main{margin:0;padding:15px}body{background:white;color:black}.panel,.stat{background:white;color:black;border:1px solid #ddd;break-inside:avoid}td,.progress-info p{color:#333}}

</style>
<link rel="stylesheet" href="agency-os.css?v=agency20261216">
</head>

<body>

<aside class="sidebar">

    <div class="logo">
        <div class="logo-icon">
            <i class="fa-solid fa-layer-group"></i>
        </div>
        <h2>Task<span>Flow</span></h2>
    </div>

    <div class="nav-label">MENU KRYESORE</div>

    <nav class="nav-links">
        <a href="dashboard.php">
            <i class="fa-solid fa-house"></i>
            <span>Dashboard</span>
        </a>

        <a href="tasks.php">
            <i class="fa-solid fa-list-check"></i>
            <span>Detyrat</span>
        </a>

        <a href="users.php">
            <i class="fa-solid fa-users"></i>
            <span>Përdoruesit</span>
        </a>

        <a href="reports.php" class="active">
            <i class="fa-solid fa-chart-pie"></i>
            <span>Raportet</span>
        </a>

        <a href="profile.php">
            <i class="fa-solid fa-user"></i>
            <span>Profili</span>
        </a>

        <a href="settings.php">
            <i class="fa-solid fa-gear"></i>
            <span>Cilësimet</span>
        </a>

        <a href="logout.php">
            <i class="fa-solid fa-right-from-bracket"></i>
            <span>Dil nga llogaria</span>
        </a>
    </nav>

    <div class="sidebar-bottom">
        <div class="user-box">
            <div class="avatar"><?= e($initial) ?></div>
            <div class="user-info">
                <strong><?= e($fullName) ?></strong>
                <small>Administrator</small>
            </div>
        </div>
    </div>

</aside>


<main class="main">

    <header class="topbar">
        <div>
            <h1>Raportet & Analizat</h1>
            <p>Mirë se erdhe, <?= e($fullName) ?>. Ja gjendja e sistemit tënd.</p>
        </div>

        <div class="actions">
            <button class="btn" type="button" onclick="exportReportsCsv()">
                <i class="fa-solid fa-file-csv"></i>
                Eksporto CSV
            </button>
            <button class="btn primary" type="button" onclick="window.print()">
                <i class="fa-solid fa-print"></i>
                Printo raportin
            </button>
        </div>
    </header>


    <!-- STATISTIKAT -->

    <section class="stats">

        <div class="stat">
            <div class="stat-head">
                <small>Gjithsej detyra</small>
                <div class="stat-icon purple">
                    <i class="fa-solid fa-list-check"></i>
                </div>
            </div>
            <h2><?= (int)$taskStats["total"] ?></h2>
            <p>Të gjitha detyrat në sistem</p>
        </div>

        <div class="stat">
            <div class="stat-head">
                <small>Të përfunduara</small>
                <div class="stat-icon green">
                    <i class="fa-solid fa-circle-check"></i>
                </div>
            </div>
            <h2><?= (int)$taskStats["completed"] ?></h2>
            <p>Detyrat e përfunduara</p>
        </div>

        <div class="stat">
            <div class="stat-head">
                <small>Në proces</small>
                <div class="stat-icon orange">
                    <i class="fa-solid fa-spinner"></i>
                </div>
            </div>
            <h2><?= (int)$taskStats["in_progress"] ?></h2>
            <p>Detyrat aktive</p>
        </div>

        <div class="stat">
            <div class="stat-head">
                <small>Me vonesë</small>
                <div class="stat-icon red">
                    <i class="fa-solid fa-clock"></i>
                </div>
            </div>
            <h2><?= (int)$taskStats["overdue"] ?></h2>
            <p>Detyra jashtë afatit</p>
        </div>

    </section>


    <!-- GRAFIKËT -->

    <section class="grid">

        <div class="panel">
            <div class="panel-header">
                <div>
                    <h3>Statusi i detyrave</h3>
                    <p>Shpërndarja e detyrave sipas statusit</p>
                </div>
                <i class="fa-solid fa-chart-pie"></i>
            </div>

            <div class="chart-box">
                <canvas id="statusChart"></canvas>
            </div>
        </div>

        <div class="panel">
            <div class="panel-header">
                <div>
                    <h3>Prioritetet e detyrave</h3>
                    <p>Detyrat sipas rëndësisë</p>
                </div>
                <i class="fa-solid fa-chart-column"></i>
            </div>

            <div class="chart-box">
                <canvas id="priorityChart"></canvas>
            </div>
        </div>

    </section>


    <!-- PROGRESI DHE PERDORUESIT -->

    <section class="grid">

        <div class="panel">
            <div class="panel-header">
                <div>
                    <h3>Progresi i përgjithshëm</h3>
                    <p>Përqindja e detyrave të përfunduara</p>
                </div>
            </div>

            <div class="progress-content">
                <div class="progress-circle">
                    <div class="progress-inner">
                        <div>
                            <strong><?= $completionRate ?>%</strong>
                            <small>Përfunduar</small>
                        </div>
                    </div>
                </div>

                <div class="progress-info">
                    <h2><?= $completionRate ?>%</h2>
                    <p>
                        <?= (int)$taskStats["completed"] ?>
                        nga <?= $total ?> detyra janë përfunduar.
                    </p>
                </div>
            </div>
        </div>


        <div class="panel">
            <div class="panel-header">
                <div>
                    <h3>Përdoruesit e sistemit</h3>
                    <p>Përmbledhja e anëtarëve</p>
                </div>
                <i class="fa-solid fa-users"></i>
            </div>

            <div class="user-stats">

                <div class="user-stat">
                    <span>
                        <i class="dot" style="background:#7775ff"></i>
                        Administratorë
                    </span>
                    <strong><?= (int)$userStats["admins"] ?></strong>
                </div>

                <div class="user-stat">
                    <span>
                        <i class="dot" style="background:#35d49a"></i>
                        Punëtorë
                    </span>
                    <strong><?= (int)$userStats["workers"] ?></strong>
                </div>

                <div class="user-stat">
                    <span>
                        <i class="dot" style="background:#ffad5c"></i>
                        Gjithsej përdorues
                    </span>
                    <strong><?= (int)$userStats["total"] ?></strong>
                </div>

            </div>
        </div>

    </section>


    <!-- PERFORMANCA E PUNETOREVE -->

    <section class="panel table-panel">

        <div class="panel-header">
            <div>
                <h3>Performanca e punëtorëve</h3>
                <p>Analiza e detyrave për secilin punëtor</p>
            </div>
            <i class="fa-solid fa-users-gear"></i>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Punëtori</th>
                        <th>Gjithsej</th>
                        <th>Përfunduar</th>
                        <th>Në proces</th>
                        <th>Në pritje</th>
                        <th>Performanca</th>
                    </tr>
                </thead>

                <tbody>
                <?php if (count($workers) > 0): ?>

                    <?php foreach ($workers as $worker): ?>

                        <?php
                        $workerTotal = (int)$worker["total_tasks"];
                        $workerCompleted = (int)$worker["completed_tasks"];

                        $rate = $workerTotal > 0
                            ? round(($workerCompleted / $workerTotal) * 100)
                            : 0;
                        ?>

                        <tr>
                            <td>
                                <div class="worker-name"><?= e($worker["full_name"]) ?></div>
                                <div class="worker-email"><?= e($worker["email"]) ?></div>
                            </td>

                            <td><?= $workerTotal ?></td>

                            <td>
                                <span class="badge completed">
                                    <?= $workerCompleted ?>
                                </span>
                            </td>

                            <td><?= (int)$worker["active_tasks"] ?></td>

                            <td><?= (int)$worker["pending_tasks"] ?></td>

                            <td><strong><?= $rate ?>%</strong></td>
                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>
                    <tr>
                        <td colspan="6" class="empty">
                            Nuk ka punëtorë të regjistruar.
                        </td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

    </section>


    <!-- DETYRAT E FUNDIT -->

    <section class="panel table-panel">

        <div class="panel-header">
            <div>
                <h3>Detyrat e fundit</h3>
                <p>Aktivitetet më të fundit në TaskFlow</p>
            </div>

            <a href="tasks.php" class="btn">
                Shiko detyrat
                <i class="fa-solid fa-arrow-right"></i>
            </a>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Detyra</th>
                        <th>Punëtori</th>
                        <th>Statusi</th>
                        <th>Prioriteti</th>
                        <th>Afati</th>
                    </tr>
                </thead>

                <tbody>
                <?php if (count($recentTasks) > 0): ?>

                    <?php foreach ($recentTasks as $task): ?>

                        <?php
                        $status = $task["status"] ?? "pending";

                        $statusClass = "pending";
                        $statusLabel = "Në pritje";

                        if ($status === "completed") {
                            $statusClass = "completed";
                            $statusLabel = "Përfunduar";
                        } elseif ($status === "in_progress") {
                            $statusClass = "progress";
                            $statusLabel = "Në proces";
                        }

                        $priority = $task["priority"] ?? "medium";
                        $priorityClass = in_array($priority, ["high", "medium", "low"], true)
                            ? $priority
                            : "medium";

                        $priorityLabel = [
                            "high" => "I lartë",
                            "medium" => "Mesatar",
                            "low" => "I ulët"
                        ][$priorityClass];
                        ?>

                        <tr>
                            <td><strong><?= e($task["title"]) ?></strong></td>

                            <td><?= e($task["worker_name"] ?? "Pa caktuar") ?></td>

                            <td>
                                <span class="badge <?= $statusClass ?>">
                                    <?= e($statusLabel) ?>
                                </span>
                            </td>

                            <td>
                                <strong class="<?= $priorityClass ?>">
                                    <?= e($priorityLabel) ?>
                                </strong>
                            </td>

                            <td>
                                <?php if (!empty($task["due_date"])): ?>
                                    <?= e(date("d.m.Y", strtotime($task["due_date"]))) ?>
                                <?php else: ?>
                                    Pa afat
                                <?php endif; ?>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>
                    <tr>
                        <td colspan="5" class="empty">
                            Nuk ka ende detyra në sistem.
                        </td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

    </section>

    <footer class="footer">
        © <?= date("Y") ?> TaskFlow. Të gjitha të drejtat e rezervuara.
    </footer>

</main>


<script>
const chartText = "#aab1bb";
const chartGrid = "rgba(255,255,255,.07)";

function exportReportsCsv() {
    const tables = [...document.querySelectorAll(".table-panel table")];
    if (!tables.length) return;
    const rows = [];
    tables.forEach((table, index) => {
        if (index) rows.push([]);
        table.querySelectorAll("tr").forEach(row => {
            rows.push([...row.querySelectorAll("th,td")].map(cell =>
                '"' + cell.innerText.replace(/\\s+/g, " ").trim().replace(/"/g, '""') + '"'
            ));
        });
    });
    const csv = "\\uFEFF" + rows.map(row => row.join(",")).join("\\r\\n");
    const blob = new Blob([csv], { type: "text/csv;charset=utf-8;" });
    const url = URL.createObjectURL(blob);
    const link = document.createElement("a");
    link.href = url;
    link.download = "taskflow-raportet-" + new Date().toISOString().slice(0,10) + ".csv";
    document.body.appendChild(link);
    link.click();
    link.remove();
    URL.revokeObjectURL(url);
}

// Statusi i detyrave
new Chart(document.getElementById("statusChart"), {
    type: "doughnut",
    data: {
        labels: ["Përfunduar", "Në proces", "Në pritje"],
        datasets: [{
            data: [
                <?= (int)$taskStats["completed"] ?>,
                <?= (int)$taskStats["in_progress"] ?>,
                <?= (int)$taskStats["pending"] ?>
            ],
            backgroundColor: ["#56d6a0", "#d8b878", "#e8b66e"],
            borderWidth: 0,
            hoverOffset: 8
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        cutout: "72%",
        plugins: {
            legend: {
                position: "bottom",
                labels: {
                    color: chartText,
                    padding: 20,
                    usePointStyle: true,
                    font: { family: "Inter", size: 11 }
                }
            }
        }
    }
});

// Prioritetet
new Chart(document.getElementById("priorityChart"), {
    type: "bar",
    data: {
        labels: ["I lartë", "Mesatar", "I ulët"],
        datasets: [{
            data: [
                <?= (int)$taskStats["priority_high"] ?>,
                <?= (int)$taskStats["priority_medium"] ?>,
                <?= (int)$taskStats["priority_low"] ?>
            ],
            backgroundColor: ["#ff7c88", "#e8b66e", "#56d6a0"],
            borderRadius: 8,
            maxBarThickness: 55
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { display: false }
        },
        scales: {
            x: {
                ticks: { color: chartText },
                grid: { display: false }
            },
            y: {
                beginAtZero: true,
                ticks: {
                    color: chartText,
                    precision: 0
                },
                grid: { color: chartGrid }
            }
        }
    }
});
</script>

</body>
</html>
