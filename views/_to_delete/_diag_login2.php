<?php
/* Prueba temporal: ejecuta la misma consulta y verificación que login.php, usando la clave guardada como entrada. Solo localhost. */
if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) { http_response_code(403); exit; }
header('Content-Type: text/plain; charset=utf-8');
require_once __DIR__ . '/permisos.php';
$pdo = get_db();
foreach ($pdo->query("SELECT correo, contrasena FROM usuarios ORDER BY id_usuario") as $r) {
    $st = $pdo->prepare("SELECT id_usuario, contrasena, activo FROM usuarios WHERE correo = :correo LIMIT 1");
    $st->execute([':correo' => trim($r['correo'])]);
    $u = $st->fetch();
    $esHash = preg_match('/^\$2[aby]\$|^\$argon2/', $r['contrasena']);
    $ok = $u && ($esHash ? null : clave_valida(trim($r['contrasena']), (string)$u['contrasena']));
    printf("%-24s encontrado=%s | %s | activo=%s\n", $r['correo'], $u ? 'sí' : 'NO',
        $esHash ? 'bcrypt (no comprobable sin la clave)' : ($ok ? 'clave guardada ACEPTADA' : 'clave RECHAZADA'), $u['activo'] ?? '?');
}
echo "\nform login: campos esperados email/password/action=login → ";
$h = file_get_contents(__DIR__ . '/login.php');
echo (substr_count($h, 'name="action" value="login"') && substr_count($h, 'name="email"') && substr_count($h, 'name="password"')) ? "presentes\n" : "FALTAN\n";
