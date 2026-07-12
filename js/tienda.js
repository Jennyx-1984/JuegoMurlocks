const CATEGORY_INFO = {
  all: {
    title: "Todos los artículos",
    desc: "Gasta tus puntos ganados en el campo de batalla",
  },
  montura: {
    title: "Monturas",
    desc: "Cabalga con estilo por todos los reinos",
  },
  mascota: { title: "Mascotas", desc: "Compañeros fieles para tus aventuras" },
  cosmetico: {
    title: "Cosméticos",
    desc: "Personaliza la apariencia de tu personaje",
  },
  servicio: { title: "Servicios", desc: "Cambios y mejoras para tu cuenta" },
  moneda: {
    title: "Moneda del juego",
    desc: "Gold y recursos para tu personaje",
  },
};

const NEEDS_CHARACTER = ["montura", "mascota", "moneda", "cosmetico"];

let CATALOG = [];
let userPoints = 0;
let pendingItemId = null;
let currentCategory = "all";

Promise.all([
  fetch("../backend/check_session.php").then((r) => r.json()),
  fetch("../backend/get_items.php").then((r) => r.json()),
])
  .then(([session, itemsData]) => {
    if (!session.logged) {
      window.location.href = "../backend/login.php";
      return;
    }
    userPoints = session.total_points;
    document.getElementById("headerUsername").textContent = session.username;
    document.getElementById("headerPoints").textContent = userPoints;

    if (session.is_admin) {
      const adminBtn = document.getElementById("adminBtn");
      if (adminBtn) adminBtn.style.display = "inline-flex";
    }

    CATALOG = (itemsData.items || []).map((i) => ({
      id: parseInt(i.id),
      name: i.name,
      desc: i.description,
      category: i.category,
      cost: parseInt(i.cost),
      icon: i.icon,
      img: i.img_path || null,
      service_type: i.service_type || null,
    }));

    renderItems("all");
  })
  .catch(() => {
    userPoints = 999;
    document.getElementById("headerUsername").textContent = "TEST";
    document.getElementById("headerPoints").textContent = userPoints;
    CATALOG = [];
    renderItems("all");
  });

function itemIconHtml(item, size = 120) {
  if (item.img) {
    return `<img
      src="${item.img}"
      alt="${item.name}"
      style="width:${size}px;height:${size}px;object-fit:contain;"
      onerror="this.replaceWith(document.createTextNode('${item.icon}'))"
    >`;
  }
  return `<span style="font-size:${Math.round(size * 0.6)}px">${item.icon}</span>`;
}

function renderItems(category) {
  const grid = document.getElementById("itemsGrid");
  const items =
    category === "all"
      ? CATALOG
      : CATALOG.filter((i) => i.category === category);

  const info = CATEGORY_INFO[category] || { title: category, desc: "" };
  document.getElementById("categoryTitle").textContent = info.title;
  document.getElementById("categoryDesc").textContent = info.desc;

  if (!items.length) {
    grid.innerHTML = `
      <div class="empty-state" style="grid-column:1/-1">
        <div class="icon">🏚️</div>
        <p>No hay artículos en esta categoría todavía.</p>
      </div>`;
    return;
  }

  grid.innerHTML = items
    .map((item) => {
      const canAfford = userPoints >= item.cost;
      return `
      <div class="item-card" data-category="${item.category}">
        <div class="item-icon-area">${itemIconHtml(item, 120)}</div>
        <div class="item-body">
          <div class="item-category">${categoryLabel(item.category)}</div>
          <div class="item-name">${item.name}</div>
          <div class="item-desc">${item.desc}</div>
        </div>
        <div class="item-footer">
          <div class="item-cost"><span class="star">★</span> ${item.cost}</div>
          <button class="buy-btn" ${canAfford ? "" : "disabled"} onclick="openModal(${item.id})">
            ${canAfford ? "Comprar" : "Sin puntos"}
          </button>
        </div>
      </div>`;
    })
    .join("");
}

function categoryLabel(cat) {
  return (
    {
      montura: "Montura",
      mascota: "Mascota",
      cosmetico: "Cosmético",
      servicio: "Servicio",
      moneda: "Moneda",
    }[cat] || cat
  );
}

function filterCategory(cat) {
  currentCategory = cat;
  document.querySelectorAll(".category-btn").forEach((b) => {
    b.classList.toggle("active", b.dataset.cat === cat);
  });
  renderItems(cat);
}

function openModal(itemId) {
  const item = CATALOG.find((i) => i.id === itemId);
  if (!item) return;
  pendingItemId = itemId;

  const needsChar = NEEDS_CHARACTER.includes(item.category);

  document.getElementById("modalIcon").innerHTML = itemIconHtml(item, 48);
  document.getElementById("modalName").textContent = item.name;
  document.getElementById("modalCost").textContent = `★ ${item.cost} puntos`;
  document.getElementById("modalText").textContent =
    `Te quedarán ${userPoints - item.cost} puntos tras la compra.`;

  const charGroup = document.getElementById("charGroup");
  const charInput = document.getElementById("charInput");
  if (needsChar) {
    charGroup.style.display = "block";
    charInput.value = "";
    charInput.placeholder = "Nombre exacto del personaje";
  } else {
    charGroup.style.display = "none";
    charInput.value = "";
  }

  document.getElementById("modalOverlay").classList.add("open");
}

function closeModal() {
  document.getElementById("modalOverlay").classList.remove("open");
  pendingItemId = null;
}

function confirmPurchase() {
  if (!pendingItemId) return;

  const item = CATALOG.find((i) => i.id === pendingItemId);
  const needsChar = item && NEEDS_CHARACTER.includes(item.category);
  const characterName = document.getElementById("charInput").value.trim();

  if (needsChar && !characterName) {
    showToast("⚠ Introduce el nombre del personaje", "error");
    document.getElementById("charInput").focus();
    return;
  }

  const btn = document.getElementById("btnConfirm");
  btn.disabled = true;
  btn.textContent = "Procesando...";

  fetch("../backend/purchase.php", {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify({
      item_id: pendingItemId,
      character_name: characterName,
    }),
  })
    .then((r) => r.json())
    .then((data) => {
      closeModal();
      if (data.success) {
        userPoints = data.total_points;
        document.getElementById("headerPoints").textContent = userPoints;
        renderItems(currentCategory);

        let msg;
        if (data.pending) {
          msg = `✔ ${data.item} solicitado. Se aplicará cuando el servidor esté disponible.`;
        } else if (data.needs_delivery) {
          msg = `✔ ${data.item} será enviado al buzón de ${data.character}.`;
        } else {
          msg = `✔ ${data.message}`;
        }
        showToast(msg, "success");
      } else {
        showToast("✘ " + data.message, "error");
      }
    })
    .catch(() => showToast("Error de conexión. Inténtalo de nuevo.", "error"))
    .finally(() => {
      btn.disabled = false;
      btn.textContent = "Comprar";
    });
}

let toastTimer;
function showToast(msg, type = "") {
  const el = document.getElementById("toast");
  el.textContent = msg;
  el.className = "toast " + type;
  void el.offsetWidth;
  el.classList.add("show");
  clearTimeout(toastTimer);
  toastTimer = setTimeout(() => el.classList.remove("show"), 3500);
}

document.getElementById("modalOverlay").addEventListener("click", (e) => {
  if (e.target === e.currentTarget) closeModal();
});
