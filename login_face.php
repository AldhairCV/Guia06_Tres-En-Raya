<?php
// login_face.php
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Login Facial IA</title>

<style>
@import url('https://fonts.googleapis.com/css2?family=Space+Mono:wght@400;700&family=Syne:wght@400;700;800&display=swap');

*{
  margin:0;
  padding:0;
  box-sizing:border-box;
}

body{
  background:#05060a;
  color:#fff;
  font-family:'Syne',sans-serif;
  min-height:100vh;
  display:flex;
  justify-content:center;
  align-items:center;
  padding:30px;
}

.card{
  width:420px;
  background:#111219;
  border:1px solid #232534;
  border-radius:20px;
  padding:24px;
  box-shadow:0 0 40px rgba(0,0,0,.4);
}

h1{
  text-align:center;
  font-size:2rem;
  margin-bottom:8px;
}

.sub{
  text-align:center;
  font-size:11px;
  letter-spacing:3px;
  color:#777;
  margin-bottom:25px;
  font-family:'Space Mono',monospace;
}

.camera-box{
  position:relative;
  width:100%;
  height:300px;
  border-radius:16px;
  overflow:hidden;
  border:1px solid #2a2d40;
  background:#000;
}

video,
canvas,
img{
  width:100%;
  height:100%;
  object-fit:cover;
}

canvas{
  position:absolute;
  top:0;
  left:0;
}

#capturedImage{
  display:none;
}

.status{
  margin-top:14px;
  display:flex;
  justify-content:space-between;
  align-items:center;
  font-size:12px;
  font-family:'Space Mono',monospace;
}

.ok{
  color:#44d17a;
  font-weight:bold;
}

.btns{
  display:flex;
  gap:10px;
  margin-top:20px;
}

button{
  flex:1;
  padding:12px;
  border:none;
  border-radius:10px;
  cursor:pointer;
  font-weight:700;
  transition:.2s;
}

.primary{
  background:#245bff;
  color:white;
}

.secondary{
  background:#1c1f2c;
  color:#fff;
  border:1px solid #303449;
}

button:hover{
  transform:scale(1.02);
}

.login-ok{
  margin-top:18px;
  text-align:center;
  color:#44d17a;
  font-weight:800;
  display:none;
}
</style>
</head>
<body>

<div class="card">

  <h1>Login Facial IA</h1>
  <div class="sub">
    ESCANEO · RECONOCIMIENTO · ACCESO
  </div>

  <div style="margin-bottom:20px;">

  <input
    type="text"
    id="nombreUsuario"
    placeholder="Ingrese su nombre"
    style="
      width:100%;
      padding:12px;
      border-radius:10px;
      border:1px solid #2a2d40;
      background:#0d0f16;
      color:white;
      outline:none;
      font-family:'Syne',sans-serif;
    "
  >

</div>

  <div class="camera-box">

    <video
      id="video"
      autoplay
      muted
      playsinline>
    </video>

    <canvas id="canvas"></canvas>

    <img id="capturedImage">

  </div>

  <div class="status">
    <span>Estado</span>
    <span class="ok" id="statusText">
      Iniciando cámara...
    </span>
  </div>

  <div class="btns">
    <button
      class="primary"
      onclick="capturarRostro()">

      Escanear rostro
    </button>

    <button
      class="secondary"
      onclick="reiniciarCamara()">

      Reiniciar
    </button>
  </div>

  <div class="login-ok" id="loginSuccess">
    ✔ Acceso concedido
  </div>

</div>

<script>

const video =
  document.getElementById('video');

const canvas =
  document.getElementById('canvas');

const capturedImage =
  document.getElementById('capturedImage');

const statusText =
  document.getElementById('statusText');

const loginSuccess =
  document.getElementById('loginSuccess');

let streamActual = null;

// =====================================================
// INICIAR CAMARA
// =====================================================

async function iniciarCamara() {

  try {

    const stream =
      await navigator.mediaDevices.getUserMedia({
        video: true,
        audio: false
      });

    streamActual = stream;

    video.srcObject = stream;

    statusText.textContent =
      'Cámara activa';

  }
  catch(error) {

    console.error(error);

    statusText.textContent =
      'Error al acceder a la cámara';
  }
}

iniciarCamara();

// =====================================================
// CAPTURAR ROSTRO
// =====================================================

function capturarRostro() {

  const nombre =
    document.getElementById(
      'nombreUsuario'
    ).value.trim();

  // VALIDAR NOMBRE
  if(nombre === ''){

    alert(
      'Ingrese su nombre'
    );

    return;
  }

  const ctx =
    canvas.getContext('2d');

  canvas.width =
    video.videoWidth;

  canvas.height =
    video.videoHeight;

  // TOMAR FOTO
  ctx.drawImage(
    video,
    0,
    0,
    canvas.width,
    canvas.height
  );

  const foto =
    canvas.toDataURL('image/png');

  // GUARDAR EN LOCALSTORAGE
  localStorage.setItem(
    'fotoUsuario',
    foto
  );

  localStorage.setItem(
    'nombreUsuario',
    nombre
  );

  // MOSTRAR FOTO CAPTURADA
  capturedImage.src =
    foto;

  capturedImage.style.display =
    'block';

  video.style.display =
    'none';

  canvas.style.display =
    'none';

  statusText.textContent =
    'Rostro capturado';

  loginSuccess.style.display =
    'block';

  // DETENER CAMARA
  if(streamActual){

    streamActual
      .getTracks()
      .forEach(track => {
        track.stop();
      });

    video.srcObject = null;
  }

  // REDIRECCION
  setTimeout(() => {

    window.location.href =
      "index.php";

  }, 2000);
}

// =====================================================
// REINICIAR
// =====================================================

async function reiniciarCamara() {

  // detener cámara anterior
  if(streamActual){

    streamActual.getTracks().forEach(track => {
      track.stop();
    });
  }

  video.srcObject = null;

  capturedImage.style.display =
    'none';

  video.style.display =
    'block';

  canvas.style.display =
    'block';

  loginSuccess.style.display =
    'none';

  statusText.textContent =
    'Reiniciando cámara...';

  await iniciarCamara();
}

</script>

</body>
</html>