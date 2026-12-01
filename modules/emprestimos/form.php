
<?php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../database/conexao.php';

exigirPerfil(['admin', 'professor']);

$mensagem = '';
$erro = '';

$usuarioSelecionado = '';
$livroSelecionado = '';
$dataPrevista = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $usuarioId = filter_input(
        INPUT_POST,
        'usuario_id',
        FILTER_VALIDATE_INT
    );

    $livroId = filter_input(
        INPUT_POST,
        'livro_id',
        FILTER_VALIDATE_INT
    );

    $dataPrevista = $_POST['data_devolucao_prevista'] ?? '';

    $usuarioSelecionado = $_POST['usuario_id'] ?? '';
    $livroSelecionado = $_POST['livro_id'] ?? '';

    // Validar campos
    if (
        !$usuarioId ||
        !$livroId ||
        $dataPrevista === ''
    ) {

        $erro = 'Preencha todos os campos.';

    } else {

        // Validar formato da data
        $dataObjeto = DateTime::createFromFormat(
            '!Y-m-d',
            $dataPrevista
        );

        $dataAtual = date('Y-m-d');

        if (
            !$dataObjeto ||
            $dataObjeto->format('Y-m-d') !== $dataPrevista ||
            $dataPrevista < $dataAtual
        ) {

            $erro = 'Informe uma data de devolução válida e não anterior à data atual.';

        } else {

            try {

                // Iniciar transação
                $pdo->beginTransaction();

                // Verificar se o usuário existe e é um aluno ativo
                $stmtUsuario = $pdo->prepare(
                    "SELECT id
                     FROM usuarios
                     WHERE id = :id
                     AND tipo = 'aluno'
                     AND status = 'ativo'"
                );

                $stmtUsuario->execute([
                    'id' => $usuarioId
                ]);

                $usuario = $stmtUsuario->fetch(PDO::FETCH_ASSOC);

                if (!$usuario) {

                    throw new Exception(
                        'Aluno não encontrado ou inativo.'
                    );

                }

                // Buscar livro e bloquear sua linha durante a transação
                $stmtLivro = $pdo->prepare(
                    "SELECT id, quantidade_disponivel
                     FROM livros
                     WHERE id = :id
                     FOR UPDATE"
                );

                $stmtLivro->execute([
                    'id' => $livroId
                ]);

                $livro = $stmtLivro->fetch(PDO::FETCH_ASSOC);

                if (!$livro) {

                    throw new Exception(
                        'Livro não encontrado.'
                    );

                }

                // Verificar disponibilidade
                if ((int)$livro['quantidade_disponivel'] <= 0) {

                    throw new Exception(
                        'Não há exemplares disponíveis deste livro.'
                    );

                }

                // Registrar empréstimo
                $dataRetirada = date('Y-m-d');

                $stmtEmprestimo = $pdo->prepare(
                    "INSERT INTO emprestimos
                    (
                        usuario_id,
                        livro_id,
                        data_retirada,
                        data_devolucao_prevista,
                        status
                    )
                    VALUES
                    (
                        :usuario_id,
                        :livro_id,
                        :data_retirada,
                        :data_prevista,
                        'ativo'
                    )"
                );

                $stmtEmprestimo->execute([
                    'usuario_id' => $usuarioId,
                    'livro_id' => $livroId,
                    'data_retirada' => $dataRetirada,
                    'data_prevista' => $dataPrevista
                ]);

                // Diminuir quantidade disponível
                $stmtAtualizar = $pdo->prepare(
                    "UPDATE livros
                     SET quantidade_disponivel = quantidade_disponivel - 1
                     WHERE id = :id
                     AND quantidade_disponivel > 0"
                );

                $stmtAtualizar->execute([
                    'id' => $livroId
                ]);

                if ($stmtAtualizar->rowCount() !== 1) {

                    throw new Exception(
                        'Não foi possível atualizar a quantidade do livro.'
                    );

                }

                // Confirmar todas as operações
                $pdo->commit();

                $mensagem = 'Empréstimo registrado com sucesso!';

                // Limpar formulário
                $usuarioSelecionado = '';
                $livroSelecionado = '';
                $dataPrevista = '';

            } catch (Throwable $e) {

                // Desfazer operações se houver erro
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                $erro = $e instanceof PDOException
                    ? 'Não foi possível registrar o empréstimo. Verifique os dados e tente novamente.'
                    : $e->getMessage();

            }

        }

    }

}

// Buscar alunos ativos
$usuarios = $pdo->query(
    "SELECT id, nome
     FROM usuarios
     WHERE tipo = 'aluno'
     AND status = 'ativo'
     ORDER BY nome"
)->fetchAll(PDO::FETCH_ASSOC);

// Buscar livros disponíveis
$livros = $pdo->query(
    "SELECT id, titulo, quantidade_disponivel
     FROM livros
     WHERE quantidade_disponivel > 0
     ORDER BY titulo"
)->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Novo empréstimo - BiblioTech</title>

    <link rel="stylesheet"
          href="../../assets/css/style.css">

</head>

<body>

<?php require_once __DIR__ . '/../../includes/header.php'; ?>

<main class="container">

    <div class="card">

        <h1>Novo empréstimo</h1>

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

        <?php if (count($usuarios) > 0 && count($livros) > 0): ?>

            <form method="POST">

                <label for="usuario_id">Aluno</label>

                <select
                    name="usuario_id"
                    id="usuario_id"
                    required
                >

                    <option value="">Selecione um aluno</option>

                    <?php foreach ($usuarios as $usuario): ?>

                        <option
                            value="<?= (int)$usuario['id'] ?>"
                            <?= (string)$usuarioSelecionado === (string)$usuario['id'] ? 'selected' : '' ?>
                        >

                            <?= htmlspecialchars($usuario['nome']) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

                <label for="livro_id">Livro</label>

                <select
                    name="livro_id"
                    id="livro_id"
                    required
                >

                    <option value="">Selecione um livro</option>

                    <?php foreach ($livros as $livro): ?>

                        <option
                            value="<?= (int)$livro['id'] ?>"
                            <?= (string)$livroSelecionado === (string)$livro['id'] ? 'selected' : '' ?>
                        >

                            <?= htmlspecialchars($livro['titulo']) ?>

                            — <?= (int)$livro['quantidade_disponivel'] ?>
                            disponível(is)

                        </option>

                    <?php endforeach; ?>

                </select>

                <label for="data_devolucao_prevista">
                    Data prevista para devolução
                </label>

                <input
                    type="date"
                    name="data_devolucao_prevista"
                    id="data_devolucao_prevista"
                    min="<?= date('Y-m-d') ?>"
                    value="<?= htmlspecialchars($dataPrevista) ?>"
                    required
                >

                <br><br>

                <button type="submit">
                    Registrar empréstimo
                </button>

            </form>

        <?php elseif (count($usuarios) === 0): ?>

            <p>Não existem alunos ativos cadastrados.</p>

        <?php else: ?>

            <p>Não existem livros disponíveis para empréstimo.</p>

        <?php endif; ?>

    </div>

</main>

</body>
</html>