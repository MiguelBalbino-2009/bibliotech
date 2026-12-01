<?php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../database/conexao.php';

exigirPerfil(['admin', 'professor']);

$mensagem = '';
$erro = '';

$livro = [
    'titulo' => '',
    'autor' => '',
    'ano_publicacao' => '',
    'quantidade_total' => 1
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $titulo = trim($_POST['titulo'] ?? '');
    $autor = trim($_POST['autor'] ?? '');
    $ano = filter_input(INPUT_POST, 'ano_publicacao', FILTER_VALIDATE_INT);
    $quantidade = filter_input(INPUT_POST, 'quantidade_total', FILTER_VALIDATE_INT);

    $livro = [
        'titulo' => $titulo,
        'autor' => $autor,
        'ano_publicacao' => $_POST['ano_publicacao'] ?? '',
        'quantidade_total' => $_POST['quantidade_total'] ?? 1
    ];

    // Validações
    if ($titulo === '' || $autor === '') {

        $erro = 'Preencha o título e o autor.';

    } elseif ($ano === false || $ano === null || $ano < 0) {

        $erro = 'Informe um ano de publicação válido.';

    } elseif (
        $quantidade === false ||
        $quantidade === null ||
        $quantidade < 1
    ) {

        $erro = 'A quantidade total deve ser maior que zero.';

    } else {

        // A quantidade disponível começa igual à quantidade total
        $disponivel = $quantidade;

        // Salvar livro no banco
        $sql = "INSERT INTO livros
                (titulo, autor, ano_publicacao,
                 quantidade_total, quantidade_disponivel)
                VALUES
                (:titulo, :autor, :ano, :total, :disponivel)";

        $stmt = $pdo->prepare($sql);

        $salvou = $stmt->execute([
            'titulo' => $titulo,
            'autor' => $autor,
            'ano' => $ano,
            'total' => $quantidade,
            'disponivel' => $disponivel
        ]);

        if ($salvou) {

            header('Location: index.php');
            exit;

        } else {

            $erro = 'Não foi possível cadastrar o livro.';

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

    <title>Novo livro - BiblioTech</title>

    <link rel="stylesheet"
          href="../../assets/css/style.css">

</head>

<body>

<?php require_once __DIR__ . '/../../includes/header.php'; ?>

<main class="container">

    <div class="card">

        <h1>Novo livro</h1>

        <?php if ($erro !== ''): ?>

            <div class="alert">
                <?= htmlspecialchars($erro) ?>
            </div>

        <?php endif; ?>

        <form method="POST">

            <label for="titulo">Título</label>

            <input
                type="text"
                id="titulo"
                name="titulo"
                value="<?= htmlspecialchars($livro['titulo']) ?>"
                required
            >

            <label for="autor">Autor</label>

            <input
                type="text"
                id="autor"
                name="autor"
                value="<?= htmlspecialchars($livro['autor']) ?>"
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
                min="1"
                value="<?= htmlspecialchars((string)$livro['quantidade_total']) ?>"
                required
            >

            <button type="submit">
                Cadastrar livro
            </button>

            <a href="index.php">
                Voltar
            </a>

        </form>

    </div>

</main>

</body>
</html>