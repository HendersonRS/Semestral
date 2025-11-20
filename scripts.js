// ===== MENÚ =====
function toggleMenu() {
  const nav = document.getElementById("navbar");
  if (nav) nav.classList.toggle("responsive");
}

// ===== CRUD SERVICIOS (LOCAL) =====
let servicios = [];

function renderServicios() {
  const tbody = document.getElementById("servicios-body");
  if (!tbody) return;

  tbody.innerHTML = "";
  servicios.forEach((s, i) => {
    const tr = document.createElement("tr");
    tr.innerHTML = `
      <td>${s.equipo}</td>
      <td>${s.tipo}</td>
      <td>${s.fecha}</td>
      <td><button class="btn small" onclick="eliminarServicio(${i})">Eliminar</button></td>
    `;
    tbody.appendChild(tr);
  });
}

function crearServicio() {
  const equipoInput = document.getElementById("equipo");
  const tipoInput = document.getElementById("tipoServicio");
  if (!equipoInput || !tipoInput) return;

  const equipo = equipoInput.value.trim();
  const tipo = tipoInput.value.trim();
  const fecha = new Date().toISOString().split("T")[0];

  if (!equipo || !tipo) {
    alert("Completa Equipo y Tipo de Servicio.");
    return;
  }

  servicios.push({ equipo, tipo, fecha });
  equipoInput.value = "";
  tipoInput.value = "";
  renderServicios();
}

function eliminarServicio(i) {
  servicios.splice(i, 1);
  renderServicios();
}

// ===== CALENDARIO =====
let hoy = new Date();

function loadCalendar(date) {
  const header = document.getElementById("calendar-header");
  const grid = document.getElementById("calendar");
  if (!header || !grid) return;

  const year = date.getFullYear();
  const month = date.getMonth();

  const nombreMes = date.toLocaleString("es-ES", { month: "long" });
  header.textContent =
    nombreMes.charAt(0).toUpperCase() + nombreMes.slice(1) + " " + year;

  grid.innerHTML = "";

  const firstDay = new Date(year, month, 1).getDay(); // 0 domingo
  const daysInMonth = new Date(year, month + 1, 0).getDate();
  const offset = (firstDay + 6) % 7;

  for (let i = 0; i < offset; i++) {
    const div = document.createElement("div");
    div.className = "calendar-day empty";
    grid.appendChild(div);
  }

  for (let d = 1; d <= daysInMonth; d++) {
    const div = document.createElement("div");
    div.className = "calendar-day";
    div.textContent = d;
    grid.appendChild(div);
  }
}

function prevMonth() {
  hoy.setMonth(hoy.getMonth() - 1);
  loadCalendar(hoy);
}

function nextMonth() {
  hoy.setMonth(hoy.getMonth() + 1);
  loadCalendar(hoy);
}

// ===== CHATBOT =====
let chatBox = null;
let chatInput = null;
let chatHistory = [];

function addChatMessage(sender, text, save = true) {
  if (!chatBox) return;
  const msg = document.createElement("div");
  msg.className = sender === "user" ? "msg user" : "msg bot";

  const bubble = document.createElement("div");
  bubble.className = "bubble";
  bubble.innerHTML = text.replace(/\n/g, "<br>");

  msg.appendChild(bubble);
  chatBox.appendChild(msg);
  chatBox.scrollTop = chatBox.scrollHeight;

  if (save) {
    chatHistory.push({ sender, text });
    localStorage.setItem("chatHistory", JSON.stringify(chatHistory));
  }
}

function showTyping() {
  if (!chatBox) return null;
  const msg = document.createElement("div");
  msg.className = "msg bot";
  const bubble = document.createElement("div");
  bubble.className = "bubble typing";
  bubble.textContent = "...";
  msg.appendChild(bubble);
  chatBox.appendChild(msg);
  chatBox.scrollTop = chatBox.scrollHeight;
  return msg;
}

function generarRespuesta(textoUsuario) {
  const t = textoUsuario.toLowerCase();

  const kb = [
    {
      patrones: ["hola", "buenas", "buenos dias", "buenas tardes"],
      respuesta:
        "¡Hola! 👋 Soy el bot de mantenimiento de NIBARRA.\nPuedes preguntarme sobre servicios, calendario, mantenimiento o acceso."
    },
    {
      patrones: ["servicio", "servicios", "equipo"],
      respuesta:
        "En la pestaña *Servicios* puedes registrar el equipo y el tipo de servicio.\nLuego se puede consultar en la tabla y en el calendario."
    },
    {
      patrones: ["mantenimiento", "predictivo", "preventivo", "correctivo"],
      respuesta:
        "Tipos de mantenimiento:\n• Predictivo\n• Preventivo\n• Correctivo\nLa sección *Mantenimiento* muestra el avance de cada tipo."
    },
    {
      patrones: ["calendario", "agenda", "fecha"],
      respuesta:
        "El calendario muestra los días con mantenimientos programados dentro del sistema. 📅"
    },
    {
      patrones: ["acceso", "login", "usuario", "contraseña"],
      respuesta:
        "En este prototipo el acceso es con usuario **admin** y contraseña **admin123** en la opción *Acceso*."
    },
    {
      patrones: ["base de datos", "mysql", "replica", "replicación"],
      respuesta:
        "La base de datos se llama **mantenimiento** y se replica desde un servidor maestro a un esclavo con MySQL."
    }
  ];

  for (const item of kb) {
    if (item.patrones.some((p) => t.includes(p))) return item.respuesta;
  }

  return "No entendí bien 🤔. Pregunta por servicios, calendario, mantenimiento o acceso.";
}

function enviarMensaje() {
  if (!chatInput || !chatBox) return;
  const texto = chatInput.value.trim();
  if (!texto) return;

  addChatMessage("user", texto);
  chatInput.value = "";

  const typingMsg = showTyping();

  setTimeout(() => {
    if (typingMsg && typingMsg.parentNode) {
      typingMsg.parentNode.removeChild(typingMsg);
    }
    const respuesta = generarRespuesta(texto);
    addChatMessage("bot", respuesta);
  }, 800);
}

function initChatbot() {
  chatBox = document.getElementById("mensajes");
  chatInput = document.getElementById("mensajeInput");
  const sendBtn = document.getElementById("chatSend");

  if (!chatBox || !chatInput || !sendBtn) return;

  try {
    const guardado = localStorage.getItem("chatHistory");
    chatHistory = guardado ? JSON.parse(guardado) : [];
  } catch (e) {
    chatHistory = [];
  }

  if (chatHistory.length === 0) {
    addChatMessage(
      "bot",
      "Bienvenido al chatbot de mantenimiento de NIBARRA 💜\nEscríbeme sobre servicios, calendario, mantenimiento o acceso.",
      false
    );
  } else {
    chatHistory.forEach((m) => addChatMessage(m.sender, m.text, false));
  }

  chatInput.addEventListener("keydown", (e) => {
    if (e.key === "Enter") {
      e.preventDefault();
      enviarMensaje();
    }
  });

  sendBtn.addEventListener("click", (e) => {
    e.preventDefault();
    enviarMensaje();
  });
}

// ===== TEMA OSCURO =====
function initThemeToggle() {
  const toggleBtn = document.getElementById("themeToggle");
  const body = document.body;
  if (!toggleBtn) return;

  const saved = localStorage.getItem("theme");
  if (saved === "dark") {
    body.classList.add("dark-mode");
  }

  toggleBtn.addEventListener("click", () => {
    body.classList.toggle("dark-mode");
    if (body.classList.contains("dark-mode")) {
      localStorage.setItem("theme", "dark");
    } else {
      localStorage.setItem("theme", "light");
    }
    toggleBtn.classList.remove("animate-toggle");
    void toggleBtn.offsetWidth;
    toggleBtn.classList.add("animate-toggle");
  });
}

// ===== INIT =====
document.addEventListener("DOMContentLoaded", () => {
  const btnAgregar = document.getElementById("btnAgregar");
  if (btnAgregar) btnAgregar.addEventListener("click", crearServicio);

  const btnPrev = document.getElementById("btnPrev");
  const btnNext = document.getElementById("btnNext");
  if (btnPrev) btnPrev.addEventListener("click", prevMonth);
  if (btnNext) btnNext.addEventListener("click", nextMonth);

  renderServicios();
  loadCalendar(hoy);
  initChatbot();
  initThemeToggle();
});
