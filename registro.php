<?php
require __DIR__ . '/php/auth.php';

if (usuario_actual()) { header('Location: index.php'); exit; }

$error = '';
$nombre = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim($_POST['nombre'] ?? '');
    $email  = trim($_POST['email'] ?? '');
    $clave  = $_POST['clave'] ?? '';
    $clave2 = $_POST['clave2'] ?? '';

    // Validaciones
    if ($nombre === '' || mb_strlen($nombre) > 80) {
        $error = 'Escribe tu nombre (máximo 80 caracteres).';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 120) {
        $error = 'El correo no es válido.';
    } elseif (strlen($clave) < 6) {
        $error = 'La contraseña debe tener al menos 6 caracteres.';
    } elseif ($clave !== $clave2) {
        $error = 'Las contraseñas no coinciden.';
    } else {
        $bd = conectar_bd();

        // ¿Ya existe ese correo?
        $consulta = $bd->prepare('SELECT id FROM usuarios WHERE email = ?');
        $consulta->bind_param('s', $email);
        $consulta->execute();
        if ($consulta->get_result()->num_rows > 0) {
            $error = 'Ese correo ya está registrado.';
        } else {
            // Guardar con la contraseña cifrada (nunca en texto plano)
            $hash = password_hash($clave, PASSWORD_DEFAULT);
            $insertar = $bd->prepare('INSERT INTO usuarios (nombre, email, password_hash) VALUES (?, ?, ?)');
            $insertar->bind_param('sss', $nombre, $email, $hash);
            $insertar->execute();

            iniciar_sesion_usuario($bd->insert_id, $nombre, 'usuario');
            header('Location: index.php');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>SolveIt — Registro</title>
<meta name="description" content="Crea tu cuenta de SolveIt para guardar tu historial y practicar con ejercicios nuevos.">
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
    <h1>Crear cuenta</h1>
    <p class="subtitulo">Guarda tu historial y practica con ejercicios nuevos.</p>

    <?php if ($error): ?>
      <!-- Icono + título + mensaje (no solo color). role="alert": lo anuncian los lectores de pantalla -->
      <div class="error acc-aviso" role="alert" tabindex="-1">
        <strong>No se pudo crear la cuenta.</strong>
        <span><?= e($error) ?></span>
      </div>
    <?php endif; ?>

    <form method="post" class="acc-form" data-enviando="Creando cuenta…">
      <div class="acc-campo">
        <label for="nombre">Nombre</label>
        <input type="text" id="nombre" name="nombre" value="<?= e($nombre) ?>" required maxlength="80" autocomplete="name">
      </div>

      <div class="acc-campo">
        <label for="email">Correo</label>
        <input type="email" id="email" name="email" value="<?= e($email) ?>" required maxlength="120"
               autocomplete="email" autocapitalize="none" spellcheck="false">
      </div>

      <div class="acc-campo">
        <label for="clave">Contraseña</label>
        <div class="acc-control">
          <input type="password" id="clave" name="clave" required minlength="6"
                 autocomplete="new-password" aria-describedby="notaClave">
          <button type="button" class="acc-ver" aria-controls="clave" aria-pressed="false" aria-label="Mostrar contraseña" hidden>
            <svg class="acc-ojo" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
            <svg class="acc-ojo-no" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M10.7 5.1A10 10 0 0 1 12 5c6.5 0 10 7 10 7a17 17 0 0 1-2.2 3.2"/><path d="M6.6 6.6C3.7 8.4 2 12 2 12s3.5 7 10 7a9.7 9.7 0 0 0 5.4-1.6"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/><path d="m2 2 20 20"/></svg>
          </button>
        </div>
        <!-- Ayudas en vivo (js/acceso.js). Solo orientan: la validación de verdad la hace PHP -->
        <p class="acc-nota" id="notaClave" data-acc-largo="6">Mínimo 6 caracteres.</p>
        <p class="acc-nota acc-nota--aviso" data-acc-mayus aria-live="polite"></p>
      </div>

      <div class="acc-campo">
        <label for="clave2">Repite la contraseña</label>
        <div class="acc-control">
          <input type="password" id="clave2" name="clave2" required minlength="6" autocomplete="new-password">
          <button type="button" class="acc-ver" aria-controls="clave2" aria-pressed="false" aria-label="Mostrar contraseña" hidden>
            <svg class="acc-ojo" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
            <svg class="acc-ojo-no" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M10.7 5.1A10 10 0 0 1 12 5c6.5 0 10 7 10 7a17 17 0 0 1-2.2 3.2"/><path d="M6.6 6.6C3.7 8.4 2 12 2 12s3.5 7 10 7a9.7 9.7 0 0 0 5.4-1.6"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/><path d="m2 2 20 20"/></svg>
          </button>
        </div>
        <p class="acc-nota" data-acc-igual="clave" aria-live="polite"></p>
        <p class="acc-nota acc-nota--aviso" data-acc-mayus aria-live="polite"></p>
      </div>

      <button type="submit" class="acc-enviar"><span class="acc-enviar-texto">Registrarme</span></button>
      <p class="acc-seguro">Tu contraseña se guarda cifrada.</p>
    </form>

    <p class="acc-cambio">¿Ya tienes cuenta? <a href="login.php">Iniciar sesión</a></p>
  </main>

  <script src="js/acceso.js"></script>
</body>
</html>
