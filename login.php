<?php
session_start();

// Si no hay sesión → login
if (!isset($_SESSION["usuario"], $_SESSION["rol"])) {
    header("Location: login.php");
    exit;
}

// Si el rol NO es admin → mándalo a la versión HTML (solo vista)
if ($_SESSION["rol"] !== "admin") {
    header("Location: servicios.html"); // si es otra página, cámbiala aquí
    exit;
}

// A partir de aquí va TODO el código que ya tenías en servicios.php
?>
<?php
session_start();
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$DB_HOST = "192.168.56.10";
$DB_USER = "appuser";
$DB_PASS = "app123";
$DB_NAME = "mantenimiento";

try {
    $mysqli = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
    $mysqli->set_charset("utf8mb4");
} catch (Exception $e) {
    die("Error de conexión: " . $e->getMessage());
}

$error = "";

// Si ya hay sesión, redirige según rol
if (isset($_SESSION["usuario"], $_SESSION["rol"])) {
    if ($_SESSION["rol"] === "admin") {
        header("Location: servicios.php");
    } else {
        header("Location: servicios.html");
    }
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $user = trim($_POST["usuario"] ?? "");
    $pass = trim($_POST["password"] ?? "");

    if ($user !== "" && $pass !== "") {
        $stmt = $mysqli->prepare("
            SELECT id, usuario, password_hash, rol
            FROM usuarios
            WHERE usuario = ?
            LIMIT 1
        ");
        $stmt->bind_param("s", $user);
        $stmt->execute();
        $res = $stmt->get_result();
        $row = $res->fetch_assoc();
        $stmt->close();

        if ($row && hash('sha256', $pass) === $row['password_hash']) {
            // Guardamos datos de sesión
            $_SESSION["usuario_id"] = $row["id"];
            $_SESSION["usuario"]    = $row["usuario"];
            $_SESSION["rol"]        = $row["rol"];

            // Redirigimos según rol
            if ($row["rol"] === "admin") {
                header("Location: servicios.php");   // versión PHP editable
            } else {
                header("Location: servicios.html");  // versión HTML sólo visual
            }
            exit;
        } else {
            $error = "Usuario o contraseña incorrectos.";
        }
    } else {
        $error = "Completa usuario y contraseña.";
    }
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title>Login – NIBARRA</title>
  <link rel="stylesheet" href="styles.css">
  <style>
    body {
      margin: 0;
      font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
      background: radial-gradient(circle at top left, #a855f7, #4f46e5);
      height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
    }
    .login-card {
      background: #ffffff;
      border-radius: 24px;
      box-shadow: 0 25px 70px rgba(15, 23, 42, 0.4);
      width: 380px;
      max-width: 90%;
      padding: 32px 32px 28px;
      text-align: center;
    }
    .login-logo {
      width: 64px;
      height: 64px;
      border-radius: 999px;
      object-fit: cover;
      margin-bottom: 8px;
    }
    .login-title {
      font-size: 1.6rem;
      font-weight: 700;
      margin: 4px 0 4px;
      color: #1f2937;
    }
    .login-subtitle {
      font-size: 0.9rem;
      color: #6b7280;
      margin-bottom: 20px;
    }
    .login-form {
      display: flex;
      flex-direction: column;
      gap: 12px;
      margin-bottom: 16px;
    }
    .login-input {
      width: 100%;
      padding: 10px 14px;
      border-radius: 999px;
      border: 1px solid #e5e7eb;
      background: #f9fafb;
      font-size: 0.95rem;
      outline: none;
    }
    .login-input:focus {
      border-color: #8b5cf6;
      box-shadow: 0 0 0 1px rgba(139,92,246,0.5);
      background: #ffffff;
    }
    .login-btn {
      width: 100%;
      border: none;
      border-radius: 999px;
      padding: 11px;
      font-size: 1rem;
      font-weight: 600;
      background: linear-gradient(90deg,#8b5cf6,#6366f1);
      color:#fff;
      cursor:pointer;
      margin-top:4px;
    }
    .login-btn:hover {
      filter: brightness(1.05);
    }
    .login-error {
      color: #b91c1c;
      font-size: 0.9rem;
      margin-bottom: 8px;
    }
    .login-info {
      font-size: 0.8rem;
      color: #6b7280;
      text-align: left;
      margin-top: 12px;
      line-height: 1.4;
    }
    .login-info b { color:#4f46e5; }
  </style>
</head>
<body>
  <div class="login-card">
    <img src="imagenes/logo.png" alt="Logo NIBARRA" class="login-logo">
    <h1 class="login-title">Inicio de Sesión</h1>
    <p class="login-subtitle">Accede al panel de servicios y mantenimiento.</p>

    <?php if ($error): ?>
      <p class="login-error"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <form method="post" class="login-form">
      <input class="login-input" type="text" name="usuario" placeholder="Usuario" required>
      <input class="login-input" type="password" name="password" placeholder="Contraseña" required>
      <button class="login-btn" type="submit">Acceder</button>
    </form>

    <div class="login-info">
      <div><b>admin / admin123</b> – rol administrador (entra a servicios.php, facturas, etc.)</div>
      <div><b>personal / personal123</b> – rol personal (versión HTML solo lectura)</div>
    </div>
  </div>
</body>
</html>
