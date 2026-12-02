<?php

$env = require __DIR__ . '/../env.php';
require_once __DIR__ . '/permisos.php';
asegurar_rol();
try {
    $pdo = new PDO(
        "mysql:host={$env['DB_HOST']};dbname={$env['DB_NAME']};charset={$env['DB_CHARSET']}",
        $env['DB_USER'], $env['DB_PASS'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );
} catch (PDOException $e) {
    die('Error de conexión: ' . $e->getMessage());
}

$error_message   = '';
$success_message = '';
$current_view    = 'login';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'register' && !registro_abierto()) {
        $error_message = 'El registro está cerrado. Pida al dueño que cree su cuenta.';
        $action = 'bloqueado';
    }

    /* ── LOGIN ── */
  if ($action === 'login') {
    $correo   = trim($_POST['email']    ?? '');
    $password = trim($_POST['password'] ?? '');

    if (empty($correo) || empty($password)) {
        $error_message = 'Por favor completa todos los campos.';
    } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        $error_message = 'El correo electrónico no es válido.';
    } else {
        $stmt = $pdo->prepare(
            "SELECT id_usuario, nombre, apellido_paterno, correo, contrasena, activo
             FROM usuarios WHERE correo = :correo LIMIT 1"
        );
        $stmt->execute([':correo' => $correo]);
        $usuario = $stmt->fetch();

        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        $bloq = false;
        try {
            LogsModel::asegurarTabla();
            $q = $pdo->prepare("SELECT COUNT(*) FROM auditoria WHERE accion = 'login_fallido' AND ip = ? AND fecha > (NOW() - INTERVAL 10 MINUTE)");
            $q->execute([$ip]);
            $bloq = (int)$q->fetchColumn() >= 5;
        } catch (Throwable $e) {}

        if ($bloq) {
            $error_message = 'Demasiados intentos fallidos. Espere 10 minutos.';
        } elseif (!$usuario || !clave_valida($password, (string)$usuario['contrasena'])) {
            try { LogsModel::registrar('sesion', 'login_fallido', 'Intento fallido con ' . $correo); } catch (Throwable $e) {}
            $error_message = 'Correo o contraseña incorrectos.';
        } elseif ($usuario['activo'] == 0) {
            $error_message = 'Tu cuenta está desactivada. Contacta al administrador.';
        } else {
            session_regenerate_id(true);
            if (!preg_match('/^\$2[aby]\$|^\$argon2/', (string)$usuario['contrasena'])) {
                try { $pdo->prepare("UPDATE usuarios SET contrasena = ? WHERE id_usuario = ?")->execute([hash_clave($password), $usuario['id_usuario']]); } catch (Throwable $e) {}
            }
            $_SESSION['id_usuario']  = $usuario['id_usuario'];
            $_SESSION['nombre']      = $usuario['nombre'];
            $_SESSION['apellido']    = $usuario['apellido_paterno'];
            $_SESSION['correo']      = $usuario['correo'];
            $_SESSION['autenticado'] = true;
            try { LogsModel::registrar('sesion', 'login', 'Inicio de sesión de ' . $usuario['correo']); } catch (Throwable $e) {}

            header('Location: index.php?menu=dashboard');
            exit;
        }
    }

    /* ── REGISTRO ── */
    } elseif ($action === 'register') {
        $nombre   = trim($_POST['nombre']     ?? '');
        $ap_pat   = trim($_POST['ap_paterno'] ?? '');
        $ap_mat   = trim($_POST['ap_materno'] ?? '');
        $correo   = trim($_POST['email']      ?? '');
        $password = trim($_POST['password']   ?? '');

        $solo_letras = '/^[a-zA-ZáéíóúÁÉÍÓÚñÑüÜ\s]+$/u';

        if (empty($nombre) || empty($ap_pat) || empty($correo) || empty($password)) {
            $error_message = 'Por favor completa todos los campos obligatorios.';
            $current_view  = 'register';
        } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            $error_message = 'El correo electrónico no es válido.';
            $current_view  = 'register';
        } elseif (strlen($password) < 4) {
            $error_message = 'La contraseña debe tener al menos 4 caracteres.';
            $current_view  = 'register';
        } elseif (!preg_match($solo_letras, $nombre)) {
            $error_message = 'El nombre solo puede contener letras.';
            $current_view  = 'register';
        } elseif (!preg_match($solo_letras, $ap_pat)) {
            $error_message = 'El apellido paterno solo puede contener letras.';
            $current_view  = 'register';
        } elseif (!empty($ap_mat) && !preg_match($solo_letras, $ap_mat)) {
            $error_message = 'El apellido materno solo puede contener letras.';
            $current_view  = 'register';
        } else {
            $stmt = $pdo->prepare("SELECT id_usuario FROM usuarios WHERE correo = :correo LIMIT 1");
            $stmt->execute([':correo' => $correo]);

            if ($stmt->fetch()) {
                $error_message = 'Este correo ya está registrado.';
                $current_view  = 'register';
            } else {
                $pdo->prepare(
                    "INSERT INTO usuarios (nombre, apellido_paterno, apellido_materno, correo, contrasena)
                     VALUES (:nombre, :ap_pat, :ap_mat, :correo, :contrasena)"
                )->execute([
                    ':nombre'     => $nombre,
                    ':ap_pat'     => $ap_pat,
                    ':ap_mat'     => $ap_mat,
                    ':correo'     => $correo,
                    ':contrasena' => hash_clave($password),
                ]);
                asegurar_rol();

                $success_message = '¡Cuenta creada exitosamente! Ya puedes iniciar sesión.';
                $current_view    = 'login';
            }
        }

    /* ── RECUPERAR ── */
    } elseif ($action === 'recover') {
        $correo  = trim($_POST['email'] ?? '');
        $captcha = isset($_POST['captcha']);

        if (empty($correo)) {
            $error_message = 'Por favor ingresa tu correo electrónico.';
            $current_view  = 'recover';
        } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            $error_message = 'El correo electrónico no es válido.';
            $current_view  = 'recover';
        } elseif (!$captcha) {
            $error_message = 'Por favor confirma que no eres un robot.';
            $current_view  = 'recover';
        } else {
            $success_message = 'Si el correo existe, recibirás las instrucciones en breve.';
            $current_view    = 'login';
        }
    }
}


function old(string $key, string $action_required = '', string $default = ''): string {
    if ($action_required !== '' && ($_POST['action'] ?? '') !== $action_required) {
        return $default;
    }
    return htmlspecialchars($_POST[$key] ?? $default, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Autenticación – Recicladora Diaz</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --canvas:       #F5F5F7;
            --surface:      #FFFFFF;
            --ink:          #1D1D1F;
            --ink-2:        #6E6E73;
            --ink-3:        #86868B;
            --line:         rgba(0,0,0,.08);
            --line-strong:  rgba(0,0,0,.16);
            --fill-2:       rgba(0,0,0,.06);
            --accent:       #0A7D4F;
            --accent-hover: #086B43;
            --accent-soft:  #E8F3EC;
            --accent-ring:  rgba(10,125,79,.22);
            --red:          #DC2626;
            --font:         -apple-system, BlinkMacSystemFont, "SF Pro Text", "Inter", "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            --font-display: -apple-system, BlinkMacSystemFont, "SF Pro Display", "Inter", "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            --ease:         cubic-bezier(.16,1,.3,1);
        }
        *, *::before, *::after { margin:0; padding:0; box-sizing:border-box; }
        body {
            font-family:var(--font); font-size:14px; line-height:1.45; color:var(--ink); background:var(--canvas);
            min-height:100vh; display:flex; justify-content:center; align-items:center; padding:96px 16px;
            -webkit-font-smoothing:antialiased; -moz-osx-font-smoothing:grayscale;
        }
        button, input { font-family:inherit; }
        :focus-visible { outline:3px solid var(--accent-ring); outline-offset:2px; }

        .auth-card {
            width:min(420px, 100%); display:flex; flex-direction:column; padding:44px 40px 36px;
            background:var(--surface); border:1px solid var(--line); border-radius:28px;
            animation:cardIn .7s var(--ease) both;
        }
        @keyframes cardIn { from{opacity:0;transform:translateY(16px) scale(.98)} to{opacity:1;transform:none} }

        .auth-left { display:flex; flex-direction:column; align-items:center; gap:4px; margin-bottom:28px; text-align:center; }
        .logo-box { display:flex; flex-direction:column; align-items:center; gap:14px; font-family:var(--font-display); font-size:17px; font-weight:600; letter-spacing:-.015em; color:var(--ink); }
        .logo-box i {
            width:56px; height:56px; border-radius:16px; display:grid; place-items:center;
            background:var(--accent); color:#fff; font-size:24px;
        }
        .auth-subtitle { font-size:13px; color:var(--ink-2); }
        .auth-right { display:flex; flex-direction:column; }

        .view { display:none; flex-direction:column; align-items:stretch; }
        .view.active { display:flex; }
        .view-title {
            font-family:var(--font-display); font-size:32px; font-weight:700; letter-spacing:-.03em; line-height:1.1;
            color:var(--ink); text-align:center; margin-bottom:28px;
        }

        .alert { width:100%; padding:11px 14px; border-radius:12px; font-size:13.5px; line-height:1.4; margin-bottom:16px; display:flex; align-items:flex-start; gap:9px; }
        .alert i { margin-top:2px; }
        .alert-error   { background:#FEF2F2; color:#B91C1C; }
        .alert-success { background:var(--accent-soft); color:#08643F; }

        .input-wrap {
            display:flex; align-items:center; width:100%; height:48px; padding:0 16px; margin-bottom:12px;
            background:var(--surface); border:1px solid var(--line-strong); border-radius:12px;
            transition:border-color .2s var(--ease), box-shadow .2s var(--ease);
        }
        .input-wrap:focus-within { border-color:var(--accent); box-shadow:0 0 0 4px var(--accent-ring); }
        .input-wrap i { width:18px; margin-right:12px; flex-shrink:0; text-align:center; font-size:14px; color:var(--ink-3); transition:color .2s var(--ease); }
        .input-wrap:focus-within i { color:var(--accent); }
        .input-wrap input { flex:1; min-width:0; height:100%; border:none; outline:none; background:transparent; font-size:15px; color:var(--ink); }
        .input-wrap input::placeholder { color:var(--ink-3); }

        .link-small {
            align-self:center; margin:4px 0 22px; padding:4px 6px; border:none; background:none; border-radius:6px;
            font-size:13px; color:var(--accent); text-decoration:none; cursor:pointer;
        }
        .link-small:hover { text-decoration:underline; text-underline-offset:3px; }

        .btn-group { display:flex; flex-direction:column; gap:10px; width:100%; margin-top:6px; }
        .btn-group .btn-primary { order:-1; }
        .btn {
            width:100%; height:46px; padding:0 20px; border:none; border-radius:980px; cursor:pointer;
            font-size:15px; font-weight:500; letter-spacing:-.005em;
            transition:background-color .2s var(--ease), color .2s var(--ease), transform .45s var(--ease);
        }
        .btn:hover  { transform:translateY(-1px); }
        .btn:active { transform:scale(.98); transition-duration:.1s; }
        .btn-primary { background:var(--accent); color:#fff; }
        .btn-primary:hover { background:var(--accent-hover); }
        .btn-secondary, .btn-blue { background:var(--fill-2); color:var(--ink); }
        .btn-secondary:hover, .btn-blue:hover { background:rgba(0,0,0,.1); }
        .btn-ghost { background:transparent; color:var(--accent); }
        .btn-ghost:hover { background:var(--accent-soft); }

        .captcha-box {
            display:flex; align-items:center; justify-content:space-between; gap:12px; width:100%; height:48px; padding:0 16px; margin-bottom:20px;
            background:var(--canvas); border:1px solid var(--line); border-radius:12px;
        }
        .captcha-box input[type="checkbox"] { width:18px; height:18px; accent-color:var(--accent); cursor:pointer; }
        .captcha-box span { flex:1; font-size:14px; color:var(--ink); }
        .captcha-box i { font-size:15px; color:var(--ink-3); }
        .recover-text { text-align:center; font-size:14px; color:var(--ink-2); line-height:1.55; margin:-12px 0 24px; }

        .field-error {
            display:none; align-items:center; gap:5px; padding-left:4px; margin-top:2px;
            color:var(--red); font-size:12px; animation:fadeIn .2s var(--ease);
        }
        .field-error.visible { display:flex; }
        .field-error i { font-size:11px; flex-shrink:0; }
        @keyframes fadeIn { from{opacity:0;transform:translateY(-3px)} to{opacity:1;transform:translateY(0)} }

        @media (max-width:600px) {
            body { padding:48px 16px; align-items:flex-start; }
            .auth-card { padding:36px 24px 28px; border-radius:24px; }
            .view-title { font-size:28px; }
        }
        @media (prefers-reduced-motion:reduce) {
            *, *::before, *::after { animation-duration:.01ms !important; transition-duration:.01ms !important; }
        }
    </style>
</head>
<body>
<div class="auth-card">
    <div class="auth-left" id="auth-left">
        <div class="logo-box">
            <i class="fa-solid fa-recycle"></i>
            <span>Recicladora Diaz</span>
        </div>
        <div class="auth-subtitle">Panel de administración</div>
    </div>
    <div class="auth-right">

        <!-- LOGIN -->
        <div id="view-login" class="view <?= $current_view === 'login' ? 'active' : '' ?>">
            <div class="view-title">Inicia sesión</div>
            <?php if ($success_message && $current_view === 'login'): ?>
                <div class="alert alert-success"><i class="fa-solid fa-circle-check"></i><?= htmlspecialchars($success_message) ?></div>
            <?php endif; ?>
            <?php if ($error_message && $current_view === 'login'): ?>
                <div class="alert alert-error"><i class="fa-solid fa-circle-exclamation"></i><?= htmlspecialchars($error_message) ?></div>
            <?php endif; ?>
            <form method="POST" action="" novalidate autocomplete="off" style="display:contents;">
                <input type="hidden" name="action" value="login">
                <div class="input-wrap">
                    <i class="fa-regular fa-envelope"></i>
                    <input type="email" name="email" placeholder="Correo electrónico" required
                           autocomplete="off" autocorrect="off" autocapitalize="off" spellcheck="false">
                </div>
                <div class="input-wrap">
                    <i class="fa-solid fa-lock"></i>
                    <input type="password" name="password" placeholder="Contraseña" required
                           autocomplete="new-password">
                </div>
                <button type="button" class="link-small" onclick="switchView('recover')">¿Olvidaste tu contraseña?</button>
                <div class="btn-group">
                    <button type="submit" class="btn btn-primary">Iniciar sesión</button>
                    <?php if (registro_abierto()): ?><button type="button" class="btn btn-secondary" onclick="switchView('register')">Crear cuenta</button><?php endif; ?>
                </div>
            </form>
        </div>

        <!-- REGISTRO -->
        <div id="view-register" class="view <?= $current_view === 'register' ? 'active' : '' ?>">
            <div class="view-title">Crear cuenta</div>
            <?php if ($error_message && $current_view === 'register'): ?>
                <div class="alert alert-error"><i class="fa-solid fa-circle-exclamation"></i><?= htmlspecialchars($error_message) ?></div>
            <?php endif; ?>
            <form method="POST" action="" novalidate autocomplete="off" style="display:contents;">
                <input type="hidden" name="action" value="register">

                <div style="width:100%;max-width:340px;margin-bottom:10px">
                    <div class="input-wrap" style="margin-bottom:4px">
                        <i class="fa-solid fa-user"></i>
                        <input type="text" name="nombre" placeholder="Nombre *"
                               value="<?= old('nombre', 'register') ?>" required
                               autocomplete="off"
                               oninput="validarLetras(this,'err-reg-nombre')">
                    </div>
                    <span class="field-error" id="err-reg-nombre">
                        <i class="fa-solid fa-triangle-exclamation"></i>
                        Solo se permiten letras. No se aceptan números ni caracteres especiales.
                    </span>
                </div>

                <div style="width:100%;max-width:340px;margin-bottom:10px">
                    <div class="input-wrap" style="margin-bottom:4px">
                        <i class="fa-solid fa-user-tag"></i>
                        <input type="text" name="ap_paterno" placeholder="Apellido paterno *"
                               value="<?= old('ap_paterno', 'register') ?>" required
                               autocomplete="off"
                               oninput="validarLetras(this,'err-reg-ap')">
                    </div>
                    <span class="field-error" id="err-reg-ap">
                        <i class="fa-solid fa-triangle-exclamation"></i>
                        Solo se permiten letras. No se aceptan números ni caracteres especiales.
                    </span>
                </div>

                <div style="width:100%;max-width:340px;margin-bottom:10px">
                    <div class="input-wrap" style="margin-bottom:4px">
                        <i class="fa-solid fa-user-tag"></i>
                        <input type="text" name="ap_materno" placeholder="Apellido materno"
                               value="<?= old('ap_materno', 'register') ?>"
                               autocomplete="off"
                               oninput="validarLetras(this,'err-reg-am')">
                    </div>
                    <span class="field-error" id="err-reg-am">
                        <i class="fa-solid fa-triangle-exclamation"></i>
                        Solo se permiten letras. No se aceptan números ni caracteres especiales.
                    </span>
                </div>

                <div class="input-wrap">
                    <i class="fa-regular fa-envelope"></i>
                    <input type="email" name="email" placeholder="Correo electrónico *"
                           value="<?= old('email', 'register') ?>" required
                           autocomplete="off" autocorrect="off" autocapitalize="off" spellcheck="false">
                </div>

                <div class="input-wrap">
                    <i class="fa-solid fa-lock"></i>
                    <input type="password" name="password" placeholder="Contraseña *" required
                           autocomplete="new-password">
                </div>

                <div class="btn-group">
                    <button type="button" class="btn btn-blue" onclick="switchView('login')">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Continuar</button>
                </div>
            </form>
        </div>

        <!-- RECUPERAR -->
        <div id="view-recover" class="view <?= $current_view === 'recover' ? 'active' : '' ?>">
            <div class="view-title">Recuperar contraseña</div>
            <?php if ($error_message && $current_view === 'recover'): ?>
                <div class="alert alert-error"><i class="fa-solid fa-circle-exclamation"></i><?= htmlspecialchars($error_message) ?></div>
            <?php endif; ?>
            <p class="recover-text">Ingresa tu correo y te enviaremos un código de confirmación para restablecer tu contraseña.</p>
            <form method="POST" action="" novalidate autocomplete="off" style="display:contents;">
                <input type="hidden" name="action" value="recover">
                <div class="input-wrap">
                    <i class="fa-regular fa-envelope"></i>
                    <input type="email" name="email" placeholder="Correo electrónico" required
                           autocomplete="off" autocorrect="off" autocapitalize="off" spellcheck="false">
                </div>
                <div class="captcha-box">
                    <input type="checkbox" name="captcha" id="captcha">
                    <span>No soy un robot</span>
                    <i class="fa-solid fa-arrows-rotate"></i>
                </div>
                <div class="btn-group">
                    <button type="submit" class="btn btn-primary">Enviar código</button>
                    <button type="button" class="btn btn-ghost" onclick="switchView('login')">Cerrar</button>
                </div>
            </form>
        </div>

    </div>
</div>
<script>
    function validarLetras(input, errorId) {
        const INVALIDO = /[^a-zA-ZáéíóúÁÉÍÓÚñÑüÜ\s]/g;
        const SOLO     = /^[a-zA-ZáéíóúÁÉÍÓÚñÑüÜ\s]+$/;
        const errorEl  = document.getElementById(errorId);
        if (INVALIDO.test(input.value)) {
            input.value = input.value.replace(INVALIDO, '');
            errorEl.classList.add('visible');
            clearTimeout(input._t);
            input._t = setTimeout(() => {
                if (SOLO.test(input.value) || input.value === '')
                    errorEl.classList.remove('visible');
            }, 3000);
        } else {
            errorEl.classList.remove('visible');
        }
    }

    function switchView(view) {
        document.querySelectorAll('.view').forEach(el => el.classList.remove('active'));
        document.getElementById('view-' + view).classList.add('active');
        document.getElementById('auth-left').style.display = (view === 'register') ? 'none' : '';

        /* Limpiar formulario de registro al abrirlo desde login */
        if (view === 'register') {
            const form = document.querySelector('#view-register form');
            if (form) {
                form.reset();
                document.querySelectorAll('.field-error').forEach(el => el.classList.remove('visible'));
            }
        }
    }
    (function() {
        const active = document.querySelector('.view.active');
        if (active && active.id === 'view-register')
            document.getElementById('auth-left').style.display = 'none';
    })();
</script>
</body>
</html>