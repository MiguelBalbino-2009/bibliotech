<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Verificar login
function exigirLogin(): void
{
    if (!isset($_SESSION['usuario_id'])) {
        header('Location: ../../login.php');
        exit;
    }
}

// Verificar perfil
function exigirPerfil(array $perfis): void
{
    exigirLogin();

    $tipo = $_SESSION['tipo'] ?? '';

    if (!in_array($tipo, $perfis, true)) {
        header('Location: ../../acesso_negado.php');
        exit;
    }
}

// Acesso à área de usuários
function exigirAcessoUsuarios(): void
{
    exigirPerfil(['admin', 'professor']);
}

// Professor só pode acessar alunos
function verificarPermissaoUsuario(array $usuario): void
{
    if (
        ($_SESSION['tipo'] ?? '') === 'professor' &&
        ($usuario['tipo'] ?? '') !== 'aluno'
    ) {
        header('Location: ../../acesso_negado.php');
        exit;
    }
}
