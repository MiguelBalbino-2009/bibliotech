
<?php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../database/conexao.php';

exigirPerfil(['admin', 'professor']);

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
}

if (!$id) {
    header('Location: index.php');
    exit;
}

$mensagem = '';
$erro = '';
$emprestimo = null;

// Processar devolução
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    try {

        // Iniciar transação
        $pdo->beginTransaction();

        // Buscar empréstimo e bloquear registro
        $stmt = $pdo->prepare(
            "SELECT id, livro_id, status
             FROM emprestimos
             WHERE id = :id
             FOR UPDATE"
        );

        $stmt->execute([
            'id' => $id
        ]);

        $emprestimo = $stmt->fetch(PDO::FETCH_ASSOC);

        // Verificar se empréstimo existe
        if (!$emprestimo) {

            throw new Exception('Empréstimo não encontrado.');

        }

        // Verificar se ainda pode ser devolvido
        if (!in_array(
            $emprestimo['status'],
            ['ativo', 'atrasado'],
            true
        )) {

            throw new Exception(
                'Este empréstimo já foi devolvido ou não permite devolução.'
            );

        }

        // Registrar data real e alterar status
        $dataDevolucao = date('Y-m-d');

        $stmtDevolucao = $pdo->prepare(
            "UPDATE emprestimos
             SET data_devolucao_real = :data,
                 status = 'devolvido'
             WHERE id = :id
             AND status IN ('ativo', 'atrasado')"
        );

        $stmtDevolucao->execute([
            'data' => $dataDevolucao,
            'id' => $id
        ]);

        if ($stmtDevolucao->rowCount() !== 1) {

            throw new Exception(
                'Não foi possível registrar a devolução.'
            );

        }

        // Aumentar quantidade disponível do livro
        $stmtLivro = $pdo->prepare(
            "UPDATE livros
             SET quantidade_disponivel = quantidade_disponivel + 1
             WHERE id = :livro_id
             AND quantidade_disponivel < quantidade_total"
        );

        $stmtLivro->execute([
            'livro_id' => $emprestimo['livro_id']
        ]);

        if ($stmtLivro->rowCount() !== 1) {

            throw new Exception(
                'Não foi possível atualizar a quantidade do livro.'
            );

        }

        // Confirmar transação
        $pdo->commit();

        $mensagem = 'Livro devolvido com sucesso!';

    } catch (Throwable $e) {

        // Desfazer alterações em caso de erro
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        $erro = $e instanceof PDOException
            ? 'Erro no banco de dados. Não foi possível concluir a devolução.'
            : $e->getMessage();

    }

}

// Buscar empréstimo para exibição
$stmt = $pdo->prepare(
    "SELECT
        e.id,
        e.usuario_id,
        e.livro_id,
        e.data_retirada,
        e.data_devolucao_prevista,
        e.data_devolucao_real,
        e.status,
        u.nome AS nome_aluno,
        l.titulo AS titulo_livro
     FROM emprestimos e
     INNER JOIN usuarios u ON u.id = e.usuario_id
     INNER JOIN livros l ON l.id = e.livro_id
     WHERE e.id = :id"
);

$stmt->execute([
    'id' => $id
]);

$emprestimo = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$emprestimo && $mensagem === '') {
    $erro = 'Empréstimo não encontrado.';
}

?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Devolução - BiblioTech</title>

    <link rel="stylesheet"
          href="../../assets/css/style.css">

</head>

<body>

<?php require_once __DIR__ . '/../../includes/header.php'; ?>

<main class="container">

    <div class="card">

        <h1>Registrar devolução</h1>

        <?php if ($mensagem !== ''): ?>

            <div class="alert">
                <?= htmlspecialchars($mensagem) ?>
            </div>

        <?php endif; ?>

        <?php if ($erro !== ''): ?>

            <div class="alert">
                <?= htmlspecialchars($erro) ?>
            </div>

        <?php endif; ?>

        <?php if ($emprestimo): ?>

            <p>
                <strong>Aluno:</strong>
                <?= htmlspecialchars($emprestimo['nome_aluno']) ?>
            </p>

            <p>
                <strong>Livro:</strong>
                <?= htmlspecialchars($emprestimo['titulo_livro']) ?>
            </p>

            <p>
                <strong>Data da retirada:</strong>
                <?= htmlspecialchars($emprestimo['data_retirada']) ?>
            </p>

            <p>
                <strong>Devolução prevista:</strong>
                <?= htmlspecialchars($emprestimo['data_devolucao_prevista']) ?>
            </p>

            <p>
                <strong>Status:</strong>
                <?= htmlspecialchars($emprestimo['status']) ?>
            </p>

            <?php if (
                $mensagem === '' &&
                in_array($emprestimo['status'], ['ativo', 'atrasado'], true)
            ): ?>

                <form method="POST">

                    <input
                        type="hidden"
                        name="id"
                        value="<?= (int)$emprestimo['id'] ?>"
                    >

                    <p>
                        Deseja confirmar a devolução deste livro?
                    </p>

                    <button type="submit">
                        Confirmar devolução
                    </button>

                </form>

            <?php elseif ($emprestimo['status'] === 'devolvido'): ?>

                <p>
                    Este empréstimo já foi devolvido.
                </p>

            <?php endif; ?>

        <?php endif; ?>

        <br>

        <a class="button" href="index.php">
            Voltar
        </a>

    </div>

</main>

</body>
</html>