
<?php
session_start();
require_once __DIR__ . "/db.php";

// Kontrollo nese perdoruesi eshte i kycur
if (!isset($_SESSION["user_id"])) {
    header("Location: index.php");
    exit;
}

$userId = (int) $_SESSION["user_id"];

$error = "";
$success = "";

// Token per siguri
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// Merr te dhenat e perdoruesit
$stmt = $pdo->prepare("
    SELECT id, full_name, email, password, role, created_at
    FROM users
    WHERE id = ?
    LIMIT 1
");
$stmt->execute([$userId]);
$user = $stmt->fetch();

if (!$user) {
    session_destroy();
    header("Location: index.php");
    exit;
}

// Perditesimi i profilit
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"] ?? "")) {
        $error = "Kerkesa nuk eshte valide. Provo perseri.";
    } else {

        $fullName = trim($_POST["full_name"] ?? "");
        $email = trim($_POST["email"] ?? "");

        $currentPassword = $_POST["current_password"] ?? "";
        $newPassword = $_POST["new_password"] ?? "";
        $confirmPassword = $_POST["confirm_password"] ?? "";

        if ($fullName === "" || $email === "") {
            $error = "Emri dhe email-i jane te detyrueshem.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Shkruaj nje email valid.";
        } elseif (strlen($fullName) > 100 || strlen($email) > 150) {
            $error = "Emri ose email-i eshte shume i gjate.";
        } elseif ($newPassword !== "" && strlen($newPassword) < 8) {
            $error = "Fjalekalimi i ri duhet te kete se paku 8 karaktere.";
        } elseif ($newPassword !== "" && $newPassword !== $confirmPassword) {
            $error = "Fjalekalimet e reja nuk perputhen.";
        } elseif ($newPassword !== "" && !password_verify($currentPassword, $user["password"])) {
            $error = "Fjalekalimi aktual nuk eshte i sakte.";
        } else {

            try {
                // Kontrollo nese email-i perdoret nga dikush tjeter
                $check = $pdo->prepare("
                    SELECT id FROM users
                    WHERE email = ? AND id != ?
                    LIMIT 1
                ");
                $check->execute([$email, $userId]);

                if ($check->fetch()) {
                    $error = "Ky email eshte duke u perdorur nga nje llogari tjeter.";
                } else {

                    if ($newPassword !== "") {
                        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);

                        $update = $pdo->prepare("
                            UPDATE users
                            SET full_name = ?, email = ?, password = ?
                            WHERE id = ?
                        ");

                        $update->execute([
                            $fullName,
                            $email,
                            $hashedPassword,
                            $userId
                        ]);
                    } else {
                        $update = $pdo->prepare("
                            UPDATE users
                            SET full_name = ?, email = ?
                            WHERE id = ?
                        ");

                        $update->execute([
                            $fullName,
                            $email,
                            $userId
                        ]);
                    }

                    // Perditeso session
                    $_SESSION["full_name"] = $fullName;
                    $_SESSION["email"] = $email;

                    // Merr te dhenat e reja
                    $stmt = $pdo->prepare("
                        SELECT id, full_name, email, password, role, created_at
                        FROM users
                        WHERE id = ?
                        LIMIT 1
                    ");
                    $stmt->execute([$userId]);
                    $user = $stmt->fetch();

                    $success = "Profili u perditesua me sukses!";
                }

            } catch (PDOException $e) {
                error_log($e->getMessage());
                $error = "Ndodhi nje gabim gjate ruajtjes se te dhenave.";
            }
        }
    }
}

// Inicialet per avatar
$words = preg_split('/\s+/', trim($user["full_name"]));
$initials = "";

foreach (array_slice($words, 0, 2) as $word) {
    $initials .= strtoupper(substr($word, 0, 1));
}

$role = $user["role"] === "admin" ? "Administrator" : "Punëtor";

$createdDate = !empty($user["created_at"])
    ? date("d.m.Y", strtotime($user["created_at"]))
    : "Nuk dihet";

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}
?>

<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#080b10">
    <title>Profili im | TaskFlow</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <style>

:root{--bg:#080b10;--sidebar:#0d1118;--panel:#111821;--panel2:#151e29;--line:rgba(226,190,120,.14);--text:#f5f1e8;--muted:#9299a5;--gold:#d8b878;--gold2:#f0d8a6;--green:#56d6a0;--red:#ff7c88;--shadow:0 24px 70px rgba(0,0,0,.28)}
*{margin:0;padding:0;box-sizing:border-box}
html{scroll-behavior:smooth}
body{font-family:Inter,system-ui,sans-serif;background:radial-gradient(ellipse at 78% -10%,rgba(216,184,120,.09),transparent 35%),var(--bg);color:var(--text);min-height:100vh}
::selection{background:rgba(216,184,120,.3);color:#fff}
.sidebar{position:fixed;inset:0 auto 0 0;width:258px;height:100vh;background:linear-gradient(180deg,#101720,#0b1017);border-right:1px solid var(--line);padding:29px 18px;display:flex;flex-direction:column;z-index:20;box-shadow:12px 0 45px rgba(0,0,0,.12)}
.logo{display:flex;align-items:center;gap:12px;padding:0 11px;margin-bottom:48px}
.logo-icon{width:43px;height:43px;border-radius:14px;display:grid;place-items:center;background:linear-gradient(145deg,#e7cd98,#a98042);color:#15120c;font-size:18px;box-shadow:0 8px 26px rgba(216,184,120,.18)}
.logo h2{font-size:21px;font-weight:800;letter-spacing:-.9px;color:#f8f4eb}.logo span,.logo h2 span{color:var(--gold)}
.menu-label,.nav-label{color:#747d89;font-size:9px;font-weight:800;letter-spacing:1.8px;padding:0 13px;margin-bottom:14px}
.nav-links{display:flex;flex-direction:column;gap:7px}
.nav-links a{color:#9ba3ae;text-decoration:none;padding:13px 14px;border-radius:12px;display:flex;align-items:center;gap:13px;font-size:12px;font-weight:600;transition:all .22s ease;border:1px solid transparent}
.nav-links a i{width:19px;font-size:14px;color:#89919d}
.nav-links a:hover,.nav-links a.active{color:var(--gold2);background:linear-gradient(100deg,rgba(216,184,120,.13),rgba(216,184,120,.035));border-color:rgba(216,184,120,.12)}
.nav-links a.active{box-shadow:inset 2px 0 var(--gold)}
.nav-links a.active i,.nav-links a:hover i{color:var(--gold)}
.sidebar-bottom{margin-top:auto}
.sidebar-user{border-top:1px solid var(--line);padding:19px 8px 0;display:flex;align-items:center;gap:11px}
.small-avatar,.avatar{background:linear-gradient(145deg,#e7cd98,#9e7841);color:#19150e;display:grid;place-items:center;font-weight:800}
.small-avatar{width:39px;height:39px;border-radius:13px;font-size:12px}
.sidebar-user h4{font-size:11px;margin-bottom:4px;color:#f1eee7}.sidebar-user p{font-size:10px;color:var(--muted)}
.main{margin-left:258px;padding:42px clamp(22px,4vw,58px);min-height:100vh;max-width:1800px}
.topbar{display:flex;justify-content:space-between;align-items:center;margin-bottom:32px}
.topbar h1{font-size:clamp(24px,2.3vw,32px);letter-spacing:-1.2px;font-weight:800;color:#f7f3eb}
.topbar p{color:var(--muted);font-size:12px;margin-top:8px;line-height:1.6}
.top-icon{width:45px;height:45px;border:1px solid var(--line);background:linear-gradient(145deg,#18212b,#101720);border-radius:14px;display:grid;place-items:center;color:var(--gold)}
.profile-banner{position:relative;overflow:hidden;background:radial-gradient(circle at 90% 15%,rgba(216,184,120,.17),transparent 34%),linear-gradient(115deg,#18222d,#101720 70%);border:1px solid var(--line);border-radius:22px;padding:30px;display:flex;align-items:center;gap:24px;margin-bottom:25px;box-shadow:var(--shadow)}
.profile-banner:after{content:"";position:absolute;width:240px;height:240px;border:1px solid rgba(216,184,120,.08);border-radius:50%;right:7%;top:-155px;box-shadow:0 0 0 28px rgba(216,184,120,.025),0 0 0 58px rgba(216,184,120,.018)}
.avatar{width:88px;height:88px;flex-shrink:0;border-radius:25px;font-size:29px;box-shadow:0 12px 35px rgba(216,184,120,.15);border:1px solid rgba(255,255,255,.2)}
.profile-info{position:relative;z-index:1}.profile-info h2{font-size:23px;margin-bottom:8px;letter-spacing:-.5px}.profile-info p{color:#aab1bb;font-size:12px;margin-bottom:12px}
.role-badge{display:inline-flex;align-items:center;gap:7px;background:rgba(216,184,120,.1);color:var(--gold2);border:1px solid rgba(216,184,120,.2);padding:7px 12px;border-radius:30px;font-size:10px;font-weight:700;letter-spacing:.2px}
.content-grid{display:grid;grid-template-columns:minmax(0,1.5fr) minmax(250px,.8fr);gap:22px;align-items:start}
.card{background:linear-gradient(145deg,rgba(20,29,40,.98),rgba(14,21,30,.98));border:1px solid var(--line);border-radius:18px;padding:25px;margin-bottom:20px;box-shadow:0 15px 45px rgba(0,0,0,.13)}
.card-heading{display:flex;align-items:center;gap:12px;margin-bottom:24px}
.heading-icon{width:39px;height:39px;display:grid;place-items:center;background:rgba(216,184,120,.1);color:var(--gold);border:1px solid rgba(216,184,120,.13);border-radius:12px}
.card-heading h3{font-size:14px;font-weight:700;color:#f4f0e8}.card-heading p{font-size:10px;color:#8e98a5;margin-top:5px}
.form-group{margin-bottom:19px}.form-group label{display:block;font-size:11px;font-weight:650;color:#c9c9c4;margin-bottom:9px}
.input-wrap{position:relative}.input-wrap i{position:absolute;left:15px;top:50%;transform:translateY(-50%);color:#a18b64;font-size:12px}
.form-group input{width:100%;height:48px;background:#0b1119;border:1px solid #293340;border-radius:11px;padding:0 15px 0 43px;color:#f7f4ed;font-family:inherit;font-size:12px;outline:none;transition:.22s}
.form-group input:focus{border-color:var(--gold);box-shadow:0 0 0 3px rgba(216,184,120,.1);background:#0e151e}
.form-group input::placeholder{color:#66717e}.form-hint{color:#818c99;font-size:10px;margin-top:8px;line-height:1.6}
.save-btn{height:47px;padding:0 22px;background:linear-gradient(120deg,#e6cc98,#b38b50);color:#17130d;border:0;border-radius:11px;font-family:inherit;font-size:11px;font-weight:800;cursor:pointer;display:inline-flex;align-items:center;gap:9px;transition:.22s;box-shadow:0 8px 22px rgba(216,184,120,.13)}
.save-btn:hover{transform:translateY(-2px);box-shadow:0 12px 28px rgba(216,184,120,.22);filter:brightness(1.05)}
.alert{padding:14px 16px;border-radius:11px;margin-bottom:20px;font-size:11px;line-height:1.5}
.alert.error{background:rgba(255,95,110,.09);border:1px solid rgba(255,95,110,.2);color:#ff9ba4}
.alert.success{background:rgba(60,205,145,.09);border:1px solid rgba(60,205,145,.2);color:#7ce4b5}
.info-item{display:flex;justify-content:space-between;align-items:center;padding:15px 0;border-bottom:1px solid rgba(255,255,255,.055);gap:12px}
.info-item:last-child{border-bottom:0}.info-item span{color:#8d98a5;font-size:10px}.info-item strong{font-size:10px;text-align:right;overflow-wrap:anywhere;color:#e9e5dc}
.security-note{background:rgba(216,184,120,.07);border:1px solid rgba(216,184,120,.14);border-radius:12px;padding:15px;color:#d7c39c;font-size:10px;line-height:1.8}
.security-note i{margin-right:6px;color:var(--gold)}
.logout-btn{width:100%;margin-top:18px;display:flex;align-items:center;justify-content:center;gap:9px;padding:13px;border-radius:11px;text-decoration:none;color:#ff929b;background:rgba(255,91,110,.06);border:1px solid rgba(255,91,110,.13);font-size:11px;font-weight:700;transition:.2s}
.logout-btn:hover{background:rgba(255,91,110,.13)}
@media(max-width:1050px){.main{padding:30px 25px}.content-grid{grid-template-columns:1fr}}
@media(max-width:700px){.sidebar{position:relative;width:100%;height:auto;padding:17px 15px}.logo{margin-bottom:17px}.menu-label,.sidebar-bottom{display:none}.nav-links{flex-direction:row;flex-wrap:wrap;gap:5px}.nav-links a{padding:9px 10px;font-size:10px}.nav-links a i{width:auto}.main{margin-left:0;padding:24px 15px}.topbar h1{font-size:23px}.profile-banner{padding:20px;gap:15px}.avatar{width:67px;height:67px;font-size:22px;border-radius:19px}.profile-info h2{font-size:17px}.card{padding:19px}}
@media(prefers-reduced-motion:reduce){*,*:before,*:after{scroll-behavior:auto!important;transition:none!important}}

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

        <?php if ($user["role"] === "admin"): ?>
            <a href="users.php">
                <i class="fa-solid fa-users"></i> Përdoruesit
            </a>

            <a href="reports.php">
                <i class="fa-solid fa-chart-pie"></i> Raportet
            </a>
        <?php endif; ?>

        <a href="profile.php" class="active">
            <i class="fa-solid fa-user"></i> Profili im
        </a>

        <a href="settings.php">
            <i class="fa-solid fa-gear"></i> Settings
        </a>
    </nav>

    <div class="sidebar-bottom">
        <div class="sidebar-user">
            <div class="small-avatar"><?= e($initials) ?></div>
            <div>
                <h4><?= e($user["full_name"]) ?></h4>
                <p><?= e($role) ?></p>
            </div>
        </div>
    </div>

</aside>

<main class="main">

    <div class="topbar">
        <div>
            <h1>Profili im</h1>
            <p>Menaxho informacionet dhe sigurinë e llogarisë tënde.</p>
        </div>

        <div class="top-icon">
            <i class="fa-solid fa-user"></i>
        </div>
    </div>

    <section class="profile-banner">

        <div class="avatar">
            <?= e($initials) ?>
        </div>

        <div class="profile-info">
            <h2><?= e($user["full_name"]) ?></h2>
            <p><?= e($user["email"]) ?></p>

            <span class="role-badge">
                <i class="fa-solid fa-shield-halved"></i>
                <?= e($role) ?>
            </span>
        </div>

    </section>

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

    <div class="content-grid">

        <div>

            <form method="POST" action="profile.php">

                <input type="hidden" name="csrf_token"
                       value="<?= e($_SESSION["csrf_token"]) ?>">

                <div class="card">

                    <div class="card-heading">
                        <div class="heading-icon">
                            <i class="fa-solid fa-user-pen"></i>
                        </div>

                        <div>
                            <h3>Informacionet personale</h3>
                            <p>Përditëso të dhënat e llogarisë tënde.</p>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Emri i plotë</label>

                        <div class="input-wrap">
                            <i class="fa-solid fa-user"></i>
                            <input
                                type="text"
                                name="full_name"
                                maxlength="100"
                                value="<?= e($user["full_name"]) ?>"
                                placeholder="Shkruaj emrin tënd"
                                required
                            >
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Adresa e email-it</label>

                        <div class="input-wrap">
                            <i class="fa-solid fa-envelope"></i>
                            <input
                                type="email"
                                name="email"
                                maxlength="150"
                                value="<?= e($user["email"]) ?>"
                                placeholder="example@email.com"
                                required
                            >
                        </div>
                    </div>

                </div>

                <div class="card">

                    <div class="card-heading">
                        <div class="heading-icon">
                            <i class="fa-solid fa-lock"></i>
                        </div>

                        <div>
                            <h3>Ndrysho fjalëkalimin</h3>
                            <p>Plotëso vetëm nëse dëshiron fjalëkalim të ri.</p>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Fjalëkalimi aktual</label>

                        <div class="input-wrap">
                            <i class="fa-solid fa-key"></i>
                            <input
                                type="password"
                                name="current_password"
                                placeholder="Fjalëkalimi aktual"
                                autocomplete="current-password"
                            >
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Fjalëkalimi i ri</label>

                        <div class="input-wrap">
                            <i class="fa-solid fa-lock"></i>
                            <input
                                type="password"
                                name="new_password"
                                placeholder="Minimum 8 karaktere"
                                minlength="8"
                                autocomplete="new-password"
                            >
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Konfirmo fjalëkalimin e ri</label>

                        <div class="input-wrap">
                            <i class="fa-solid fa-shield-halved"></i>
                            <input
                                type="password"
                                name="confirm_password"
                                placeholder="Përsërite fjalëkalimin"
                                autocomplete="new-password"
                            >
                        </div>

                        <p class="form-hint">
                            Për siguri, kërkohet fjalëkalimi aktual për ta ndryshuar atë.
                        </p>
                    </div>

                    <button type="submit" class="save-btn">
                        <i class="fa-solid fa-floppy-disk"></i>
                        Ruaj ndryshimet
                    </button>

                </div>

            </form>

        </div>

        <div>

            <div class="card">

                <div class="card-heading">
                    <div class="heading-icon">
                        <i class="fa-solid fa-id-card"></i>
                    </div>

                    <div>
                        <h3>Detajet e llogarisë</h3>
                        <p>Informacionet e profilit tënd.</p>
                    </div>
                </div>

                <div class="info-item">
                    <span>ID e përdoruesit</span>
                    <strong>#<?= e($user["id"]) ?></strong>
                </div>

                <div class="info-item">
                    <span>Roli</span>
                    <strong><?= e($role) ?></strong>
                </div>

                <div class="info-item">
                    <span>Anëtar që nga</span>
                    <strong><?= e($createdDate) ?></strong>
                </div>

                <div class="info-item">
                    <span>Statusi</span>
                    <strong style="color:#65e6ae;">
                        <i class="fa-solid fa-circle-check"></i> Aktiv
                    </strong>
                </div>

            </div>

            <div class="card">

                <div class="card-heading">
                    <div class="heading-icon">
                        <i class="fa-solid fa-shield-halved"></i>
                    </div>

                    <div>
                        <h3>Siguria</h3>
                        <p>Mbrojtja e llogarisë.</p>
                    </div>
                </div>

                <div class="security-note">
                    <i class="fa-solid fa-lock"></i>
                    Fjalëkalimet ruhen të enkriptuara duke përdorur
                    mekanizmin e sigurt të PHP password_hash().
                </div>

                <a href="logout.php" class="logout-btn">
                    <i class="fa-solid fa-right-from-bracket"></i>
                    Dil nga llogaria
                </a>

            </div>

        </div>

    </div>

</main>

</body>
</html>
