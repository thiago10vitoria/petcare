<?php
// Validações de tutor e pet. Cada função devolve a lista de erros (vazia = tudo certo).

function validarTutor($d)
{
    $erros = [];

    $nome = $d['nome'] ?? null;
    if (!is_string($nome) || mb_strlen(trim($nome)) < 2 || mb_strlen(trim($nome)) > 100) {
        $erros[] = 'nome deve ter entre 2 e 100 caracteres';
    }

    $telefone = $d['telefone'] ?? null;
    if (!is_string($telefone) || trim($telefone) === '' || mb_strlen($telefone) > 20) {
        $erros[] = 'telefone é obrigatório (até 20 caracteres)';
    }

    $email = $d['email'] ?? null;
    if (!is_string($email) || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 100) {
        $erros[] = 'email inválido';
    }

    // senha é opcional; se vier, precisa ter pelo menos 6 caracteres
    if (array_key_exists('senha', $d) && (!is_string($d['senha']) || mb_strlen($d['senha']) < 6)) {
        $erros[] = 'senha deve ter pelo menos 6 caracteres';
    }

    return $erros;
}

function validarPet($d)
{
    $erros = [];

    $nome = $d['nome'] ?? null;
    if (!is_string($nome) || mb_strlen(trim($nome)) < 2 || mb_strlen(trim($nome)) > 60) {
        $erros[] = 'nome deve ter entre 2 e 60 caracteres';
    }

    $especies = ['cachorro', 'gato', 'ave', 'roedor', 'outro'];
    if (!isset($d['especie']) || !in_array($d['especie'], $especies, true)) {
        $erros[] = 'especie deve ser: cachorro, gato, ave, roedor ou outro';
    }

    // raca é opcional (pode ser nula)
    if (isset($d['raca']) && (!is_string($d['raca']) || mb_strlen($d['raca']) > 60)) {
        $erros[] = 'raca deve ser texto de até 60 caracteres';
    }

    $peso = $d['peso_kg'] ?? null;
    if (!is_numeric($peso) || $peso <= 0 || $peso > 200) {
        $erros[] = 'peso_kg deve ser maior que 0 e no máximo 200';
    }

    $data = $d['data_nascimento'] ?? null;
    $dt = is_string($data) ? DateTime::createFromFormat('!Y-m-d', $data) : false;
    if (!$dt || $dt->format('Y-m-d') !== $data) {
        $erros[] = 'data_nascimento deve estar no formato AAAA-MM-DD';
    } elseif ($dt > new DateTime('today')) {
        $erros[] = 'data_nascimento não pode ser futura';
    }

    // tutor_id precisa ser um usuário que exista E tenha o perfil "tutor"
    $tutorId = $d['tutor_id'] ?? null;
    if (is_bool($tutorId) || filter_var($tutorId, FILTER_VALIDATE_INT) === false || $tutorId < 1) {
        $erros[] = 'tutor_id deve ser um número inteiro válido';
    } elseif (!tutorExiste((int) $tutorId)) {
        $erros[] = 'tutor_id não corresponde a nenhum tutor cadastrado';
    }

    return $erros;
}

// Tutor = usuário cujo perfil é "tutor"
function tutorExiste($id)
{
    $stmt = conectar()->prepare(
        "SELECT u.id FROM usuarios u JOIN perfis p ON p.id = u.perfil_id
         WHERE u.id = ? AND p.nome = 'tutor'"
    );
    $stmt->execute([$id]);
    return (bool) $stmt->fetch();
}
