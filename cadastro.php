<?php
require 'conexao.php';

$erro = '';
$sucesso = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome  = trim($_POST['nome'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $senha = $_POST['senha'] ?? '';

    if ($nome && $email && $senha) {
        $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE email = ?");
        $stmt->execute([$email]);

        if ($stmt->fetch()) {
            $erro = "Este e-mail já está cadastrado.";
        } else {
            $hash = password_hash($senha, PASSWORD_DEFAULT);
            $insert = $pdo->prepare("INSERT INTO usuarios (nome, email, senha) VALUES (?, ?, ?)");
            $insert->execute([$nome, $email, $hash]);
            $sucesso = "Conta criada com sucesso! Você já pode fazer login.";
        }
    } else {
        $erro = "Preencha todos os campos.";
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <title>Cadastro - Barbearia</title>
  <script src="https://tailwindcss.com"></script>
</head>
<body class="bg-zinc-950 text-zinc-100 flex items-center justify-center min-h-screen p-4">
  <div class="bg-zinc-900 border border-zinc-800 p-8 rounded-2xl w-full max-w-md space-y-6">
    <div>
      <h1 class="text-2xl font-bold text-amber-500">Criar Conta</h1>
      <p class="text-sm text-zinc-400">Cadastre um usuário para gerenciar a barbearia</p>
    </div>

    <?php if ($erro): ?>
      <div class="bg-red-500/15 border border-red-500/30 text-red-400 text-sm p-3 rounded-lg"><?= htmlspecialchars($erro) ?></div>
    <?php endif; ?>

    <?php if ($sucesso): ?>
      <div class="bg-emerald-500/15 border border-emerald-500/30 text-emerald-400 text-sm p-3 rounded-lg">
        <?= htmlspecialchars($sucesso) ?> <a href="login.php" class="underline font-bold">Ir para Login</a>
      </div>
    <?php endif; ?>

    <form method="POST" class="space-y-4">
      <div>
        <label class="block text-xs text-zinc-400 mb-1">Nome</label>
        <input type="text" name="nome" required class="w-full bg-zinc-950 border border-zinc-700 rounded-lg px-3 py-2 text-sm">
      </div>
      <div>
        <label class="block text-xs text-zinc-400 mb-1">E-mail</label>
        <input type="email" name="email" required class="w-full bg-zinc-950 border border-zinc-700 rounded-lg px-3 py-2 text-sm">
      </div>
      <div>
        <label class="block text-xs text-zinc-400 mb-1">Senha</label>
        <input type="password" name="senha" required class="w-full bg-zinc-950 border border-zinc-700 rounded-lg px-3 py-2 text-sm">
      </div>
      <button type="submit" class="w-full bg-amber-500 hover:bg-amber-400 text-zinc-950 font-bold py-2.5 rounded-lg text-sm transition">
        Cadastrar
      </button>
    </form>

    <p class="text-center text-xs text-zinc-400">
      Já tem conta? <a href="login.php" class="text-amber-400 hover:underline">Entrar agora</a>
    </p>
  </div>
</body>
</html>
