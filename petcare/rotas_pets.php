<?php
// A coluna do banco é pets.usuario_id; na API ela continua se chamando "tutor_id"
const COLUNAS_PET = 'p.id, p.nome, p.especie, p.raca, p.data_nascimento, p.peso_kg, p.usuario_id AS tutor_id';

// Ajusta os tipos (o MySQL devolve números como texto)
function formatarPet($p)
{
    $p['id'] = (int) $p['id'];
    $p['tutor_id'] = (int) $p['tutor_id'];
    $p['peso_kg'] = (float) $p['peso_kg'];
    return $p;
}

function dadosPet($d)
{
    $raca = isset($d['raca']) && trim($d['raca']) !== '' ? trim($d['raca']) : null;
    return [trim($d['nome']), $d['especie'], $raca, $d['data_nascimento'], $d['peso_kg'], $d['tutor_id']];
}

function buscarPet($id)
{
    $stmt = conectar()->prepare(
        'SELECT ' . COLUNAS_PET . ', u.nome AS tutor_nome
         FROM pets p JOIN usuarios u ON u.id = p.usuario_id WHERE p.id = ?'
    );
    $stmt->execute([$id]);
    $p = $stmt->fetch();
    return $p ? formatarPet($p) : false;
}

// GET /pets  (filtro opcional ?especie=)
function listarPets()
{
    $sql = 'SELECT ' . COLUNAS_PET . ' FROM pets p';
    $params = [];
    if (isset($_GET['especie']) && $_GET['especie'] !== '') {
        $sql .= ' WHERE p.especie = ?';
        $params[] = $_GET['especie'];
    }
    $stmt = conectar()->prepare($sql . ' ORDER BY p.id');
    $stmt->execute($params);
    $lista = array_map('formatarPet', $stmt->fetchAll());
    responder(200, ['total' => count($lista), 'pets' => $lista]);
}

// GET /pets/{id}  (com o nome do tutor, via JOIN)
function verPet($id)
{
    $p = buscarPet($id);
    if (!$p) erro(404, 'Pet não encontrado');
    responder(200, $p);
}

// POST /pets
function criarPet()
{
    exigirToken();
    $d = lerJson();
    $erros = validarPet($d);
    if ($erros) erroValidacao($erros);

    $pdo = conectar();
    $pdo->prepare(
        'INSERT INTO pets (nome, especie, raca, data_nascimento, peso_kg, usuario_id) VALUES (?, ?, ?, ?, ?, ?)'
    )->execute(dadosPet($d));
    responder(201, ['id' => (int) $pdo->lastInsertId()]);
}

// PUT /pets/{id}
function alterarPet($id)
{
    exigirToken();
    if (!buscarPet($id)) erro(404, 'Pet não encontrado');
    $d = lerJson();
    $erros = validarPet($d);
    if ($erros) erroValidacao($erros);

    conectar()->prepare(
        'UPDATE pets SET nome = ?, especie = ?, raca = ?, data_nascimento = ?, peso_kg = ?, usuario_id = ? WHERE id = ?'
    )->execute([...dadosPet($d), $id]);
    responder(200, buscarPet($id));
}

// DELETE /pets/{id}
function excluirPet($id)
{
    exigirToken();
    if (!buscarPet($id)) erro(404, 'Pet não encontrado');
    conectar()->prepare('DELETE FROM pets WHERE id = ?')->execute([$id]);
    responder(204);
}
