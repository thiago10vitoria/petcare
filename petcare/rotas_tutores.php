<?php
// No modelo do professor, "tutor" é um USUÁRIO com perfil "tutor".
// Por isso todas as consultas filtram por perfis.nome = 'tutor'.
const FROM_TUTORES = "FROM usuarios u JOIN perfis pf ON pf.id = u.perfil_id AND pf.nome = 'tutor'";

function dadosTutor($d)
{
    return [trim($d['nome']), trim($d['telefone']), trim($d['email'])];
}

function buscarTutor($id)
{
    $stmt = conectar()->prepare('SELECT u.id, u.nome, u.telefone, u.email ' . FROM_TUTORES . ' WHERE u.id = ?');
    $stmt->execute([$id]);
    $t = $stmt->fetch();
    if ($t) $t['id'] = (int) $t['id'];
    return $t;
}

// GET /tutores
function listarTutores()
{
    $stmt = conectar()->query('SELECT u.id, u.nome, u.telefone, u.email ' . FROM_TUTORES . ' ORDER BY u.id');
    $lista = array_map(function ($t) { $t['id'] = (int) $t['id']; return $t; }, $stmt->fetchAll());
    responder(200, ['total' => count($lista), 'tutores' => $lista]);
}

// GET /tutores/{id}
function verTutor($id)
{
    $t = buscarTutor($id);
    if (!$t) erro(404, 'Tutor não encontrado');
    responder(200, $t);
}

// GET /tutores/{id}/pets
function petsDoTutor($id)
{
    if (!buscarTutor($id)) erro(404, 'Tutor não encontrado');
    $stmt = conectar()->prepare(
        'SELECT ' . COLUNAS_PET . ' FROM pets p WHERE p.usuario_id = ? ORDER BY p.id'
    );
    $stmt->execute([$id]);
    $lista = array_map('formatarPet', $stmt->fetchAll());
    responder(200, ['total' => count($lista), 'pets' => $lista]);
}

// POST /tutores  (cria um usuário com perfil "tutor")
function criarTutor()
{
    exigirToken();
    $d = lerJson();
    $erros = validarTutor($d);
    if ($erros) erroValidacao($erros);

    // Se não vier senha, grava o hash de um valor aleatório: a conta existe, mas ninguém consegue logar nela
    $senha = $d['senha'] ?? bin2hex(random_bytes(16));

    try {
        $pdo = conectar();
        $pdo->prepare(
            "INSERT INTO usuarios (perfil_id, nome, telefone, email, senha_hash)
             VALUES ((SELECT id FROM perfis WHERE nome = 'tutor'), ?, ?, ?, ?)"
        )->execute([...dadosTutor($d), password_hash($senha, PASSWORD_DEFAULT)]);
        responder(201, ['id' => (int) $pdo->lastInsertId()]);
    } catch (PDOException $e) {
        if (($e->errorInfo[1] ?? 0) == 1062) erro(409, 'E-mail já cadastrado');
        throw $e;
    }
}

// PUT /tutores/{id}
function alterarTutor($id)
{
    exigirToken();
    if (!buscarTutor($id)) erro(404, 'Tutor não encontrado');
    $d = lerJson();
    $erros = validarTutor($d);
    if ($erros) erroValidacao($erros);

    try {
        conectar()->prepare('UPDATE usuarios SET nome = ?, telefone = ?, email = ? WHERE id = ?')
            ->execute([...dadosTutor($d), $id]);
    } catch (PDOException $e) {
        if (($e->errorInfo[1] ?? 0) == 1062) erro(409, 'E-mail já cadastrado');
        throw $e;
    }
    responder(200, buscarTutor($id));
}

// DELETE /tutores/{id}
function excluirTutor($id)
{
    exigirToken();
    if (!buscarTutor($id)) erro(404, 'Tutor não encontrado');

    try {
        conectar()->prepare('DELETE FROM usuarios WHERE id = ?')->execute([$id]);
    } catch (PDOException $e) {
        // 1451 = existe pet ligado a este tutor (ON DELETE RESTRICT)
        if (($e->errorInfo[1] ?? 0) == 1451) {
            erro(409, 'Não é possível excluir: o tutor ainda possui pets cadastrados');
        }
        throw $e;
    }
    responder(204);
}
