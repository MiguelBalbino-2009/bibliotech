
<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../database/conexao.php';

exigirPerfil(['admin', 'professor']);

$tipoUsuario = $_SESSION['tipo'];

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

$usuario = [
    'nome' => '',
    'email' => '',
    'tipo' => 'aluno',
    'status' => 'ativo'
];

$mensagem = '';

// Buscar usuário existente
if ($id) {

    $stmt = $pdo->prepare(
        'SELECT * FROM usuarios WHERE id = :id'
    );

    $stmt->execute(['id' => $id]);

    $resultado = $stmt->fetch();

    // Verificar se o usuário existe
    if (!$resultado) {
        header('Location: ../../acesso_negado.php');
        exit;
    }

    // Professor só pode acessar alunos
    if (
        $tipoUsuario === 'professor' &&
        $resultado['tipo'] !== 'aluno'
    ) {
        header('Location: ../../acesso_negado.php');
        exit;
    }

    $usuario = $resultado;
}

// Processar formulário
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $nome = trim($_POST['nome'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $senha = $_POST['senha'] ?? '';
    $status = $_POST['status'] ?? 'ativo';

    // Professor nunca pode escolher outro tipo.
    if ($tipoUsuario === 'professor') {
        $tipo = 'aluno';
    } else {
        $tipo = $_POST['tipo'] ?? 'aluno';
    }

    // Preservar os dados preenchidos
    $usuario = [
        'nome' => $nome,
        'email' => $email,
        'tipo' => $tipo,
        'status' => $status
    ];

    // Validar campos obrigatórios
    if (empty($nome) || empty($email)) {

        $mensagem = 'Preencha os campos obrigatórios.';

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $mensagem = 'Digite um e-mail válido.';

    } elseif (!in_array($tipo, ['aluno', 'professor', 'admin'], true)) {

        $mensagem = 'Tipo de usuário inválido.';

    } elseif (!in_array($status, ['ativo', 'bloqueado'], true)) {

        $mensagem = 'Status inválido.';

    } elseif (!$id && empty($senha)) {

        $mensagem = 'A senha é obrigatória para novos usuários.';

    } else {

        // Verificar e-mail duplicado
        if ($id) {

            $stmt = $pdo->prepare(
                'SELECT id FROM usuarios
                 WHERE email = :email AND id != :id'
            );

            $stmt->execute([
                'email' => $email,
                'id' => $id
            ]);

        } else {

            $stmt = $pdo->prepare(
                'SELECT id FROM usuarios WHERE email = :email'
            );

            $stmt->execute([
                'email' => $email
            ]);
        }

        if ($stmt->fetch()) {

            $mensagem = 'Este e-mail já está cadastrado.';

        } else {

            // EDITAR usuário existente
            if ($id) {

                if (!empty($senha)) {

                    // Atualizar também a senha
                    $senhaHash = password_hash(
                        $senha,
                        PASSWORD_DEFAULT
                    );

                    $stmt = $pdo->prepare(
                        'UPDATE usuarios
                         SET nome = :nome,
                             email = :email,
                             senha = :senha,
                             tipo = :tipo,
                             status = :status
                         WHERE id = :id'
                    );

                    $stmt->execute([
                        'nome' => $nome,
                        'email' => $email,
                        'senha' => $senhaHash,
                        'tipo' => $tipo,
                        'status' => $status,
                        'id' => $id
                    ]);

                } else {

                    // Atualizar sem modificar a senha
                    $stmt = $pdo->prepare(
                        'UPDATE usuarios
                         SET nome = :nome,
                             email = :email,
                             tipo = :tipo,
                             status = :status
                         WHERE id = :id'
                    );

                    $stmt->execute([
                        'nome' => $nome,
                        'email' => $email,
                        'tipo' => $tipo,
                        'status' => $status,
                        'id' => $id
                    ]);
                }

                $mensagem = 'Usuário atualizado com sucesso!';

            } else {

                // CADASTRAR novo usuário
                $senhaHash = password_hash(
                    $senha,
                    PASSWORD_DEFAULT
                );

                $stmt = $pdo->prepare(
                    'INSERT INTO usuarios
                    (nome, email, senha, tipo, status)
                    VALUES
                    (:nome, :email, :senha, :tipo, :status)'
                );

                $stmt->execute([
                    'nome' => $nome,
                    'email' => $email,
                    'senha' => $senhaHash,
                    'tipo' => $tipo,
                    'status' => $status
                ]);

                $mensagem = 'Usuário cadastrado com sucesso!';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        <?= $id ? 'Editar usuário' : 'Novo usuário' ?>
    </title>

    <link rel="stylesheet" href="../../assets/css/style.css">
</head>

<body>

<?php require_once __DIR__ . '/../../includes/header.php'; ?>

<main class="container">

    <div class="card">

        <h1>
            <?= $id ? 'Editar usuário' : 'Novo usuário' ?>
        </h1>

        <?php if (!empty($mensagem)): ?>

            <div class="alert">
                <?= htmlspecialchars($mensagem) ?>
            </div>

        <?php endif; ?>

        <form method="post">

            <label>Nome</label>

            <input
                type="text"
                name="nome"
                value="<?= htmlspecialchars($usuario['nome']) ?>"
                required
            >

            <label>E-mail</label>

            <input
                type="email"
                name="email"
                value="<?= htmlspecialchars($usuario['email']) ?>"
                required
            >

            <label>
                Senha
                <?= $id ? '(deixe vazia para não alterar)' : '' ?>
            </label>

            <input
                type="password"
                name="senha"
                <?= $id ? '' : 'required' ?>
            >

            <?php if ($tipoUsuario === 'admin'): ?>

                <label>Tipo</label>

                <select name="tipo">

                    <option value="aluno"
                        <?= $usuario['tipo'] === 'aluno' ? 'selected' : '' ?>>
                        Aluno
                    </option>

                    <option value="professor"
                        <?= $usuario['tipo'] === 'professor' ? 'selected' : '' ?>>
                        Professor
                    </option>

                    <option value="admin"
                        <?= $usuario['tipo'] === 'admin' ? 'selected' : '' ?>>
                        Administrador
                    </option>

                </select>

            <?php else: ?>

                <label>Tipo</label>

                <input type="text" value="Aluno" disabled>

            <?php endif; ?>

            <label>Status</label>

            <select name="status">

                <option value="ativo"
                    <?= $usuario['status'] === 'ativo' ? 'selected' : '' ?>>
                    Ativo
                </option>

                <option value="bloqueado"
                    <?= $usuario['status'] === 'bloqueado' ? 'selected' : '' ?>>
                    Bloqueado
                </option>

            </select>

            <button type="submit">
                Salvar
            </button>

        </form>

    </div>

</main>

</body>
</html>
