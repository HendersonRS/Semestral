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

// =========================
// CONEXIÓN A LA BASE DE DATOS
// =========================
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$DB_HOST = "192.168.56.10";   // master
$DB_USER = "appuser";
$DB_PASS = "app123";
$DB_NAME = "mantenimiento";

try {
    $mysqli = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
    $mysqli->set_charset("utf8mb4");
} catch (Exception $e) {
    die("Error de conexión a MySQL: " . $e->getMessage());
}

// =========================
// MANEJO DE FORMULARIO  (SOLO ADMIN)
// =========================
if ($_SERVER["REQUEST_METHOD"] === "POST" && $ROL === 'admin') {
    $accion = $_POST["accion"] ?? "";

    // Crear servicio + registro en mantenimientos
    if ($accion === "crear") {
        $equipo   = trim($_POST["equipo"] ?? "");
        $tipoServ = trim($_POST["tipo_servicio"] ?? "");
        $tipoMant = trim($_POST["tipo_mantenimiento"] ?? "PREVENTIVO");

        if ($equipo !== "" && $tipoServ !== "") {
            // Insert en servicios
            $stmt = $mysqli->prepare("
                INSERT INTO servicios (fecha_ingreso, equipo, tipo_servicio)
                VALUES (CURDATE(), ?, ?)
            ");
            $stmt->bind_param("ss", $equipo, $tipoServ);
            $stmt->execute();
            $servicioId = $stmt->insert_id;
            $stmt->close();

            // Insert en mantenimientos con estado inicial
            $estado   = "POR_HACER";
            $progreso = 0;
            $stmt2 = $mysqli->prepare("
                INSERT INTO mantenimientos (servicio_id, tipo_mantenimiento, estado, progreso)
                VALUES (?, ?, ?, ?)
            ");
            $stmt2->bind_param("issi", $servicioId, $tipoMant, $estado, $progreso);
            $stmt2->execute();
            $stmt2->close();
        }
    }

    // Eliminar servicio + mantenimiento asociado
    if ($accion === "eliminar") {
        $id = intval($_POST["id"] ?? 0);
        if ($id > 0) {
            $mysqli->query("DELETE FROM mantenimientos WHERE servicio_id = {$id}");
            $mysqli->query("DELETE FROM servicios       WHERE id = {$id}");
        }
    }
}

// =========================
// CONSULTA PARA MOSTRAR DATOS
// =========================
$sql = "
  SELECT
    s.id,
    s.equipo,
    s.tipo_servicio,
    s.fecha_ingreso,
    m.id               AS mant_id,
    m.tipo_mantenimiento,
    m.estado,
    m.progreso,
    m.detalle_estado,
    m.fecha_programada
  FROM servicios s
  LEFT JOIN mantenimientos m
    ON m.servicio_id = s.id
  ORDER BY s.id DESC
";
$res = $mysqli->query($sql);
$servicios = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8" />
  <title>Servicios – NIBARRA</title>
  <link rel="stylesheet" href="styles.css" />
  <style>
    /* Barra de progreso */
    .progress-wrapper{
      display:flex;
      flex-direction:column;
      gap:4px;
      min-width:160px;
    }
    .progress-bar{
      width:100%;
      height:10px;
      border-radius:999px;
      background:#e5e7eb;
      overflow:hidden;
    }
    .progress-fill{
      height:100%;
      background:#6366f1;
      width:0;
      transition:width .3s ease;
    }
    .estado-pill{
      display:inline-block;
      padding:2px 8px;
      border-radius:999px;
      font-size:0.75rem;
      font-weight:600;
      color:#fff;
      white-space:nowrap;
    }
    .estado-POR_HACER{ background:#f97316; }
    .estado-EN_ESPERA_MATERIAL{ background:#eab308;}
    .estado-EN_REVISION{ background:#3b82f6; }
    .estado-TERMINADO{ background:#22c55e; }

    .form-mini{
      margin-top:6px;
      display:flex;
      flex-direction:column;
      gap:4px;
    }
    .form-mini-row{
      display:flex;
      gap:4px;
      flex-wrap:wrap;
    }
    .select-mini,
    .input-mini,
    .date-mini{
      padding:4px 6px;
      border-radius:999px;
      border:1px solid #d1d5db;
      font-size:0.75rem;
      min-width:140px;
    }
    .motivo-text{
      max-width:260px;
    }
  </style>
</head>
<body>

<header>
  <div class="logo-menu">
    <div class="logo-wrapper">
      <img src="imagenes/logo.png" class="logo" alt="Logo NIBARRA">
      <span class="brand">NIBARRA – Mantenimiento</span>
    </div>
    <div class="right-controls">
      <button id="themeToggle" class="theme-toggle"></button>
      <button class="hamburger" onclick="toggleMenu()">☰</button>
    </div>
  </div>
  <nav id="navbar" class="topnav">
    <a href="index.html">Inicio</a>
    <a href="servicios.php">Servicios</a>
    <a href="calendario.php">Calendario</a>
    <a href="mantenimiento.html">Mantenimiento</a>
    <a href="trabajos.php">Trabajos</a>
    <a href="chatbot.php">Chatbot</a>

    <span style="margin-left:auto;margin-right:8px;font-size:0.8rem;color:#e5e7eb;">
      <?= htmlspecialchars($_SESSION["usuario"]) ?> (<?= htmlspecialchars($ROL) ?>)
    </span>
    <a href="logout.php">Salir</a>
  </nav>
</header>

<main>
  <section>
    <h2>Servicios / Ingreso de Equipos</h2>
    <p class="section-desc">
      Registre el ingreso, seguimiento y salida de equipos para su mantenimiento.
    </p>

    <!-- FORMULARIO: CREA servicio + mantenimiento (SOLO ADMIN) -->
    <?php if ($ROL === 'admin'): ?>
      <form method="post" class="formulario">
        <input type="hidden" name="accion" value="crear">

        <input type="text" name="equipo" placeholder="Equipo" required />
        <input type="text" name="tipo_servicio" placeholder="Tipo de Servicio" required />

        <select name="tipo_mantenimiento">
          <option value="PREVENTIVO">Preventivo</option>
          <option value="CORRECTIVO">Correctivo</option>
          <option value="PREDICTIVO">Predictivo</option>
        </select>

        <button class="btn" type="submit">Agregar</button>
      </form>
    <?php endif; ?>

    <!-- TABLA de servicios + estado + progreso -->
    <div class="table-wrapper">
      <table>
        <thead>
          <tr>
            <th>Equipo</th>
            <th>Servicio</th>
            <th>Tipo Mant.</th>
            <th>Estado</th>
            <th>Progreso</th>
            <th>Motivo / avance</th>
            <th>Fecha ingreso</th>
            <th>Prog. para</th>
            <th>Acciones</th>
          </tr>
        </thead>
        <tbody>
        <?php if (empty($servicios)): ?>
          <tr><td colspan="9">No hay servicios registrados.</td></tr>
        <?php else: ?>
          <?php foreach ($servicios as $row):
            $prog       = (int)($row["progreso"] ?? 0);
            $estado     = $row["estado"] ?? "POR_HACER";
            $tipoMant   = $row["tipo_mantenimiento"] ?? "";
            $motivo     = $row["detalle_estado"] ?? "";
            $fechaProg  = $row["fecha_programada"] ?? "";
            $mantId     = (int)($row["mant_id"] ?? 0);
          ?>
          <tr>
            <td><?= htmlspecialchars($row["equipo"]) ?></td>
            <td><?= htmlspecialchars($row["tipo_servicio"]) ?></td>
            <td><?= htmlspecialchars($tipoMant) ?></td>

            <!-- Estado -->
            <td>
              <span class="estado-pill estado-<?= htmlspecialchars($estado) ?>">
                <?= htmlspecialchars(str_replace("_"," ",$estado)) ?>
              </span>
            </td>

            <!-- Progreso -->
            <td>
              <div class="progress-wrapper">
                <div class="progress-bar">
                  <div class="progress-fill" style="width: <?= $prog ?>%;"></div>
                </div>
                <small><?= $prog ?>%</small>
              </div>
            </td>

            <!-- Motivo + formulario de avance -->
            <td class="motivo-text">
              <small>
                <?= $motivo !== '' ? htmlspecialchars($motivo) : 'Sin detalle aún' ?>
              </small>

              <?php if ($mantId > 0 && $ROL === 'admin'): ?>
              <form action="actualizar_mantenimiento.php" method="post" class="form-mini">
                <input type="hidden" name="mant_id" value="<?= $mantId ?>">

                <div class="form-mini-row">
                  <select name="accion_avance" class="select-mini">
                    <option value="">Cambiar avance…</option>
                    <option value="PEDIR_PIEZA">Se pidió la pieza</option>
                    <option value="PIEZA_LLEGADA">Llegó la pieza</option>
                    <option value="INSTALACION_COMPLETADA">Instalación completada</option>
                  </select>

                  <input type="date"
                         name="fecha_programada"
                         value="<?= htmlspecialchars($fechaProg) ?>"
                         class="date-mini"
                         title="Fecha programada del mantenimiento">
                </div>

                <input type="text"
                       name="coment_extra"
                       class="input-mini"
                       placeholder="Detalle (ej. proveedor, código de pieza)">

                <button type="submit" class="btn small">Actualizar</button>
              </form>
              <?php endif; ?>
            </td>

            <!-- Fechas -->
            <td><?= htmlspecialchars($row["fecha_ingreso"]) ?></td>
            <td><?= $fechaProg ? htmlspecialchars($fechaProg) : '-' ?></td>

            <!-- Acciones -->
            <td>
              <?php if ($ROL === 'admin'): ?>
                <form method="post" style="display:inline;">
                  <input type="hidden" name="accion" value="eliminar">
                  <input type="hidden" name="id" value="<?= (int)$row["id"] ?>">
                  <button class="btn small" type="submit">Eliminar</button>
                </form>

                <a class="btn small" href="factura.php?servicio_id=<?= (int)$row['id'] ?>">
                  Factura
                </a>
              <?php else: ?>
                <span style="font-size:0.75rem;color:#6b7280;">Solo lectura</span>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>
</main>

<footer>
  <p>&copy; 2025 NIBARRA – Sistema de Mantenimiento.</p>
</footer>

<script>
function toggleMenu(){
  var n=document.getElementById("navbar");
  if(n) n.classList.toggle("responsive");
}
function initThemeToggle(){
  var b=document.getElementById("themeToggle"),bd=document.body;
  if(!b)return;
  var s=localStorage.getItem("theme");
  if(s==="dark")bd.classList.add("dark-mode");
  b.addEventListener("click",function(){
    bd.classList.toggle("dark-mode");
    localStorage.setItem("theme",bd.classList.contains("dark-mode")?"dark":"light");
  });
}
document.addEventListener("DOMContentLoaded",initThemeToggle);
</script>
</body>
</html>
