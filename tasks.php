
<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
require_once __DIR__ . "/db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: index.php");
    exit;
}

$userId = (int) $_SESSION["user_id"];
$name = $_SESSION["full_name"] ?? "Përdorues";
$role = $_SESSION["role"] ?? "worker";
$isAdmin = ($role === "admin");
$initial = strtoupper(substr($name, 0, 1));

if (!isset($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

function redirectWithMessage($message) {
    header("Location: tasks.php?message=" . urlencode($message));
    exit;
}

$successMessage = $_GET["message"] ?? "";
$errorMessage = "";

/* STATUS DHE PRIORITETET */
$statuses = [
    "pending",
    "in_progress",
    "completed"
];

$priorities = [
    "low",
    "medium",
    "high"
];

/* PËRDORUESIT PËR ADMIN */
$users = [];

if ($isAdmin) {
    $stmt = $pdo->query(
        "SELECT id, full_name, email FROM users ORDER BY full_name ASC"
    );
    $users = $stmt->fetchAll();
}

/* VEPRIMET POST */
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["csrf_token"] ?? "";

    if (!hash_equals($_SESSION["csrf_token"], $token)) {
        $errorMessage = "Kërkesa nuk është valide. Rifresko faqen.";
    } else {

        $action = $_POST["action"] ?? "";

        try {

            /* SHTO DETYRË */
            if ($action === "add" && $isAdmin) {

                $title = trim($_POST["title"] ?? "");
                $description = trim($_POST["description"] ?? "");
                $assignedTo = (int)($_POST["assigned_to"] ?? 0);
                $priority = $_POST["priority"] ?? "medium";
                $dueDate = $_POST["due_date"] ?? "";

                if ($title === "") {
                    throw new Exception("Titulli i detyrës është i detyrueshëm.");
                }

                if (strlen($title) > 200) {
                    throw new Exception("Titulli nuk mund të ketë më shumë se 200 karaktere.");
                }

                if (!in_array($priority, $priorities, true)) {
                    throw new Exception("Prioriteti nuk është valid.");
                }

                if ($assignedTo <= 0) {
                    throw new Exception("Zgjidh një përdorues për këtë detyrë.");
                }

                $checkUser = $pdo->prepare(
                    "SELECT id FROM users WHERE id = ?"
                );
                $checkUser->execute([$assignedTo]);

                if (!$checkUser->fetch()) {
                    throw new Exception("Përdoruesi i zgjedhur nuk ekziston.");
                }

                if ($dueDate !== "") {
                    $date = DateTime::createFromFormat("Y-m-d", $dueDate);

                    if (!$date || $date->format("Y-m-d") !== $dueDate) {
                        throw new Exception("Data nuk është valide.");
                    }
                } else {
                    $dueDate = null;
                }

                $stmt = $pdo->prepare("
                    INSERT INTO tasks
                    (title, description, assigned_to, created_by, priority, status, due_date)
                    VALUES (?, ?, ?, ?, ?, 'pending', ?)
                ");

                $stmt->execute([
                    $title,
                    $description,
                    $assignedTo,
                    $userId,
                    $priority,
                    $dueDate
                ]);

                redirectWithMessage("Detyra u shtua me sukses!");
            }

            /* NDRYSHO DETYRË - VETËM ADMIN */
            elseif ($action === "update" && $isAdmin) {

                $taskId = (int)($_POST["task_id"] ?? 0);
                $title = trim($_POST["title"] ?? "");
                $description = trim($_POST["description"] ?? "");
                $assignedTo = (int)($_POST["assigned_to"] ?? 0);
                $priority = $_POST["priority"] ?? "medium";
                $status = $_POST["status"] ?? "pending";
                $dueDate = $_POST["due_date"] ?? "";

                if ($taskId <= 0 || $title === "") {
                    throw new Exception("Të dhënat e detyrës nuk janë valide.");
                }

                if (strlen($title) > 200) {
                    throw new Exception("Titulli është shumë i gjatë.");
                }

                if (!in_array($priority, $priorities, true) ||
                    !in_array($status, $statuses, true)) {
                    throw new Exception("Prioriteti ose statusi nuk është valid.");
                }

                $checkUser = $pdo->prepare(
                    "SELECT id FROM users WHERE id = ?"
                );
                $checkUser->execute([$assignedTo]);

                if (!$checkUser->fetch()) {
                    throw new Exception("Përdoruesi nuk ekziston.");
                }

                if ($dueDate !== "") {
                    $date = DateTime::createFromFormat("Y-m-d", $dueDate);

                    if (!$date || $date->format("Y-m-d") !== $dueDate) {
                        throw new Exception("Data nuk është valide.");
                    }
                } else {
                    $dueDate = null;
                }

                $stmt = $pdo->prepare("
                    UPDATE tasks
                    SET title = ?,
                        description = ?,
                        assigned_to = ?,
                        priority = ?,
                        status = ?,
                        due_date = ?
                    WHERE id = ?
                ");

                $stmt->execute([
                    $title,
                    $description,
                    $assignedTo,
                    $priority,
                    $status,
                    $dueDate,
                    $taskId
                ]);

                redirectWithMessage("Detyra u përditësua me sukses!");
            }

            /* NDRYSHO STATUSIN - WORKER VETËM PËR DETYRAT E TIJ */
            elseif ($action === "change_status") {

                $taskId = (int)($_POST["task_id"] ?? 0);
                $status = $_POST["status"] ?? "";

                if (!in_array($status, $statuses, true)) {
                    throw new Exception("Statusi nuk është valid.");
                }

                if ($isAdmin) {
                    $stmt = $pdo->prepare(
                        "UPDATE tasks SET status = ? WHERE id = ?"
                    );
                    $stmt->execute([$status, $taskId]);
                } else {
                    $stmt = $pdo->prepare("
                        UPDATE tasks
                        SET status = ?
                        WHERE id = ? AND assigned_to = ?
                    ");
                    $stmt->execute([$status, $taskId, $userId]);
                }

                if ($stmt->rowCount() === 0) {
                    throw new Exception("Detyra nuk u gjet ose nuk ke leje ta ndryshosh.");
                }

                redirectWithMessage("Statusi u ndryshua me sukses!");
            }

            /* FSHI DETYRË - VETËM ADMIN */
            elseif ($action === "delete" && $isAdmin) {

                $taskId = (int)($_POST["task_id"] ?? 0);

                $stmt = $pdo->prepare(
                    "DELETE FROM tasks WHERE id = ?"
                );
                $stmt->execute([$taskId]);

                if ($stmt->rowCount() === 0) {
                    throw new Exception("Detyra nuk u gjet.");
                }

                redirectWithMessage("Detyra u fshi me sukses!");
            }

            else {
                throw new Exception("Nuk ke leje për këtë veprim.");
            }

        } catch (Exception $ex) {
            $errorMessage = $ex->getMessage();
        } catch (PDOException $ex) {
            error_log($ex->getMessage());
            $errorMessage = "Ndodhi një gabim gjatë ruajtjes në databazë.";
        }
    }
}

/* KËRKIMI DHE FILTRIMI */
$search = trim($_GET["search"] ?? "");
$filterStatus = $_GET["status"] ?? "";
$filterPriority = $_GET["priority"] ?? "";

$sql = "
    SELECT
        t.*,
        assigned.full_name AS assigned_name,
        creator.full_name AS creator_name
    FROM tasks t
    LEFT JOIN users assigned ON t.assigned_to = assigned.id
    LEFT JOIN users creator ON t.created_by = creator.id
";

$conditions = [];
$params = [];

if (!$isAdmin) {
    $conditions[] = "t.assigned_to = ?";
    $params[] = $userId;
}

if ($search !== "") {
    $conditions[] = "(t.title LIKE ? OR t.description LIKE ? OR assigned.full_name LIKE ?)";
    $like = "%" . $search . "%";
    array_push($params, $like, $like, $like);
}

if (in_array($filterStatus, $statuses, true)) {
    $conditions[] = "t.status = ?";
    $params[] = $filterStatus;
}

if (in_array($filterPriority, $priorities, true)) {
    $conditions[] = "t.priority = ?";
    $params[] = $filterPriority;
}

if ($conditions) {
    $sql .= " WHERE " . implode(" AND ", $conditions);
}

$sql .= " ORDER BY
    CASE t.status
        WHEN 'in_progress' THEN 1
        WHEN 'pending' THEN 2
        WHEN 'completed' THEN 3
    END,
    t.created_at DESC
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$tasks = $stmt->fetchAll();

/* STATISTIKAT */
$statsSql = "
    SELECT
        COUNT(*) AS total,
        SUM(status = 'pending') AS pending,
        SUM(status = 'in_progress') AS in_progress,
        SUM(status = 'completed') AS completed
    FROM tasks
";

if (!$isAdmin) {
    $statsSql .= " WHERE assigned_to = ?";
    $statsStmt = $pdo->prepare($statsSql);
    $statsStmt->execute([$userId]);
} else {
    $statsStmt = $pdo->query($statsSql);
}

$stats = $statsStmt->fetch();

$totalTasks = (int)($stats["total"] ?? 0);
$pendingTasks = (int)($stats["pending"] ?? 0);
$progressTasks = (int)($stats["in_progress"] ?? 0);
$completedTasks = (int)($stats["completed"] ?? 0);

/* DETYRA PËR EDITIM */
$editTask = null;

if ($isAdmin && isset($_GET["edit"])) {
    $editId = (int)$_GET["edit"];

    $editStmt = $pdo->prepare(
        "SELECT * FROM tasks WHERE id = ?"
    );
    $editStmt->execute([$editId]);
    $editTask = $editStmt->fetch();
}

function statusLabel($status) {
    return [
        "pending" => "Në pritje",
        "in_progress" => "Në progres",
        "completed" => "Përfunduar"
    ][$status] ?? $status;
}

function priorityLabel($priority) {
    return [
        "low" => "E ulët",
        "medium" => "Mesatare",
        "high" => "E lartë"
    ][$priority] ?? $priority;
}
?>

<!DOCTYPE html>
<html lang="sq">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>TaskFlow | Detyrat</title>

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

.page-heading {
    display:flex;
    justify-content:space-between;
    align-items:center;
    gap:15px;
    margin-bottom:25px;
    flex-wrap:wrap;
}

.page-heading h1 {
    font-size:29px;
    margin-bottom:9px;
}

.page-heading p {
    color:var(--muted);
    font-size:12px;
    line-height:1.6;
}

.primary-btn {
    display:inline-flex;
    align-items:center;
    justify-content:center;
    gap:9px;
    padding:13px 18px;
    border:0;
    border-radius:11px;
    background:linear-gradient(135deg,#7775ff,#9b78ff);
    color:white;
    font:700 12px Inter,sans-serif;
    cursor:pointer;
    text-decoration:none;
    transition:.2s;
}

.primary-btn:hover {
    transform:translateY(-2px);
    box-shadow:0 8px 25px #7775ff40;
}

.stats {
    display:grid;
    grid-template-columns:repeat(4,1fr);
    gap:15px;
    margin-bottom:25px;
}

.stat-card {
    background:var(--card);
    border:1px solid var(--border);
    border-radius:15px;
    padding:19px;
}

.stat-top {
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:17px;
}

.stat-icon {
    width:38px;
    height:38px;
    display:grid;
    place-items:center;
    border-radius:11px;
    background:#7775ff20;
    color:#a78bfa;
}

.stat-card small {
    display:block;
    color:var(--muted);
    font-size:11px;
    margin-bottom:7px;
}

.stat-card h2 {
    font-size:25px;
}

.toolbar {
    display:flex;
    gap:12px;
    flex-wrap:wrap;
    background:var(--card);
    border:1px solid var(--border);
    padding:15px;
    border-radius:15px;
    margin-bottom:20px;
}

.search-box {
    flex:1;
    min-width:200px;
    position:relative;
}

.search-box i {
    position:absolute;
    left:14px;
    top:50%;
    transform:translateY(-50%);
    color:var(--muted);
}

input,select,textarea {
    width:100%;
    background:var(--field);
    border:1px solid var(--border);
    border-radius:10px;
    padding:12px 13px;
    color:var(--text);
    outline:none;
    font:12px Inter,sans-serif;
    transition:.2s;
}

.search-box input {
    padding-left:40px;
}

input:focus,select:focus,textarea:focus {
    border-color:var(--accent);
    box-shadow:0 0 0 3px #7775ff20;
}

select option {
    background:var(--card);
    color:var(--text);
}

.filter-select {
    width:auto;
    min-width:145px;
}

.filter-btn {
    padding:11px 15px;
    border-radius:10px;
    border:1px solid var(--border);
    background:var(--field);
    color:var(--text);
    cursor:pointer;
    font:600 11px Inter,sans-serif;
}

.tasks-container {
    background:var(--card);
    border:1px solid var(--border);
    border-radius:16px;
    overflow:hidden;
}

.table-heading {
    display:flex;
    justify-content:space-between;
    align-items:center;
    padding:20px;
    border-bottom:1px solid var(--border);
}

.table-heading h3 {
    font-size:14px;
}

.table-heading span {
    font-size:11px;
    color:var(--muted);
}

.table-scroll {
    overflow-x:auto;
}

table {
    width:100%;
    border-collapse:collapse;
    min-width:750px;
}

th {
    padding:15px 18px;
    text-align:left;
    font-size:10px;
    color:var(--muted);
    letter-spacing:.7px;
    background:var(--field);
}

td {
    padding:16px 18px;
    border-top:1px solid var(--border);
    font-size:11px;
    vertical-align:middle;
}

.task-title {
    font-weight:700;
    font-size:12px;
    margin-bottom:5px;
}

.task-description {
    color:var(--muted);
    max-width:230px;
    overflow:hidden;
    text-overflow:ellipsis;
    white-space:nowrap;
}

.badge {
    display:inline-block;
    padding:7px 10px;
    border-radius:20px;
    font-size:10px;
    font-weight:700;
    white-space:nowrap;
}

.status-pending {
    color:#fbbf24;
    background:#fbbf2418;
}

.status-in_progress {
    color:#60a5fa;
    background:#60a5fa18;
}

.status-completed {
    color:#4ade80;
    background:#4ade8018;
}

.priority-low {
    color:#4ade80;
    background:#4ade8018;
}

.priority-medium {
    color:#fbbf24;
    background:#fbbf2418;
}

.priority-high {
    color:#fb7185;
    background:#fb718518;
}

.actions {
    display:flex;
    align-items:center;
    gap:7px;
}

.action-btn {
    width:32px;
    height:32px;
    display:grid;
    place-items:center;
    border:1px solid var(--border);
    border-radius:9px;
    background:var(--field);
    color:var(--muted);
    cursor:pointer;
    text-decoration:none;
    font-size:11px;
}

.action-btn:hover {
    color:var(--accent);
    border-color:var(--accent);
}

.action-btn.delete:hover {
    color:#fb7185;
    border-color:#fb7185;
}

.status-select {
    min-width:135px;
    padding:8px;
    font-size:10px;
}

.empty-state {
    text-align:center;
    padding:55px 20px;
}

.empty-state i {
    font-size:35px;
    color:var(--muted);
    margin-bottom:15px;
}

.empty-state h3 {
    font-size:15px;
    margin-bottom:8px;
}

.empty-state p {
    font-size:11px;
    color:var(--muted);
}

.alert {
    padding:14px 16px;
    border-radius:11px;
    font-size:12px;
    margin-bottom:18px;
}

.alert.success {
    background:#22c55e18;
    color:#4ade80;
    border:1px solid #22c55e35;
}

.alert.error {
    background:#fb718518;
    color:#fb7185;
    border:1px solid #fb718535;
}

.modal {
    display:none;
    position:fixed;
    inset:0;
    background:#000a;
    backdrop-filter:blur(7px);
    z-index:100;
    align-items:center;
    justify-content:center;
    padding:20px;
}

.modal.open {
    display:flex;
}

.modal-content {
    width:100%;
    max-width:530px;
    max-height:90vh;
    overflow-y:auto;
    background:var(--card);
    border:1px solid var(--border);
    border-radius:18px;
    padding:25px;
    animation:modalIn .25s ease;
}

@keyframes modalIn {
    from {opacity:0;transform:translateY(15px) scale(.98)}
    to {opacity:1;transform:translateY(0) scale(1)}
}

.modal-header {
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:22px;
}

.modal-header h3 {
    font-size:17px;
}

.close-modal {
    border:0;
    background:transparent;
    color:var(--muted);
    font-size:20px;
    cursor:pointer;
}

.form-group {
    margin-bottom:16px;
}

.form-group label {
    display:block;
    font-size:11px;
    font-weight:600;
    margin-bottom:8px;
}

textarea {
    min-height:90px;
    resize:vertical;
}

.form-grid {
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:13px;
}

.form-actions {
    display:flex;
    justify-content:flex-end;
    gap:10px;
    margin-top:20px;
}

.cancel-btn {
    border:1px solid var(--border);
    background:var(--field);
    color:var(--text);
    padding:12px 17px;
    border-radius:10px;
    cursor:pointer;
    font:600 11px Inter,sans-serif;
}

.delete-form {
    display:inline;
}

@media(max-width:1100px) {
    .stats {
        grid-template-columns:repeat(2,1fr);
    }
}

@media(max-width:900px) {
    .sidebar {
        width:210px;
    }

    .main {
        margin-left:210px;
        padding:25px;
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

    .stats {
        gap:10px;
    }

    .stat-card {
        padding:14px;
    }

    .stat-card h2 {
        font-size:21px;
    }

    .form-grid {
        grid-template-columns:1fr;
    }

    .filter-select {
        width:100%;
    }

    .toolbar {
        flex-direction:column;
    }
}

/* TASKFLOW LUXURY UI — responsive refinement */
:root{--accent:#8b7cff;--accent-2:#b49aff;--shadow:0 22px 70px rgba(0,0,0,.20)}
body{background:radial-gradient(ellipse at 78% -10%,rgba(125,105,255,.13),transparent 36%),var(--bg);letter-spacing:-.012em}
.sidebar{background:color-mix(in srgb,var(--sidebar) 92%,transparent);backdrop-filter:blur(22px);box-shadow:12px 0 45px rgba(0,0,0,.08)}
.brand-icon{box-shadow:0 10px 28px rgba(119,117,255,.28);border:1px solid rgba(255,255,255,.18)}
.nav-link{border:1px solid transparent;transition:background .22s,border-color .22s,transform .22s}
.nav-link:hover{transform:translateX(3px);border-color:var(--border)}
.nav-link.active{background:linear-gradient(110deg,rgba(119,117,255,.22),rgba(177,140,255,.08));border-color:rgba(139,124,255,.18)}
.main{width:calc(100% - 260px);padding:42px clamp(20px,3vw,52px);max-width:none}
.topbar{padding-bottom:22px;border-bottom:1px solid var(--border)}
.page-heading h1{font-size:clamp(27px,3vw,36px);letter-spacing:-1.4px}
.page-heading p{font-size:13px;max-width:650px}
.stat-card,.toolbar,.tasks-container,.modal-content{border:1px solid var(--border);box-shadow:var(--shadow);backdrop-filter:blur(16px)}
.stat-card{border-radius:18px;padding:22px;position:relative;overflow:hidden;transition:transform .25s,border-color .25s}
.stat-card:after{content:"";position:absolute;width:110px;height:110px;right:-45px;top:-55px;border-radius:50%;background:rgba(139,124,255,.08)}
.stat-card:hover{transform:translateY(-4px);border-color:rgba(139,124,255,.35)}
.stat-icon{width:43px;height:43px;border-radius:14px;background:linear-gradient(145deg,rgba(119,117,255,.22),rgba(177,140,255,.10));border:1px solid rgba(139,124,255,.18)}
.stat-card h2{font-size:29px;letter-spacing:-1px}
.toolbar{border-radius:17px;padding:17px;background:var(--card)}
input,select,textarea{min-height:44px;border-radius:12px}
textarea{resize:vertical}
input:focus,select:focus,textarea:focus{box-shadow:0 0 0 4px rgba(139,124,255,.13)}
.primary-btn{border-radius:12px;background:linear-gradient(120deg,#7668f4,#9b78ff);box-shadow:0 10px 25px rgba(119,117,255,.22)}
.primary-btn:hover{box-shadow:0 14px 32px rgba(119,117,255,.32)}
.tasks-container{border-radius:18px;overflow:hidden;background:var(--card)}
.table-heading{padding:21px 22px}
table{border-collapse:separate;border-spacing:0}
th{font-size:10px;letter-spacing:1px;text-transform:uppercase;color:var(--muted);background:rgba(127,127,160,.055)}
td,th{padding:16px 18px;border-bottom:1px solid var(--border)}
tbody tr{transition:background .2s}
tbody tr:hover{background:rgba(139,124,255,.055)}
.badge{border-radius:30px;padding:7px 11px;font-weight:700;letter-spacing:.01em}
.action-btn{width:36px;height:36px;border-radius:11px;border:1px solid var(--border);background:var(--field);transition:.2s}
.action-btn:hover{transform:translateY(-2px);border-color:var(--accent)}
.alert{border-radius:13px;padding:14px 16px}
.modal{backdrop-filter:blur(12px);background:rgba(3,7,18,.68)}
.modal-content{border-radius:22px;padding:26px;background:var(--card)}
.modal-header{padding-bottom:18px;border-bottom:1px solid var(--border);margin-bottom:20px}
.form-grid{gap:17px}
.form-group label{font-size:11px;font-weight:700;color:var(--muted);letter-spacing:.03em}
.form-actions{padding-top:20px;border-top:1px solid var(--border)}
.cancel-btn{border-radius:12px}
.empty-state{padding:55px 20px}
@media(max-width:900px){.main{width:calc(100% - 210px);padding:28px 22px}.stats{grid-template-columns:repeat(2,minmax(0,1fr))}}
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
 .stats{grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}
 .stat-card{padding:15px}
 .stat-card h2{font-size:23px}
 .toolbar{padding:12px}
 .table-scroll{overflow-x:auto}
 table{min-width:720px}
 .modal{padding:12px}
 .modal-content{width:min(100%,560px);max-height:92vh;overflow:auto;padding:20px}
}
@media(prefers-reduced-motion:reduce){*,*::before,*::after{scroll-behavior:auto!important;transition:none!important;animation:none!important}}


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

    <a href="tasks.php" class="nav-link active">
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

    <a href="settings.php" class="nav-link">
        <i class="fa-solid fa-gear"></i> Cilësimet
    </a>

    <div class="sidebar-bottom">

        <div class="profile-mini">
            <div class="avatar"><?= e($initial) ?></div>
            <div>
                <strong><?= e($name) ?></strong>
                <small><?= e($role) ?></small>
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
            <small>Menaxhimi i punëve</small>
            <h2>Detyrat</h2>
        </div>

        <button class="icon-btn" id="themeIcon" title="Ndrysho temën">
            <i class="fa-solid fa-moon"></i>
        </button>
    </div>

    <div class="page-heading">
        <div>
            <h1>Menaxhimi i detyrave</h1>
            <p>
                <?= $isAdmin
                    ? "Krijo, cakto dhe menaxho detyrat e ekipit."
                    : "Shiko detyrat që të janë caktuar dhe përditëso progresin." ?>
            </p>
        </div>

        <?php if ($isAdmin): ?>
        <button class="primary-btn" onclick="openAddModal()">
            <i class="fa-solid fa-plus"></i>
            Shto detyrë
        </button>
        <?php endif; ?>
    </div>

    <?php if ($successMessage): ?>
        <div class="alert success">
            <i class="fa-solid fa-circle-check"></i>
            <?= e($successMessage) ?>
        </div>
    <?php endif; ?>

    <?php if ($errorMessage): ?>
        <div class="alert error">
            <i class="fa-solid fa-circle-exclamation"></i>
            <?= e($errorMessage) ?>
        </div>
    <?php endif; ?>

    <!-- STATISTIKAT -->

    <div class="stats">

        <div class="stat-card">
            <div class="stat-top">
                <div class="stat-icon">
                    <i class="fa-solid fa-layer-group"></i>
                </div>
            </div>
            <small>Gjithsej detyra</small>
            <h2><?= $totalTasks ?></h2>
        </div>

        <div class="stat-card">
            <div class="stat-top">
                <div class="stat-icon">
                    <i class="fa-solid fa-clock"></i>
                </div>
            </div>
            <small>Në pritje</small>
            <h2><?= $pendingTasks ?></h2>
        </div>

        <div class="stat-card">
            <div class="stat-top">
                <div class="stat-icon">
                    <i class="fa-solid fa-spinner"></i>
                </div>
            </div>
            <small>Në progres</small>
            <h2><?= $progressTasks ?></h2>
        </div>

        <div class="stat-card">
            <div class="stat-top">
                <div class="stat-icon">
                    <i class="fa-solid fa-circle-check"></i>
                </div>
            </div>
            <small>Të përfunduara</small>
            <h2><?= $completedTasks ?></h2>
        </div>

    </div>

    <!-- KËRKIMI DHE FILTRAT -->

    <form method="GET" class="toolbar">

        <div class="search-box">
            <i class="fa-solid fa-magnifying-glass"></i>
            <input
                type="text"
                name="search"
                placeholder="Kërko detyra..."
                value="<?= e($search) ?>"
            >
        </div>

        <select name="status" class="filter-select">
            <option value="">Të gjitha statuset</option>
            <option value="pending" <?= $filterStatus === "pending" ? "selected" : "" ?>>Në pritje</option>
            <option value="in_progress" <?= $filterStatus === "in_progress" ? "selected" : "" ?>>Në progres</option>
            <option value="completed" <?= $filterStatus === "completed" ? "selected" : "" ?>>Përfunduar</option>
        </select>

        <select name="priority" class="filter-select">
            <option value="">Të gjitha prioritetet</option>
            <option value="low" <?= $filterPriority === "low" ? "selected" : "" ?>>E ulët</option>
            <option value="medium" <?= $filterPriority === "medium" ? "selected" : "" ?>>Mesatare</option>
            <option value="high" <?= $filterPriority === "high" ? "selected" : "" ?>>E lartë</option>
        </select>

        <button class="filter-btn" type="submit">
            <i class="fa-solid fa-filter"></i> Filtro
        </button>

        <a href="tasks.php" class="filter-btn" style="text-decoration:none">
            <i class="fa-solid fa-rotate-left"></i> Pastro
        </a>

    </form>

    <!-- LISTA E DETYRAVE -->

    <div class="tasks-container">

        <div class="table-heading">
            <h3>Lista e detyrave</h3>
            <span><?= count($tasks) ?> rezultate</span>
        </div>

        <?php if (count($tasks) > 0): ?>

        <div class="table-scroll">
            <table>
                <thead>
                    <tr>
                        <th>DETYRA</th>
                        <th>CAKTUAR PËR</th>
                        <th>PRIORITETI</th>
                        <th>AFATI</th>
                        <th>STATUSI</th>
                        <th>VEPRIMET</th>
                    </tr>
                </thead>

                <tbody>

                <?php foreach ($tasks as $task): ?>

                    <tr>

                        <td>
                            <div class="task-title">
                                <?= e($task["title"]) ?>
                            </div>

                            <div class="task-description">
                                <?= e($task["description"] ?: "Pa përshkrim") ?>
                            </div>
                        </td>

                        <td>
                            <?= e($task["assigned_name"] ?? "Përdorues i panjohur") ?>
                        </td>

                        <td>
                            <span class="badge priority-<?= e($task["priority"]) ?>">
                                <?= e(priorityLabel($task["priority"])) ?>
                            </span>
                        </td>

                        <td>
                            <?= $task["due_date"]
                                ? e(date("d.m.Y", strtotime($task["due_date"])))
                                : "Pa afat" ?>
                        </td>

                        <td>
                            <?php if ($isAdmin): ?>

                                <form method="POST">
                                    <input type="hidden" name="csrf_token" value="<?= e($_SESSION["csrf_token"]) ?>">
                                    <input type="hidden" name="action" value="change_status">
                                    <input type="hidden" name="task_id" value="<?= (int)$task["id"] ?>">

                                    <select
                                        name="status"
                                        class="status-select"
                                        onchange="this.form.submit()"
                                    >
                                        <option value="pending" <?= $task["status"] === "pending" ? "selected" : "" ?>>Në pritje</option>
                                        <option value="in_progress" <?= $task["status"] === "in_progress" ? "selected" : "" ?>>Në progres</option>
                                        <option value="completed" <?= $task["status"] === "completed" ? "selected" : "" ?>>Përfunduar</option>
                                    </select>
                                </form>

                            <?php else: ?>

                                <form method="POST">
                                    <input type="hidden" name="csrf_token" value="<?= e($_SESSION["csrf_token"]) ?>">
                                    <input type="hidden" name="action" value="change_status">
                                    <input type="hidden" name="task_id" value="<?= (int)$task["id"] ?>">

                                    <select
                                        name="status"
                                        class="status-select"
                                        onchange="this.form.submit()"
                                    >
                                        <option value="pending" <?= $task["status"] === "pending" ? "selected" : "" ?>>Në pritje</option>
                                        <option value="in_progress" <?= $task["status"] === "in_progress" ? "selected" : "" ?>>Në progres</option>
                                        <option value="completed" <?= $task["status"] === "completed" ? "selected" : "" ?>>Përfunduar</option>
                                    </select>
                                </form>

                            <?php endif; ?>
                        </td>

                        <td>
                            <div class="actions">

                                <?php if ($isAdmin): ?>

                                <a
                                    href="tasks.php?edit=<?= (int)$task["id"] ?>"
                                    class="action-btn"
                                    title="Ndrysho"
                                >
                                    <i class="fa-solid fa-pen"></i>
                                </a>

                                <form
                                    method="POST"
                                    class="delete-form"
                                    onsubmit="return confirm('A je i sigurt që dëshiron ta fshish këtë detyrë?')"
                                >
                                    <input type="hidden" name="csrf_token" value="<?= e($_SESSION["csrf_token"]) ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="task_id" value="<?= (int)$task["id"] ?>">

                                    <button type="submit" class="action-btn delete" title="Fshij">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </form>

                                <?php else: ?>

                                <span style="color:var(--muted);font-size:10px">Vetëm statusi</span>

                                <?php endif; ?>

                            </div>
                        </td>

                    </tr>

                <?php endforeach; ?>

                </tbody>
            </table>
        </div>

        <?php else: ?>

        <div class="empty-state">
            <i class="fa-solid fa-clipboard-list"></i>
            <h3>Nuk u gjet asnjë detyrë</h3>
            <p>
                <?= $isAdmin
                    ? "Shto detyrën tënde të parë ose ndrysho filtrat."
                    : "Për momentin nuk ke detyra të caktuara." ?>
            </p>
        </div>

        <?php endif; ?>

    </div>

</main>

<!-- MODAL PËR SHTIM / EDITIM -->

<?php if ($isAdmin): ?>

<div class="modal <?= $editTask ? "open" : "" ?>" id="taskModal">

    <div class="modal-content">

        <div class="modal-header">
            <h3>
                <?= $editTask ? "Ndrysho detyrën" : "Krijo detyrë të re" ?>
            </h3>

            <button type="button" class="close-modal" onclick="closeModal()">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form method="POST">

            <input type="hidden" name="csrf_token" value="<?= e($_SESSION["csrf_token"]) ?>">

            <input
                type="hidden"
                name="action"
                value="<?= $editTask ? "update" : "add" ?>"
            >

            <?php if ($editTask): ?>
                <input type="hidden" name="task_id" value="<?= (int)$editTask["id"] ?>">
            <?php endif; ?>

            <div class="form-group">
                <label>Titulli i detyrës</label>
                <input
                    type="text"
                    name="title"
                    maxlength="200"
                    placeholder="Shkruaj titullin..."
                    value="<?= e($editTask["title"] ?? "") ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label>Përshkrimi</label>
                <textarea
                    name="description"
                    placeholder="Përshkruaj detyrën..."
                ><?= e($editTask["description"] ?? "") ?></textarea>
            </div>

            <div class="form-group">
                <label>Cakto detyrën për</label>

                <select name="assigned_to" required>
                    <option value="">Zgjidh përdoruesin</option>

                    <?php foreach ($users as $user): ?>
                    <option
                        value="<?= (int)$user["id"] ?>"
                        <?= isset($editTask["assigned_to"]) && (int)$editTask["assigned_to"] === (int)$user["id"] ? "selected" : "" ?>
                    >
                        <?= e($user["full_name"]) ?> - <?= e($user["email"]) ?>
                    </option>
                    <?php endforeach; ?>

                </select>
            </div>

            <div class="form-grid">

                <div class="form-group">
                    <label>Prioriteti</label>

                    <select name="priority">
                        <option value="low" <?= ($editTask["priority"] ?? "") === "low" ? "selected" : "" ?>>E ulët</option>
                        <option value="medium" <?= ($editTask["priority"] ?? "medium") === "medium" ? "selected" : "" ?>>Mesatare</option>
                        <option value="high" <?= ($editTask["priority"] ?? "") === "high" ? "selected" : "" ?>>E lartë</option>
                    </select>
                </div>

                <?php if ($editTask): ?>
                <div class="form-group">
                    <label>Statusi</label>

                    <select name="status">
                        <option value="pending" <?= $editTask["status"] === "pending" ? "selected" : "" ?>>Në pritje</option>
                        <option value="in_progress" <?= $editTask["status"] === "in_progress" ? "selected" : "" ?>>Në progres</option>
                        <option value="completed" <?= $editTask["status"] === "completed" ? "selected" : "" ?>>Përfunduar</option>
                    </select>
                </div>
                <?php endif; ?>

                <div class="form-group">
                    <label>Afati i përfundimit</label>

                    <input
                        type="date"
                        name="due_date"
                        value="<?= e($editTask["due_date"] ?? "") ?>"
                    >
                </div>

            </div>

            <div class="form-actions">
                <button type="button" class="cancel-btn" onclick="closeModal()">
                    Anulo
                </button>

                <button type="submit" class="primary-btn">
                    <i class="fa-solid fa-floppy-disk"></i>
                    <?= $editTask ? "Ruaj ndryshimet" : "Krijo detyrën" ?>
                </button>
            </div>

        </form>

    </div>

</div>

<?php endif; ?>

<script>
// Tema
const root = document.documentElement;
const themeIcon = document.getElementById("themeIcon");

function applyTheme(theme) {
    root.setAttribute("data-theme", theme);
    localStorage.setItem("taskflow_theme", theme);

    themeIcon.innerHTML = theme === "dark"
        ? '<i class="fa-solid fa-moon"></i>'
        : '<i class="fa-solid fa-sun"></i>';
}

applyTheme(localStorage.getItem("taskflow_theme") || "dark");

themeIcon.addEventListener("click", () => {
    const current = root.getAttribute("data-theme");
    applyTheme(current === "dark" ? "light" : "dark");
});

// Modal
const modal = document.getElementById("taskModal");

function openAddModal() {
    if (modal) {
        modal.classList.add("open");
    }
}

function closeModal() {
    if (modal) {
        modal.classList.remove("open");
        window.location.href = "tasks.php";
    }
}

if (modal) {
    modal.addEventListener("click", event => {
        if (event.target === modal) {
            closeModal();
        }
    });
}

// Mbyll modalin me Escape
document.addEventListener("keydown", event => {
    if (event.key === "Escape" && modal && modal.classList.contains("open")) {
        closeModal();
    }
});
</script>

</body>
</html>
