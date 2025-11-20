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

// si no hay sesión, mandar a login
if (!isset($_SESSION["usuario"], $_SESSION["rol"])) {
    header("Location: login.php");
    exit;
}

// si es personal, que use la versión HTML
if ($_SESSION["rol"] !== "admin") {
    header("Location: servicios.html");
    exit;
}

// a partir de aquí va TODO tu código actual de servicios.php
?>

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$DB_HOST = "192.168.56.10";
$DB_USER = "appuser";   // el que creamos antes
$DB_PASS = "app123";
$DB_NAME = "mantenimiento";

try {
  $mysqli = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
  $mysqli->set_charset("utf8mb4");
} catch (Exception $e) {
  die("Error de conexión: " . $e->getMessage());
}

// =========================
// OBTENER SERVICIO
// =========================
$servicioId = isset($_GET["servicio_id"]) ? (int)$_GET["servicio_id"] : 0;
if ($servicioId <= 0) {
  die("Servicio inválido.");
}

$sql = "
  SELECT
    s.id,
    s.equipo,
    s.tipo_servicio,
    s.fecha_ingreso,
    m.tipo_mantenimiento,
    m.estado,
    m.progreso
  FROM servicios s
  LEFT JOIN mantenimientos m ON m.servicio_id = s.id
  WHERE s.id = ?
";
$stmt = $mysqli->prepare($sql);
$stmt->bind_param("i", $servicioId);
$stmt->execute();
$servicio = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$servicio) {
  die("No se encontró el servicio.");
}

// =========================
// SI VIENE POST → GUARDAR FACTURA
// =========================
$facturaGuardada = false;
$facturaId = null;

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $cliente = trim($_POST["cliente"] ?? "");
  $ruc     = trim($_POST["ruc"] ?? "");
  $precio  = (float)($_POST["precio"] ?? 0);
  $cantidad = 1;

  if ($precio <= 0) {
    $precio = 100.00; // precio por defecto
  }

  $subtotal = $precio * $cantidad;
  $total = $subtotal; // puedes sumar ITBMS si quieres

  // Insert en facturas
  $stmt = $mysqli->prepare("
    INSERT INTO facturas (servicio_id, cliente, ruc, total)
    VALUES (?, ?, ?, ?)
  ");
  $stmt->bind_param("issd", $servicioId, $cliente, $ruc, $total);
  $stmt->execute();
  $facturaId = $stmt->insert_id;
  $stmt->close();

  // Insert detalle
  $descripcion = "Servicio de mantenimiento: " . $servicio["tipo_servicio"];
  $stmt = $mysqli->prepare("
    INSERT INTO factura_detalle (factura_id, descripcion, cantidad, precio_unit, subtotal)
    VALUES (?, ?, ?, ?, ?)
  ");
  $stmt->bind_param("isidd", $facturaId, $descripcion, $cantidad, $precio, $subtotal);
  $stmt->execute();
  $stmt->close();

  $facturaGuardada = true;
}

// Si ya se guardó, obtenemos la info completa de la factura
$factura = null;
$detalle = null;

if ($facturaGuardada) {
  $stmt = $mysqli->prepare("SELECT * FROM facturas WHERE id = ?");
  $stmt->bind_param("i", $facturaId);
  $stmt->execute();
  $factura = $stmt->get_result()->fetch_assoc();
  $stmt->close();

  $stmt = $mysqli->prepare("SELECT * FROM factura_detalle WHERE factura_id = ?");
  $stmt->bind_param("i", $facturaId);
  $stmt->execute();
  $detalle = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
  $stmt->close();
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title>Factura – NIBARRA</title>
  <link rel="stylesheet" href="styles.css">
  <style>
    .factura{
      max-width: 800px;
      margin: 40px auto;
      background: #ffffff;
      padding: 24px 32px;
      border-radius: 16px;
      box-shadow: 0 10px 25px rgba(15, 23, 42, 0.15);
    }
    .factura-header{
      display:flex;
      justify-content:space-between;
      align-items:center;
      margin-bottom:20px;
    }
    .factura-header h1{
      font-size:1.6rem;
      margin:0;
    }
    .datos-cliente, .datos-servicio{
      margin-bottom:16px;
      font-size:0.95rem;
    }
    .factura-tabla{
      width:100%;
      border-collapse:collapse;
      margin-top:12px;
      margin-bottom:12px;
    }
    .factura-tabla th, .factura-tabla td{
      border:1px solid #e5e7eb;
      padding:8px;
      text-align:left;
      font-size:0.9rem;
    }
    .factura-total{
      text-align:right;
      margin-top:12px;
      font-weight:bold;
    }
    .no-print{
      margin-top:16px;
      display:flex;
      gap:8px;
    }
    @media print{
      .no-print{display:none;}
      body{background:#fff;}
    }
  </style>
</head>
<body>

<div class="factura">
  <div class="factura-header">
    <div>
      <h1>NIBARRA – Recibo / Factura</h1>
      <p style="margin:0;font-size:0.9rem;">Sistema de Mantenimiento</p>
    </div>
    <div>
      <img src="imagenes/logo.png" alt="Logo" style="height:60px;border-radius:50%;">
    </div>
  </div>

  <?php if (!$facturaGuardada): ?>
    <!-- FORMULARIO PARA GENERAR FACTURA -->
    <h2 style="font-size:1.2rem;">Datos de la factura</h2>
    <form method="post">
      <p><strong>Servicio #<?= htmlspecialchars($servicio["id"]) ?></strong> – 
         <?= htmlspecialchars($servicio["equipo"]) ?> (<?= htmlspecialchars($servicio["tipo_servicio"]) ?>)</p>

      <label>Cliente<br>
        <input type="text" name="cliente" style="width:100%;padding:6px;border-radius:6px;border:1px solid #d1d5db;" required>
      </label><br><br>

      <label>RUC / Cédula<br>
        <input type="text" name="ruc" style="width:100%;padding:6px;border-radius:6px;border:1px solid #d1d5db;">
      </label><br><br>

      <label>Monto del servicio (USD)<br>
        <input type="number" step="0.01" name="precio" style="width:150px;padding:6px;border-radius:6px;border:1px solid #d1d5db;" required>
      </label><br><br>

      <button class="btn" type="submit">Generar factura</button>
      <a class="btn" href="servicios.php">Volver a Servicios</a>
    </form>

  <?php else: ?>
    <!-- FACTURA GENERADA -->
    <div class="datos-cliente">
      <p><strong>Factura #<?= htmlspecialchars($factura["id"]) ?></strong></p>
      <p><strong>Fecha:</strong> <?= htmlspecialchars($factura["fecha"]) ?></p>
      <p><strong>Cliente:</strong> <?= htmlspecialchars($factura["cliente"]) ?></p>
      <p><strong>RUC / Cédula:</strong> <?= htmlspecialchars($factura["ruc"]) ?></p>
    </div>

    <div class="datos-servicio">
      <p><strong>Servicio #<?= htmlspecialchars($servicio["id"]) ?></strong></p>
      <p><strong>Equipo:</strong> <?= htmlspecialchars($servicio["equipo"]) ?></p>
      <p><strong>Tipo de servicio:</strong> <?= htmlspecialchars($servicio["tipo_servicio"]) ?></p>
      <p><strong>Tipo de mantenimiento:</strong> <?= htmlspecialchars($servicio["tipo_mantenimiento"]) ?></p>
      <p><strong>Estado:</strong> <?= htmlspecialchars($servicio["estado"]) ?> – Progreso <?= (int)$servicio["progreso"] ?>%</p>
    </div>

    <table class="factura-tabla">
      <thead>
        <tr>
          <th>Cant.</th>
          <th>Descripción</th>
          <th>Precio unit.</th>
          <th>Subtotal</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($detalle as $d): ?>
        <tr>
          <td><?= (int)$d["cantidad"] ?></td>
          <td><?= htmlspecialchars($d["descripcion"]) ?></td>
          <td>$<?= number_format($d["precio_unit"], 2) ?></td>
          <td>$<?= number_format($d["subtotal"], 2) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

    <p class="factura-total">
      Total a pagar: $<?= number_format($factura["total"], 2) ?>
    </p>

    <div class="no-print">
      <button class="btn" onclick="window.print()">Imprimir / Guardar PDF</button>
      <a class="btn" href="servicios.php">Volver a Servicios</a>
    </div>
  <?php endif; ?>
</div>

</body>
</html>