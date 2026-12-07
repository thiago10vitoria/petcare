<?php
// Funções de apoio: resposta JSON, leitura do corpo e verificação do token

// Envia a resposta em JSON e encerra o script
function responder($status, $dados = null)
{
    http_response_code($status);
    if ($status !== 204 && $dados !== null) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($dados, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
    exit;
}

// Atalho para o formato de erro {"detail": "mensagem"}
function erro($status, $mensagem)
{
    responder($status, ['detail' => $mensagem]);
}

// Erro 422 com a lista de erros de validação
function erroValidacao($erros)
{
    responder(422, ['detail' => 'Dados inválidos', 'erros' => $erros]);
}

// Lê o corpo da requisição; se não for um objeto JSON, responde 400
function lerJson()
{
    $dados = json_decode(file_get_contents('php://input'), true);
    if (!is_array($dados) || array_is_list($dados)) {
        erro(400, 'O corpo da requisição deve ser um JSON válido (objeto)');
    }
    return $dados;
}

// Confere o token Bearer. Chamada no início de toda rota protegida.
// Devolve ['usuario_id' => ..., 'token' => ...] ou responde 401.
function exigirToken()
{
    $cabecalho = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    if ($cabecalho === '' && function_exists('getallheaders')) {
        foreach (getallheaders() as $nome => $valor) {
            if (strtolower($nome) === 'authorization') {
                $cabecalho = $valor;
            }
        }
    }

    if ($cabecalho === '') {
        erro(401, 'Token não informado');
    }
    if (!preg_match('/^Bearer\s+(\S+)$/i', $cabecalho, $m)) {
        erro(401, 'Token inválido ou expirado');
    }

    $token = $m[1];
    $stmt = conectar()->prepare('SELECT usuario_id FROM tokens WHERE token = ? AND expira_em > ?');
    $stmt->execute([$token, date('Y-m-d H:i:s')]);
    $linha = $stmt->fetch();

    if (!$linha) {
        erro(401, 'Token inválido ou expirado');
    }
    return ['usuario_id' => (int) $linha['usuario_id'], 'token' => $token];
}
