
<?php
session_start();
require_once __DIR__ . "/db.php";

// Vetem administratori mund ta hape kete faqe
if (!isset($_SESSION["user_id"])) {
    header("Location: index.php");
    exit;
}

if (($_SESSION["role"] ?? "") !== "admin") {
    header("Location: dashboard.php");
    exit;
}

$adminId = (int) $_SESSION["user_id"];
$error = "";
$success = "";
$editingUser = null;

// CSRF token
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

// Perpunimi i formave
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"] ?? "")) {
        $error = "Kerkesa nuk eshte valide. Provo perseri.";
    } else {

        $action = $_POST["action"] ?? "";

        try {

            // SHTO PERDORUES
            if ($action === "create") {

                $name = trim($_POST["full_name"] ?? "");
                $email = trim($_POST["email"] ?? "");
                $password = $_POST["password"] ?? "";
                $role = $_POST["role"] ?? "worker";

                if ($name === "" || $email === "" || $password === "") {
                    $error = "Ploteso te gjitha fushat e detyrueshme.";
                } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $error = "Email-i nuk eshte valid.";
                } elseif (strlen($name) > 100 || strlen($email) > 150) {
                    $error = "Emri ose email-i eshte shume i gjate.";
                } elseif (strlen($password) < 8) {
                    $error = "Fjalekalimi duhet te kete se paku 8 karaktere.";
                } elseif (!in_array($role, ["admin", "worker"], true)) {
                    $error = "Roli i zgjedhur nuk eshte valid.";
                } else {

                    $check = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
                    $check->execute([$email]);

                    if ($check->fetch()) {
                        $error = "Ky email ekziston tashme.";
                    } else {

                        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

                        $insert = $pdo->prepare("
                            INSERT INTO users (full_name, email, password, role)
                            VALUES (?, ?, ?, ?)
                        ");

                        $insert->execute([
                            $name,
                            $email,
                            $hashedPassword,
                            $role
                        ]);

                        $success = "Perdoruesi u shtua me sukses!";
                    }
                }
            }

            // PERDITESO PERDORUES
            elseif ($action === "update") {

                $id = (int)($_POST["user_id"] ?? 0);
                $name = trim($_POST["full_name"] ?? "");
                $email = trim($_POST["email"] ?? "");
                $role = $_POST["role"] ?? "";

                if ($id <= 0) {
                    $error = "Perdoruesi nuk eshte valid.";
                } elseif ($name === "" || $email === "") {
                    $error = "Emri dhe email-i jane te detyrueshem.";
                } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $error = "Email-i nuk eshte valid.";
                } elseif (strlen($name) > 100 || strlen($email) > 150) {
                    $error = "Emri ose email-i eshte shume i gjate.";
                } elseif (!in_array($role, ["admin", "worker"], true)) {
                    $error = "Roli nuk eshte valid.";
                } elseif ($id === $adminId && $role !== "admin") {
                    $error = "Nuk mund ta ndryshosh rolin tend nga administrator.";
                } else {

                    $check = $pdo->prepare("
                        SELECT id FROM users
                        WHERE email = ? AND id != ?
                        LIMIT 1
                    ");
                    $check->execute([$email, $id]);

                    if ($check->fetch()) {
                        $error = "Ky email perdoret nga nje perdorues tjeter.";
                    } else {

                        $update = $pdo->prepare("
                            UPDATE users
                            SET full_name = ?, email = ?, role = ?
                            WHERE id = ?
                        ");

                        $update->execute([$name, $email, $role, $id]);

                        if ($id === $adminId) {
                            $_SESSION["full_name"] = $name;
                            $_SESSION["email"] = $email;
                        }

                        $success = "Perdoruesi u perditesua me sukses!";
                    }
                }
            }

            // FSHI PERDORUES
            elseif ($action === "delete") {

                $id = (int)($_POST["user_id"] ?? 0);

                if ($id <= 0) {
                    $error = "Perdoruesi nuk eshte valid.";
                } elseif ($id === $adminId) {
                    $error = "Nuk mund ta fshish llogarine tende.";
                } else {

                    $delete = $pdo->prepare("DELETE FROM users WHERE id = ?");
                    $delete->execute([$id]);

                    if ($delete->rowCount() > 0) {
                        $success = "Perdoruesi u fshi me sukses!";
                    } else {
                        $error = "Perdoruesi nuk u gjet.";
                    }
                }
            }

        } catch (PDOException $ex) {
            error_log($ex->getMessage());

            if ($ex->getCode() === "23000") {
                $error = "Ky email ekziston ose perdoruesi ka te dhena te lidhura me detyrat. Nuk mund te fshihet.";
            } else {
                $error = "Ndodhi nje gabim ne databaze. Kontrollo strukturen e tabeles users.";
            }
        }
    }
}

// Kerko perdoruesin per editim
if (isset($_GET["edit"])) {
    $editId = (int)$_GET["edit"];

    $editQuery = $pdo->prepare("
        SELECT id, full_name, email, role
        FROM users
        WHERE id = ?
        LIMIT 1
    ");
    $editQuery->execute([$editId]);
    $editingUser = $editQuery->fetch();

    if (!$editingUser) {
        $error = "Perdoruesi qe kerkove nuk ekziston.";
    }
}

// Kerko dhe filtro perdoruesit
$search = trim($_GET["search"] ?? "");
$filterRole = $_GET["role"] ?? "";

$sql = "
    SELECT id, full_name, email, role
    FROM users
    WHERE 1 = 1
";

$params = [];

if ($search !== "") {
    $sql .= " AND (full_name LIKE ? OR email LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if (in_array($filterRole, ["admin", "worker"], true)) {
    $sql .= " AND role = ?";
    $params[] = $filterRole;
}

$sql .= " ORDER BY id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

// Statistikat
$totalUsers = count($users);

$statsQuery = $pdo->query("
    SELECT
        COUNT(*) AS total,
        SUM(role = 'admin') AS admins,
        SUM(role = 'worker') AS workers
    FROM users
");

$stats = $statsQuery->fetch();

$totalAdmins = (int)($stats["admins"] ?? 0);
$totalWorkers = (int)($stats["workers"] ?? 0);
?>

<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Perdoruesit | TaskFlow</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <style>

:root{
 --bg:#080a12;--sidebar:#0d101b;--panel:#111625;--panel2:#151c2e;--text:#f5f6fc;
 --muted:#929bb1;--line:rgba(255,255,255,.075);--accent:#a78bfa;--accent2:#7c5ce7;
 --good:#54d6a0;--warn:#f4b86a;--danger:#ff7185;--shadow:0 24px 70px rgba(0,0,0,.24);
 --radius:20px
}
*{margin:0;padding:0;box-sizing:border-box}
html{scroll-behavior:smooth}
body{font-family:Inter,system-ui,sans-serif;background:radial-gradient(ellipse at 80% -15%,rgba(124,92,231,.15),transparent 34%),var(--bg);color:var(--text);min-height:100vh;line-height:1.5}
button,input,select{font:inherit}
a{color:inherit}
.sidebar{position:fixed;inset:0 auto 0 0;width:264px;padding:30px 19px 20px;background:rgba(12,16,28,.94);border-right:1px solid var(--line);display:flex;flex-direction:column;z-index:20;backdrop-filter:blur(20px)}
.logo{display:flex;align-items:center;gap:13px;padding:0 11px;margin-bottom:48px}
.logo-icon{width:44px;height:44px;border-radius:15px;display:grid;place-items:center;background:linear-gradient(145deg,#c4a8ff,#7451d6);color:#fff;font-size:18px;box-shadow:0 9px 30px #8c6be744}
.logo h2{font-size:21px;letter-spacing:-1px;font-weight:800}.logo span{color:#b99cff}
.menu-label{font-size:9px;font-weight:800;letter-spacing:1.8px;color:#66718a;padding:0 13px;margin:0 0 13px}
.nav-links{display:flex;flex-direction:column;gap:6px}
.nav-links a{position:relative;display:flex;align-items:center;gap:13px;padding:13px 14px;text-decoration:none;color:#929bb1;border:1px solid transparent;border-radius:13px;font-size:12px;font-weight:650;transition:.25s}
.nav-links a i{width:18px;text-align:center;font-size:14px}
.nav-links a:hover{background:rgba(255,255,255,.045);color:#fff;transform:translateX(2px)}
.nav-links a.active{color:#fff;background:linear-gradient(100deg,rgba(167,139,250,.19),rgba(124,92,231,.055));border-color:rgba(167,139,250,.16);box-shadow:inset 3px 0 #b99cff}
.sidebar-bottom{margin-top:auto;padding:18px 7px 0;border-top:1px solid var(--line);display:flex;align-items:center;gap:11px}
.small-avatar,.user-avatar{display:grid;place-items:center;flex-shrink:0;background:linear-gradient(145deg,#c4a8ff,#7451d6);color:white;font-weight:800}
.small-avatar{width:39px;height:39px;border-radius:13px;font-size:12px}
.sidebar-bottom h4{font-size:11px;margin-bottom:3px}.sidebar-bottom p{font-size:10px;color:var(--muted)}
.main{margin-left:264px;padding:38px clamp(20px,4vw,58px);min-height:100vh;max-width:1700px}
.topbar{display:flex;align-items:center;justify-content:space-between;gap:20px;margin-bottom:30px}
.topbar h1{font-size:clamp(25px,3vw,34px);letter-spacing:-1.5px;font-weight:800}
.topbar p{color:var(--muted);font-size:12px;margin-top:6px}
.top-icon{width:45px;height:45px;border:1px solid var(--line);background:var(--panel);border-radius:15px;display:grid;place-items:center;color:#c3a8ff}
.stats{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:17px;margin-bottom:22px}
.stat-card,.panel{background:linear-gradient(145deg,rgba(21,28,46,.96),rgba(15,21,35,.96));border:1px solid var(--line);border-radius:var(--radius);box-shadow:var(--shadow)}
.stat-card{padding:22px;display:flex;align-items:center;justify-content:space-between;min-height:118px;transition:.25s}
.stat-card:hover{transform:translateY(-4px);border-color:rgba(167,139,250,.3)}
.stat-card p{font-size:10px;color:var(--muted);font-weight:650;margin-bottom:10px}
.stat-card h2{font-size:30px;letter-spacing:-1.5px}
.stat-icon{width:46px;height:46px;border-radius:15px;display:grid;place-items:center;background:rgba(167,139,250,.13);color:#c2a8ff;font-size:16px}
.stat-icon.green{background:rgba(84,214,160,.11);color:var(--good)}.stat-icon.orange{background:rgba(244,184,106,.11);color:var(--warn)}
.panel{padding:25px;margin-bottom:21px}
.panel-heading{display:flex;justify-content:space-between;align-items:center;gap:15px;margin-bottom:22px}
.panel-heading h3{font-size:14px;letter-spacing:-.3px}.panel-heading p{font-size:10px;color:var(--muted);margin-top:5px}
.panel-heading>i{color:#b99cff;font-size:18px}
.form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:0 17px}
.form-group{margin-bottom:17px}.form-group label{display:block;font-size:10px;color:#c6ccda;font-weight:700;margin-bottom:8px}
.form-group input,.form-group select,.search-form input,.search-form select{width:100%;height:45px;background:#0b1020;border:1px solid #283149;border-radius:12px;padding:0 14px;color:#f6f4ff;font-size:11px;outline:none;transition:.2s}
.form-group input:focus,.form-group select:focus,.search-form input:focus,.search-form select:focus{border-color:#a78bfa;box-shadow:0 0 0 3px rgba(167,139,250,.12)}
.form-group select option,.search-form select option{background:#111625}
.btn{border:0;border-radius:11px;padding:12px 16px;display:inline-flex;align-items:center;justify-content:center;gap:8px;font-size:10px;font-weight:750;text-decoration:none;cursor:pointer;transition:transform .2s,box-shadow .2s,background .2s}
.btn:hover{transform:translateY(-2px)}
.btn-primary{color:#fff;background:linear-gradient(135deg,#a78bfa,#7552d5);box-shadow:0 7px 22px rgba(124,92,231,.2)}
.btn-primary:hover{box-shadow:0 10px 28px rgba(124,92,231,.34)}
.btn-secondary{color:#c3c9d8;background:#202a40;border:1px solid rgba(255,255,255,.06)}
.btn-danger{color:#ff9aaa;background:rgba(255,113,133,.11);border:1px solid rgba(255,113,133,.1)}
.btn-small{padding:9px 11px;font-size:10px}
.alert{padding:13px 16px;border-radius:13px;margin-bottom:19px;font-size:11px;display:flex;gap:10px;align-items:center}
.alert.error{color:#ff9aaa;background:rgba(255,113,133,.09);border:1px solid rgba(255,113,133,.2)}
.alert.success{color:#78e2b6;background:rgba(84,214,160,.09);border:1px solid rgba(84,214,160,.18)}
.toolbar{display:flex;justify-content:space-between;gap:12px;margin-bottom:19px}
.search-form{display:flex;gap:9px;flex:1}
.search-form input{flex:1;min-width:150px}.search-form select{width:155px}
.table-wrap{overflow-x:auto;border:1px solid var(--line);border-radius:14px}
table{width:100%;border-collapse:collapse;min-width:690px}
th{text-align:left;color:#77839d;font-size:9px;font-weight:800;letter-spacing:1px;padding:15px 14px;background:rgba(255,255,255,.018);border-bottom:1px solid var(--line)}
td{padding:15px 14px;border-bottom:1px solid rgba(255,255,255,.045);font-size:10px;color:#c7cede}
tbody tr{transition:.2s}tbody tr:hover{background:rgba(167,139,250,.045)}tbody tr:last-child td{border-bottom:0}
.user-cell{display:flex;align-items:center;gap:11px}
.user-avatar{width:37px;height:37px;border-radius:12px;font-size:10px}
.user-cell strong{display:block;color:#f2f3ff;font-size:11px;margin-bottom:3px}.user-cell small{color:#7f8aa3;font-size:9px}
.role{display:inline-flex;align-items:center;gap:6px;padding:6px 10px;border-radius:30px;font-size:9px;font-weight:750}
.role.admin{color:#c2a8ff;background:rgba(167,139,250,.13)}.role.worker{color:#70dfae;background:rgba(84,214,160,.1)}
.actions{display:flex;align-items:center;gap:7px}.actions form{margin:0}
.empty{text-align:center;padding:42px 20px;color:var(--muted);font-size:11px}.empty i{display:block;font-size:27px;margin-bottom:12px;color:#a78bfa}
.status-live{color:var(--good);font-size:10px}.status-live i{font-size:7px;margin-right:5px}
.mobile-brand{display:none}
@media(max-width:1050px){.main{padding:30px 25px}.sidebar{width:235px}.main{margin-left:235px}.stats{gap:12px}.stat-card{padding:18px}}
@media(max-width:760px){.sidebar{position:relative;width:100%;height:auto;padding:15px 16px 12px;border-right:0;border-bottom:1px solid var(--line)}.logo{margin:0 0 15px;padding:0}.menu-label,.sidebar-bottom{display:none}.nav-links{flex-direction:row;overflow-x:auto;padding-bottom:3px}.nav-links a{white-space:nowrap;padding:10px 12px;font-size:10px}.nav-links a.active{box-shadow:inset 0 -2px #b99cff}.main{margin:0;padding:24px 16px}.stats{grid-template-columns:1fr 1fr}.stat-card:last-child{grid-column:span 2}.topbar{margin-bottom:23px}.panel{padding:18px}}
@media(max-width:520px){.stats{grid-template-columns:1fr 1fr;gap:9px}.stat-card{min-height:100px;padding:14px}.stat-card h2{font-size:25px}.stat-icon{width:38px;height:38px}.form-grid{grid-template-columns:1fr}.toolbar{flex-direction:column}.search-form{flex-wrap:wrap}.search-form input{min-width:100%}.search-form select{flex:1;width:auto}.topbar h1{font-size:25px}}
/* Optional light appearance */
html[data-theme="light"]{--bg:#f3f4fa;--sidebar:#fff;--panel:#fff;--panel2:#fff;--text:#171b2a;--muted:#69738a;--line:rgba(20,27,45,.1);--shadow:0 18px 50px rgba(35,43,70,.07)}
html[data-theme="light"] body{background:radial-gradient(ellipse at 80% -15%,rgba(124,92,231,.1),transparent 34%),var(--bg);color:var(--text)}
html[data-theme="light"] .sidebar{background:rgba(255,255,255,.94)}
html[data-theme="light"] .stat-card,html[data-theme="light"] .panel{background:#fff}
html[data-theme="light"] .form-group input,html[data-theme="light"] .form-group select,html[data-theme="light"] .search-form input,html[data-theme="light"] .search-form select{background:#f7f8fc;color:#20263a;border-color:#e2e5ef}
html[data-theme="light"] th{background:#f7f8fc}html[data-theme="light"] td{color:#4d566b}html[data-theme="light"] .user-cell strong{color:#20263a}
html[data-theme="light"] .btn-secondary{background:#eef0f7;color:#4b5368}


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

    <div class="logo">
        <div class="logo-icon">
            <i class="fa-solid fa-layer-group"></i>
        </div>
        <h2>Task<span>Flow</span></h2>
    </div>

    <p class="menu-label">MENU KRYESORE</p>

    <nav class="nav-links">

        <a href="dashboard.php">
            <i class="fa-solid fa-house"></i> Dashboard
        </a>

        <a href="tasks.php">
            <i class="fa-solid fa-list-check"></i> Detyrat
        </a>

        <a href="users.php" class="active">
            <i class="fa-solid fa-users"></i> Perdoruesit
        </a>

        <a href="reports.php">
            <i class="fa-solid fa-chart-pie"></i> Raportet
        </a>

        <a href="profile.php">
            <i class="fa-solid fa-user"></i> Profili im
        </a>

        <a href="settings.php">
            <i class="fa-solid fa-gear"></i> Settings
        </a>

    </nav>

    <div class="sidebar-bottom">
        <div class="small-avatar">
            <?= e(strtoupper(substr($_SESSION["full_name"] ?? "A", 0, 1))) ?>
        </div>

        <div>
            <h4><?= e($_SESSION["full_name"] ?? "Administrator") ?></h4>
            <p>Administrator</p>
        </div>
    </div>

</aside>

<main class="main">

    <div class="topbar">
        <div>
            <h1>Perdoruesit</h1>
            <p>Menaxho anetaret dhe rolet e platformes TaskFlow.</p>
        </div>

        <button class="top-icon" id="themeBtn" type="button" title="Ndrysho pamjen" aria-label="Ndrysho pamjen" style="cursor:pointer;">
            <i class="fa-solid fa-moon"></i>
        </button>
    </div>

    <?php if ($error !== ""): ?>
        <div class="alert error">
            <i class="fa-solid fa-circle-exclamation"></i>
            <?= e($error) ?>
        </div>
    <?php endif; ?>

    <?php if ($success !== ""): ?>
        <div class="alert success">
            <i class="fa-solid fa-circle-check"></i>
            <?= e($success) ?>
        </div>
    <?php endif; ?>

    <section class="stats">

        <div class="stat-card">
            <div>
                <p>Gjithsej perdorues</p>
                <h2><?= (int)$stats["total"] ?></h2>
            </div>
            <div class="stat-icon">
                <i class="fa-solid fa-users"></i>
            </div>
        </div>

        <div class="stat-card">
            <div>
                <p>Administratore</p>
                <h2><?= $totalAdmins ?></h2>
            </div>
            <div class="stat-icon orange">
                <i class="fa-solid fa-shield-halved"></i>
            </div>
        </div>

        <div class="stat-card">
            <div>
                <p>Punetore</p>
                <h2><?= $totalWorkers ?></h2>
            </div>
            <div class="stat-icon green">
                <i class="fa-solid fa-user-check"></i>
            </div>
        </div>

    </section>

    <section class="panel" id="user-form">

        <div class="panel-heading">
            <div>
                <h3>
                    <?= $editingUser ? "Perditeso perdoruesin" : "Shto perdorues te ri" ?>
                </h3>

                <p>
                    <?= $editingUser
                        ? "Ndrysho informacionet e perdoruesit."
                        : "Krijo nje llogari te re ne TaskFlow." ?>
                </p>
            </div>

            <i class="fa-solid <?= $editingUser ? 'fa-user-pen' : 'fa-user-plus' ?>"
               style="color:#9997ff;font-size:20px;"></i>
        </div>

        <form method="POST" action="users.php">

            <input type="hidden" name="csrf_token"
                   value="<?= e($_SESSION["csrf_token"]) ?>">

            <?php if ($editingUser): ?>
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="user_id"
                       value="<?= (int)$editingUser["id"] ?>">
            <?php else: ?>
                <input type="hidden" name="action" value="create">
            <?php endif; ?>

            <div class="form-grid">

                <div class="form-group">
                    <label>Emri i plote</label>
                    <input
                        type="text"
                        name="full_name"
                        maxlength="100"
                        placeholder="Shembull: Ardit Krasniqi"
                        value="<?= e($editingUser["full_name"] ?? "") ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label>Email adresa</label>
                    <input
                        type="email"
                        name="email"
                        maxlength="150"
                        placeholder="example@email.com"
                        value="<?= e($editingUser["email"] ?? "") ?>"
                        required
                    >
                </div>

                <?php if (!$editingUser): ?>
                    <div class="form-group">
                        <label>Fjalekalimi</label>
                        <input
                            type="password"
                            name="password"
                            minlength="8"
                            placeholder="Minimum 8 karaktere"
                            required
                        >
                    </div>
                <?php endif; ?>

                <div class="form-group">
                    <label>Roli i perdoruesit</label>

                    <select name="role" required>
                        <option value="worker"
                            <?= ($editingUser["role"] ?? "worker") === "worker" ? "selected" : "" ?>>
                            Punetor
                        </option>

                        <option value="admin"
                            <?= ($editingUser["role"] ?? "") === "admin" ? "selected" : "" ?>>
                            Administrator
                        </option>
                    </select>
                </div>

            </div>

            <button type="submit" class="btn btn-primary">
                <i class="fa-solid fa-floppy-disk"></i>

                <?= $editingUser ? "Ruaj ndryshimet" : "Shto perdoruesin" ?>
            </button>

            <?php if ($editingUser): ?>
                <a href="users.php" class="btn btn-secondary">
                    Anulo
                </a>
            <?php endif; ?>

        </form>

    </section>

    <section class="panel">

        <div class="panel-heading">
            <div>
                <h3>Lista e perdoruesve</h3>
                <p>Te gjithe anetaret e regjistruar ne sistem.</p>
            </div>

            <i class="fa-solid fa-users" style="color:#9997ff;font-size:20px;"></i>
        </div>

        <div class="toolbar">

            <form method="GET" action="users.php" class="search-form">

                <input
                    type="text"
                    name="search"
                    placeholder="Kerko sipas emrit ose email-it..."
                    value="<?= e($search) ?>"
                >

                <select name="role">
                    <option value="">Te gjitha rolet</option>
                    <option value="admin" <?= $filterRole === "admin" ? "selected" : "" ?>>
                        Administratore
                    </option>
                    <option value="worker" <?= $filterRole === "worker" ? "selected" : "" ?>>
                        Punetore
                    </option>
                </select>

                <button type="submit" class="btn btn-primary">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    Kerko
                </button>

                <a href="users.php" class="btn btn-secondary">
                    Pastro
                </a>

            </form>

        </div>

        <div class="table-wrap">

            <table>

                <thead>
                    <tr>
                        <th>PERDORUESI</th>
                        <th>ID</th>
                        <th>ROLI</th>
                        <th>STATUSI</th>
                        <th>VEPRIMET</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (count($users) > 0): ?>

                    <?php foreach ($users as $person): ?>

                        <?php
                        $parts = preg_split('/\s+/', trim($person["full_name"]));
                        $avatar = "";

                        foreach (array_slice($parts, 0, 2) as $part) {
                            $avatar .= strtoupper(substr($part, 0, 1));
                        }

                        $isMe = (int)$person["id"] === $adminId;
                        ?>

                        <tr>

                            <td>
                                <div class="user-cell">

                                    <div class="user-avatar">
                                        <?= e($avatar) ?>
                                    </div>

                                    <div>
                                        <strong>
                                            <?= e($person["full_name"]) ?>
                                            <?= $isMe ? "(Ti)" : "" ?>
                                        </strong>

                                        <small><?= e($person["email"]) ?></small>
                                    </div>

                                </div>
                            </td>

                            <td>#<?= (int)$person["id"] ?></td>

                            <td>
                                <?php if ($person["role"] === "admin"): ?>
                                    <span class="role admin">
                                        <i class="fa-solid fa-shield-halved"></i>
                                        Administrator
                                    </span>
                                <?php else: ?>
                                    <span class="role worker">
                                        <i class="fa-solid fa-user"></i>
                                        Punetor
                                    </span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <span style="color:#65e6ae;font-size:10px;">
                                    <i class="fa-solid fa-circle" style="font-size:7px;"></i>
                                    Aktiv
                                </span>
                            </td>

                            <td>
                                <div class="actions">

                                    <a
                                        href="users.php?edit=<?= (int)$person["id"] ?>#user-form"
                                        class="btn btn-secondary btn-small"
                                        title="Edito"
                                    >
                                        <i class="fa-solid fa-pen"></i>
                                    </a>

                                    <?php if (!$isMe): ?>

                                        <form method="POST" action="users.php"
                                              onsubmit="return confirm('A je i sigurt qe deshiron ta fshish kete perdorues?');">

                                            <input type="hidden" name="csrf_token"
                                                   value="<?= e($_SESSION["csrf_token"]) ?>">

                                            <input type="hidden" name="action" value="delete">

                                            <input type="hidden" name="user_id"
                                                   value="<?= (int)$person["id"] ?>">

                                            <button type="submit"
                                                    class="btn btn-danger btn-small"
                                                    title="Fshije">
                                                <i class="fa-solid fa-trash"></i>
                                            </button>

                                        </form>

                                    <?php endif; ?>

                                </div>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="5">
                            <div class="empty">
                                <i class="fa-solid fa-users"></i>
                                Nuk u gjet asnje perdorues.
                            </div>
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

</main>

<script>
(() => {
    const root = document.documentElement;
    const savedTheme = localStorage.getItem("taskflow_theme");
    if (savedTheme === "light") root.dataset.theme = "light";

    const themeBtn = document.getElementById("themeBtn");
    const paintIcon = () => {
        if (!themeBtn) return;
        themeBtn.innerHTML = root.dataset.theme === "light"
            ? '<i class="fa-solid fa-sun"></i>'
            : '<i class="fa-solid fa-moon"></i>';
    };
    paintIcon();
    themeBtn?.addEventListener("click", () => {
        root.dataset.theme = root.dataset.theme === "light" ? "dark" : "light";
        localStorage.setItem("taskflow_theme", root.dataset.theme);
        paintIcon();
    });

    const search = document.querySelector('.search-form input[name="search"]');
    if (search) search.setAttribute("autocomplete", "off");
})();
</script>
</body>
</html>
