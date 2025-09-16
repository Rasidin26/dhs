<?php
// index.php - Game Ular sederhana
// Handle save-highscore via POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save') {
    $score = isset($_POST['score']) ? intval($_POST['score']) : 0;
    $file = __DIR__ . '/highscores.json';
    $data = ['best' => 0];
    if (file_exists($file)) {
        $raw = file_get_contents($file);
        $tmp = json_decode($raw, true);
        if (is_array($tmp)) $data = $tmp;
    }
    if ($score > ($data['best'] ?? 0)) {
        $data['best'] = $score;
        file_put_contents($file, json_encode($data));
    }
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

// Read best score for initial page render
$bestScore = 0;
$hsfile = __DIR__ . '/highscores.json';
if (file_exists($hsfile)) {
    $raw = file_get_contents($hsfile);
    $tmp = json_decode($raw, true);
    if (is_array($tmp) && isset($tmp['best'])) $bestScore = intval($tmp['best']);
}
?>

<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Game Ular - Snake (PHP)</title>
  <style>
    :root{--bg:#0b1020;--card:#0f1724;--accent:#8ef3a6;--muted:#9aa4b2}
    *{box-sizing:border-box;font-family:Inter,system-ui,-apple-system,Segoe UI,Roboto,'Helvetica Neue',Arial}
    body{margin:0;min-height:100vh;background:linear-gradient(180deg,#061024 0%,#081426 100%);display:flex;align-items:center;justify-content:center;padding:20px;color:#e6eef6}
    .wrap{width:100%;max-width:900px;display:grid;grid-template-columns:1fr 300px;gap:20px}
    .card{background:rgba(255,255,255,0.03);padding:18px;border-radius:12px;box-shadow:0 6px 20px rgba(2,6,23,0.6)}
    .canvas-wrap{display:flex;flex-direction:column;align-items:center;gap:12px}
    canvas{background:#071229;border-radius:8px;display:block}
    h1{margin:0 0 6px 0;font-size:20px}
    .meta{display:flex;gap:10px;align-items:center}
    .btn{padding:8px 12px;border-radius:8px;background:transparent;border:1px solid rgba(255,255,255,0.06);cursor:pointer}
    .stat{font-size:14px;color:var(--muted)}
    .right .info{display:flex;flex-direction:column;gap:8px}
    .kbd{display:inline-block;padding:6px 8px;background:rgba(255,255,255,0.03);border-radius:6px;font-weight:600}
    footer{font-size:12px;color:var(--muted);margin-top:12px}
    @media(max-width:880px){.wrap{grid-template-columns:1fr;max-width:420px}.right{order:2}}
  </style>
</head>
<body>
  <div class="wrap">
    <div class="card">
      <div class="canvas-wrap">
        <h1>Game Ular — Snake</h1>
        <div class="meta">
          <div class="stat">Score: <span id="score">0</span></div>
          <div class="stat">Best: <span id="best"><?php echo $bestScore; ?></span></div>
          <button id="startBtn" class="btn">Mulai / Restart</button>
        </div>
        <canvas id="game" width="600" height="400"></canvas>
        <div class="stat">Kontrol: <span class="kbd">W/A/S/D</span> atau <span class="kbd">↑/←/↓/→</span></div>
        <footer>Tip: Makanan muncul acak. Kena dinding = Mati (mode default). Kalau mau ubah, edit variabel `wallHits` di JS.</footer>
      </div>
    </div>

    <div class="card right">
      <div class="info">
        <div>
          <strong>Instruksi singkat</strong>
          <p class="stat">Pakai tombol Start. Arahkan ular buat makan titik hijau. Setiap makan nambah panjang & skor. Saat nabrak badan sendiri atau dinding, game over.</p>
        </div>

        <div>
          <strong>Pengaturan</strong>
          <p class="stat">Kecepatan default: sedang. Mau lebih cepat: ubah variable <code>speed</code> di file JS.</p>
        </div>

        <div>
          <strong>Simpan skor</strong>
          <p class="stat">Skor terbaik disimpan di file <code>highscores.json</code> pada server. Pastikan folder ini writable jika pakai shared hosting.</p>
        </div>

        <div>
          <strong>Deploy</strong>
          <p class="stat">Upload file ini (index.php) ke hosting yang mendukung PHP. Jalankan: <code>php -S localhost:8000</code> untuk testing lokal.</p>
        </div>
      </div>
    </div>
  </div>

<script>
// Game Ular — simple but solid
const canvas = document.getElementById('game');
const ctx = canvas.getContext('2d');
const startBtn = document.getElementById('startBtn');
const scoreEl = document.getElementById('score');
const bestEl = document.getElementById('best');

let gridSize = 20; // ukuran kotak
let tileCountX = Math.floor(canvas.width / gridSize);
let tileCountY = Math.floor(canvas.height / gridSize);

let snake = [];
let dir = {x:1,y:0};
let food = {x:5,y:5};
let score = 0;
let speed = 8; // frames per second (ubah buat tantangan)
let running = false;
let loopId = null;
let wallHits = true; // jika true, nabrak dinding = game over

function reset(){
  snake = [ {x:8,y:8}, {x:7,y:8}, {x:6,y:8} ];
  dir = {x:1,y:0};
  placeFood();
  score = 0;
  running = true;
  scoreEl.textContent = score;
}

function placeFood(){
  let ok = false;
  while(!ok){
    food.x = Math.floor(Math.random()*tileCountX);
    food.y = Math.floor(Math.random()*tileCountY);
    ok = !snake.some(s => s.x === food.x && s.y === food.y);
  }
}

function gameLoop(){
  update();
  draw();
}

function update(){
  // move head
  const head = {x: snake[0].x + dir.x, y: snake[0].y + dir.y};

  if (wallHits) {
    if (head.x < 0 || head.x >= tileCountX || head.y < 0 || head.y >= tileCountY) {
      return gameOver();
    }
  } else {
    // wrap
    head.x = (head.x + tileCountX) % tileCountX;
    head.y = (head.y + tileCountY) % tileCountY;
  }

  // check self collision
  if (snake.some(s => s.x === head.x && s.y === head.y)) return gameOver();

  snake.unshift(head);

  // eat
  if (head.x === food.x && head.y === food.y){
    score += 10;
    scoreEl.textContent = score;
    placeFood();
  } else {
    snake.pop();
  }
}

function draw(){
  ctx.clearRect(0,0,canvas.width,canvas.height);

  // draw food
  ctx.fillStyle = '#6ee7b7';
  ctx.fillRect(food.x*gridSize, food.y*gridSize, gridSize-2, gridSize-2);

  // draw snake
  for(let i=0;i<snake.length;i++){
    ctx.fillStyle = i===0 ? '#66ffd9' : '#2dd4bf';
    ctx.fillRect(snake[i].x*gridSize, snake[i].y*gridSize, gridSize-2, gridSize-2);
  }
}

function gameOver(){
  running = false;
  clearInterval(loopId);
  sendScore(score);
  alert('Game over! Skor: ' + score);
}

function start(){
  if (running) clearInterval(loopId);
  reset();
  loopId = setInterval(gameLoop, 1000 / speed);
}

// Controls
window.addEventListener('keydown', e => {
  const key = e.key;
  if ((key === 'ArrowUp' || key === 'w' || key === 'W') && dir.y !== 1) { dir = {x:0,y:-1}; }
  if ((key === 'ArrowDown' || key === 's' || key === 'S') && dir.y !== -1) { dir = {x:0,y:1}; }
  if ((key === 'ArrowLeft' || key === 'a' || key === 'A') && dir.x !== 1) { dir = {x:-1,y:0}; }
  if ((key === 'ArrowRight' || key === 'd' || key === 'D') && dir.x !== -1) { dir = {x:1,y:0}; }
});

startBtn.addEventListener('click', () => start());

// send score to server (save best)
function sendScore(sc){
  try{
    const fd = new FormData();
    fd.append('action','save');
    fd.append('score', String(sc));
    fetch(location.href, { method: 'POST', body: fd })
      .then(r => r.json())
      .then(json => { if (json.best !== undefined) bestEl.textContent = json.best; })
      .catch(err => console.warn('Gagal simpan skor:', err));
  }catch(e){console.warn(e)}
}

// On load: show initial frame
draw();
</script>
</body>
</html>
