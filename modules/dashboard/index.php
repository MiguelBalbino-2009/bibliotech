
<?php

require_once '../../config/auth.php';
require_once '../../config/conexao.php';

exigirLogin();

$tipo = $_SESSION['tipo'] ?? '';

// Quantidade de usuários conforme o perfil
if ($tipo === 'admin') {

    $sqlUsuarios = "
        SELECT COUNT(*) AS total
        FROM usuarios
    ";

} elseif ($tipo === 'professor') {

    $sqlUsuarios = "
        SELECT COUNT(*) AS total
        FROM usuarios
        WHERE tipo = 'aluno'
    ";

} else {

    $sqlUsuarios = null;

}

$totalUsuarios = 0;

if ($sqlUsuarios !== null) {

    $resultadoUsuarios = $conn->query($sqlUsuarios);

    if ($resultadoUsuarios) {
        $dadosUsuarios = $resultadoUsuarios->fetch_assoc();
        $totalUsuarios = (int) $dadosUsuarios['total'];
    }

}

?>

<!DOCTYPE html>
<html lang="pt-br">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Dashboard - BiblioTech</title>

    <link rel="stylesheet" href="../../assets/css/style.css">

</head>

<body>

    <?php include '../../includes/header.php'; ?>

    <main class="container">

        <h1>Dashboard</h1>

        <p>
            Bem-vindo ao BiblioTech!
        </p>

        <section class="cards">

            <?php if ($tipo === 'admin' || $tipo === 'professor'): ?>

                <div class="card">

                    <h3>Usuários</h3>

                    <h2>
                        <?= $totalUsuarios ?>
                    </h2>

                    <a href="../usuarios/index.php">
                        Visualizar usuários
                    </a>

                </div>

            <?php endif; ?>

            <div class="card">

                <h3>Livros</h3>

                <a href="../livros/index.php">
                    Acessar livros
                </a>

            </div>

            <?php if ($tipo === 'admin' || $tipo === 'professor'): ?>

                <div class="card">

                    <h3>Empréstimos</h3>

                    <a href="../emprestimos/index.php">
                        Acessar empréstimos
                    </a>

                </div>

            <?php elseif ($tipo === 'aluno'): ?>

                <div class="card">

                    <h3>Meus empréstimos</h3>

                    <a href="../emprestimos/meus.php">
                        Visualizar meus empréstimos
                    </a>

                </div>

            <?php endif; ?>

        </section>

    </main>

</body>

</html>
