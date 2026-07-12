<?php
require 'config.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $username = strtoupper(trim($_POST['username'] ?? ''));
  $password = strtoupper(trim($_POST['password'] ?? ''));

  if ($username === '' || $password === '') {
    $error = 'Por favor rellena usuario y contraseña.';
  } else {
    $sha_pass = sha1($username . ':' . $password);
    $stmt = $dbWow->prepare(
      "SELECT id, username FROM account WHERE username = :u AND sha_pass_hash = :p"
    );
    $stmt->execute([':u' => $username, ':p' => $sha_pass]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($user) {
      $_SESSION['account_id'] = $user['id'];
      $_SESSION['username']   = $user['username'];
      header('Location: ../index.html');
      exit;
    } else {
      $error = 'Usuario o contraseña incorrectos.';
    }
  }
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Login – Cazar Murlocs</title>
  <link rel="stylesheet" href="../css/font.css" />
  <link rel="stylesheet" href="../css/styles.css" />
  <link rel="stylesheet" href="../css/styleslogin.css" />
</head>

<body>
  <div class="login-card">
    <img src="../assets/titulomurloc.png" alt="Cazar Murlocs" style="width:200px" />
    <h2>Accede con tu cuenta</h2>

    <?php if ($error): ?>
      <div class="login-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" class="login-fields">
      <div class="login-field">
        <label for="username">Usuario</label>
        <input type="text" id="username" name="username" required
          autocomplete="username"
          value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" />
      </div>
      <div class="login-field">
        <label for="password">Contraseña</label>
        <input type="password" id="password" name="password" required
          autocomplete="current-password" />
      </div>
      <button type="submit" class="custom-btn btn-11"
        style="width:100%;margin-top:6px;cursor:pointer">
        Entrar
      </button>
    </form>

    <img src="../assets/murloc.png" alt="" class="login-murloc" />
  </div>
</body>

</html>