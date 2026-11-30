
<?php

// Iniciar sessão, caso ainda não esteja iniciada
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Verificar se o usuário está logado
function exigirLogin(): void
{
    if (!isset($_SESSION['usuario_id'])) {
        header('Location: ../../login.php');
        exit;
    }
}

// Verificar se o usuário possui o perfil permitido
function exigirPerfil(array $perfis): void
{
    exigirLogin();

    $tipo = $_SESSION['tipo'] ?? '';

    if (!in_array($tipo, $perfis, true)) {
        header('Location: ../../acesso_negado.php');
        exit;
    }
}
