<?php
require 'conexao.php';

if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: login.php");
    exit;
}

$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $senha = $_POST['senha'] ?? '';

    $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE email = ?");
    $stmt->execute([$email]);
    $usuario = $stmt->fetch();

    if ($usuario && password_verify($senha, $usuario['senha'])) {
        $_SESSION['usuario_id'] = $usuario['id'];
        $_SESSION['usuario_nome'] = $usuario['nome'];
        header("Location: dash.board.php");
        exit;
    } else {
        $erro = "E-mail ou senha inválidos.";
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <title>Login - Barbearia</title>
  <script src="https://tailwindcss.com"></script>
</head>
<body class="bg-zinc-950 text-zinc-100 flex items-center justify-center min-h-screen p-4">
  <div class="bg-zinc-900 border border-zinc-800 p-8 rounded-2xl w-full max-w-md space-y-6">
    <div>
      <h1 class="text-2xl font-bold text-amber-500">Barbearia Admin</h1>
      <p class="text-sm text-zinc-400">Acesse o painel de agendamentos e clientes</p>
    </div>

    <?php if ($erro): ?>
      <div class="bg-red-500/15 border border-red-500/30 text-red-400 text-sm p-3 rounded-lg"><?= htmlspecialchars($erro) ?></div>
    <?php endif; ?>

    <form method="POST" class="space-y-4">
      <div>
        <label class="block text-xs text-zinc-400 mb-1">E-mail</label>
        <input type="email" name="email" required class="w-full bg-zinc-950 border border-zinc-700 rounded-lg px-3 py-2 text-sm">
      </div>
      <div>
        <label class="block text-xs text-zinc-400 mb-1">Senha</label>
        <input type="password" name="senha" required class="w-full bg-zinc-950 border border-zinc-700 rounded-lg px-3 py-2 text-sm">
      </div>
      <button type="submit" class="w-full bg-amber-500 hover:bg-amber-400 text-zinc-950 font-bold py-2.5 rounded-lg text-sm transition">
        Entrar
      </button>
    </form>

    <p class="text-center text-xs text-zinc-400">
      Primeiro acesso? <a href="cadastro.php" class="text-amber-400 hover:underline">Criar conta de administrador</a>
    </p>
  </div>
</body>
</html>
