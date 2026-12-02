<?php
/* Diagnóstico temporal de inicio de sesión (solo lectura, solo localhost). Borrar al terminar. */
if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) { http_response_code(403); exit; }
header('Content-Type: text/plain; charset=utf-8');
echo "PHP " . PHP_VERSION . " | pdo_mysql: " . (extension_loaded('pdo_mysql') ? 'sí' : 'NO') . "\n";
echo "session.save_path: " . (session_save_path() ?: '(default)') . " | escribible: " . (is_writable(session_save_path() ?: sys_get_temp_dir()) ? 'sí' : 'NO') . "\n";
session_start(); echo "sesión actual: " . json_encode(array_intersect_key($_SESSION, array_flip(['id_usuario','autenticado','correo']))) . "\n\n";
require_once dirname(__DIR__) . '/config/database.php';
try { $pdo = get_db(); echo "Conexión BD: OK (" . $pdo->query('SELECT DATABASE()')->fetchColumn() . ", MySQL " . $pdo->query('SELECT VERSION()')->fetchColumn() . ")\n"; }
catch (Throwable $e) { echo "Conexión BD: ERROR → " . $e->getMessage() . "\n"; exit; }
echo "\n-- usuarios.contrasena: " . json_encode($pdo->query("SELECT COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='usuarios' AND COLUMN_NAME='contrasena'")->fetchColumn()) . "\n";
$cols = $pdo->query("SHOW COLUMNS FROM usuarios")->fetchAll(PDO::FETCH_COLUMN); echo "columnas: " . implode(', ', $cols) . "\n\n";
foreach ($pdo->query("SELECT * FROM usuarios ORDER BY id_usuario") as $u) {
    $h = (string)$u['contrasena'];
    $tipo = preg_match('/^\$2[aby]\$/', $h) ? 'bcrypt' : (preg_match('/^\$argon2/', $h) ? 'argon2' : 'texto plano');
    printf("#%d %s | activo=%s | rol=%s | hash=%s (%d car.)%s\n", $u['id_usuario'], $u['correo'], $u['activo'] ?? '?', $u['rol'] ?? '(sin columna)', $tipo, strlen($h),
        ($tipo === 'bcrypt' && strlen($h) !== 60) ? '  ← HASH TRUNCADO' : '');
}
echo "\n-- auditoría (últimos 10 eventos de sesión):\n";
try {
    foreach ($pdo->query("SELECT fecha, accion, ip, descripcion AS detalle FROM auditoria WHERE accion IN ('login','login_fallido','logout') ORDER BY fecha DESC LIMIT 15") as $r)
        echo "  {$r['fecha']} | {$r['accion']} | {$r['ip']} | {$r['detalle']}\n";
    echo "\nfallidos últimos 10 min por IP:\n";
    foreach ($pdo->query("SELECT ip, COUNT(*) n FROM auditoria WHERE accion='login_fallido' AND fecha > NOW() - INTERVAL 10 MINUTE GROUP BY ip") as $r)
        echo "  {$r['ip']}: {$r['n']}" . ($r['n'] >= 5 ? '  ← BLOQUEADA' : '') . "\n";
    echo "hora MySQL: " . $pdo->query('SELECT NOW()')->fetchColumn() . " | hora PHP: " . date('Y-m-d H:i:s') . "\n";
} catch (Throwable $e) { echo "  auditoría: " . $e->getMessage() . "\n"; }
