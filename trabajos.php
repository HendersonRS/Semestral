<?php
/* Conexión */
$DB_HOST="192.168.56.10"; $DB_USER="root"; $DB_PASS=""; $DB_NAME="mantenimiento";
$mysqli=@new mysqli($DB_HOST,$DB_USER,$DB_PASS,$DB_NAME);
if($mysqli->connect_errno) die("MySQL: ".$mysqli->connect_error);

/* Crear / Eliminar */
if($_SERVER["REQUEST_METHOD"]==="POST"){
  $accion=$_POST["accion"]??"";
  if($accion==="crear"){
    $titulo=trim($_POST["titulo"]??"");
    $descripcion=trim($_POST["descripcion"]??"");
    $tipo=trim($_POST["tipo"]??"otro");
    $estado=trim($_POST["estado"]??"por hacer");
    $fecha=trim($_POST["fecha"]??date("Y-m-d"));
    $costo=($_POST["costo"]==="")?NULL:floatval($_POST["costo"]);
    $evid=null;

    if(isset($_FILES["evidencia"]) && $_FILES["evidencia"]["error"]===UPLOAD_ERR_OK){
      $name=basename($_FILES["evidencia"]["name"]);
      $target="uploads/".time()."_".preg_replace("/[^a-zA-Z0-9._-]/","_",$name);
      if(move_uploaded_file($_FILES["evidencia"]["tmp_name"],$target)){ $evid=$target; }
    }

    if($titulo!==""){
      $stmt=$mysqli->prepare("INSERT INTO trabajos (titulo,descripcion,tipo,estado,fecha,costo,evidencia_url) VALUES (?,?,?,?,?,?,?)");
      $stmt->bind_param("sssssss",$titulo,$descripcion,$tipo,$estado,$fecha,$costo,$evid);
      $stmt->execute(); $stmt->close();
    }
    header("Location: trabajos.php"); exit;
  }
  if($accion==="eliminar"){
    $id=intval($_POST["id"]??0);
    if($id>0){
      $stmt=$mysqli->prepare("SELECT evidencia_url FROM trabajos WHERE id=?");
      $stmt->bind_param("i",$id); $stmt->execute(); $stmt->bind_result($ev); $stmt->fetch(); $stmt->close();
      if($ev && file_exists($ev)) @unlink($ev);
      $stmt=$mysqli->prepare("DELETE FROM trabajos WHERE id=?");
      $stmt->bind_param("i",$id); $stmt->execute(); $stmt->close();
    }
    header("Location: trabajos.php"); exit;
  }
}

/* Filtros */
$where=[]; $params=[]; $types="";
if(!empty($_GET["tipo"])){ $where[]="tipo=?"; $params[]=$_GET["tipo"]; $types.="s"; }
if(!empty($_GET["estado"])){ $where[]="estado=?"; $params[]=$_GET["estado"]; $types.="s"; }
if(!empty($_GET["desde"])){ $where[]="fecha>=?"; $params[]=$_GET["desde"]; $types.="s"; }
if(!empty($_GET["hasta"])){ $where[]="fecha<=?"; $params[]=$_GET["hasta"]; $types.="s"; }
if(!empty($_GET["q"])){ $where[]="(titulo LIKE CONCAT('%',?,'%') OR descripcion LIKE CONCAT('%',?,'%'))"; $params[]=$_GET["q"]; $params[]=$_GET["q"]; $types.="ss"; }
$sql="SELECT id,titulo,descripcion,tipo,estado,fecha,costo,evidencia_url FROM trabajos";
if($where) $sql.=" WHERE ".implode(" AND ",$where);
$sql.=" ORDER BY fecha DESC, id DESC";

/* Ejecutar select */
if($where){
  $stmt=$mysqli->prepare($sql);
  $stmt->bind_param($types,...$params);
  $stmt->execute(); $res=$stmt->get_result();
}else{
  $res=$mysqli->query($sql);
}
?>
<!doctype html><html lang="es"><head>
<meta charset="utf-8"><title>Trabajos – NIBARRA</title>
<link rel="stylesheet" href="styles.css">
</head><body>
<header>
  <div class="logo-menu">
    <div class="logo-wrapper"><img src="imagenes/logo.png" class="logo" alt="Logo"><span class="brand">NIBARRA – Mantenimiento</span></div>
    <div class="right-controls"><button id="themeToggle" class="theme-toggle"></button><button class="hamburger" onclick="toggleMenu()">☰</button></div>
  </div>
  <nav id="navbar" class="topnav">
    <a href="index.html">Inicio</a><a href="servicios.php">Servicios</a><a href="calendario.php">Calendario</a>
    <a href="mantenimiento.html">Mantenimiento</a><a href="trabajos.php">Trabajos</a><a href="chatbot.php">Chatbot</a><a href="login.html">Acceso</a>
  </nav>
</header>

<main>
<section>
  <h2>Trabajos – Registro y Filtros</h2>
  <p class="section-desc">Todo lo que registres aquí se guarda en <strong>mantenimiento.trabajos</strong> (MASTER) y se replica.</p>

  <!-- Formulario de filtros -->
  <form class="formulario" method="get" style="margin-bottom:10px;">
    <input type="text" name="q" placeholder="Buscar texto..." value="<?php echo htmlspecialchars($_GET['q']??''); ?>">
    <select name="tipo">
      <option value="">Tipo (todos)</option>
      <?php foreach(["preventivo","correctivo","predictivo","otro"] as $t){ $sel=(($_GET['tipo']??'')===$t)?'selected':''; echo "<option $sel value='$t'>".ucfirst($t)."</option>"; } ?>
    </select>
    <select name="estado">
      <option value="">Estado (todos)</option>
      <?php foreach(["por hacer","en espera","en revisión","terminada"] as $e){ $sel=(($_GET['estado']??'')===$e)?'selected':''; echo "<option $sel value='$e'>$e</option>"; } ?>
    </select>
    <input type="date" name="desde" value="<?php echo htmlspecialchars($_GET['desde']??''); ?>">
    <input type="date" name="hasta" value="<?php echo htmlspecialchars($_GET['hasta']??''); ?>">
    <button class="btn" type="submit">Filtrar</button>
    <a class="btn" href="trabajos.php" style="text-decoration:none;display:inline-block;">Limpiar</a>
  </form>

  <!-- Crear trabajo -->
  <form class="formulario" method="post" enctype="multipart/form-data">
    <input type="hidden" name="accion" value="crear">
    <input name="titulo" placeholder="Título del trabajo" required>
    <input name="descripcion" placeholder="Descripción">
    <select name="tipo" required>
      <?php foreach(["preventivo","correctivo","predictivo","otro"] as $t){ echo "<option value='$t'>".ucfirst($t)."</option>"; } ?>
    </select>
    <select name="estado" required>
      <?php foreach(["por hacer","en espera","en revisión","terminada"] as $e){ echo "<option value='$e'>$e</option>"; } ?>
    </select>
    <input type="date" name="fecha" value="<?php echo date('Y-m-d'); ?>" required>
    <input type="number" step="0.01" name="costo" placeholder="Costo (opcional)">
    <input type="file" name="evidencia" accept=".png,.jpg,.jpeg,.pdf">
    <button class="btn" type="submit">Agregar trabajo</button>
  </form>

  <!-- Tabla -->
  <div class="table-wrapper">
    <table>
      <thead><tr><th>Fecha</th><th>Título</th><th>Tipo</th><th>Estado</th><th>Costo</th><th>Evidencia</th><th>Acciones</th></tr></thead>
      <tbody>
      <?php if($res && $res->num_rows>0): while($row=$res->fetch_assoc()): ?>
        <tr>
          <td><?php echo htmlspecialchars($row['fecha']); ?></td>
          <td title="<?php echo htmlspecialchars($row['descripcion']); ?>"><?php echo htmlspecialchars($row['titulo']); ?></td>
          <td><?php echo htmlspecialchars($row['tipo']); ?></td>
          <td><?php echo htmlspecialchars($row['estado']); ?></td>
          <td><?php echo is_null($row['costo'])?'—':number_format($row['costo'],2); ?></td>
          <td>
            <?php if($row['evidencia_url']): ?>
              <a class="btn small" href="<?php echo htmlspecialchars($row['evidencia_url']); ?>" target="_blank">Ver</a>
            <?php else: echo '—'; endif; ?>
          </td>
          <td>
            <form method="post" style="display:inline;">
              <input type="hidden" name="accion" value="eliminar">
              <input type="hidden" name="id" value="<?php echo (int)$row['id']; ?>">
              <button class="btn small" onclick="return confirm('¿Eliminar?');">Eliminar</button>
            </form>
          </td>
        </tr>
      <?php endwhile; else: ?>
        <tr><td colspan="7">Sin resultados.</td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>
</main>

<footer><p>&copy; 2025 NIBARRA – Sistema de Mantenimiento.</p></footer>
<script>
function toggleMenu(){var n=document.getElementById("navbar"); if(n)n.classList.toggle("responsive");}
function initThemeToggle(){var b=document.getElementById("themeToggle"),bd=document.body;if(!b)return;var s=localStorage.getItem("theme");if(s==="dark")bd.classList.add("dark-mode");b.addEventListener("click",function(){bd.classList.toggle("dark-mode");localStorage.setItem("theme",bd.classList.contains("dark-mode")?"dark":"light");b.classList.remove("animate-toggle");void b.offsetWidth;b.classList.add("animate-toggle");});}
document.addEventListener("DOMContentLoaded",initThemeToggle);
</script>
</body></html>
