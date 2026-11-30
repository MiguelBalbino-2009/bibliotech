
<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../database/conexao.php';

exigirPerfil(['admin', 'professor']);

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
    $stmt = $pdo->prepare('SELECT * FROM usuarios WHERE id = :id');
    $stmt->execute(['id' => $id]);
    $resultado = $stmt->fetch();

    if ($resultado) {
        $usuario = $resultado;
    } else {
        $mensagem = 'Usuário não encontrado.';
    }
}

// Processar formulário
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = trim($_POST['nome'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $tipo = $_POST['tipo'] ?? 'aluno';
    $status = $_POST['status'] ?? 'ativo';
    $senha = $_POST['senha'] ?? '';

    // Preservar dados preenchidos no formulário
    $usuario = [
        'nome' => $nome,
        'email' => $email,
        'tipo' => $tipo,
        'status' => $status
    ];

    // Validar campos obrigatórios
    if (empty($nome) || empty($email)) {
        $mensagem = 'Preencha todos os campos obrigatórios.';

    // Validar e-mail
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $mensagem = 'Digite um e-mail válido.';

    // Validar tipo de usuário
    } elseif (!in_array($tipo, ['aluno', 'professor', 'admin'], true)) {
        $mensagem = 'Tipo de usuário inválido.';

    // Validar status
    } elseif (!in_array($status, ['ativo', 'bloqueado'], true)) {
        $mensagem = 'Status inválido.';

    // Cadastro de novo usuário
    } elseif (!$id && empty($senha)) {
        $mensagem = 'A senha é obrigatória para novos usuários.';

    } else {
        // Verificar se o e-mail já existe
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

            $stmt->execute(['email' => $email]);
        }

        if ($stmt->fetch()) {
            $mensagem = 'Este e-mail já está cadastrado.';

        } else {
            // UPDATE - editar usuário existente
            if ($id) {
                if (!empty($senha)) {
                    // Atualizar também a senha
                    $senhaHash = password_hash($senha, PASSWORD_DEFAULT);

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
                    // Atualizar sem alterar a senha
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
                // CREATE - cadastrar novo usuário
                $senhaHash = password_hash($senha, PASSWORD_DEFAULT);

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
    <title><?= $id ? 'Editar' : 'Novo' ?> usuário</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>

<?php require_once __DIR__ . '/../../includes/header.php'; ?>

<main class="container">
    <div class="card">
        <h1><?= $id ? 'Editar usuário' : 'Novo usuário' ?></h1>

        <?php if (!empty($mensagem)): ?>
            <div class="alert">
                <?= htmlspecialchars($mensagem, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <form method="post">
            <label>Nome</label>
            <input
                type="text"
                name="nome"
                value="<?= htmlspecialchars($usuario['nome'], ENT_QUOTES, 'UTF-8') ?>"
                required
            >

            <label>E-mail</label>
            <input
                type="email"
                name="email"
                value="<?= htmlspecialchars($usuario['email'], ENT_QUOTES, 'UTF-8') ?>"
                required
            >

            <label>
                Senha <?= $id ? '(deixe vazia para não alterar)' : '' ?>
            </label>

            <input
                type="password"
                name="senha"
                <?= $id ? '' : 'required' ?>
            >

            <label>Tipo</label>
            <select name="tipo">
                <option value="aluno" <?= $usuario['tipo'] === 'aluno' ? 'selected' : '' ?>>
                    Aluno
                </option>

                <option value="professor" <?= $usuario['tipo'] === 'professor' ? 'selected' : '' ?>>
                    Professor
                </option>

                <option value="admin" <?= $usuario['tipo'] === 'admin' ? 'selected' : '' ?>>
                    Administrador
                </option>
            </select>

            <label>Status</label>
            <select name="status">
                <option value="ativo" <?= $usuario['status'] === 'ativo' ? 'selected' : '' ?>>
                    Ativo
                </option>

                <option value="bloqueado" <?= $usuario['status'] === 'bloqueado' ? 'selected' : '' ?>>
                    Bloqueado
                </option>
            </select>

            <button type="submit">Salvar</button>
        </form>
    </div>
</main>

</body>
</html>
