<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8" />
<title>Chatbot – NIBARRA</title>
<link rel="stylesheet" href="styles.css" />

<style>
/* --- Caja del chat --- */
.chatbox {
  display: flex;
  flex-direction: column;
  gap: 15px;
  margin-top: 15px;
}

.chat-messages {
  height: 380px;
  border: 1px solid #dcd6ff;
  border-radius: 12px;
  padding: 12px;
  overflow-y: auto;
  background: #f5f0ff;
  box-shadow: inset 0 0 10px rgba(0,0,0,0.05);
}

/* --- Burbujas --- */
.msg {
  margin: 8px 0;
  padding: 10px 14px;
  border-radius: 14px;
  max-width: 80%;
  line-height: 1.4;
  font-size: 0.95rem;
  white-space: pre-line;
}

.msg.user {
  background: #8b5cf6;
  color: #fff;
  margin-left: auto;
  text-align: right;
  box-shadow: 0 2px 6px rgba(0,0,0,0.2);
}

.msg.bot {
  background: #ede9fe;
  color: #1f2937;
  margin-right: auto;
  box-shadow: 0 2px 4px rgba(0,0,0,0.15);
}

/* Input */
.chat-input-row {
  display: flex;
  gap: 10px;
}

.chat-input-row input {
  flex: 1;
  padding: 10px;
  border-radius: 10px;
  border: 1px solid #c4b5fd;
}

</style>

</head>

<body>

<!-- ===================================
             HEADER
======================================= -->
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


<!-- ===================================
             CONTENIDO
======================================= -->
<main>
<section>
  <h2>Chatbot de Ayuda</h2>

  <div class="chatbox">

    <!-- Caja donde aparecen los mensajes -->
    <div id="messages" class="chat-messages"></div>

    <!-- Input -->
    <div class="chat-input-row">
      <input id="q" placeholder="Escribe tu pregunta..." />
      <button class="btn" id="send">Enviar</button>
    </div>

  </div>
</section>
</main>

<footer>
  <p>&copy; 2025 NIBARRA – Sistema de Mantenimiento.</p>
</footer>


<!-- ===================================
             SCRIPTS JS
======================================= -->
<script>
/* --- Menú responsive --- */
function toggleMenu(){
  var n=document.getElementById("navbar");
  if(n) n.classList.toggle("responsive");
}

/* --- Tema oscuro --- */
function initThemeToggle(){
  var b=document.getElementById("themeToggle"), bd=document.body;
  if(!b) return;

  var s=localStorage.getItem("theme");
  if(s==="dark") bd.classList.add("dark-mode");

  b.addEventListener("click",function(){
    bd.classList.toggle("dark-mode");
    localStorage.setItem("theme", bd.classList.contains("dark-mode")?"dark":"light");

    b.classList.remove("animate-toggle");
    void b.offsetWidth;
    b.classList.add("animate-toggle");
  });
}

/* --- Añadir mensaje a la UI --- */
function addMsg(txt, who){
  const m=document.getElementById("messages");
  const d=document.createElement("div");
  d.className="msg "+who;
  d.textContent=txt;
  m.appendChild(d);
  m.scrollTop=m.scrollHeight;
}

/* --- Enviar pregunta --- */
async function ask(){
  const q=document.getElementById("q").value.trim();
  if(!q) return;

  addMsg(q,"user");
  document.getElementById("q").value = "";

  try {
    const r = await fetch("chatbot_api.php", {
      method: "POST",
      headers: {"Content-Type":"application/x-www-form-urlencoded"},
      body: "q="+encodeURIComponent(q)
    });

    const t = await r.text();
    addMsg(t,"bot");
  }
  catch(e){
    addMsg("⚠️ Error al conectar con el servidor.", "bot");
  }
}

/* --- Botón enviar y Enter --- */
document.getElementById("send").onclick = ask;
document.getElementById("q").addEventListener("keydown",e=>{
  if(e.key==="Enter") ask();
});

/* --- Mensaje de bienvenida --- */
document.addEventListener("DOMContentLoaded",()=>{
  initThemeToggle();

  addMsg(
    "👋 Bienvenido al chatbot de mantenimiento de NIBARRA.\n" +
    "Puedes preguntarme sobre:\n" +
    "• Servicios\n" +
    "• Trabajos\n" +
    "• Calendario\n" +
    "• Mantenimiento\n" +
    "• Acceso al sistema\n\n" +
    "¿En qué puedo ayudarte?",
    "bot"
  );
});

</script>

</body>
</html>
