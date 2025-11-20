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


?php
/* Respuestas básicas + registro en DB */
$DB_HOST="192.168.56.10"; $DB_USER="root"; $DB_PASS=""; $DB_NAME="mantenimiento";
$mysqli=@new mysqli($DB_HOST,$DB_USER,$DB_PASS,$DB_NAME);

$q=strtolower(trim($_POST["q"]??""));
if($q===""){ echo "¿En qué puedo ayudarte?"; exit; }

function R($txt){ echo $txt; }

$faq = [
  ["regex"=>"/hola|buenas|saludos/","res"=>"¡Hola! Soy el asistente de NIBARRA. Puedo ayudarte con: crear servicios, ver el calendario, registrar trabajos y revisar estados."],
  ["regex"=>"/servicio.*agregar|registrar.*servicio/","res"=>"Para agregar un servicio ve a Servicios → completa Equipo y Tipo de Servicio → Agregar. Se guarda en MySQL y replica."],
  ["regex"=>"/trabajo.*agregar|registrar.*trabajo/","res"=>"Ve a Trabajos → llena Título, Tipo, Estado y Fecha → (opcional) evidencias → Agregar trabajo. Quedará en la tabla `trabajos`."],
  ["regex"=>"/calendario|agenda/","res"=>"El calendario muestra Servicios (fecha_ingreso) y Trabajos (fecha). Haz clic en un día con punto para ver detalles."],
  ["regex"=>"/replicaci[oó]n|slave|master/","res"=>"Usamos MySQL Master-Slave. Inserta en el master (192.168.56.10) y verifica en el slave (192.168.56.11) con SHOW SLAVE STATUS\\G."],
  ["regex"=>"/filtro|filtrar|buscar/","res"=>"En Trabajos puedes filtrar por texto, tipo, estado y rango de fechas. También limpiar filtros con el botón correspondiente."],
  ["regex"=>"/acceso|login|credenciales/","res"=>"Accede desde el menú Acceso. Para demo: usuario admin y clave admin123 (puedes cambiarlo en BD)."]
];

$answer = "No tengo una respuesta exacta, pero puedo ayudarte: revisa Servicios, Trabajos o Calendario. Si buscas algo específico, dime 'filtrar trabajos por ...' o 'agregar servicio ...'.";
foreach($faq as $f){ if(preg_match($f["regex"],$q)){ $answer = $f["res"]; break; }}

/* Log (si hay DB) */
if(!$mysqli->connect_errno){
  $stmt=$mysqli->prepare("INSERT INTO chat_logs (usuario,pregunta,respuesta) VALUES ('anon', ?, ?)");
  $stmt->bind_param("ss",$q,$answer); $stmt->execute(); $stmt->close();
}

header("Content-Type: text/plain; charset=utf-8");
R($answer);
