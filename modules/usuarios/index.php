
<?php

require_once '../../config/auth.php';
require_once '../../config/conexao.php';

exigirAcessoUsuarios();

$tipo = $_SESSION['tipo'];

if ($tipo === 'professor') {

    $sql = "SELECT id, nome, email, tipo, status
            FROM usuarios
            WHERE tipo = 'aluno'
            ORDER BY nome";

} else {

    $sql = "SELECT id, nome, email, tipo, status
            FROM usuarios
            ORDER BY nome";

}

$resultado = $conn->query($sql);

?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Usuários - BiblioTech</title>
</head>
<body>

<h1>
    <?= $tipo === 'professor' ? 'Alunos' : 'Usuários' ?>
</h1>

<a href="cadastrar.php">Cadastrar aluno</a>

<table border="1" cellpadding="10">

    <tr>
        <th>ID</th>
        <th>Nome</th>
        <th>E-mail</th>
        <th>Tipo</th>
        <th>Status</th>
        <th>Ações</th>
    </tr>

    <?php while ($usuario = $resultado->fetch_assoc()): ?>

        <tr>
            <td><?= $usuario['id'] ?></td>

            <td>
                <?= htmlspecialchars($usuario['nome']) ?>
            </td>

            <td>
                <?= htmlspecialchars($usuario['email']) ?>
            </td>

            <td>
                <?= htmlspecialchars($usuario['tipo']) ?>
            </td>

            <td>
                <?= htmlspecialchars($usuario['status']) ?>
            </td>

            <td>
                <a href="editar.php?id=<?= $usuario['id'] ?>">
                    Editar
                </a>
            </td>
        </tr>

    <?php endwhile; ?>

</table>

</body>
</html>

