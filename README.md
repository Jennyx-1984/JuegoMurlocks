# 🐟 Cazar Murlocs — WoW Custom Server Minigame

> Minijuego diario para servidores privados de World of Warcraft. Los jugadores cazan murlocs, acumulan puntos y los gastan en una tienda integrada con el servidor.

---

## ✨ Características

- 🎮 **Minijuego Phaser 3** — caza murlocs en 30 segundos, con física arcade, sonidos y efectos de partículas doradas
- 🔐 **Autenticación real** — login con las credenciales del servidor WoW (hash SHA1 de AzerothCore/TrinityCore)
- ⭐ **Sistema de puntos** — puntuación mínima de 10 para ganar puntos, una partida por día por cuenta
- 🏪 **Tienda integrada** — compra monturas, mascotas, servicios y moneda con los puntos acumulados
- ⚙️ **Panel de administración** — CRUD completo de items de la tienda sin tocar código
- 📬 **Cola de entregas** — los items físicos se guardan como pendientes hasta que el servidor WoW esté disponible
- 🗡️ **Cursor de espada animado** — la espada describe un arco al hacer clic dentro del canvas
- 🌿 **Fondo de pradera** con partículas doradas flotantes

---

## 🗂️ Estructura del proyecto

```
JUEGUICO/
├── index.html                  # Minijuego principal
├── favicon.svg                 # Favicon del murloc
├── .env                        # ⚙️ Credenciales — NO subir a GitHub
├── .gitignore
├── composer.json
├── .htaccess
├── assets/
│   ├── murloc.png
│   ├── murlocherido.png
│   ├── fondomurloc.png
│   ├── titulomurloc.png
│   ├── espadamurki2.png
│   └── img/                    # Imágenes de items de la tienda
├── css/
│   ├── font.css
│   ├── styles.css
│   └── tienda.css
├── js/
│   ├── game.js                 # Lógica del minijuego (Phaser 3)
│   └── tienda.js               # Lógica de la tienda
├── pages/
│   ├── tienda.html             # Tienda de items
│   └── admin.php               # Panel de administración (solo admins)
└── backend/
    ├── config.php              # Conexiones a BD (lee del .env)
    ├── env.php                 # Cargador del archivo .env
    ├── login.php               # Autenticación con BD WoW
    ├── logout.php              # Cierre de sesión
    ├── check_session.php       # Verifica sesión + puntos + is_admin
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

- PHP 8.x con extensión `pdo_mysql`
- MySQL 5.7+ / MariaDB 10+
- Servidor web (Apache/Nginx) — recomendado **Laragon** en local
- Servidor WoW con AzerothCore o TrinityCore (para producción)

### 1. Crear la base de datos

En desarrollo usa una sola BD (`murlocks`). En producción tendrás dos: la BD `auth` del servidor WoW y la BD del minijuego.

Ejecuta este SQL en phpMyAdmin o tu cliente MySQL:

```sql
CREATE TABLE account (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    username      VARCHAR(32)  NOT NULL UNIQUE,
    sha_pass_hash VARCHAR(40)  NOT NULL,
    email         VARCHAR(255) NOT NULL DEFAULT '',
    joindate      TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    is_admin      TINYINT(1)   NOT NULL DEFAULT 0
) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE daily_minigame_log (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    account_id INT  NOT NULL,
    play_date  DATE NOT NULL,
    score      INT  NOT NULL DEFAULT 0,
    UNIQUE KEY unique_daily (account_id, play_date)
) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE minigame_points (
    account_id   INT PRIMARY KEY,
    total_points INT       NOT NULL DEFAULT 0,
    updated_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE shop_items (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    name         VARCHAR(100) NOT NULL,
    description  TEXT         NOT NULL,
    category     VARCHAR(50)  NOT NULL,
    cost         INT          NOT NULL DEFAULT 0,
    icon         VARCHAR(20)  NOT NULL DEFAULT '',
    img_path     VARCHAR(255),
    service_type VARCHAR(50),
    active       TINYINT(1)   NOT NULL DEFAULT 1,
    sort_order   INT          NOT NULL DEFAULT 0,
    created_at   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE pending_services (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    account_id   INT         NOT NULL,
    service_type VARCHAR(50) NOT NULL,
    status       VARCHAR(20) NOT NULL DEFAULT 'pending',
    created_at   TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP,
    processed_at TIMESTAMP   NULL,
    notes        TEXT
) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE pending_deliveries (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    account_id     INT          NOT NULL,
    item_id        INT          NOT NULL,
    item_name      VARCHAR(100) NOT NULL,
    character_name VARCHAR(50)  NOT NULL,
    status         VARCHAR(20)  NOT NULL DEFAULT 'pending',
    created_at     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    processed_at   TIMESTAMP    NULL,
    notes          TEXT
) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### 2. Crear usuario de prueba

El hash sigue el formato de TrinityCore/AzerothCore: `SHA1(USUARIO:CONTRASEÑA)` en mayúsculas.

```sql
INSERT INTO account (username, sha_pass_hash, email, is_admin)
VALUES ('TEST', '3d0d99423e31fcc67a6745ec89d70d700344bc76', 'test@test.com', 1);
```

Esto crea el usuario `TEST` con contraseña `TEST` y permisos de admin.

> Para generar el hash de cualquier usuario/contraseña puedes crear un `backend/hash_test.php` temporal con `<?php echo sha1('USUARIO:CONTRASEÑA'); ?>` — **bórralo después**.

### 3. Configurar el archivo `.env`

Crea un archivo `.env` en la raíz del proyecto (**nunca lo subas a GitHub**):

```env
# Desarrollo local (una sola BD)
DB_WOW_HOST=localhost
DB_WOW_PORT=3306
DB_WOW_NAME=murlocks
DB_WOW_USER=root
DB_WOW_PASS=

DB_GAME_HOST=localhost
DB_GAME_PORT=3306
DB_GAME_NAME=murlocks
DB_GAME_USER=root
DB_GAME_PASS=

MIN_SCORE_FOR_POINTS=10
```

En producción con servidor WoW real:

```env
# BD del servidor WoW (tabla account con sha_pass_hash)
DB_WOW_HOST=tu_host
DB_WOW_NAME=auth
DB_WOW_USER=tu_usuario
DB_WOW_PASS=tu_password

# BD del minijuego
DB_GAME_HOST=tu_host
DB_GAME_NAME=murlocks
DB_GAME_USER=tu_usuario
DB_GAME_PASS=tu_password

MIN_SCORE_FOR_POINTS=10
```

### 4. Crear usuario admin

```sql
UPDATE account SET is_admin = 1 WHERE username = 'TU_USUARIO';
```

### 5. Añadir items a la tienda

Accede al panel de admin en `/pages/admin.php` con tu cuenta admin y crea los items desde la interfaz, sin tocar SQL ni código.

---

## 🎮 Flujo del juego

```
Usuario entra a index.html
        ↓
check_session.php → no hay sesión → redirige a login.php
        ↓
Login con usuario/contraseña del servidor WoW
        ↓
Juega: 30 segundos, caza murlocs haciendo clic con la espada
        ↓
submit_results.php → guarda partida + suma puntos si score ≥ 10
        ↓
Solo una partida por día por cuenta
        ↓
Visita la tienda → gasta puntos en items
        ↓
Items físicos (monturas, mascotas...) → pending_deliveries + nombre de personaje
Servicios (cambio nombre/raza)        → pending_services
```

---

## 🏪 Panel de administración

Accesible en `/pages/admin.php` solo para cuentas con `is_admin = 1`.

Permite:
- ✅ Crear nuevos items con nombre, descripción, categoría, precio, imagen y emoji
- ✏️ Editar cualquier campo de un item existente
- 👁️ Activar u ocultar items de la tienda en tiempo real
- 🔗 Asignar tipo de servicio (`name_change`, `race_change`) a items de tipo "Servicio"

---

## 🌐 Despliegue en InfinityFree

1. Crea una cuenta en [infinityfree.com](https://infinityfree.com)
2. Crea una cuenta de hosting y una BD MySQL
3. Sube todos los archivos a `htdocs/` via File Manager (sin el `.env`)
4. Crea el `.env` directamente en `htdocs/` con los datos MySQL de InfinityFree
5. Ejecuta el SQL en phpMyAdmin de InfinityFree
6. Abre tu subdominio en el navegador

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
2. Aplica el flag correspondiente en `characters` (`at_login` en TrinityCore)
3. Marca como `status = 'processed'`

En producción, cambia el `.env` para apuntar `DB_WOW_NAME` a la BD `auth` real del servidor WoW — el código no necesita ningún cambio.

---

## 🛠️ Tecnologías

| Capa | Tecnología |
|------|-----------|
| Motor del juego | Phaser 3.70 |
| Frontend tienda | HTML + CSS + JS vanilla |
| Backend | PHP 8.x + PDO |
| Base de datos | MySQL / MariaDB |
| Servidor local | Laragon (Apache + MySQL) |
| Hosting gratuito | InfinityFree |
| Fuentes | Cinzel + Crimson Text (Google Fonts) |

---

## 📝 Notas de seguridad

- El `.env` contiene las credenciales — **nunca lo subas a GitHub**, está en `.gitignore`
- El `hash_test.php` es solo para desarrollo — **bórralo antes de subir a producción**
- El panel de admin verifica `is_admin` en cada request, no solo al cargar la página
- Las contraseñas nunca se almacenan en texto plano — se usa el hash SHA1 de TrinityCore

---

## 📄 Licencia

Proyecto de uso libre para servidores privados de World of Warcraft. World of Warcraft es marca registrada de Blizzard Entertainment.


### Autora
Jennifer Cros