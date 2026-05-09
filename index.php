<?php
/**
 * Tres en Raya — Motor Alfa-Beta · PHP
 * Uso: php -S localhost:8000 index.php
 */

define('LINEAS_GANADORAS', [
    [0,1,2],[3,4,5],[6,7,8],
    [0,3,6],[1,4,7],[2,5,8],
    [0,4,8],[2,4,6]
]);

function verificarGanador(array $tablero, string $j): bool {
    foreach (LINEAS_GANADORAS as [$a,$b,$c])
        if ($tablero[$a]===$j && $tablero[$b]===$j && $tablero[$c]===$j) return true;
    return false;
}

function lineasGanadoras(array $tablero, string $j): array {
    foreach (LINEAS_GANADORAS as $l) {
        [$a,$b,$c] = $l;
        if ($tablero[$a]===$j && $tablero[$b]===$j && $tablero[$c]===$j) return $l;
    }
    return [];
}

function esEmpate(array $t): bool {
    return !in_array('',$t) && !verificarGanador($t,'X') && !verificarGanador($t,'O');
}

function movimientosPosibles(array $t): array {
    return array_keys(array_filter($t, fn($v)=>$v===''));
}

function juegoTerminado(array $t): bool {
    return verificarGanador($t,'X')||verificarGanador($t,'O')||esEmpate($t);
}

function minimax(array &$t, bool $max, float $a, float $b, int $d, bool $poda, int &$n, int &$p): array {
    $n++;
    if (verificarGanador($t,'O')) return ['score'=>10-$d,'mov'=>-1];
    if (verificarGanador($t,'X')) return ['score'=>$d-10,'mov'=>-1];
    if (esEmpate($t))             return ['score'=>0,'mov'=>-1];
    $best=-1;
    if ($max) {
        $s=PHP_INT_MIN;
        foreach (movimientosPosibles($t) as $m) {
            $t[$m]='O';
            $r=minimax($t,false,$a,$b,$d+1,$poda,$n,$p);
            $t[$m]='';
            if ($r['score']>$s){$s=$r['score'];$best=$m;}
            $a=max($a,$s);
            if ($poda&&$b<=$a){$p++;break;}
        }
        return ['score'=>$s,'mov'=>$best];
    } else {
        $s=PHP_INT_MAX;
        foreach (movimientosPosibles($t) as $m) {
            $t[$m]='X';
            $r=minimax($t,true,$a,$b,$d+1,$poda,$n,$p);
            $t[$m]='';
            if ($r['score']<$s){$s=$r['score'];$best=$m;}
            $b=min($b,$s);
            if ($poda&&$b<=$a){$p++;break;}
        }
        return ['score'=>$s,'mov'=>$best];
    }
}

function obtenerMovimientoIA(array $tablero, bool $usarPoda): array {
    $n=0;$p=0;
    $ini=microtime(true);
    $res=minimax($tablero,true,PHP_INT_MIN,PHP_INT_MAX,0,$usarPoda,$n,$p);
    $np=0;$pi=0;
    if ($usarPoda){$t2=$tablero;minimax($t2,true,PHP_INT_MIN,PHP_INT_MAX,0,false,$np,$pi);}
    return [
        'movimiento'=>$res['mov'],'puntuacion'=>$res['score'],
        'nodos'=>$n,'podas'=>$p,
        'nodosPuros'=>$usarPoda?$np:$n,
        'ahorrados'=>$usarPoda?max(0,$np-$n):0,
        'tiempoMs'=>round((microtime(true)-$ini)*1000,2),
    ];
}

if ($_SERVER['REQUEST_METHOD']==='POST') {
    header('Content-Type: application/json');
    $data=json_decode(file_get_contents('php://input'),true);
    if (!isset($data['tablero'])||!is_array($data['tablero'])){http_response_code(400);echo json_encode(['error'=>'Tablero inválido']);exit;}
    $tablero=array_map('strval',$data['tablero']);
    $usarPoda=$data['usarPoda']??true;
    if (juegoTerminado($tablero)){echo json_encode(['error'=>'Juego terminado']);exit;}
    $resultado=obtenerMovimientoIA($tablero,$usarPoda);
    $tablero[$resultado['movimiento']]='O';
    $estado='jugando';$linea=[];
    if (verificarGanador($tablero,'O')){$estado='ia_gana';$linea=lineasGanadoras($tablero,'O');}
    elseif (esEmpate($tablero)){$estado='empate';}
    echo json_encode([
        'tablero'=>$tablero,'movimiento'=>$resultado['movimiento'],
        'estado'=>$estado,'lineaGanadora'=>$linea,
        'metricas'=>[
            'nodos'=>$resultado['nodos'],'podas'=>$resultado['podas'],
            'nodosPuros'=>$resultado['nodosPuros'],'ahorrados'=>$resultado['ahorrados'],
            'tiempoMs'=>$resultado['tiempoMs'],
            'eficiencia'=>$resultado['nodosPuros']>0?round($resultado['ahorrados']/$resultado['nodosPuros']*100).'%':'0%',
        ],
    ]);
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>TicTacToe — Alfa-Beta Engine</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=DM+Mono:wght@300;400;500&family=Outfit:wght@300;400;600;700&display=swap" rel="stylesheet">
<style>
:root {
  --bg:       #080810;
  --bg2:      #0d0d18;
  --bg3:      #11111f;
  --border:   #1e1e35;
  --border2:  #2a2a45;
  --x-col:    #00d4ff;
  --x-glow:   rgba(0,212,255,0.25);
  --o-col:    #ff4d6d;
  --o-glow:   rgba(255,77,109,0.25);
  --accent:   #7c6fff;
  --accent-g: rgba(124,111,255,0.2);
  --text:     #c8c8e8;
  --muted:    #4a4a6a;
  --win-bg:   rgba(0,255,128,0.08);
  --win-border: rgba(0,255,128,0.5);
}

*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

body {
  font-family: 'Outfit', sans-serif;
  background: var(--bg);
  color: var(--text);
  min-height: 100vh;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 1.5rem;
  overflow-x: hidden;
}

/* Fondo animado */
body::before {
  content: '';
  position: fixed;
  inset: 0;
  background:
    radial-gradient(ellipse 80% 50% at 20% 0%, rgba(124,111,255,0.06) 0%, transparent 60%),
    radial-gradient(ellipse 60% 40% at 80% 100%, rgba(0,212,255,0.05) 0%, transparent 60%);
  pointer-events: none;
  z-index: 0;
}

.wrap { position: relative; z-index: 1; max-width: 900px; width: 100%; }

/* ─── HEADER ─── */
header {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  margin-bottom: 2rem;
  border-bottom: 1px solid var(--border);
  padding-bottom: 1.2rem;
}

.logo {
  font-family: 'Bebas Neue', sans-serif;
  font-size: 2.8rem;
  letter-spacing: 3px;
  background: linear-gradient(135deg, #fff 30%, var(--accent) 100%);
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
  background-clip: text;
  line-height: 1;
}

.tag {
  font-family: 'DM Mono', monospace;
  font-size: 10px;
  color: var(--muted);
  letter-spacing: 2px;
  text-transform: uppercase;
  border: 1px solid var(--border2);
  padding: 4px 10px;
  border-radius: 100px;
}

/* ─── LAYOUT ─── */
.grid {
  display: grid;
  grid-template-columns: 1fr 380px;
  gap: 1.5rem;
  align-items: start;
}
@media(max-width:700px){.grid{grid-template-columns:1fr}}

/* ─── PANEL ─── */
.panel {
  background: var(--bg2);
  border: 1px solid var(--border);
  border-radius: 18px;
  padding: 1.5rem;
  position: relative;
  overflow: hidden;
}

.panel::before {
  content: '';
  position: absolute;
  top: 0; left: 0; right: 0;
  height: 1px;
  background: linear-gradient(90deg, transparent, var(--border2), transparent);
}

.panel-title {
  font-family: 'DM Mono', monospace;
  font-size: 9px;
  letter-spacing: 3px;
  text-transform: uppercase;
  color: var(--muted);
  margin-bottom: 1.2rem;
  display: flex;
  align-items: center;
  gap: 8px;
}

.panel-title::after {
  content: '';
  flex: 1;
  height: 1px;
  background: var(--border);
}

/* ─── SCORE BAR ─── */
.scorebar {
  display: grid;
  grid-template-columns: 1fr auto 1fr;
  gap: 12px;
  margin-bottom: 1.5rem;
  background: var(--bg3);
  border: 1px solid var(--border);
  border-radius: 12px;
  padding: 1rem 1.2rem;
  align-items: center;
}

.score-side { display: flex; flex-direction: column; }
.score-side.right { align-items: flex-end; }

.score-label {
  font-family: 'DM Mono', monospace;
  font-size: 9px;
  letter-spacing: 2px;
  text-transform: uppercase;
  margin-bottom: 4px;
}
.score-label.x { color: var(--x-col); }
.score-label.o { color: var(--o-col); }

.score-num {
  font-family: 'Bebas Neue', sans-serif;
  font-size: 2.8rem;
  line-height: 1;
}
.score-num.x { color: var(--x-col); text-shadow: 0 0 20px var(--x-col); }
.score-num.o { color: var(--o-col); text-shadow: 0 0 20px var(--o-col); }

.score-mid { text-align: center; }
.score-sep {
  font-family: 'DM Mono', monospace;
  font-size: 1.4rem;
  color: var(--muted);
}
.score-draw {
  font-family: 'DM Mono', monospace;
  font-size: 9px;
  color: var(--muted);
  letter-spacing: 1px;
  margin-top: 2px;
}
.score-draws {
  font-family: 'Bebas Neue', sans-serif;
  font-size: 1.6rem;
  color: var(--muted);
  line-height: 1;
}

/* ─── MODE SWITCH ─── */
.mode-switch {
  display: flex;
  background: var(--bg3);
  border: 1px solid var(--border);
  border-radius: 10px;
  padding: 4px;
  gap: 4px;
  margin-bottom: 1.2rem;
}

.mode-btn {
  flex: 1;
  padding: 8px 12px;
  font-family: 'DM Mono', monospace;
  font-size: 11px;
  letter-spacing: 1px;
  border: none;
  border-radius: 7px;
  background: transparent;
  color: var(--muted);
  cursor: pointer;
  transition: all 0.2s;
  position: relative;
  overflow: hidden;
}

.mode-btn.active {
  background: linear-gradient(135deg, #1a1a35, #1e1e40);
  color: var(--accent);
  border: 1px solid var(--border2);
  box-shadow: 0 0 20px var(--accent-g);
}

/* ─── TURN INDICATOR ─── */
.turn-bar {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 10px;
  margin-bottom: 1rem;
  padding: 10px;
  border-radius: 10px;
  background: var(--bg3);
  border: 1px solid var(--border);
  transition: all 0.3s;
}

.turn-bar.x-turn { border-color: rgba(0,212,255,0.3); box-shadow: 0 0 20px rgba(0,212,255,0.05); }
.turn-bar.o-turn { border-color: rgba(255,77,109,0.3); box-shadow: 0 0 20px rgba(255,77,109,0.05); }

.turn-icon {
  width: 24px; height: 24px;
  border-radius: 50%;
  display: flex; align-items: center; justify-content: center;
  font-size: 11px;
  font-weight: 700;
  font-family: 'Bebas Neue', sans-serif;
  letter-spacing: 1px;
}
.turn-icon.x { background: var(--x-glow); color: var(--x-col); border: 1px solid rgba(0,212,255,0.4); }
.turn-icon.o { background: var(--o-glow); color: var(--o-col); border: 1px solid rgba(255,77,109,0.4); }

.turn-text {
  font-size: 13px;
  font-weight: 600;
  letter-spacing: 0.5px;
}

/* ─── BOARD ─── */
.board-wrap {
  position: relative;
  margin-bottom: 1rem;
}

.board {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 8px;
  aspect-ratio: 1;
}

.cell {
  background: var(--bg3);
  border: 1px solid var(--border);
  border-radius: 14px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-family: 'Bebas Neue', sans-serif;
  font-size: 3.2rem;
  cursor: pointer;
  transition: all 0.15s cubic-bezier(.4,0,.2,1);
  position: relative;
  overflow: hidden;
  user-select: none;
}

.cell::before {
  content: '';
  position: absolute;
  inset: 0;
  background: radial-gradient(circle at center, transparent 60%, rgba(255,255,255,0.02) 100%);
  opacity: 0;
  transition: opacity 0.2s;
}

.cell:hover:not(.taken) {
  background: #14142a;
  border-color: var(--border2);
  transform: scale(1.02);
}

.cell:hover:not(.taken)::before { opacity: 1; }

.cell.x {
  color: var(--x-col);
  border-color: rgba(0,212,255,0.35);
  background: rgba(0,212,255,0.04);
  box-shadow: 0 0 20px rgba(0,212,255,0.12), inset 0 0 20px rgba(0,212,255,0.04);
  text-shadow: 0 0 20px var(--x-col), 0 0 40px rgba(0,212,255,0.5);
}

.cell.o {
  color: var(--o-col);
  border-color: rgba(255,77,109,0.35);
  background: rgba(255,77,109,0.04);
  box-shadow: 0 0 20px rgba(255,77,109,0.12), inset 0 0 20px rgba(255,77,109,0.04);
  text-shadow: 0 0 20px var(--o-col), 0 0 40px rgba(255,77,109,0.5);
}

.cell.win {
  background: var(--win-bg) !important;
  border-color: var(--win-border) !important;
  box-shadow: 0 0 30px rgba(0,255,128,0.2), inset 0 0 20px rgba(0,255,128,0.08) !important;
  animation: winPulse 1s ease infinite alternate;
}

@keyframes winPulse {
  from { box-shadow: 0 0 20px rgba(0,255,128,0.15), inset 0 0 15px rgba(0,255,128,0.05); }
  to   { box-shadow: 0 0 40px rgba(0,255,128,0.35), inset 0 0 25px rgba(0,255,128,0.12); }
}

.cell.pop { animation: cellPop 0.25s cubic-bezier(.4,0,.2,1); }
@keyframes cellPop {
  0%  { transform: scale(0.5); opacity: 0; }
  70% { transform: scale(1.08); }
  100%{ transform: scale(1); opacity: 1; }
}

/* ─── STATUS ─── */
.status-msg {
  text-align: center;
  font-family: 'DM Mono', monospace;
  font-size: 11px;
  color: var(--muted);
  letter-spacing: 1px;
  min-height: 28px;
  padding: 6px;
  border-radius: 8px;
  transition: all 0.3s;
}

.status-msg.win  { color: #00ff80; background: rgba(0,255,128,0.06); border: 1px solid rgba(0,255,128,0.2); }
.status-msg.lose { color: var(--o-col); background: rgba(255,77,109,0.06); border: 1px solid rgba(255,77,109,0.2); }
.status-msg.draw { color: var(--accent); background: rgba(124,111,255,0.06); border: 1px solid rgba(124,111,255,0.2); }

/* ─── BUTTONS ─── */
.btn-row {
  display: flex;
  gap: 8px;
  margin-top: 1rem;
}

.btn {
  flex: 1;
  padding: 11px 16px;
  font-family: 'Outfit', sans-serif;
  font-size: 13px;
  font-weight: 600;
  border-radius: 10px;
  cursor: pointer;
  transition: all 0.15s;
  letter-spacing: 0.3px;
}

.btn-ghost {
  background: transparent;
  border: 1px solid var(--border2);
  color: var(--text);
}
.btn-ghost:hover { background: var(--bg3); border-color: var(--muted); }

.btn-primary {
  background: linear-gradient(135deg, #1a1a40, #21214d);
  border: 1px solid rgba(124,111,255,0.4);
  color: var(--accent);
  box-shadow: 0 0 20px var(--accent-g);
}
.btn-primary:hover { box-shadow: 0 0 30px rgba(124,111,255,0.3); transform: translateY(-1px); }

/* ─── RIGHT PANEL ─── */
.right-col { display: flex; flex-direction: column; gap: 1.2rem; }

/* ─── PHOTO ─── */
.photo-frame {
  position: relative;
  border-radius: 14px;
  overflow: hidden;
  border: 1px solid var(--border);
  background: var(--bg3);
  aspect-ratio: 4/3;
}

.photo-frame img {
  width: 100%; height: 100%;
  object-fit: cover;
  display: block;
}

.photo-overlay {
  position: absolute;
  bottom: 0; left: 0; right: 0;
  padding: 12px 14px;
  background: linear-gradient(to top, rgba(8,8,16,0.95) 0%, transparent 100%);
}

.photo-name {
  font-family: 'Bebas Neue', sans-serif;
  font-size: 1.3rem;
  letter-spacing: 2px;
  color: #fff;
}

.photo-badge {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  font-family: 'DM Mono', monospace;
  font-size: 9px;
  letter-spacing: 1px;
  color: var(--x-col);
  border: 1px solid rgba(0,212,255,0.3);
  padding: 2px 7px;
  border-radius: 100px;
  margin-top: 3px;
}

.dot-live {
  width: 5px; height: 5px;
  background: var(--x-col);
  border-radius: 50%;
  animation: blink 1s ease infinite;
}
@keyframes blink { 0%,100%{opacity:1} 50%{opacity:0.2} }

/* ─── METRICS ─── */
.metric-grid {
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.metric {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 8px 0;
  border-bottom: 1px solid var(--border);
}
.metric:last-child { border-bottom: none; }

.metric-key {
  font-family: 'DM Mono', monospace;
  font-size: 10px;
  letter-spacing: 1px;
  color: var(--muted);
  text-transform: uppercase;
}

.metric-val {
  font-family: 'DM Mono', monospace;
  font-size: 12px;
  font-weight: 500;
  color: var(--text);
  transition: all 0.3s;
}

.metric-val.green { color: #00ff80; text-shadow: 0 0 10px rgba(0,255,128,0.4); }
.metric-val.blue  { color: var(--x-col); text-shadow: 0 0 10px var(--x-glow); }

/* Barra de eficiencia */
.eff-bar-wrap {
  margin-top: 8px;
  height: 4px;
  background: var(--bg3);
  border-radius: 100px;
  overflow: hidden;
}

.eff-bar-fill {
  height: 100%;
  border-radius: 100px;
  background: linear-gradient(90deg, var(--accent), #00d4ff);
  transition: width 0.6s cubic-bezier(.4,0,.2,1);
  box-shadow: 0 0 8px var(--accent);
}

/* ─── LOG ─── */
.log-wrap {
  max-height: 180px;
  overflow-y: auto;
  scrollbar-width: thin;
  scrollbar-color: var(--border2) transparent;
}

.log-wrap::-webkit-scrollbar { width: 4px; }
.log-wrap::-webkit-scrollbar-track { background: transparent; }
.log-wrap::-webkit-scrollbar-thumb { background: var(--border2); border-radius: 4px; }

.log-item {
  display: flex;
  gap: 8px;
  align-items: flex-start;
  padding: 5px 0;
  border-bottom: 1px solid var(--border);
  font-family: 'DM Mono', monospace;
  font-size: 10px;
  animation: slideIn 0.2s ease;
}

@keyframes slideIn {
  from { opacity: 0; transform: translateX(-8px); }
  to   { opacity: 1; transform: translateX(0); }
}

.log-item:last-child { border-bottom: none; }
.log-num { color: var(--border2); width: 18px; flex-shrink: 0; font-size: 9px; }
.log-txt { color: var(--muted); line-height: 1.4; }
.log-item.ai .log-txt { color: rgba(0,212,255,0.7); }

/* ─── ANIMATIONS ─── */
@keyframes fadeUp {
  from { opacity: 0; transform: translateY(16px); }
  to   { opacity: 1; transform: translateY(0); }
}

.panel { animation: fadeUp 0.4s ease both; }
.panel:nth-child(2) { animation-delay: 0.1s; }

/* ─── RESPONSIVE ─── */
@media(max-width:700px) {
  .logo { font-size: 2rem; }
  .cell { font-size: 2.4rem; border-radius: 10px; }
  .score-num { font-size: 2rem; }
}
</style>
</head>
<body>
<div class="wrap">

  <header>
    <div class="logo">Tres en Raya IA</div>
    <div class="tag">PHP · Minimax · Alfa-Beta</div>
  </header>

  <div class="grid">

    <!-- ── COLUMNA IZQUIERDA: JUEGO ── -->
    <div class="panel">

      <!-- Marcador -->
      <div class="scorebar">
        <div class="score-side">
          <div class="score-label x">Humano</div>
          <div class="score-num x" id="sc-x">0</div>
        </div>
        <div class="score-mid">
          <div class="score-sep">·</div>
          <div class="score-draws" id="sc-d">0</div>
          <div class="score-draw">EMPATES</div>
        </div>
        <div class="score-side right">
          <div class="score-label o">IA</div>
          <div class="score-num o" id="sc-o">0</div>
        </div>
      </div>

      <!-- Selector de modo -->
      <div class="mode-switch">
        <button class="mode-btn active" id="btn-ab" onclick="setMode('ab')">⚡ Alfa-Beta</button>
        <button class="mode-btn" id="btn-mm" onclick="setMode('mm')">▷ Minimax puro</button>
      </div>

      <!-- Indicador de turno -->
      <div class="turn-bar x-turn" id="turn-bar">
        <div class="turn-icon x" id="turn-icon">X</div>
        <div class="turn-text" id="turn-txt">Tu turno</div>
      </div>

      <!-- Tablero -->
      <div class="board-wrap">
        <div class="board" id="board">
          <?php for($i=0;$i<9;$i++): ?>
          <div class="cell" data-i="<?=$i?>" onclick="humanMove(<?=$i?>)"></div>
          <?php endfor; ?>
        </div>
      </div>

      <!-- Status -->
      <div class="status-msg" id="status">Haz clic en una celda para comenzar</div>

      <!-- Botones -->
      <div class="btn-row">
        <button class="btn btn-ghost" onclick="reset()">↺ Nueva partida</button>
        <button class="btn btn-primary" onclick="iaFirst()">IA empieza →</button>
      </div>

    </div>

    <!-- ── COLUMNA DERECHA ── -->
    <div class="right-col">

      <!-- Foto de usuario -->
      <div class="panel" style="padding:0; border:1px solid var(--border);">
        <div class="photo-frame">
          <img id="fotoUsuario" src="" alt="Usuario"
            style="opacity:0.6;filter:grayscale(30%)">
          <div class="photo-overlay">
            <div class="photo-name" id="nombreMostrado">JUGADOR</div>
            <div class="photo-badge">
              <div class="dot-live"></div>
              <span id="userStatus">EN PARTIDA</span>
            </div>
          </div>
        </div>
      </div>

      <!-- Métricas -->
      <div class="panel">
        <div class="panel-title">Métricas del motor</div>
        <div class="metric-grid">
          <div class="metric">
            <span class="metric-key">Nodos explorados</span>
            <span class="metric-val blue" id="m-nodos">—</span>
          </div>
          <div class="metric">
            <span class="metric-key">Podas realizadas</span>
            <span class="metric-val green" id="m-podas">—</span>
          </div>
          <div class="metric">
            <span class="metric-key">Nodos ahorrados</span>
            <span class="metric-val green" id="m-ahorrados">—</span>
          </div>
          <div class="metric">
            <span class="metric-key">Eficiencia poda</span>
            <span class="metric-val" id="m-eff">—</span>
          </div>
          <div class="metric">
            <span class="metric-key">Tiempo de cálculo</span>
            <span class="metric-val" id="m-tiempo">—</span>
          </div>
          <div class="metric">
            <span class="metric-key">Modo activo</span>
            <span class="metric-val blue" id="m-modo">Alfa-Beta</span>
          </div>
        </div>
        <div class="eff-bar-wrap" title="Eficiencia de poda">
          <div class="eff-bar-fill" id="eff-bar" style="width:0%"></div>
        </div>
      </div>

      <!-- Log -->
      <div class="panel">
        <div class="panel-title">Registro de movimientos</div>
        <div class="log-wrap" id="log">
          <div class="log-item">
            <span class="log-num">—</span>
            <span class="log-txt">Esperando primer movimiento...</span>
          </div>
        </div>
      </div>

    </div>
  </div>
</div>

<script>
let tablero = Array(9).fill('');
let turnoHumano = true;
let fin = false;
let modo = 'ab';
let scores = {x:0,o:0,d:0};
let logItems = [];
let numMov = 0;

function renderBoard() {
  document.querySelectorAll('.cell').forEach((c,i) => {
    const v = tablero[i];
    c.textContent = v || '';
    c.className = 'cell' + (v ? ' taken ' + v.toLowerCase() : '');
  });
}

function setStatus(msg, type='') {
  const el = document.getElementById('status');
  el.textContent = msg;
  el.className = 'status-msg' + (type ? ' '+type : '');
}

function setTurn(human) {
  const bar  = document.getElementById('turn-bar');
  const icon = document.getElementById('turn-icon');
  const txt  = document.getElementById('turn-txt');
  if (human) {
    bar.className  = 'turn-bar x-turn';
    icon.className = 'turn-icon x';
    icon.textContent = 'X';
    txt.textContent = 'Tu turno';
  } else {
    bar.className  = 'turn-bar o-turn';
    icon.className = 'turn-icon o';
    icon.textContent = 'O';
    txt.textContent = 'IA calculando...';
  }
}

function addLog(txt, isAi=false) {
  numMov++;
  logItems.unshift({num:numMov, txt, isAi});
  if (logItems.length>30) logItems.pop();
  document.getElementById('log').innerHTML = logItems.map(l =>
    `<div class="log-item${l.isAi?' ai':''}">
      <span class="log-num">${l.num}</span>
      <span class="log-txt">${l.txt}</span>
    </div>`
  ).join('');
}

function updateMetrics(m) {
  document.getElementById('m-nodos').textContent    = m.nodos.toLocaleString();
  document.getElementById('m-podas').textContent    = m.podas.toLocaleString();
  document.getElementById('m-ahorrados').textContent= m.ahorrados.toLocaleString();
  document.getElementById('m-eff').textContent      = modo==='ab' ? m.eficiencia : 'N/A';
  document.getElementById('m-tiempo').textContent   = m.tiempoMs + ' ms';
  // Barra de eficiencia
  const pct = parseInt(m.eficiencia) || 0;
  document.getElementById('eff-bar').style.width = pct + '%';
}

function updateScores() {
  document.getElementById('sc-x').textContent = scores.x;
  document.getElementById('sc-d').textContent = scores.d;
  document.getElementById('sc-o').textContent = scores.o;
}

function checkLocal(j) {
  const L=[[0,1,2],[3,4,5],[6,7,8],[0,3,6],[1,4,7],[2,5,8],[0,4,8],[2,4,6]];
  return L.some(([a,b,c])=>tablero[a]===j&&tablero[b]===j&&tablero[c]===j);
}

async function humanMove(i) {
  if (fin || !turnoHumano || tablero[i]) return;
  tablero[i] = 'X';
  renderBoard();
  const cells = document.querySelectorAll('.cell');
  cells[i].classList.add('pop');
  addLog(`Humano → celda ${i+1}`);
  if (checkLocal('X')) { endGame('human_wins'); return; }
  if (tablero.every(c=>c!=='')) { endGame('empate'); return; }
  turnoHumano = false;
  setTurn(false);
  setStatus('Calculando movimiento óptimo...');
  await iaMove();
}

async function iaMove() {
  const resp = await fetch('', {
    method:'POST',
    headers:{'Content-Type':'application/json'},
    body: JSON.stringify({tablero, usarPoda: modo==='ab'})
  });
  const data = await resp.json();
  tablero = data.tablero;
  renderBoard();
  const cells = document.querySelectorAll('.cell');
  cells[data.movimiento].classList.add('pop');
  updateMetrics(data.metricas);
  const m = data.metricas;
  const label = modo==='ab' ? 'Alfa-Beta' : 'Minimax';
  addLog(`IA (${label}) → C${data.movimiento+1} | nodos:${m.nodos} podas:${m.podas}`, true);

  if (data.estado==='ia_gana') {
    data.lineaGanadora.forEach(i=>cells[i].classList.add('win'));
    endGame('ia_wins'); return;
  }
  if (data.estado==='empate') { endGame('empate'); return; }
  turnoHumano = true;
  setTurn(true);
  setStatus('');
}

function endGame(tipo) {
  fin = true;
  if (tipo==='ia_wins') {
    setStatus('La IA gana — el agente es invencible.','lose');
    scores.o++;
  } else if (tipo==='human_wins') {
    setStatus('¡Ganaste! Casi imposible... 🎉','win');
    scores.x++;
  } else {
    setStatus('¡Empate perfecto! Jugaste sin errores.','draw');
    scores.d++;
  }
  updateScores();
  document.getElementById('turn-txt').textContent = 'Partida terminada';
}

function reset() {
  tablero = Array(9).fill('');
  fin = false;
  turnoHumano = true;
  numMov = 0;
  logItems = [];
  renderBoard();
  setStatus('Haz clic en una celda para comenzar');
  setTurn(true);
  document.getElementById('log').innerHTML =
    '<div class="log-item"><span class="log-num">—</span><span class="log-txt">Nueva partida iniciada</span></div>';
  document.getElementById('eff-bar').style.width = '0%';
}

async function iaFirst() {
  reset();
  turnoHumano = false;
  setTurn(false);
  setStatus('IA calculando apertura...');
  await iaMove();
}

function setMode(m) {
  modo = m;
  document.getElementById('btn-ab').className = 'mode-btn' + (m==='ab'?' active':'');
  document.getElementById('btn-mm').className = 'mode-btn' + (m==='mm'?' active':'');
  document.getElementById('m-modo').textContent = m==='ab' ? 'Alfa-Beta' : 'Minimax puro';
  reset();
}

// Cargar foto/nombre desde localStorage
const fotoGuardada   = localStorage.getItem('fotoUsuario');
const nombreGuardado = localStorage.getItem('nombreUsuario');
if (fotoGuardada)   document.getElementById('fotoUsuario').src = fotoGuardada;
if (nombreGuardado) document.getElementById('nombreMostrado').textContent = nombreGuardado.toUpperCase();

renderBoard();
</script>
</body>
</html>