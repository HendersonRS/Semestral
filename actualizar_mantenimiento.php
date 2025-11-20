<?php
// actualizar_mantenimiento.php
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$DB_HOST = "192.168.56.10";
$DB_USER = "appuser";
$DB_PASS = "app123";
$DB_NAME = "mantenimiento";

try {
    $mysqli = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
    $mysqli->set_charset("utf8mb4");
} catch (Exception $e) {
    die("Error de conexión a MySQL: " . $e->getMessage());
}

$mant_id         = isset($_POST['mant_id']) ? (int)$_POST['mant_id'] : 0;
$accion_avance   = $_POST['accion_avance'] ?? '';
$coment_extra    = trim($_POST['coment_extra'] ?? '');
$fecha_prog_str  = trim($_POST['fecha_programada'] ?? '');

if ($mant_id <= 0 || $accion_avance === '') {
    header("Location: servicios.php");
    exit;
}

// Valores por defecto
$estado         = 'POR_HACER';
$progreso       = 0;
$detalle_estado = '';

// Cambiamos según la acción
switch ($accion_avance) {
    case 'PEDIR_PIEZA':
        $estado         = 'EN_ESPERA_MATERIAL';
        $progreso       = 20;
        $detalle_estado = 'Se pidió la pieza al proveedor.';
        break;

    case 'PIEZA_LLEGADA':
        $estado         = 'EN_REVISION';
        $progreso       = 60;
        $detalle_estado = 'La pieza llegó, pendiente instalación.';
        break;

    case 'INSTALACION_COMPLETADA':
        $estado         = 'TERMINADO';
        $progreso       = 100;
        $detalle_estado = 'Instalación completada y equipo probado.';
        break;

    default:
        // Si viene algo raro, no hacemos nada
        header("Location: servicios.php");
        exit;
}

// Comentario extra
if ($coment_extra !== '') {
    $detalle_estado .= ' Nota: ' . $coment_extra;
}

// Fecha programada (puede venir vacía)
$fecha_programada = null;
if ($fecha_prog_str !== '') {
    $fecha_programada = $fecha_prog_str; // formato YYYY-MM-DD desde el input type="date"
}

$sql = "UPDATE mantenimientos
        SET estado = ?, progreso = ?, detalle_estado = ?, fecha_programada = ?
        WHERE id = ?";

$stmt = $mysqli->prepare($sql);
$stmt->bind_param(
    "sissi",
    $estado,
    $progreso,
    $detalle_estado,
    $fecha_programada,
    $mant_id
);
$stmt->execute();
$stmt->close();
$mysqli->close();

header("Location: servicios.php");
exit;
