<?php
require __DIR__ . '/php/auth.php';

if (usuario_actual()) { header('Location: index.php'); exit; }

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $clave = $_POST['clave'] ?? '';

    $bd = conectar_bd();
    $consulta = $bd->prepare('SELECT id, nombre, password_hash, rol FROM usuarios WHERE email = ?');
    $consulta->bind_param('s', $email);
    $consulta->execute();
    $usuario = $consulta->get_result()->fetch_assoc();

    // Mismo mensaje si falla el correo o la contraseña (no revela cuál está mal)
    if ($usuario && password_verify($clave, $usuario['password_hash'])) {
        iniciar_sesion_usuario($usuario['id'], $usuario['nombre'], $usuario['rol']);
        header('Location: index.php');
        exit;
    }
    $error = 'Correo o contraseña incorrectos.';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>SolveIt — Iniciar sesión</title>
<meta name="description" content="Inicia sesión en SolveIt para resolver y practicar tus ecuaciones.">
<meta name="theme-color" content="#221e27">
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='8' fill='%231d1828'/%3E%3Cpath d='M6 17.5 9 16l4 8 5.5-15H25' fill='none' stroke='%23ece8ff' stroke-width='2.4' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E">
<link rel="stylesheet" href="css/estilos.css">
<!-- Capa visual común de la app y estilos propios de inicio de sesión / registro (solo CSS) -->
<link rel="stylesheet" href="css/pizarron.css">
<link rel="stylesheet" href="css/acceso.css">
</head>
<body class="centrado acceso">
  <!-- Enlace discreto de regreso a la landing -->
  <a class="acc-volver" href="inicio.php">
    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m12 19-7-7 7-7"/><path d="M19 12H5"/></svg>
    Volver al inicio
  </a>

  <main class="tarjeta acc-tarjeta">
    <div class="marca">SolveIt</div>
    <h1>Iniciar sesión</h1>
    <p class="subtitulo">Entra para resolver y practicar tus ecuaciones.</p>

    <?php if ($error): ?>
      <!-- Icono + título + mensaje (no solo color). role="alert": lo anuncian los lectores de pantalla -->
      <div class="error acc-aviso" role="alert" tabindex="-1">
        <strong>No se pudo iniciar sesión.</strong>
        <span><?= e($error) ?></span>
      </div>
    <?php endif; ?>

    <form method="post" class="acc-form" data-enviando="Entrando…">
      <div class="acc-campo">
        <label for="email">Correo</label>
        <input type="email" id="email" name="email" value="<?= e($email) ?>" required
               autocomplete="email" autocapitalize="none" spellcheck="false">
      </div>

      <div class="acc-campo">
        <label for="clave">Contraseña</label>
        <div class="acc-control">
          <input type="password" id="clave" name="clave" required autocomplete="current-password">
          <!-- Solo aparece con JavaScript (js/acceso.js); sin JS el campo funciona igual -->
          <button type="button" class="acc-ver" aria-controls="clave" aria-pressed="false" aria-label="Mostrar contraseña" hidden>
            <svg class="acc-ojo" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
            <svg class="acc-ojo-no" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M10.7 5.1A10 10 0 0 1 12 5c6.5 0 10 7 10 7a17 17 0 0 1-2.2 3.2"/><path d="M6.6 6.6C3.7 8.4 2 12 2 12s3.5 7 10 7a9.7 9.7 0 0 0 5.4-1.6"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/><path d="m2 2 20 20"/></svg>
          </button>
        </div>
        <p class="acc-nota acc-nota--aviso" data-acc-mayus aria-live="polite"></p>
      </div>

      <button type="submit" class="acc-enviar"><span class="acc-enviar-texto">Entrar</span></button>
    </form>

    <p class="acc-cambio">¿No tienes cuenta? <a href="registro.php">Crear cuenta</a></p>
  </main>

  <script src="js/acceso.js"></script>
</body>
</html>
