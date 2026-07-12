# 🐟 Cazar Murlocs — WoW Custom Server Minigame

> Minijuego diario para servidores privados de World of Warcraft. Los jugadores cazan murlocs, acumulan puntos y los gastan en una tienda integrada con el servidor.

---

## ✨ Características

- 🎮 **Minijuego Phaser 3** — caza murlocs en 30 segundos, con física arcade, sonidos y efectos de partículas
- 🔐 **Autenticación real** — login con las credenciales del servidor WoW (hash SHA1 de AzerothCore/TrinityCore)
- ⭐ **Sistema de puntos** — puntuación mínima de 10 para ganar puntos, una partida por día por cuenta
- 🏪 **Tienda integrada** — compra monturas, mascotas, servicios y moneda con los puntos acumulados
- ⚙️ **Panel de administración** — CRUD completo de items de la tienda sin tocar código
- 📬 **Cola de entregas** — los items físicos se guardan como pendientes hasta que el servidor WoW esté disponible
- 🎨 **Diseño cartoon/fantasy** — cursor de espada animado, partículas doradas, marco estilo feria

---

## 🗂️ Estructura del proyecto

```
PROYECTO/
├── index.html                  # Minijuego principal
├── favicon.svg                 # Favicon del murloc
├── assets/
│   ├── murloc.png              # Murloc sano
│   ├── murlocherido.png        # Murloc golpeado
│   ├── fondomurloc.png         # Fondo de pradera
│   ├── titulomurloc.png        # Logo "Cazar Murlocs"
│   ├── espadamurki2.png        # Cursor espada
│   └── img/                    # Imágenes de items de la tienda
├── css/
│   ├── font.css                # Fuente "Wow"
│   ├── styles.css              # Estilos del minijuego
│   └── tienda.css              # Estilos de la tienda
├── js/
│   ├── game.js                 # Lógica del minijuego (Phaser 3)
│   └── tienda.js               # Lógica de la tienda
├── pages/
│   ├── tienda.html             # Tienda de items
│   └── admin.php               # Panel de administración (solo admins)
└── backend/
    ├── config.php              # ⚙️ CONFIGURACIÓN — editar antes de desplegar
    ├── login.php               # Autenticación con BD WoW
    ├── logout.php              # Cierre de sesión
    ├── check_session.php       # Verifica sesión activa + puntos + is_admin
    ├── submit_results.php      # Guarda partida diaria y acumula puntos
    ├── get_items.php           # Devuelve items activos de la tienda
    ├── get_points.php          # Historial de puntos del usuario
    ├── purchase.php            # Procesa compras y descuenta puntos
    ├── admin_check.php         # Middleware de verificación de admin
    └── admin_items.php         # API CRUD de items (solo admins)
```

---

## 🚀 Instalación

### Requisitos

- PHP 8.x con extensión `pdo_pgsql`
- PostgreSQL 14+
- Servidor web (Apache/Nginx) — recomendado **Laragon** en local
- Servidor WoW con AzerothCore o TrinityCore (para producción)

### 1. Configurar la base de datos

Necesitas **dos bases de datos** PostgreSQL:

**BD del servidor WoW** (`auth`) — ya existe si tienes el servidor montado. Si estás en local, créala manualmente:

```sql
CREATE TABLE account (
    id            SERIAL PRIMARY KEY,
    username      VARCHAR(32)  NOT NULL UNIQUE,
    sha_pass_hash VARCHAR(40)  NOT NULL,
    email         VARCHAR(255) NOT NULL DEFAULT '',
    joindate      TIMESTAMP    NOT NULL DEFAULT NOW(),
    is_admin      SMALLINT     NOT NULL DEFAULT 0
);
```

**BD del minijuego** (p. ej. `murlocks`) — ejecuta este SQL:

```sql
CREATE TABLE daily_minigame_log (
    id         SERIAL PRIMARY KEY,
    account_id INTEGER   NOT NULL,
    play_date  DATE      NOT NULL,
    score      INTEGER   NOT NULL DEFAULT 0,
    CONSTRAINT unique_daily UNIQUE (account_id, play_date)
);

CREATE TABLE minigame_points (
    account_id   INTEGER PRIMARY KEY,
    total_points INTEGER   NOT NULL DEFAULT 0,
    updated_at   TIMESTAMP NOT NULL DEFAULT NOW()
);

CREATE TABLE shop_items (
    id           SERIAL PRIMARY KEY,
    name         VARCHAR(100)  NOT NULL,
    description  TEXT          NOT NULL DEFAULT '',
    category     VARCHAR(50)   NOT NULL,
    cost         INTEGER       NOT NULL DEFAULT 0,
    icon         VARCHAR(10)   NOT NULL DEFAULT '🎁',
    img_path     VARCHAR(255),
    service_type VARCHAR(50),
    active       BOOLEAN       NOT NULL DEFAULT true,
    sort_order   INTEGER       NOT NULL DEFAULT 0,
    created_at   TIMESTAMP     NOT NULL DEFAULT NOW(),
    updated_at   TIMESTAMP     NOT NULL DEFAULT NOW()
);

CREATE TABLE pending_services (
    id           SERIAL PRIMARY KEY,
    account_id   INTEGER      NOT NULL,
    service_type VARCHAR(50)  NOT NULL,
    status       VARCHAR(20)  NOT NULL DEFAULT 'pending',
    created_at   TIMESTAMP    NOT NULL DEFAULT NOW(),
    processed_at TIMESTAMP,
    notes        TEXT
);

CREATE TABLE pending_deliveries (
    id             SERIAL PRIMARY KEY,
    account_id     INTEGER      NOT NULL,
    item_id        INTEGER      NOT NULL,
    item_name      VARCHAR(100) NOT NULL,
    character_name VARCHAR(50)  NOT NULL,
    status         VARCHAR(20)  NOT NULL DEFAULT 'pending',
    created_at     TIMESTAMP    NOT NULL DEFAULT NOW(),
    processed_at   TIMESTAMP,
    notes          TEXT
);
```

### 2. Editar `backend/config.php`

```php
// BD del servidor WoW (solo lectura, para autenticar)
define('DB_WOW_HOST', 'localhost');
define('DB_WOW_PORT', '5432');
define('DB_WOW_NAME', 'auth');        // ← nombre de tu BD WoW
define('DB_WOW_USER', 'postgres');    // ← tu usuario
define('DB_WOW_PASS', 'tu_password'); // ← tu contraseña

// BD del minijuego (lectura/escritura)
define('DB_GAME_HOST', 'localhost');
define('DB_GAME_PORT', '5432');
define('DB_GAME_NAME', 'murlocks');   // ← nombre de tu BD del minijuego
define('DB_GAME_USER', 'postgres');
define('DB_GAME_PASS', 'tu_password');
```

### 3. Habilitar `pdo_pgsql` en PHP

En **Laragon**: Menu → PHP → php.ini → quita el `;` de la línea:
```ini
extension=pdo_pgsql
```
Reinicia Apache.

### 4. Crear usuario admin

```sql
-- En la BD WoW
UPDATE account SET is_admin = 1 WHERE username = 'TU_USUARIO';
```

### 5. Añadir items a la tienda

Accede al panel de admin en `/pages/admin.php` con tu cuenta admin y crea los items desde la interfaz, sin tocar SQL.

---

## 🎮 Flujo del juego

```
Usuario entra a index.html
        ↓
check_session.php → no hay sesión → redirige a login.php
        ↓
Login con usuario/contraseña del servidor WoW
        ↓
Juega: 30 segundos, caza murlocs haciendo clic
        ↓
submit_results.php → guarda partida + suma puntos si score ≥ 10
        ↓
Solo una partida por día por cuenta
        ↓
Visita la tienda → gasta puntos en items
        ↓
Items físicos → pending_deliveries (se entregan al buzón in-game)
Servicios     → pending_services   (se aplican cuando el servidor procesa la cola)
```

---

## 🏪 Panel de administración

Accesible en `/pages/admin.php` solo para cuentas con `is_admin = 1`.

Permite:
- ✅ Crear nuevos items con nombre, descripción, categoría, precio, imagen y emoji
- ✏️ Editar cualquier campo de un item existente
- 👁️ Activar u ocultar items de la tienda en tiempo real
- 🔗 Asignar tipo de servicio (`name_change`, `race_change`, etc.) a items de la categoría "Servicio"

---

## 🔌 Integración con TrinityCore

Cuando tengas el servidor montado, crea un script que procese las colas pendientes:

**Para `pending_deliveries`** (monturas, mascotas, gold, etc.):
1. Lee filas con `status = 'pending'`
2. Busca el GUID del personaje por nombre en la BD `characters`
3. Inserta el mail con el item en la tabla `mail`
4. Marca la fila como `status = 'processed'`

**Para `pending_services`** (cambio de nombre, raza, etc.):
1. Lee filas con `status = 'pending'`
2. Aplica el flag correspondiente en la tabla `characters` (`at_login` en TrinityCore)
3. Marca como `status = 'processed'`

---

## 🛠️ Tecnologías

| Capa | Tecnología |
|------|-----------|
| Motor del juego | Phaser 3.70 |
| Frontend tienda | HTML + CSS + JS vanilla |
| Backend | PHP 8.x + PDO |
| Base de datos | PostgreSQL 14+ |
| Servidor local | Laragon (Apache) |
| Fuentes | Cinzel + Crimson Text (Google Fonts) |

---

## 📝 Notas de seguridad

- El `hash_test.php` es solo para desarrollo — **bórralo antes de subir a producción**
- Las credenciales van únicamente en `config.php` — nunca en el frontend
- El panel de admin verifica `is_admin` en cada request, no solo al cargar la página
- Las compras usan transacciones implícitas de PDO — si falla el descuento de puntos, no se registra la entrega

---

## 📄 Licencia

Proyecto de uso libre para servidores privados de World of Warcraft. World of Warcraft es marca registrada de Blizzard Entertainment.
