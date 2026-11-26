<?php
/**
 * login.php — Acceso al Panel de Administración
 * Estética Y2K rosa pastel, validación PDO + password_verify()
 */
declare(strict_types=1);

/* ── Detectar si PHP/Apache están disponibles ─────────────── */
$serverOk = function_exists('password_verify') && extension_loaded('pdo_mysql');

require_once __DIR__ . '/config/auth.php';

$error = '';
$dbError = false;

if ($serverOk) {
    require_once __DIR__ . '/config/db.php';
    sessionStart();
    if (isLoggedIn()) { header('Location: admin.php'); exit; }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_POST['csrf_token'] ?? '';
        $sess  = $_SESSION['csrf_login'] ?? '';

        if (!hash_equals($sess, $token)) {
            $error = 'Token inválido. Recarga la página e intenta de nuevo.';
        } else {
            $usuario = trim($_POST['usuario'] ?? '');
            $pass    = $_POST['password']     ?? '';

            if ($usuario === '' || $pass === '') {
                $error = 'Por favor completa ambos campos.';
            } else {
                try {
                    $pdo  = getDB();
                    $stmt = $pdo->prepare(
                        "SELECT id, password_hash, nombre FROM usuarios_admin WHERE usuario = :u LIMIT 1"
                    );
                    $stmt->execute([':u' => $usuario]);
                    $row  = $stmt->fetch();

                    if ($row && password_verify($pass, $row['password_hash'])) {
                        regenerateSession();
                        $_SESSION['admin_id']      = $row['id'];
                        $_SESSION['admin_nombre']  = $row['nombre'];
                        $_SESSION['admin_usuario'] = $usuario;
                        header('Location: admin.php');
                        exit;
                    } else {
                        sleep(1); // anti-brute-force
                        $error = 'Usuario o contraseña incorrectos.';
                    }
                } catch (PDOException $e) {
                    $dbError = true;
                    $error   = 'No se pudo conectar a la base de datos. ¿Está MySQL activo en XAMPP?';
                }
            }
        }
    }
    $csrf = bin2hex(random_bytes(16));
    $_SESSION['csrf_login'] = $csrf;
} else {
    $csrf = '';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Admin Login ✦</title>
  <link rel="preconnect" href="https://fonts.googleapis.com"/>
  <link href="https://fonts.googleapis.com/css2?family=Press+Start+2P&family=Nunito:wght@400;600;700&display=swap" rel="stylesheet"/>
  <style>
/* ── Variables ───────────────────────────────────────────── */
:root{
  --pk1:#ffb3cc;--pk2:#ff85aa;--pk3:#ffd6e8;
  --li1:#e8c8f0;--li2:#cc99e0;
  --pearl:#fff8fc;--silver:#d4b8c8;--text:#5a2a4a;
  --win-bar:linear-gradient(90deg,#e889b4,#d070a0 40%,#b060c0);
  --pf:'Press Start 2P',monospace;
  --nf:'Nunito',sans-serif;
}
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
html,body{
  min-height:100vh;font-family:var(--nf);
  background:linear-gradient(135deg,#ffd6e8 0%,#e8c8f0 50%,#ffd6e8 100%);
  display:flex;align-items:center;justify-content:center;overflow:hidden;
}

/* Marquee fondo */
body::before{
  content:'✦ ♡ ✦ ♡ ✦ ♡ ✦ ♡ ✦ ♡ ✦ ♡ ✦ ♡ ✦ ♡ ✦ ♡ ✦ ♡ ✦ ♡ ✦ ♡ ✦ ♡ ✦ ♡ ✦ ♡ ✦ ♡ ✦ ♡ ✦ ♡ ✦ ♡ ✦ ♡ ✦ ♡';
  position:fixed;top:0;left:0;right:0;
  font-family:var(--pf);font-size:7px;
  color:rgba(255,133,170,.22);
  white-space:nowrap;overflow:hidden;pointer-events:none;
  padding:10px 0;letter-spacing:6px;
  animation:marquee 22s linear infinite;
}
@keyframes marquee{from{transform:translateX(0)}to{transform:translateX(-50%)}}

/* Corazones flotantes de fondo */
body::after{
  content:'♡ ♡ ♡ ♡ ♡ ♡ ♡ ♡ ♡ ♡ ♡ ♡ ♡ ♡ ♡ ♡ ♡ ♡ ♡ ♡ ♡ ♡ ♡ ♡ ♡ ♡ ♡ ♡ ♡ ♡';
  position:fixed;bottom:0;left:0;right:0;
  font-family:var(--pf);font-size:9px;
  color:rgba(204,153,224,.18);
  white-space:nowrap;overflow:hidden;pointer-events:none;
  padding:8px 0;letter-spacing:8px;
  animation:marquee 28s linear infinite reverse;
}

/* ── Ventana Win98 ────────────────────────────────────────── */
.login-window{
  width:min(400px,94vw);
  background:var(--pearl);
  border:2px solid var(--silver);
  border-radius:8px;
  box-shadow:
    inset 1px 1px 0 rgba(255,255,255,.85),
    inset -1px -1px 0 rgba(180,120,160,.4),
    4px 4px 0 var(--silver),
    8px 8px 22px rgba(200,100,160,.22);
  overflow:hidden;
  animation:pop-in .4s cubic-bezier(.22,1,.36,1) both;
}
@keyframes pop-in{from{transform:scale(.88);opacity:0}to{transform:scale(1);opacity:1}}

/* Barra de título */
.win-bar{
  background:var(--win-bar);height:30px;
  display:flex;align-items:center;padding:0 10px;gap:8px;
}
.win-bar-icon{font-size:14px}
.win-bar-title{
  flex:1;font-family:var(--pf);font-size:8px;color:#fff;
  text-shadow:1px 1px 0 rgba(0,0,0,.3);letter-spacing:1px;
}
.win-bar-dots{display:flex;gap:4px}
.wbd{width:12px;height:12px;border-radius:50%;border:1.5px solid rgba(255,255,255,.5)}
.wbd-r{background:rgba(255,100,120,.7)}
.wbd-y{background:rgba(255,200,80,.7)}
.wbd-g{background:rgba(100,220,120,.7)}

/* Cuerpo */
.win-body{padding:28px 24px 24px}

/* Logo superior */
.login-logo{text-align:center;margin-bottom:22px}
.login-logo .logo-icon{font-size:38px;display:block;margin-bottom:8px;animation:heartbeat 2s ease-in-out infinite}
@keyframes heartbeat{0%,100%{transform:scale(1)}40%{transform:scale(1.2)}55%{transform:scale(1)}70%{transform:scale(1.1)}}
.login-logo .logo-title{
  display:block;font-family:var(--pf);font-size:9px;
  color:var(--pk2);letter-spacing:2px;
  text-shadow:1px 1px 0 var(--li2);
}
.login-logo .logo-sub{
  display:block;font-size:11px;color:var(--li2);margin-top:4px;
}

/* Aviso sin servidor */
.server-warning{
  background:linear-gradient(135deg,#fff3cd,#ffe8f0);
  border:2px solid #ffb3cc;border-radius:6px;
  padding:14px 16px;margin-bottom:16px;
}
.server-warning h3{font-family:var(--pf);font-size:8px;color:#cc2244;margin-bottom:8px}
.server-warning p{font-size:12px;line-height:1.6;color:var(--text)}
.server-warning code{background:#ffd6e8;padding:1px 5px;border-radius:3px;font-size:11px}

/* Formulario */
.form-group{margin-bottom:14px}
label{display:block;font-family:var(--pf);font-size:7px;color:var(--text);margin-bottom:5px}
input[type="text"],input[type="password"]{
  width:100%;padding:10px 12px;
  background:var(--pearl);border:2px solid var(--silver);
  border-radius:3px;font-family:var(--nf);font-size:14px;color:var(--text);
  outline:none;transition:border-color .15s,box-shadow .15s;
}
input:focus{border-color:var(--pk2);box-shadow:0 0 0 2px rgba(255,133,170,.2)}

/* Botón */
.btn-login{
  width:100%;padding:12px;
  background:linear-gradient(135deg,var(--pk2),var(--li2));
  color:#fff;border:2px solid var(--silver);border-radius:3px;
  font-family:var(--pf);font-size:8px;letter-spacing:2px;cursor:pointer;
  box-shadow:2px 2px 0 var(--silver);
  text-shadow:1px 1px 0 rgba(80,0,60,.3);
  margin-top:6px;transition:filter .15s,transform .1s;
}
.btn-login:hover{filter:brightness(1.08);transform:translateY(-1px)}
.btn-login:active{transform:translateY(1px);box-shadow:1px 1px 0 var(--silver)}

/* Error */
.error-msg{
  background:#ffe0ea;border:1.5px solid var(--pk2);border-radius:4px;
  padding:9px 12px;font-size:12px;color:#c0205a;
  margin-bottom:14px;text-align:center;
  display:flex;align-items:center;gap:6px;justify-content:center;
}

/* Info hint */
.login-hint{
  margin-top:12px;padding:10px 12px;
  background:var(--pk3);border:1.5px dashed var(--pk1);border-radius:4px;
  font-size:11px;color:var(--text);line-height:1.6;text-align:center;
}
.login-hint strong{color:var(--pk2)}

/* Volver link */
.back-link{
  display:block;text-align:center;margin-top:14px;
  font-family:var(--pf);font-size:7px;color:var(--li2);
  text-decoration:none;transition:color .15s;
}
.back-link:hover{color:var(--pk2)}

/* Divisor decorativo */
.deco-div{
  text-align:center;font-family:var(--pf);font-size:6px;
  color:var(--pk1);letter-spacing:3px;margin:14px 0;
}
  </style>
</head>
<body>
<div class="login-window">

  <!-- Barra de título -->
  <div class="win-bar">
    <span class="win-bar-icon">✦</span>
    <span class="win-bar-title">Acceso admin</span>
    <div class="win-bar-dots">
      <div class="wbd wbd-r"></div>
      <div class="wbd wbd-y"></div>
      <div class="wbd wbd-g"></div>
    </div>
  </div>

  <!-- Cuerpo -->
  <div class="win-body">

    <div class="login-logo">
      <span class="logo-icon">✦</span>
      <span class="logo-title">PANEL ADMIN</span>
      <span class="logo-sub">Portfolio Influencer ✦</span>
    </div>

    <?php if (!$serverOk): ?>
    <!-- Sin Apache/PHP activo -->
    <div class="server-warning">
      <h3>✦ Servidor no disponible</h3>
      <p>
        Para acceder al panel de administración necesitas abrir este archivo
        a través de <strong>Apache + MySQL en XAMPP</strong>.<br><br>
        1. Abre el <strong>XAMPP Control Panel</strong><br>
        2. Haz clic en <strong>Start</strong> junto a <code>Apache</code> y <code>MySQL</code><br>
        3. Accede desde: <code>http://localhost/paginaa2/login.php</code>
      </p>
    </div>
    <a class="back-link" href="index.html">← volver al portfolio</a>

    <?php else: ?>

    <?php if ($error): ?>
      <p class="error-msg">
        ✦
        <?= htmlspecialchars($error) ?>
      </p>
    <?php endif; ?>

    <?php if ($dbError): ?>
    <div class="server-warning">
      <h3>✦ Error de base de datos</h3>
      <p>
        MySQL no está activo o la base de datos <code>portafolio_influencer</code> no existe.<br><br>
        1. Inicia <strong>MySQL</strong> en XAMPP<br>
        2. Abre <code>http://localhost/paginaa2/api/setup_db.php</code> para crear las tablas<br>
        3. Vuelve aquí e inicia sesión
      </p>
    </div>
    <?php else: ?>

    <form method="POST" action="login.php" autocomplete="off">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>"/>

      <div class="form-group">
        <label for="usuario">✦ Usuario</label>
        <input type="text" id="usuario" name="usuario"
               value="<?= htmlspecialchars($_POST['usuario'] ?? '') ?>"
               placeholder="tu usuario..." maxlength="60"
               required autofocus/>
      </div>

      <div class="form-group">
        <label for="password">✦ Contraseña</label>
        <input type="password" id="password" name="password"
               placeholder="••••••••" maxlength="128" required/>
      </div>

      <button type="submit" class="btn-login">✦ Entrar al Panel</button>
    </form>

    <div class="login-hint">
      Primera vez: ejecuta <strong>setup_db.php</strong> para crear las tablas<br>
      Usuario por defecto: <strong>admin</strong> / Contraseña: <strong>admin123</strong>
    </div>

    <?php endif; ?>

    <div class="deco-div">✦ · ✦ · ✦</div>
    <a class="back-link" href="index.html">← volver al portfolio</a>

    <?php endif; ?>

  </div><!-- /win-body -->
</div><!-- /login-window -->
</body>
</html>
