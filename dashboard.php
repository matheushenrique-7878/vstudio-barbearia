<?php
require 'conexao.php';

if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit;
}

$mensagem = '';
$erro = '';

// Excluir agendamento
if (isset($_GET['excluir'])) {
    $stmt = $pdo->prepare("DELETE FROM agendamentos WHERE id = ?");
    $stmt->execute([(int)$_GET['excluir']]);
    $mensagem = "Agendamento excluído!";
}

// Alternar status rápido (Agendado <-> Cancelado)
if (isset($_GET['status']) && isset($_GET['id'])) {
    $novoStatus = $_GET['status'] === 'Cancelado' ? 'Cancelado' : 'Agendado';
    $stmt = $pdo->prepare("UPDATE agendamentos SET status = ? WHERE id = ?");
    $stmt->execute([$novoStatus, (int)$_GET['id']]);
    $mensagem = "Status atualizado para $novoStatus!";
}

// Cadastrar ou Editar agendamento
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id               = $_POST['id'] ?? '';
    $cliente_id       = $_POST['cliente_id'] ?? '';
    $servico_id       = $_POST['servico_id'] ?? '';
    $data_agendamento = $_POST['data_agendamento'] ?? '';
    $hora_agendamento = $_POST['hora_agendamento'] ?? '';
    $status           = $_POST['status'] ?? 'Agendado';

    if ($cliente_id && $servico_id && $data_agendamento && $hora_agendamento) {
        if ($id) {
            $stmt = $pdo->prepare("UPDATE agendamentos SET cliente_id = ?, servico_id = ?, data_agendamento = ?, hora_agendamento = ?, status = ? WHERE id = ?");
            $stmt->execute([$cliente_id, $servico_id, $data_agendamento, $hora_agendamento, $status, $id]);
            $mensagem = "Agendamento atualizado com sucesso!";
        } else {
            $stmt = $pdo->prepare("INSERT INTO agendamentos (cliente_id, servico_id, data_agendamento, hora_agendamento, status) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$cliente_id, $servico_id, $data_agendamento, $hora_agendamento, $status]);
            $mensagem = "Agendamento criado com sucesso!";
        }
    } else {
        $erro = "Preencha todos os campos obrigatórios.";
    }
}

// Buscar agendamento para editar
$agEdit = null;
if (isset($_GET['editar'])) {
    $stmt = $pdo->prepare("SELECT * FROM agendamentos WHERE id = ?");
    $stmt->execute([(int)$_GET['editar']]);
    $agEdit = $stmt->fetch();
}

// Carregar listas para os selects
$listaClientes = $pdo->query("SELECT id, nome, telefone FROM clientes ORDER BY nome")->fetchAll();
$listaServicos = $pdo->query("SELECT id, nome, preco, duracao FROM servicos ORDER BY nome")->fetchAll();

// Listar agendamentos com JOIN
$sql = "SELECT a.*, c.nome AS cliente_nome, c.telefone AS cliente_telefone, s.nome AS servico_nome, s.preco AS servico_preco
        FROM agendamentos a
        JOIN clientes c ON a.cliente_id = c.id
        JOIN servicos s ON a.servico_id = s.id
        ORDER BY a.data_agendamento DESC, a.hora_agendamento DESC";
$agendamentos = $pdo->query($sql)->fetchAll();

// KPIs
$totalAgendados = count(array_filter($agendamentos, fn($a) => $a['status'] === 'Agendado'));
$totalCancelados = count(array_filter($agendamentos, fn($a) => $a['status'] === 'Cancelado'));
$receitaPrevista = array_sum(array_map(fn($a) => $a['status'] === 'Agendado' ? $a['servico_preco'] : 0, $agendamentos));
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <title>Dashboard - Barbearia</title>
  <script src="https://tailwindcss.com"></script>
</head>
<body class="bg-zinc-950 text-zinc-100 min-h-screen">
  <!-- Navbar -->
  <header class="bg-zinc-900 border-b border-zinc-800 px-6 py-4">
    <div class="max-w-6xl mx-auto flex justify-between items-center">
      <div class="flex items-center gap-6">
        <span class="font-bold text-amber-500 text-lg">Barbearia Admin</span>
        <nav class="flex gap-4 text-sm">
          <a href="dash.board.php" class="text-amber-400 font-semibold">Agendamentos</a>
          <a href="clientes.php" class="text-zinc-400 hover:text-white">Clientes</a>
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

    <!-- Cards Resumo -->
    <section class="grid grid-cols-1 sm:grid-cols-3 gap-4">
      <div class="bg-zinc-900 border border-zinc-800 p-4 rounded-xl">
        <p class="text-xs text-zinc-400">Agendamentos Ativos</p>
        <p class="text-2xl font-bold text-emerald-400 mt-1"><?= $totalAgendados ?></p>
      </div>
      <div class="bg-zinc-900 border border-zinc-800 p-4 rounded-xl">
        <p class="text-xs text-zinc-400">Cancelados</p>
        <p class="text-2xl font-bold text-red-400 mt-1"><?= $totalCancelados ?></p>
      </div>
      <div class="bg-zinc-900 border border-zinc-800 p-4 rounded-xl">
        <p class="text-xs text-zinc-400">Receita Prevista (Agendados)</p>
        <p class="text-2xl font-bold text-amber-400 mt-1">R$ <?= number_format($receitaPrevista, 2, ',', '.') ?></p>
      </div>
    </section>

    <!-- Formulário Novo / Editar Agendamento -->
    <section class="bg-zinc-900 border border-zinc-800 p-6 rounded-xl">
      <div class="flex justify-between items-center mb-4">
        <h2 class="text-lg font-bold"><?= $agEdit ? 'Editar Agendamento' : 'Novo Agendamento' ?></h2>
        <?php if (empty($listaClientes)): ?>
          <a href="clientes.php" class="text-xs text-amber-400 underline">+ Cadastre um cliente primeiro</a>
        <?php endif; ?>
      </div>

      <form method="POST" class="grid grid-cols-1 sm:grid-cols-6 gap-4 items-end">
        <input type="hidden" name="id" value="<?= $agEdit['id'] ?? '' ?>">

        <div class="sm:col-span-2">
          <label class="block text-xs text-zinc-400 mb-1">Cliente *</label>
          <select name="cliente_id" required class="w-full bg-zinc-950 border border-zinc-700 rounded-lg px-3 py-2 text-sm">
            <option value="">Selecione...</option>
            <?php foreach ($listaClientes as $cli): ?>
              <option value="<?= $cli['id'] ?>" <?= ($agEdit['cliente_id'] ?? '') == $cli['id'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($cli['nome']) ?> (<?= htmlspecialchars($cli['telefone']) ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="sm:col-span-2">
          <label class="block text-xs text-zinc-400 mb-1">Serviço *</label>
          <select name="servico_id" required class="w-full bg-zinc-950 border border-zinc-700 rounded-lg px-3 py-2 text-sm">
            <option value="">Selecione...</option>
            <?php foreach ($listaServicos as $srv): ?>
              <option value="<?= $srv['id'] ?>" <?= ($agEdit['servico_id'] ?? '') == $srv['id'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($srv['nome']) ?> - R$ <?= number_format($srv['preco'], 2, ',', '.') ?> (<?= $srv['duracao'] ?>m)
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div>
          <label class="block text-xs text-zinc-400 mb-1">Data *</label>
          <input type="date" name="data_agendamento" required value="<?= $agEdit['data_agendamento'] ?? '' ?>" class="w-full bg-zinc-950 border border-zinc-700 rounded-lg px-3 py-2 text-sm">
        </div>

        <div>
          <label class="block text-xs text-zinc-400 mb-1">Hora *</label>
          <input type="time" name="hora_agendamento" required value="<?= $agEdit['hora_agendamento'] ?? '' ?>" class="w-full bg-zinc-950 border border-zinc-700 rounded-lg px-3 py-2 text-sm">
        </div>

        <div class="sm:col-span-2">
          <label class="block text-xs text-zinc-400 mb-1">Status</label>
          <select name="status" class="w-full bg-zinc-950 border border-zinc-700 rounded-lg px-3 py-2 text-sm">
            <option value="Agendado" <?= ($agEdit['status'] ?? '') === 'Agendado' ? 'selected' : '' ?>>Agendado</option>
            <option value="Cancelado" <?= ($agEdit['status'] ?? '') === 'Cancelado' ? 'selected' : '' ?>>Cancelado</option>
          </select>
        </div>

        <div class="sm:col-span-4 flex gap-2">
          <button type="submit" class="bg-amber-500 hover:bg-amber-400 text-zinc-950 font-semibold py-2 px-6 rounded-lg text-sm">
            <?= $agEdit ? 'Salvar Alterações' : 'Agendar Serviço' ?>
          </button>
          <?php if ($agEdit): ?>
            <a href="dash.board.php" class="bg-zinc-800 hover:bg-zinc-700 py-2 px-4 rounded-lg text-sm">Cancelar Edição</a>
          <?php endif; ?>
        </div>
      </form>
    </section>

    <!-- Tabela de Agendamentos -->
    <section class="bg-zinc-900 border border-zinc-800 rounded-xl overflow-x-auto">
      <table class="w-full text-left border-collapse">
        <thead>
          <tr class="border-b border-zinc-800 text-xs uppercase text-zinc-400 bg-zinc-950/50">
            <th class="py-3 px-4">Cliente</th>
            <th class="py-3 px-4">Serviço</th>
            <th class="py-3 px-4">Data e Hora</th>
            <th class="py-3 px-4">Valor</th>
            <th class="py-3 px-4">Status</th>
            <th class="py-3 px-4 text-right">Ações</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-zinc-800 text-sm">
          <?php foreach ($agendamentos as $ag): ?>
            <tr class="hover:bg-zinc-800/40">
              <td class="py-3 px-4">
                <div class="font-medium"><?= htmlspecialchars($ag['cliente_nome']) ?></div>
                <div class="text-xs text-zinc-400"><?= htmlspecialchars($ag['cliente_telefone']) ?></div>
