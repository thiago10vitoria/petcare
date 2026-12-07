<?php
// POST /login
function login()
{
    $d = lerJson();
    $email = $d['email'] ?? null;
    $senha = $d['senha'] ?? null;

    $erros = [];
    if (!is_string($email) || trim($email) === '') $erros[] = 'email é obrigatório';
    if (!is_string($senha) || $senha === '')       $erros[] = 'senha é obrigatória';
    if ($erros) erroValidacao($erros);

    $pdo = conectar();
    $stmt = $pdo->prepare('SELECT id, senha_hash FROM usuarios WHERE email = ?');
    $stmt->execute([$email]);
    $usuario = $stmt->fetch();

    // Mesma mensagem para e-mail inexistente e senha errada
    if (!$usuario || !password_verify($senha, $usuario['senha_hash'])) {
        erro(401, 'E-mail ou senha inválidos');
    }

    $token = bin2hex(random_bytes(32)); // 64 caracteres aleatórios
    $expiraEm = date('Y-m-d H:i:s', time() + 2 * 60 * 60); // validade de 2 horas

    // limpa tokens vencidos e grava o novo
    $pdo->prepare('DELETE FROM tokens WHERE expira_em <= ?')->execute([date('Y-m-d H:i:s')]);
    $pdo->prepare('INSERT INTO tokens (usuario_id, token, expira_em) VALUES (?, ?, ?)')
        ->execute([$usuario['id'], $token, $expiraEm]);

    responder(200, ['token' => $token, 'tipo' => 'Bearer', 'expira_em' => $expiraEm]);
}

// POST /logout
function logout()
{
    $auth = exigirToken();
    conectar()->prepare('DELETE FROM tokens WHERE token = ?')->execute([$auth['token']]);
    responder(204);
}
