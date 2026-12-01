<?php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../database/conexao.php';

exigirPerfil(['admin', 'professor']);

$erro = '';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

$livro = [
    'titulo' => '',
    'autor' => '',
    'ano_publicacao' => '',
    'quantidade_total' => 1,
    'quantidade_disponivel' => 1
];

// Se recebeu um ID, buscar o livro para edição
if ($id) {

    $stmt = $pdo->prepare(
        "SELECT * FROM livros WHERE id = :id"
    );

    $stmt->execute(['id' => $id]);

    $livro = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$livro) {
        header('Location: index.php');
        exit;
    }

}

// Processar formulário
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $idPost = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

    $titulo = trim($_POST['titulo'] ?? '');
    $autor = trim($_POST['autor'] ?? '');

    $ano = filter_input(
        INPUT_POST,
        'ano_publicacao',
        FILTER_VALIDATE_INT
    );

    $total = filter_input(
        INPUT_POST,
        'quantidade_total',
        FILTER_VALIDATE_INT
    );

    $disponivel = filter_input(
        INPUT_POST,
        'quantidade_disponivel',
        FILTER_VALIDATE_INT
    );

    // Manter os valores preenchidos caso ocorra erro
    $livro = [
        'titulo' => $titulo,
        'autor' => $autor,
        'ano_publicacao' => $_POST['ano_publicacao'] ?? '',
        'quantidade_total' => $_POST['quantidade_total'] ?? '',
        'quantidade_disponivel' => $_POST['quantidade_disponivel'] ?? ''
    ];

    // Validar campos
    if ($titulo === '' || $autor === '') {

        $erro = 'Preencha o título e o autor.';

    } elseif (
        $ano === false ||
        $ano === null ||
        $ano < 0
    ) {

        $erro = 'Informe um ano válido.';

    } elseif (
        $total === false ||
        $total === null ||
        $total < 0
    ) {

        $erro = 'A quantidade total não pode ser negativa.';

    } elseif (
        $disponivel === false ||
        $disponivel === null ||
        $disponivel < 0
    ) {

        $erro = 'A quantidade disponível não pode ser negativa.';

    } elseif ($disponivel > $total) {

        $erro = 'A quantidade disponível não pode ser maior que a quantidade total.';

    } else {

        try {

            if ($idPost) {

                // Atualizar livro existente
                $sql = "UPDATE livros SET
                            titulo = :titulo,
                            autor = :autor,
                            ano_publicacao = :ano,
                            quantidade_total = :total,
                            quantidade_disponivel = :disponivel
                        WHERE id = :id";

                $stmt = $pdo->prepare($sql);

                $stmt->execute([
                    'titulo' => $titulo,
                    'autor' => $autor,
                    'ano' => $ano,
                    'total' => $total,
                    'disponivel' => $disponivel,
                    'id' => $idPost
                ]);

            } else {

                // Cadastrar novo livro
                $sql = "INSERT INTO livros
                            (titulo, autor, ano_publicacao,
                             quantidade_total, quantidade_disponivel)
                        VALUES
                            (:titulo, :autor, :ano, :total, :disponivel)";

                $stmt = $pdo->prepare($sql);

                $stmt->execute([
                    'titulo' => $titulo,
                    'autor' => $autor,
                    'ano' => $ano,
                    'total' => $total,
                    'disponivel' => $total
                ]);

            }

            header('Location: index.php');
            exit;

        } catch (PDOException $e) {

            $erro = 'Não foi possível salvar o livro.';

        }

    }

}

?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>
        <?= $id ? 'Editar livro' : 'Novo livro' ?> - BiblioTech
    </title>

    <link rel="stylesheet"
          href="../../assets/css/style.css">

</head>

<body>

<?php require_once __DIR__ . '/../../includes/header.php'; ?>

<main class="container">

    <div class="card">

        <h1>
            <?= $id ? 'Editar livro' : 'Novo livro' ?>
        </h1>

        <?php if ($erro !== ''): ?>

            <div class="alert">
                <?= htmlspecialchars($erro) ?>
            </div>

        <?php endif; ?>

        <form method="POST">

            <?php if ($id): ?>

                <input
                    type="hidden"
                    name="id"
                    value="<?= $id ?>"
                >

            <?php endif; ?>

            <label for="titulo">Título</label>

            <input
                type="text"
                id="titulo"
                name="titulo"
                value="<?= htmlspecialchars((string)$livro['titulo']) ?>"
                required
            >

            <label for="autor">Autor</label>

            <input
                type="text"
                id="autor"
                name="autor"
                value="<?= htmlspecialchars((string)$livro['autor']) ?>"
                required
            >

            <label for="ano_publicacao">
                Ano de publicação
            </label>

            <input
                type="number"
                id="ano_publicacao"
                name="ano_publicacao"
                min="0"
                value="<?= htmlspecialchars((string)$livro['ano_publicacao']) ?>"
                required
            >

            <label for="quantidade_total">
                Quantidade total
            </label>

            <input
                type="number"
                id="quantidade_total"
                name="quantidade_total"
                min="0"
                value="<?= htmlspecialchars((string)$livro['quantidade_total']) ?>"
                required
            >

            <label for="quantidade_disponivel">
                Quantidade disponível
            </label>

            <input
                type="number"
                id="quantidade_disponivel"
                name="quantidade_disponivel"
                min="0"
                max="<?= htmlspecialchars((string)$livro['quantidade_total']) ?>"
                value="<?= htmlspecialchars((string)$livro['quantidade_disponivel']) ?>"
                required
            >

            <br><br>

            <button type="submit">
                Salvar alterações
            </button>

            <a href="index.php">
                Voltar
            </a>

        </form>

    </div>

</main>

</body>
</html>