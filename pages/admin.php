<?php
require '../backend/config.php';

if (!isset($_SESSION['account_id'])) {
  header('Location: ../backend/login.php');
  exit;
}
$stmt = $dbWow->prepare("SELECT is_admin FROM account WHERE id = :id");
$stmt->execute([':id' => $_SESSION['account_id']]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$row || (int)$row['is_admin'] !== 1) {
  http_response_code(403);
  die('<h2 style="font-family:sans-serif;text-align:center;margin-top:80px">Acceso denegado.</h2>');
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Admin – Tienda</title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="stylesheet" href="../css//admin.css" />
  <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@400;600;700&family=Crimson+Text:ital,wght@0,400;0,600;1,400&display=swap" rel="stylesheet" />

</head>

<body>

  <header class="header">
    <span class="header-title">⚔ Panel de Administración</span>
    <div class="header-right">
      <a href="tienda.html">← Ir a la tienda</a>
      <a href="../index.html">Ir al juego</a>
      <a href="../backend/logout.php">Salir</a>
    </div>
  </header>

  <div class="container">
    <div class="toolbar">
      <h2>Items de la Tienda</h2>
      <button class="btn btn-gold" onclick="openModal()">+ Nuevo item</button>
    </div>

    <div class="table-wrap">
      <table id="itemsTable">
        <thead>
          <tr>
            <th>#</th>
            <th>Item</th>
            <th>Categoría</th>
            <th>Coste</th>
            <th>Estado</th>
            <th>Acciones</th>
          </tr>
        </thead>
        <tbody id="itemsTbody">
          <tr>
            <td colspan="6" class="empty">Cargando...</td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>

  <div class="modal-bg" id="modalBg">
    <div class="modal">
      <div class="modal-header">
        <h3 id="modalTitle">Nuevo item</h3>
        <button class="modal-close" onclick="closeModal()">✕</button>
      </div>
      <div class="modal-body">
        <input type="hidden" id="itemId" />
        <div class="form-grid">
          <div class="form-group full">
            <label>Nombre</label>
            <input type="text" id="fName" placeholder="Montura Épica" />
          </div>
          <div class="form-group full">
            <label>Descripción</label>
            <textarea id="fDesc" placeholder="Descripción del item..."></textarea>
          </div>
          <div class="form-group">
            <label>Categoría</label>
            <select id="fCat">
              <option value="montura">Montura</option>
              <option value="mascota">Mascota</option>
              <option value="cosmetico">Cosmético</option>
              <option value="servicio">Servicio</option>
              <option value="moneda">Moneda</option>
            </select>
          </div>
          <div class="form-group">
            <label>Coste (puntos)</label>
            <input type="number" id="fCost" min="0" placeholder="50" />
          </div>
          <div class="form-group">
            <label>Emoji / Icono (fallback)</label>
            <input type="text" id="fIcon" placeholder="🎁" maxlength="4" />
          </div>
          <div class="form-group">
            <label>Orden de aparición</label>
            <input type="number" id="fOrder" min="0" placeholder="99" />
          </div>
          <div class="form-group full">
            <label>Ruta de imagen (opcional)</label>
            <input type="text" id="fImg" placeholder="../assets/img/montura-epica.png"
              oninput="previewImg(this.value)" />
            <img id="imgPreview" class="img-preview" alt="preview" />
          </div>
          <div class="form-group full">
            <label>Tipo de servicio (solo para servicios)</label>
            <select id="fService">
              <option value="">— Ninguno —</option>
              <option value="name_change">Cambio de nombre (name_change)</option>
              <option value="race_change">Cambio de raza (race_change)</option>
            </select>
          </div>
          <div class="form-group full">
            <div class="form-check">
              <input type="checkbox" id="fActive" checked />
              <label for="fActive" style="text-transform:none;font-size:14px">Item activo (visible en la tienda)</label>
            </div>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button class="btn btn-red" onclick="closeModal()">Cancelar</button>
        <button class="btn btn-gold" onclick="saveItem()">Guardar</button>
      </div>
    </div>
  </div>

  <div class="toast" id="toast"></div>

  <script>
    const CATEGORIES = {
      montura: 'Montura',
      mascota: 'Mascota',
      cosmetico: 'Cosmético',
      servicio: 'Servicio',
      moneda: 'Moneda'
    };

    function loadItems() {
      fetch('../backend/admin_items.php')
        .then(r => r.json())
        .then(data => {
          if (!data.success) {
            showToast('Error al cargar items', 'error');
            return;
          }
          renderTable(data.items);
        })
        .catch(() => showToast('Error de conexión', 'error'));
    }

    function renderTable(items) {
      const tbody = document.getElementById('itemsTbody');
      if (!items.length) {
        tbody.innerHTML = '<tr><td colspan="6" class="empty">No hay items todavía.</td></tr>';
        return;
      }
      tbody.innerHTML = items.map(item => {
        const thumb = item.img_path ?
          `<div class="item-thumb"><img src="${item.img_path}" alt="" onerror="this.parentElement.textContent='${item.icon}'"></div>` :
          `<div class="item-thumb">${item.icon}</div>`;
        const badge = item.active ?
          '<span class="badge badge-active">Activo</span>' :
          '<span class="badge badge-inactive">Oculto</span>';
        return `
        <tr>
          <td style="color:var(--text-dim);font-size:13px">${item.id}</td>
          <td>
            <div class="item-preview">
              ${thumb}
              <div>
                <div class="item-name">${item.name}</div>
                <div class="item-desc">${item.description.substring(0, 60)}${item.description.length > 60 ? '…' : ''}</div>
              </div>
            </div>
          </td>
          <td>${CATEGORIES[item.category] || item.category}</td>
          <td style="font-family:'Cinzel',serif;color:var(--gold)">★ ${item.cost}</td>
          <td>${badge}</td>
          <td>
            <div class="actions">
              <button class="btn btn-green btn-sm" onclick="editItem(${item.id})">Editar</button>
              <button class="btn btn-red" onclick="toggleItem(${item.id}, ${item.active})">${item.active ? 'Ocultar' : 'Activar'}</button>
            </div>
          </td>
        </tr>`;
      }).join('');
    }

    let allItems = [];

    function openModal(item = null) {
      document.getElementById('modalTitle').textContent = item ? 'Editar item' : 'Nuevo item';
      document.getElementById('itemId').value = item ? item.id : '';
      document.getElementById('fName').value = item ? item.name : '';
      document.getElementById('fDesc').value = item ? item.description : '';
      document.getElementById('fCat').value = item ? item.category : 'montura';
      document.getElementById('fCost').value = item ? item.cost : '';
      document.getElementById('fIcon').value = item ? item.icon : '🎁';
      document.getElementById('fOrder').value = item ? item.sort_order : 99;
      document.getElementById('fImg').value = item ? (item.img_path || '') : '';
      document.getElementById('fService').value = item ? (item.service_type || '') : '';
      document.getElementById('fActive').checked = item ? item.active : true;
      previewImg(item ? (item.img_path || '') : '');
      document.getElementById('modalBg').classList.add('open');
    }

    function closeModal() {
      document.getElementById('modalBg').classList.remove('open');
    }

    function editItem(id) {
      const item = allItems.find(i => i.id == id);
      if (item) openModal(item);
    }

    function previewImg(src) {
      const el = document.getElementById('imgPreview');
      if (src) {
        el.src = src;
        el.style.display = 'block';
      } else {
        el.style.display = 'none';
      }
    }

    function saveItem() {
      const id = document.getElementById('itemId').value;
      const payload = {
        id: id ? parseInt(id) : undefined,
        name: document.getElementById('fName').value.trim(),
        description: document.getElementById('fDesc').value.trim(),
        category: document.getElementById('fCat').value,
        cost: parseInt(document.getElementById('fCost').value) || 0,
        icon: document.getElementById('fIcon').value || '🎁',
        img_path: document.getElementById('fImg').value.trim() || null,
        service_type: document.getElementById('fService').value || null,
        active: document.getElementById('fActive').checked,
        sort_order: parseInt(document.getElementById('fOrder').value) || 99,
      };

      if (!payload.name) {
        showToast('El nombre es obligatorio', 'error');
        return;
      }

      const method = id ? 'PUT' : 'POST';
      fetch('../backend/admin_items.php', {
          method,
          headers: {
            'Content-Type': 'application/json'
          },
          body: JSON.stringify(payload),
        })
        .then(r => r.json())
        .then(data => {
          if (data.success) {
            closeModal();
            showToast(id ? 'Item actualizado' : 'Item creado', 'success');
            loadItems();
          } else {
            showToast(data.message || 'Error al guardar', 'error');
          }
        })
        .catch(() => showToast('Error de conexión', 'error'));
    }

    function toggleItem(id, currentlyActive) {
      const item = allItems.find(i => i.id == id);
      if (!item) return;
      fetch('../backend/admin_items.php', {
          method: 'PUT',
          headers: {
            'Content-Type': 'application/json'
          },
          body: JSON.stringify({
            ...item,
            active: !currentlyActive
          }),
        })
        .then(r => r.json())
        .then(data => {
          if (data.success) {
            showToast(currentlyActive ? 'Item ocultado' : 'Item activado', 'success');
            loadItems();
          } else {
            showToast(data.message || 'Error', 'error');
          }
        });
    }

    let toastTimer;

    function showToast(msg, type = '') {
      const el = document.getElementById('toast');
      el.textContent = msg;
      el.className = 'toast ' + type;
      void el.offsetWidth;
      el.classList.add('show');
      clearTimeout(toastTimer);
      toastTimer = setTimeout(() => el.classList.remove('show'), 3000);
    }

    document.getElementById('modalBg').addEventListener('click', e => {
      if (e.target === e.currentTarget) closeModal();
    });

    const origLoad = loadItems;

    function loadItems() {
      fetch('../backend/admin_items.php')
        .then(r => r.json())
        .then(data => {
          if (!data.success) {
            showToast('Error al cargar items', 'error');
            return;
          }
          allItems = data.items;
          renderTable(data.items);
        })
        .catch(() => showToast('Error de conexión', 'error'));
    }

    loadItems();
  </script>
</body>
</html>