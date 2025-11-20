<?php
// =========================
// CONEXIÓN BD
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
// SACAR LOS EVENTOS DEL CALENDARIO
// =========================
// Usamos fecha_programada si existe; si no, fecha_ingreso.
$sql = "
  SELECT
    s.id,
    s.equipo,
    s.tipo_servicio,
    s.fecha_ingreso,
    m.tipo_mantenimiento,
    m.estado,
    m.progreso,
    m.fecha_programada
  FROM servicios s
  LEFT JOIN mantenimientos m
    ON m.servicio_id = s.id
  ORDER BY COALESCE(m.fecha_programada, s.fecha_ingreso) DESC
";

$res = $mysqli->query($sql);
$eventos = [];

while ($row = $res->fetch_assoc()) {
    $fecha = $row['fecha_programada'] ?: $row['fecha_ingreso'];
    if (!$fecha) continue;

    $eventos[] = [
        'fecha'          => $fecha,
        'equipo'         => $row['equipo'],
        'servicio'       => $row['tipo_servicio'],
        'tipo_mant'      => $row['tipo_mantenimiento'],
        'estado'         => $row['estado'],
        'progreso'       => (int)$row['progreso'],
        'servicio_id'    => (int)$row['id'],
    ];
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8" />
  <title>Calendario – NIBARRA</title>
  <link rel="stylesheet" href="styles.css" />
  <style>
    .calendar-container{
      display:flex;
      flex-direction:column;
      gap:16px;
    }
    .calendar-header{
      display:flex;
      justify-content:space-between;
      align-items:center;
      margin-bottom:8px;
    }
    .calendar-header h2{
      margin:0;
    }
    .cal-nav-btn{
      border:none;
      border-radius:999px;
      padding:6px 12px;
      cursor:pointer;
      background:#a855f7;
      color:#fff;
      font-size:0.9rem;
    }
    .cal-nav-btn:hover{
      background:#7c3aed;
    }
    .calendar-grid{
      width:100%;
      border-collapse:collapse;
      font-size:0.9rem;
    }
    .calendar-grid th,
    .calendar-grid td{
      border:1px solid #e5e7eb;
      text-align:left;
      vertical-align:top;
      padding:4px;
      height:80px;
      position:relative;
      background:#f9fafb;
    }
    .calendar-grid th{
      background:#ede9fe;
      color:#4b5563;
      text-align:center;
    }
    .cal-day-number{
      font-weight:600;
      font-size:0.85rem;
      margin-bottom:4px;
    }
    .cal-today{
      outline:2px solid #6366f1;
      outline-offset:-2px;
      background:#eef2ff;
    }
    .cal-cell.has-events{
      cursor:pointer;
      background:#faf5ff;
    }
    .cal-event-dot{
      width:8px;
      height:8px;
      border-radius:999px;
      background:#a855f7;
      display:inline-block;
      margin-right:4px;
    }
    .cal-events-count{
      font-size:0.75rem;
      color:#6b7280;
    }
    .day-events-card{
      margin-top:12px;
    }
    .day-events-card h3{
      margin-bottom:6px;
    }
    .day-event-item{
      padding:6px 10px;
      border-radius:8px;
      margin-bottom:6px;
      background:#f5f3ff;
      border:1px solid #e5e7eb;
    }
    .badge-estado{
      display:inline-block;
      padding:2px 8px;
      border-radius:999px;
      font-size:0.75rem;
      font-weight:600;
      color:#fff;
      margin-right:6px;
    }
    .badge-POR_HACER{background:#f97316;}
    .badge-EN_ESPERA_MATERIAL{background:#0ea5e9;}
    .badge-EN_REVISION{background:#eab308;}
    .badge-TERMINADO{background:#22c55e;}
    .day-event-progress{
      font-size:0.75rem;
      color:#4b5563;
    }
    .day-event-link{
      font-size:0.75rem;
      text-decoration:none;
      color:#6366f1;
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
    <a href="login.html">Acceso</a>
  </nav>
</header>

<main>
  <section>
    <h2>Calendario de Mantenimientos</h2>
    <p class="section-desc">
      Aquí ves los pedidos programados. El calendario se llena con la
      <strong>fecha programada</strong> de cada mantenimiento (y si no tiene, la fecha de ingreso).
    </p>

    <div class="calendar-container">
      <div class="calendar-header">
        <button class="cal-nav-btn" id="prevMonth">&laquo; Anterior</button>
        <h2 id="monthLabel"></h2>
        <button class="cal-nav-btn" id="nextMonth">Siguiente &raquo;</button>
      </div>

      <table class="calendar-grid">
        <thead>
          <tr>
            <th>Lun</th>
            <th>Mar</th>
            <th>Mié</th>
            <th>Jue</th>
            <th>Vie</th>
            <th>Sáb</th>
            <th>Dom</th>
          </tr>
        </thead>
        <tbody id="calendarBody">
          <!-- Se llena con JS -->
        </tbody>
      </table>

      <div class="day-events-card section">
        <h3 id="dayTitle">Selecciona un día para ver sus pedidos</h3>
        <div id="dayEvents"></div>
      </div>
    </div>
  </section>
</main>

<footer>
  <p>&copy; 2025 NIBARRA – Sistema de Mantenimiento.</p>
</footer>

<script>
// ======= Eventos desde PHP =======
const eventos = <?php echo json_encode($eventos, JSON_UNESCAPED_UNICODE); ?>;

// Reorganizar por fecha: { '2025-11-11': [ {...}, {...} ], ... }
const eventosPorFecha = {};
for (const ev of eventos) {
  if (!eventosPorFecha[ev.fecha]) eventosPorFecha[ev.fecha] = [];
  eventosPorFecha[ev.fecha].push(ev);
}

// ======= Tema / menú =======
function toggleMenu(){
  const n=document.getElementById("navbar");
  if(n) n.classList.toggle("responsive");
}
function initThemeToggle(){
  const b=document.getElementById("themeToggle"),bd=document.body;
  if(!b) return;
  const s=localStorage.getItem("theme");
  if(s==="dark") bd.classList.add("dark-mode");
  b.addEventListener("click",()=>{
    bd.classList.toggle("dark-mode");
    localStorage.setItem("theme",bd.classList.contains("dark-mode")?"dark":"light");
  });
}

// ======= Calendario =======
const monthLabel = document.getElementById("monthLabel");
const calendarBody = document.getElementById("calendarBody");
const dayTitle = document.getElementById("dayTitle");
const dayEventsDiv = document.getElementById("dayEvents");

let current = new Date();
current.setDate(1);

const meses = [
  "Enero","Febrero","Marzo","Abril","Mayo","Junio",
  "Julio","Agosto","Septiembre","Octubre","Noviembre","Diciembre"
];

function renderCalendar(){
  const year = current.getFullYear();
  const month = current.getMonth(); // 0-11
  monthLabel.textContent = `${meses[month]} ${year}`;

  calendarBody.innerHTML = "";

  // primer día (lunes=1 ... domingo=7)
  let firstDay = new Date(year, month, 1).getDay();
  if(firstDay === 0) firstDay = 7; // domingo

  const daysInMonth = new Date(year, month+1, 0).getDate();

  let row = document.createElement("tr");
  // celdas vacías hasta el primer día
  for(let i=1;i<firstDay;i++){
    row.appendChild(document.createElement("td"));
  }

  const today = new Date();
  const todayStr = today.toISOString().slice(0,10);

  for(let day=1; day<=daysInMonth; day++){
    if(row.children.length === 7){
      calendarBody.appendChild(row);
      row=document.createElement("tr");
    }
    const cell = document.createElement("td");
    cell.classList.add("cal-cell");

    const dateObj = new Date(year, month, day);
    const dateStr = dateObj.toISOString().slice(0,10);

    const num = document.createElement("div");
    num.className = "cal-day-number";
    num.textContent = day;
    cell.appendChild(num);

    if(dateStr === todayStr){
      cell.classList.add("cal-today");
    }

    if(eventosPorFecha[dateStr]){
      cell.classList.add("has-events");
      const dot = document.createElement("span");
      dot.className = "cal-event-dot";
      const cnt = document.createElement("span");
      cnt.className = "cal-events-count";
      cnt.textContent = `${eventosPorFecha[dateStr].length} pedido(s)`;
      cell.appendChild(dot);
      cell.appendChild(cnt);

      cell.addEventListener("click",()=>mostrarEventosDia(dateStr));
    }

    row.appendChild(cell);
  }
  // completar fila final
  if(row.children.length>0){
    while(row.children.length<7){
      row.appendChild(document.createElement("td"));
    }
    calendarBody.appendChild(row);
  }
}

function mostrarEventosDia(fecha){
  const lista = eventosPorFecha[fecha] || [];
  if(!lista.length){
    dayTitle.textContent = `No hay pedidos para ${fecha}`;
    dayEventsDiv.innerHTML = "";
    return;
  }
  dayTitle.textContent = `Pedidos para ${fecha}`;
  dayEventsDiv.innerHTML = "";

  for(const ev of lista){
    const item = document.createElement("div");
    item.className = "day-event-item";

    const estado = ev.estado || "POR_HACER";
    const estadoSpan = document.createElement("span");
    estadoSpan.className = "badge-estado badge-"+estado;
    estadoSpan.textContent = estado.replace(/_/g," ");

    const title = document.createElement("strong");
    title.textContent = ev.equipo + " – " + ev.servicio;

    const linea1 = document.createElement("div");
    linea1.appendChild(estadoSpan);
    linea1.appendChild(title);

    const linea2 = document.createElement("div");
    linea2.className="day-event-progress";
    linea2.textContent = `Tipo: ${ev.tipo_mant || "N/D"} · Progreso: ${ev.progreso}%`;

    const link = document.createElement("a");
    link.href = "servicios.php#servicio-"+ev.servicio_id;
    link.className = "day-event-link";
    link.textContent = "Ver en Servicios";

    item.appendChild(linea1);
    item.appendChild(linea2);
    item.appendChild(link);
    dayEventsDiv.appendChild(item);
  }
}

// Navegación
document.getElementById("prevMonth").addEventListener("click",()=>{
  current.setMonth(current.getMonth()-1);
  renderCalendar();
});
document.getElementById("nextMonth").addEventListener("click",()=>{
  current.setMonth(current.getMonth()+1);
  renderCalendar();
});

document.addEventListener("DOMContentLoaded",()=>{
  initThemeToggle();
  renderCalendar();
});
</script>
</body>
</html>
