<?php
// Roteador da API PetCare (PHP puro)
require __DIR__ . '/db.php';
require __DIR__ . '/helpers.php';
require __DIR__ . '/validacao.php';
require __DIR__ . '/rotas_auth.php';
require __DIR__ . '/rotas_tutores.php';
require __DIR__ . '/rotas_pets.php';

date_default_timezone_set('America/Sao_Paulo');

// Erros inesperados viram 500 em JSON (sem vazar detalhes do banco)
set_exception_handler(function ($e) {
    error_log($e->getMessage());
    erro(500, 'Erro interno do servidor');
});

$metodo = $_SERVER['REQUEST_METHOD'];
// A pasta onde o projeto está (ex.: /petcare ou /petcare/petcare) é descoberta sozinha,
// então a API funciona em qualquer lugar dentro do htdocs
$base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
$caminho = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$caminho = substr($caminho, strlen($base));
$caminho = '/' . trim($caminho, '/');

if ($caminho === '/login'  && $metodo === 'POST') login();
if ($caminho === '/logout' && $metodo === 'POST') logout();

if ($caminho === '/tutores') {
    if ($metodo === 'GET')  listarTutores();
    if ($metodo === 'POST') criarTutor();
}
if (preg_match('#^/tutores/(\d+)$#', $caminho, $m)) {
    $id = (int) $m[1];
    if ($metodo === 'GET')    verTutor($id);
    if ($metodo === 'PUT')    alterarTutor($id);
    if ($metodo === 'DELETE') excluirTutor($id);
}
if (preg_match('#^/tutores/(\d+)/pets$#', $caminho, $m) && $metodo === 'GET') {
    petsDoTutor((int) $m[1]);
}

if ($caminho === '/pets') {
    if ($metodo === 'GET')  listarPets();
    if ($metodo === 'POST') criarPet();
}
if (preg_match('#^/pets/(\d+)$#', $caminho, $m)) {
    $id = (int) $m[1];
    if ($metodo === 'GET')    verPet($id);
    if ($metodo === 'PUT')    alterarPet($id);
    if ($metodo === 'DELETE') excluirPet($id);
}

erro(404, 'Rota não encontrada');
