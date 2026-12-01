<?php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../database/conexao.php';

exigirLogin();

// Identificar perfil conectado
$tipo = $_SESSION['tipo'] ?? '';

// Contar livros
$stmtLivros = $pdo->prepare(
    "SELECT COUNT(*) FROM livros"
);

$stmtLivros->execute();

$livros = $stmtLivros->fetchColumn();

// Contar usuários conforme o perfil
if ($tipo === 'admin') {

    // Administrador visualiza todos os usuários
    $stmtUsuarios = $pdo->prepare(
        "SELECT COUNT(*) FROM usuarios"
    );

} elseif ($tipo === 'professor') {

    // Professor visualiza somente os alunos
    $stmtUsuarios = $pdo->prepare(
        "SELECT COUNT(*) FROM usuarios
         WHERE tipo = 'aluno'"
    );

} else {

    // Aluno não precisa visualizar quantidade de usuários
    $stmtUsuarios = null;

}

if ($stmtUsuarios !== null) {

    $stmtUsuarios->execute();

    $usuarios = $stmtUsuarios->fetchColumn();

} else {

    $usuarios = 0;

}

// Contar empréstimos ativos
$stmtEmprestimos = $pdo->prepare(
    "SELECT COUNT(*)
     FROM emprestimos
     WHERE status = 'ativo'"
);

$stmtEmprestimos->execute();

$emprestimos = $stmtEmprestimos->fetchColumn();

require_once __DIR__ . '/../../includes/header.php';

?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Dashboard - BiblioTech</title>

    <link rel="stylesheet"
          href="../../assets/css/style.css">

</head>

<body>

<main class="container">

    <h1>
        Olá, <?= htmlspecialchars($_SESSION['nome'] ?? 'Usuário') ?>!
    </h1>

    <p>
        Perfil:
        <strong>
            <?= htmlspecialchars($tipo) ?>
        </strong>
    </p>

    <section class="grid">

        <div class="card">

            <h2>📚 Livros</h2>

            <strong>
                <?= (int)$livros ?>
            </strong>

        </div>

        <?php if (in_array($tipo, ['admin', 'professor'], true)): ?>

            <div class="card">

                <h2>👥 Usuários</h2>

                <strong>
                    <?= (int)$usuarios ?>
                </strong>

            </div>

        <?php endif; ?>

        <div class="card">

            <h2>📋 Empréstimos ativos</h2>

            <strong>
                <?= (int)$emprestimos ?>
            </strong>

        </div>

    </section>

    <div class="card">

        <h2>Bem-vindo ao BiblioTech!</h2>

        <p>
            Sistema de gerenciamento da biblioteca escolar.
        </p>

    </div>

</main>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>

</body>
</html>