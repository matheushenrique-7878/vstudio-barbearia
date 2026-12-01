<?php
require 'conexao.php';

if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit;
}

$mensagem = '';
$erro = '';

// Excluir cliente
if (isset($_GET['excluir'])) {
    $id = (int)$_GET['excluir'];
    try {
        $stmt = $pdo->prepare("DELETE FROM clientes WHERE id = ?");
        $stmt->execute([$id]);
        $mensagem = "Cliente excluído com sucesso!";
    } catch (PDOException $e) {
        $erro = "Não é possível excluir este cliente pois ele possui agendamentos vinculados.";
    }
}

// Cadastrar ou Editar cliente
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id       = $_POST['id'] ?? '';
    $nome     = trim($_POST['nome'] ?? '');
    $telefone = trim($_POST['telefone'] ?? '');
    $email    = trim($_POST['email'] ?? '');

    if ($nome && $telefone) {
        if ($id) {
            $stmt = $pdo->prepare("UPDATE clientes SET nome = ?, telefone = ?, email = ? WHERE id = ?");
            $stmt->execute([$nome, $telefone, $email, $id]);
            $mensagem = "Cliente atualizado com sucesso!";
        } else {
            $stmt = $pdo->prepare("INSERT INTO clientes (nome, telefone, email) VALUES (?, ?, ?)");
            $stmt->execute([$nome, $telefone, $email]);
            $mensagem = "Cliente cadastrado com sucesso!";
        }
    } else {
        $erro = "Nome e telefone são obrigatórios.";
    }
}

// Buscar cliente para edição
$clienteEdit = null;
if (isset($_GET['editar'])) {
    $stmt = $pdo->prepare("SELECT * FROM clientes WHERE id = ?");
    $stmt->execute([(int)$_GET['editar']]);
    $clienteEdit = $stmt->fetch();
}

// Listar todos os clientes
$clientes = $pdo->query("SELECT * FROM clientes ORDER BY id DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <title>Clientes - Barbearia</title>
  <script src="https://tailwindcss.com"></script>
</head>
<body class="bg-zinc-950 text-zinc-100 min-h-screen">
  <!-- Navbar -->
  <header class="bg-zinc-900 border-b border-zinc-800 px-6 py-4">
    <div class="max-w-6xl mx-auto flex justify-between items-center">
      <div class="flex items-center gap-6">
        <span class="font-bold text-amber-500 text-lg">Barbearia Admin</span>
        <nav class="flex gap-4 text-sm">
          <a href="dash.board.php" class="text-zinc-400 hover:text-white">Agendamentos</a>
          <a href="clientes.php" class="text-amber-400 font-semibold">Clientes</a>
        </nav>
      </div>
      <div class="flex items-center gap-4 text-sm">
        <span class="text-zinc-400">Olá, <?= htmlspecialchars($_SESSION['usuario_nome']) ?></span>
        <a href="login.php?logout=1" class="text-red-400 hover:underline">Sair</a>
      </div>
    </div>
  </header>

  <main class="max-w-6xl mx-auto p-6 space-y-6">
    <?php if ($mensagem): ?>
      <div class="bg-emerald-500/15 border border-emerald-500/30 text-emerald-400 p-3 rounded-lg text-sm"><?= htmlspecialchars($mensagem) ?></div>
    <?php endif; ?>
    <?php if ($erro): ?>
      <div class="bg-red-500/15 border border-red-500/30 text-red-400 p-3 rounded-lg text-sm"><?= htmlspecialchars($erro) ?></div>
    <?php endif; ?>

    <!-- Formulário Cadastro / Edição -->
    <section class="bg-zinc-900 border border-zinc-800 p-6 rounded-xl">
      <h2 class="text-lg font-bold mb-4"><?= $clienteEdit ? 'Editar Cliente' : 'Novo Cliente' ?></h2>
      <form method="POST" class="grid grid-cols-1 sm:grid-cols-4 gap-4 items-end">
        <input type="hidden" name="id" value="<?= $clienteEdit['id'] ?? '' ?>">
        <div>
          <label class="block text-xs text-zinc-400 mb-1">Nome *</label>
          <input type="text" name="nome" required value="<?= htmlspecialchars($clienteEdit['nome'] ?? '') ?>" placeholder="Ex: Carlos Souza" class="w-full bg-zinc-950 border border-zinc-700 rounded-lg px-3 py-2 text-sm">
        </div>
        <div>
          <label class="block text-xs text-zinc-400 mb-1">Telefone *</label>
          <input type="text" name="telefone" required value="<?= htmlspecialchars($clienteEdit['telefone'] ?? '') ?>" placeholder="(11) 99999-9999" class="w-full bg-zinc-950 border border-zinc-700 rounded-lg px-3 py-2 text-sm">
        </div>
        <div>
          <label class="block text-xs text-zinc-400 mb-1">E-mail</label>
          <input type="email" name="email" value="<?= htmlspecialchars($clienteEdit['email'] ?? '') ?>" placeholder="cliente@email.com" class="w-full bg-zinc-950 border border-zinc-700 rounded-lg px-3 py-2 text-sm">
        </div>
        <div class="flex gap-2">
          <button type="submit" class="flex-1 bg-amber-500 hover:bg-amber-400 text-zinc-950 font-semibold py-2 px-4 rounded-lg text-sm">
            <?= $clienteEdit ? 'Atualizar' : 'Cadastrar' ?>
          </button>
          <?php if ($clienteEdit): ?>
            <a href="clientes.php" class="bg-zinc-800 hover:bg-zinc-700 py-2 px-3 rounded-lg text-sm">Cancelar</a>
          <?php endif; ?>
        </div>
      </form>
    </section>

    <!-- Tabela de Clientes -->
    <section class="bg-zinc-900 border border-zinc-800 rounded-xl overflow-x-auto">
      <table class="w-full text-left border-collapse">
        <thead>
          <tr class="border-b border-zinc-800 text-xs uppercase text-zinc-400 bg-zinc-950/50">
            <th class="py-3 px-4">ID</th>
            <th class="py-3 px-4">Nome</th>
            <th class="py-3 px-4">Telefone</th>
            <th class="py-3 px-4">E-mail</th>
            <th class="py-3 px-4 text-right">Ações</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-zinc-800 text-sm">
          <?php foreach ($clientes as $c): ?>
            <tr class="hover:bg-zinc-800/40">
              <td class="py-3 px-4 text-zinc-400">#<?= $c['id'] ?></td>
              <td class="py-3 px-4 font-medium"><?= htmlspecialchars($c['nome']) ?></td>
              <td class="py-3 px-4"><?= htmlspecialchars($c['telefone']) ?></td>
              <td class="py-3 px-4 text-zinc-400"><?= htmlspecialchars($c['email'] ?: '-') ?></td>
              <td class="py-3 px-4 text-right space-x-3">
                <a href="clientes.php?editar=<?= $c['id'] ?>" class="text-amber-400 hover:underline text-xs">Editar</a>
                <a href="clientes.php?excluir=<?= $c['id'] ?>" onclick="return confirm('Excluir este cliente?')" class="text-red-400 hover:underline text-xs">Excluir</a>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (empty($clientes)): ?>
            <tr><td colspan="5" class="py-6 text-center text-zinc-500">Nenhum cliente cadastrado ainda.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </section>
  </main>
</body>
</html>
