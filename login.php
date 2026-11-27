<?php

declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/auth.php';

if (administradorAutenticado()) {
    header('Location: admin.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario = trim((string)($_POST['usuario'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $administrador = null;

    if ($usuario !== '' && $password !== '') {
        $stmt = getDB()->prepare('SELECT id,usuario,password_hash,nombre FROM usuarios_admin WHERE usuario=:usuario LIMIT 1');
        $stmt->execute([':usuario' => $usuario]);
        $administrador = $stmt->fetch() ?: null;
    }

    if ($administrador && password_verify($password, (string)$administrador['password_hash'])) {
        iniciarSesionAdministrador($administrador);
        header('Location: admin.php');
        exit;
    }

    $error = 'Usuario o contraseña incorrectos.';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Admin Panel ✦</title>
  <link rel="preconnect" href="https://fonts.googleapis.com"/>
  <link href="https://fonts.googleapis.com/css2?family=Press+Start+2P&family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet"/>
  <style>
    :root{--pk1:#ffb3cc;--pk2:#ff85aa;--pk3:#ffd6e8;--li:#cc99e0;--pearl:#fff8fc;--silver:#d4b8c8;--text:#5a2a4a;--pf:'Press Start 2P',monospace;--nf:'Nunito',sans-serif}
    *{box-sizing:border-box;margin:0;padding:0}
    body{min-height:100vh;display:grid;place-items:center;padding:24px;font-family:var(--nf);color:var(--text);background:radial-gradient(circle at 20% 20%,#fff0f8 0 18%,transparent 42%),radial-gradient(circle at 80% 75%,#f8e8ff 0 20%,transparent 46%),linear-gradient(135deg,#fff0f8,#fce8f4,#f8e8ff)}
    form{width:min(360px,100%);padding:24px;background:var(--pearl);border:3px double var(--silver);box-shadow:6px 6px 0 rgba(204,153,224,.45)}
    label{display:block;margin:0 0 6px;font-family:var(--pf);font-size:8px;line-height:1.6}
    input{width:100%;margin-bottom:16px;padding:11px 12px;color:var(--text);background:#fff;border:2px solid var(--silver);border-radius:3px;font-family:var(--nf);font-size:14px;outline:none}
    input:focus{border-color:var(--pk2);box-shadow:0 0 0 3px rgba(255,133,170,.2)}
    button{width:100%;padding:12px;color:#fff;background:linear-gradient(135deg,var(--pk2),var(--li));border:2px solid var(--silver);box-shadow:3px 3px 0 var(--silver);font-family:var(--pf);font-size:8px;line-height:1.5;cursor:pointer}
    button:hover{filter:brightness(1.05);transform:translateY(-1px)}
    .error{margin-bottom:14px;padding:9px;color:#a71d3c;background:#ffe0ea;border:1px solid #ffb3cc;font-size:12px;font-weight:800;text-align:center}
  </style>
</head>
<body>
  <form method="post" action="login.php" autocomplete="on">
    <?php if ($error !== ''): ?><p class="error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
    <label for="usuario">Usuario</label>
    <input id="usuario" name="usuario" type="text" maxlength="60" autocomplete="username" required/>
    <label for="password">Contraseña</label>
    <input id="password" name="password" type="password" maxlength="255" autocomplete="current-password" required/>
    <button type="submit">Entrar</button>
  </form>
</body>
</html>
