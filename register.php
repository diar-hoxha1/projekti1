
<?php
session_start();
require_once "db.php";

if (isset($_SESSION["user_id"])) {
    header("Location: dashboard.php");
    exit;
}

$error = "";
$success = false;

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $name = trim($_POST["full_name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($name == "" || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Plotëso emrin dhe email-in saktë.";
    }
    elseif (strlen($password) < 8) {
        $error = "Fjalëkalimi duhet të ketë së paku 8 karaktere.";
    }
    else {
        try {
            $stmt = $pdo->prepare("INSERT INTO users (full_name, email, password, role) VALUES (?, ?, ?, 'worker')");

            $stmt->execute([
                $name,
                $email,
                password_hash($password, PASSWORD_DEFAULT)
            ]);

            $success = true;

        } catch (PDOException $e) {

            if ($e->getCode() == "23000") {
                $error = "Ky email është regjistruar më parë.";
            }
            else {
                error_log($e->getMessage());
                $error = "Ndodhi një gabim gjatë regjistrimit.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#080b16">

    <title>TaskFlow - Krijo llogari</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <style>

:root{--bg:#080b10;--panel:#111821;--line:rgba(226,190,120,.16);--gold:#d8b878;--gold2:#f0d8a6;--text:#f5f1e8;--muted:#9299a5}
*{box-sizing:border-box}
body{margin:0;font-family:Inter,system-ui,sans-serif;background:#080b10;color:var(--text);min-height:100vh;overflow-x:hidden}
.login-page{min-height:100vh;display:flex;justify-content:center;align-items:center;padding:42px 18px;position:relative;isolation:isolate;overflow:hidden;background:radial-gradient(ellipse at 16% 12%,rgba(216,184,120,.14),transparent 38%),radial-gradient(ellipse at 88% 86%,rgba(89,113,133,.12),transparent 40%),#080b10}
.login-page:before,.login-page:after{content:"";position:absolute;width:420px;height:420px;border-radius:50%;filter:blur(110px);opacity:.22;z-index:-1;animation:floatGlow 12s ease-in-out infinite alternate}
.login-page:before{background:#b58d4d;top:-210px;left:-160px}.login-page:after{background:#526a7b;bottom:-220px;right:-120px;animation-delay:-5s}
.login-card{width:100%;max-width:470px;padding:44px 42px 34px;position:relative;z-index:1;border:1px solid var(--line);border-radius:25px;background:linear-gradient(145deg,rgba(21,30,40,.96),rgba(12,18,26,.96));backdrop-filter:blur(24px);box-shadow:0 30px 100px rgba(0,0,0,.48),inset 0 1px 0 rgba(255,255,255,.04);animation:cardEnter .7s cubic-bezier(.2,.8,.2,1) both}
.login-card:before{content:"";position:absolute;top:0;left:17%;right:17%;height:1px;background:linear-gradient(90deg,transparent,#f0d8a6,#a7834b,transparent)}
.logo{width:62px;height:62px;display:flex;align-items:center;justify-content:center;margin:0 auto 23px;border-radius:19px;color:#1b160e;font-size:27px;font-weight:900;background:linear-gradient(145deg,#f0d8a6,#a98042);box-shadow:0 10px 35px rgba(216,184,120,.2);transition:.3s}
.logo:hover{transform:translateY(-3px) rotate(-4deg)}
.login-card h1{text-align:center;font-size:30px;font-weight:800;letter-spacing:-1.2px;margin:0 0 10px;color:#fff}
.subtitle{text-align:center;color:#9ca5b0;font-size:12px;margin:0 0 30px;line-height:1.8}
.login-card form{display:flex;flex-direction:column}
.login-card label{font-size:10px;font-weight:800;color:#d4d0c7;margin:0 0 9px;letter-spacing:1px}
.login-card input{width:100%;height:52px;padding:0 15px;margin-bottom:19px;color:#fff;font-family:inherit;font-size:12px;background:rgba(255,255,255,.035);border:1px solid rgba(255,255,255,.1);border-radius:11px;outline:none;transition:.22s}
.login-card input::placeholder{color:#66717e}.login-card input:hover{border-color:rgba(216,184,120,.35)}.login-card input:focus{background:rgba(255,255,255,.055);border-color:var(--gold);box-shadow:0 0 0 4px rgba(216,184,120,.1)}
.password-wrap{position:relative}.password-wrap input{padding-right:52px}.toggle-password{position:absolute;right:13px;top:15px;border:0;background:transparent;color:#a9a18f;cursor:pointer;font-size:15px;padding:3px}
.password-meter{height:4px;background:#27313a;border-radius:9px;margin:-10px 0 18px;overflow:hidden}.password-meter span{display:block;height:100%;width:0;background:linear-gradient(90deg,#c47b66,#d8b878,#56d6a0);transition:width .25s}
.password-caption{font-size:10px;color:#818b97;margin:-11px 0 17px}
.login-button{width:100%;height:53px;margin-top:5px;border:0;border-radius:11px;cursor:pointer;color:#17130d;font-family:inherit;font-size:12px;font-weight:850;letter-spacing:.3px;background:linear-gradient(110deg,#ecd3a1,#b48b50);box-shadow:0 10px 28px rgba(216,184,120,.15);transition:.25s}
.login-button:hover{transform:translateY(-2px);box-shadow:0 15px 35px rgba(216,184,120,.24);filter:brightness(1.06)}.login-button:active{transform:translateY(0) scale(.99)}
.error,.success{padding:13px 15px;margin-bottom:20px;border-radius:11px;font-size:11px;line-height:1.6}
.error{color:#ff9eaa;background:rgba(255,70,100,.08);border:1px solid rgba(255,70,100,.2)}.success{text-align:center;color:#7ce9b1;background:rgba(40,210,130,.08);border:1px solid rgba(40,210,130,.18)}
.success a{display:inline-block;margin-top:11px;color:#f0d8a6;font-weight:700;text-decoration:none}.success a:hover{color:white}
.signup{text-align:center;margin:25px 0 0;color:#9299a5;font-size:11px}.signup a{color:var(--gold2);font-weight:750;text-decoration:none;margin-left:4px}.signup a:hover{color:#fff}
.login-footer{text-align:center;margin-top:24px;font-size:9px;color:#69737f;letter-spacing:2px;text-transform:uppercase}
@keyframes cardEnter{from{opacity:0;transform:translateY(22px) scale(.98)}to{opacity:1;transform:translateY(0) scale(1)}}
@keyframes floatGlow{from{transform:translate(0,0)}to{transform:translate(40px,32px)}}
@media(max-width:520px){.login-page{padding:22px 14px}.login-card{padding:34px 23px 27px;border-radius:21px}.login-card h1{font-size:26px}.logo{width:55px;height:55px}}
@media(prefers-reduced-motion:reduce){*,*:before,*:after{animation-duration:.01ms!important;transition-duration:.01ms!important}}

</style>
<link rel="stylesheet" href="agency-os.css?v=agency20261216">
</head>

<body>

<div class="login-page">

    <div class="login-card">

        <div class="logo">✓</div>

        <h1>Krijo llogari</h1>
        <p class="subtitle">
            Bashkohu me ekipin dhe menaxho detyrat në TaskFlow.
        </p>

        <?php if ($error != ""): ?>
            <div class="error">
                <?= htmlspecialchars($error, ENT_QUOTES, "UTF-8") ?>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>

            <div class="success">
                Llogaria u krijua me sukses!
                <br>
                <a href="index.php">Kyçu në llogarinë tënde →</a>
            </div>

        <?php else: ?>

            <form method="POST">

                <label for="full_name">EMRI DHE MBIEMRI</label>
                <input
                    id="full_name"
                    name="full_name"
                    type="text"
                    maxlength="100"
                    placeholder="Shkruaj emrin tënd"
                    autocomplete="name"
                    required
                >

                <label for="email">EMAIL ADRESA</label>
                <input
                    id="email"
                    type="email"
                    name="email"
                    maxlength="150"
                    placeholder="emri@example.com"
                    autocomplete="email"
                    required
                >

                <label for="password">FJALËKALIMI</label>
                <div class="password-wrap">
                    <input
                        id="password"
                        type="password"
                        name="password"
                        minlength="8"
                        placeholder="Minimum 8 karaktere"
                        autocomplete="new-password"
                        required
                    >
                    <button class="toggle-password" type="button" aria-label="Shfaq fjalëkalimin" onclick="togglePassword()">
                        <i class="fa-regular fa-eye" id="passwordEye"></i>
                    </button>
                </div>
                <div class="password-meter"><span id="passwordStrength"></span></div>
                <p class="password-caption" id="passwordCaption">Siguria e fjalëkalimit</p>

                <button class="login-button" type="submit">
                    Krijo llogarinë →
                </button>

            </form>

        <?php endif; ?>

        <p class="signup">
            Ke llogari?
            <a href="index.php">Kyçu këtu</a>
        </p>

        <div class="login-footer">
            TASKFLOW · WORK SMARTER
        </div>

    </div>

</div>

<script>
function togglePassword() {
    const input = document.getElementById("password");
    const eye = document.getElementById("passwordEye");
    const visible = input.type === "password";
    input.type = visible ? "text" : "password";
    eye.className = visible ? "fa-regular fa-eye-slash" : "fa-regular fa-eye";
}
const passwordInput = document.getElementById("password");
if (passwordInput) {
    passwordInput.addEventListener("input", () => {
        const value = passwordInput.value;
        let score = 0;
        if (value.length >= 8) score++;
        if (/[A-Z]/.test(value)) score++;
        if (/[a-z]/.test(value)) score++;
        if (/[0-9]/.test(value)) score++;
        if (/[^A-Za-z0-9]/.test(value)) score++;
        const meter = document.getElementById("passwordStrength");
        const caption = document.getElementById("passwordCaption");
        meter.style.width = (score * 20) + "%";
        caption.textContent = value.length === 0 ? "Siguria e fjalëkalimit" :
            score <= 2 ? "Fjalëkalim i dobët" : score <= 3 ? "Fjalëkalim mesatar" : "Fjalëkalim i fortë";
    });
}
</script>
</body>
</html>
