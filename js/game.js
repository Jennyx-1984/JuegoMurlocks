let game;

function startGame() {
  document.getElementById("startContainer").style.display = "none";
  document.getElementById("gameFrame").style.display = "flex";

  const config = {
    type: Phaser.AUTO,
    width: 800,
    height: 600,
    scale: {
      mode: Phaser.Scale.FIT,
      autoCenter: Phaser.Scale.CENTER_BOTH,
    },
    physics: {
      default: "arcade",
      arcade: { gravity: { y: 0 }, debug: false },
    },
    parent: "gameContainer",
    scene: { preload, create, update },
    input: {
      activePointers: 3,
      mouse: { preventDefaultDown: true },
    },
  };

  game = new Phaser.Game(config);
}

let score = 0;
let timer = 30;
let scoreValueEl;
let timerValueEl;
let timerBadgeEl;
const velocidad = 1000;
let gameEnded = false;

function preload() {
  this.load.image("murloc", "./assets/murloc.png");
  this.load.image("herido", "./assets/murlocherido.png");
  this.load.image("fondo", "./assets/fondomurloc.png");
  this.load.audio("murlocSound1", "./assets/BabyMurloc_Wound_01.ogg");
  this.load.audio("murlocSound2", "./assets/BabyMurloc_Wound_02.ogg");
  this.load.audio("murlocSound3", "./assets/BabyMurloc_Wound_03.ogg");
  this.load.audio("murlocSound4", "./assets/BabyMurloc_Wound_04.ogg");
  this.load.audio("murlocSound5", "./assets/BabyMurloc_Wound_05.ogg");
  this.load.audio("murlocVictory", "./assets/BabyMurlocC.ogg");
  this.load.audio("bgMusic", "./assets/18_Human.mp3");
}

function create() {
  const bg = this.add.image(400, 300, "fondo").setOrigin(0.5, 0.5);
  const scaleCover = Math.max(800 / bg.width, 600 / bg.height);
  bg.setScale(scaleCover);

  scoreValueEl = document.getElementById("scoreValue");
  timerValueEl = document.getElementById("timerValue");
  timerBadgeEl = document.querySelector(".hud-timer");
  score = 0;
  timer = 30;
  gameEnded = false;
  scoreValueEl.textContent = score;
  timerValueEl.textContent = timer;
  timerBadgeEl.classList.remove("timer-warning");

  this.murlocGroup = this.physics.add.group();
  this.physics.add.collider(this.murlocGroup, this.murlocGroup);

  this.murlocVictory = this.sound.add("murlocVictory", { volume: 0.5 });
  this.murlocSounds = [
    this.sound.add("murlocSound1", { volume: 0.5 }),
    this.sound.add("murlocSound2", { volume: 0.5 }),
    this.sound.add("murlocSound3", { volume: 0.5 }),
    this.sound.add("murlocSound4", { volume: 0.5 }),
    this.sound.add("murlocSound5", { volume: 0.5 }),
  ];

  this.time.addEvent({
    delay: 1000,
    callback: () => {
      timer--;
      timerValueEl.textContent = timer;
      if (timer <= 10) timerBadgeEl.classList.add("timer-warning");
      if (timer <= 0) endGame(this);
    },
    loop: true,
  });

  this.time.addEvent({
    delay: 800,
    callback: () => {
      const x = Phaser.Math.Between(50, 750);
      const y = Phaser.Math.Between(80, 550);
      const slime = this.murlocGroup.create(x, y, "murloc").setInteractive();

      slime.setScale(0.3);
      slime.setCollideWorldBounds(true);
      slime.setBounce(1);
      slime.setVelocity(
        Phaser.Math.Between(-velocidad, velocidad),
        Phaser.Math.Between(-velocidad, velocidad),
      );

      slime.on("pointerdown", (pointer) => {
        if (pointer.leftButtonDown()) {
          slime.setTexture("herido");
          score++;
          scoreValueEl.textContent = score;
          const randomSound = Phaser.Utils.Array.GetRandom(this.murlocSounds);
          randomSound.play();
          this.tweens.add({
            targets: slime,
            angle: 360,
            duration: 200,
            ease: "Power2",
            onComplete: () => slime.destroy(),
          });
        }
      });

      this.time.delayedCall(1000, () => {
        if (slime.active) slime.destroy();
      });
    },
    loop: true,
  });

  const bgMusic = this.sound.add("bgMusic", { loop: true, volume: 0.3 });
  bgMusic.play();
}

function update() {}

function endGame(scene) {
  if (gameEnded) return;
  gameEnded = true;
  scene.scene.pause();

  if (score >= 10) scene.murlocVictory.play();

  fetch("./backend/submit_results.php", {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify({ score }),
  })
    .then((r) => r.json())
    .then((data) => {
      if (
        !data.success &&
        data.message &&
        data.message.includes("Ya jugaste")
      ) {
        showCustomModal(data.message, "Ya jugaste hoy");
        return;
      }
      return fetch("./backend/check_session.php")
        .then((r) => r.json())
        .then((session) => {
          const total = session.logged
            ? session.total_points
            : (data.total_points ?? null);
          const label = document.getElementById("totalPointsLabel");
          if (label && session.logged) label.textContent = total;
          if (score >= 10) {
            showVictoryModal(data.points_earned ?? score, total);
          } else {
            showCustomModal(
              "No alcanzaste el puntaje mínimo (10) para ganar puntos.",
              "Sigue intentando",
            );
          }
        })
        .catch(() => {
          const total = data.total_points ?? null;
          if (score >= 10) showVictoryModal(data.points_earned ?? score, total);
          else
            showCustomModal(
              "No alcanzaste el puntaje mínimo (10) para ganar puntos.",
              "Sigue intentando",
            );
        });
    })
    .catch(() => {
      if (score >= 10) showVictoryModal(score, null);
      else
        showCustomModal(
          "No alcanzaste el puntaje mínimo (10) para ganar puntos.",
          "Sigue intentando",
        );
    });
}

function showVictoryModal(pointsEarned, totalPoints) {
  const modal = document.getElementById("victoryModal");
  const totalLine =
    totalPoints != null
      ? `<p class="modal-text" style="font-size:13px;opacity:0.8">Total acumulado: ${totalPoints} pts</p>`
      : "";
  modal.innerHTML = `
    <img src="./assets/murloc.png" alt="" class="modal-murloc" />
    <h2 class="modal-title">¡Victoria!</h2>
    <p class="modal-text">Puntaje: ${score} — Has ganado <strong>${pointsEarned} puntos</strong></p>
    ${totalLine}
    <button class="custom-btn btn-11" onclick="closeVictoryModal()">Aceptar</button>
  `;
  document.getElementById("victoryModalOverlay").classList.add("open");
}

function closeVictoryModal() {
  document.getElementById("victoryModalOverlay").classList.remove("open");
  if (game) game.destroy(true);
  document.getElementById("gameFrame").style.display = "none";
  document.getElementById("startContainer").style.display = "flex";
  score = 0;
  timer = 30;
}

function showCustomModal(texto, tituloTexto = "Tiempo agotado") {
  const modal = document.getElementById("victoryModal");
  modal.innerHTML = `
    <img src="./assets/murlocherido.png" alt="" class="modal-murloc" />
    <h2 class="modal-title">${tituloTexto}</h2>
    <p class="modal-text">${texto}</p>
    <button class="custom-btn btn-11" onclick="closeVictoryModal()">Aceptar</button>
  `;
  document.getElementById("victoryModalOverlay").classList.add("open");
}

(function initGoldDust() {
  const container = document.getElementById("particlesBg");
  if (!container) return;

  const canvas = document.createElement("canvas");
  const ctx = canvas.getContext("2d");
  canvas.style.cssText =
    "position:absolute;inset:0;width:100%;height:100%;pointer-events:none;";
  container.appendChild(canvas);

  const COUNT = 30;
  const COLORS = ["#f4a93d", "#ffd479", "#fff3d6", "#e8c46a"];
  let W, H, particles;

  function resize() {
    W = canvas.width = container.offsetWidth || window.innerWidth;
    H = canvas.height = container.offsetHeight || window.innerHeight;
  }

  function makeParticle(randomY) {
    return {
      x: Math.random() * (W || window.innerWidth),
      y: randomY
        ? Math.random() * (H || window.innerHeight)
        : (H || window.innerHeight) + 10,
      r: 1.2 + Math.random() * 2.8,
      color: COLORS[Math.floor(Math.random() * COLORS.length)],
      alpha: 0.2 + Math.random() * 0.5,
      speed: 0.25 + Math.random() * 0.55,
      drift: (Math.random() - 0.5) * 0.3,
      alphaDir: Math.random() > 0.5 ? 1 : -1,
      alphaSpeed: 0.003 + Math.random() * 0.004,
    };
  }

  function init() {
    resize();
    particles = Array.from({ length: COUNT }, () => makeParticle(true));
  }

  function tick() {
    ctx.clearRect(0, 0, W, H);

    for (const p of particles) {
      p.y -= p.speed;
      p.x += p.drift;
      p.alpha += p.alphaDir * p.alphaSpeed;

      if (p.alpha >= 0.8) {
        p.alpha = 0.8;
        p.alphaDir = -1;
      }
      if (p.alpha <= 0.08) {
        p.alpha = 0.08;
        p.alphaDir = 1;
      }

      if (p.y < -p.r * 2 || p.x < -20 || p.x > W + 20) {
        Object.assign(p, makeParticle(false));
      }

      ctx.globalAlpha = p.alpha;
      ctx.fillStyle = p.color;
      ctx.beginPath();
      ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2);
      ctx.fill();
    }

    ctx.globalAlpha = 1;
    requestAnimationFrame(tick);
  }

  window.addEventListener("resize", () => {
    resize();
    particles.forEach((p) => {
      if (p.x > W) p.x = Math.random() * W;
      if (p.y > H) p.y = Math.random() * H;
    });
  });

  init();
  tick();
})();

(function initSword() {
  const sword = document.createElement("img");
  sword.src = "./assets/espadamurki2.png";
  sword.id = "swordCursor";
  document.body.appendChild(sword);

  let overGame = false;

  const gameContainer = document.getElementById("gameContainer");

  gameContainer.addEventListener("mouseenter", () => {
    overGame = true;
    document.body.style.cursor = "none";
  });

  gameContainer.addEventListener("mouseleave", () => {
    overGame = false;
    sword.style.display = "none";
    document.body.style.cursor = "";
  });

  document.addEventListener("mousemove", (e) => {
    if (!overGame) return;
    sword.style.display = "block";
    sword.style.left = e.clientX + "px";
    sword.style.top = e.clientY + "px";
  });

  document.addEventListener("mousedown", (e) => {
    if (e.button !== 0 || !overGame) return;
    sword.classList.remove("sword-attack");
    void sword.offsetWidth;
    sword.classList.add("sword-attack");
  });

  sword.addEventListener("animationend", () => {
    sword.classList.remove("sword-attack");
  });
})();
