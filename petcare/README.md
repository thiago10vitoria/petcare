# PetCare — API REST em PHP puro

Trabalho 1 de Desenvolvimento Web (A3). API REST para cadastro de tutores e pets
da clínica veterinária PetCare, com MySQL (PDO) e autenticação por token.

## Integrantes

- Thiago de Castro Alencar Antunes
- Pablo Rafael Caldas Saraiva

## Como rodar

1. Instale e abra o **XAMPP**; inicie **Apache** e **MySQL**.
2. Clone este repositório dentro de `htdocs` (ficando `htdocs/petcare`). O projeto fica na pasta `petcare` dentro do repositório, ou seja, em `htdocs/petcare/petcare/index.php`.
3. Crie o banco rodando o script (apaga e recria tudo do zero):
   - pelo phpMyAdmin ou MySQL Workbench (abrir `banco.sql` e executar), ou
   - pelo terminal: `mysql -u root < banco.sql`
4. A API responde em `http://localhost/petcare/petcare/`. O caminho é descoberto automaticamente: se o repositório for clonado com outro nome, a API passa a responder em `http://localhost/<nome-do-repositório>/petcare/`.
5. Teste com o arquivo `requisicoes.http` (extensão *REST Client* do VS Code):
   rode o `POST /login`, copie o token e cole na variável `@token` no topo do arquivo.
   Se o caminho da API for diferente do passo 4, ajuste a variável `@base` na mesma região.

Requisitos: PHP 8.1+ (usa `array_is_list` e *spread* em arrays) com as extensões `pdo_mysql` e `mbstring`
(ambas já vêm ativadas no XAMPP). A conexão usa usuário `root` sem senha; se o seu MySQL tiver senha,
altere em `db.php`.

> O `.htaccess` precisa estar ativo (`AllowOverride All` e `mod_rewrite`, padrão do XAMPP).
> Ele contém a linha que repassa o cabeçalho `Authorization` para o PHP.

## Modelo de dados

Seguimos o modelo definido pelo professor:

```
perfis (1) ──< (N) usuarios (1) ──< (N) pets
                       │
                       └──< (N) tokens
```

- **perfis:** `admin`, `tutor`, `estagiario` e `veterinario`.
- **usuarios:** todas as pessoas do sistema (funcionários e tutores), cada uma com um `perfil_id`.
- **pets:** pertencem a um usuário (`pets.usuario_id`).
- **tokens:** tokens de login de cada usuário.

**Como o "tutor" do enunciado aparece:** não existe tabela `tutores`. Tutor é um **usuário com perfil `tutor`**.
Por isso as rotas `/tutores` trabalham só com usuários desse perfil: um admin, estagiário ou veterinário
consultado em `/tutores/{id}` devolve 404. Na API o campo do pet continua se chamando `tutor_id`
(ele é gravado em `pets.usuario_id`), e só aceita usuários que tenham o perfil `tutor`.

Ao criar um tutor em `POST /tutores`, a `senha` é opcional. Sem ela, a conta é criada sem possibilidade
de login (a senha fica como hash de um valor aleatório). Com `senha`, o tutor já pode fazer login.

## Usuários de teste

A senha de **todos** os usuários de exemplo é `Prof@2026`.

| Id | Nome | Perfil | E-mail |
| --- | --- | --- | --- |
| 1 | Professor | admin | `professor@petcare.com` |
| 2 | Camila Rocha | veterinario | `camila@petcare.com` |
| 3 | Lucas Martins | estagiario | `lucas@petcare.com` |
| 4 a 9 | Mariana, Carlos, Fernanda, Roberto, Juliana e Paulo | tutor | `mariana@email.com`, ... |

## Regra para excluir tutores

Escolhemos **impedir a exclusão** (`ON DELETE RESTRICT`). Se o tutor ainda tem pets,
`DELETE /tutores/{id}` responde **409** com a mensagem
"Não é possível excluir: o tutor ainda possui pets cadastrados".

**Justificativa:** numa clínica veterinária o histórico do animal é importante. Apagar um tutor e,
sem aviso, perder todos os pets ligados a ele (como faria o `CASCADE`) causaria perda de dados por engano.
Com `RESTRICT`, o funcionário precisa transferir ou excluir os pets conscientemente antes.

## Estrutura do projeto

| Arquivo | Função |
| --- | --- |
| `index.php` | Roteador manual (`$metodo`, `$caminho`, `preg_match`) |
| `db.php` | Função `conectar()` com PDO |
| `helpers.php` | `responder()`, `erro()`, `lerJson()` e `exigirToken()` |
| `validacao.php` | Validações de tutor e pet (422) |
| `rotas_auth.php` | `/login` e `/logout` |
| `rotas_tutores.php` | CRUD de tutores (usuários com perfil tutor) e `/tutores/{id}/pets` |
| `rotas_pets.php` | CRUD de pets |
| `banco.sql` | Criação do banco, tabelas e dados de exemplo |
| `requisicoes.http` | Uma requisição para cada rota, incluindo erros |

## Rotas

| Método | Rota | Token | Sucesso | Erros |
| --- | --- | --- | --- | --- |
| POST | `/login` | não | 200 | 400, 401, 422 |
| POST | `/logout` | sim | 204 | 401 |
| GET | `/tutores` | não | 200 | — |
| GET | `/tutores/{id}` | não | 200 | 404 |
| GET | `/tutores/{id}/pets` | não | 200 | 404 |
| POST | `/tutores` | sim | 201 | 400, 401, 409, 422 |
| PUT | `/tutores/{id}` | sim | 200 | 400, 401, 404, 409, 422 |
| DELETE | `/tutores/{id}` | sim | 204 | 401, 404, 409 |
| GET | `/pets` (`?especie=`) | não | 200 | — |
| GET | `/pets/{id}` | não | 200 | 404 |
| POST | `/pets` | sim | 201 | 400, 401, 422 |
| PUT | `/pets/{id}` | sim | 200 | 400, 401, 404, 422 |
| DELETE | `/pets/{id}` | sim | 204 | 401, 404 |
| outras | — | — | — | 404 `Rota não encontrada` |

Formato dos erros: `{"detail": "mensagem"}`. Nos erros 422 a resposta também traz a lista:
`{"detail": "Dados inválidos", "erros": ["...", "..."]}`.

Qualquer usuário com token válido (de qualquer perfil) pode usar as rotas protegidas;
o enunciado não pede controle de permissões por perfil.

## Segurança

- Senhas gravadas com `password_hash` e conferidas com `password_verify`; nunca aparecem nas respostas.
- Token aleatório `bin2hex(random_bytes(32))` (64 caracteres), guardado em `tokens`, válido por 2 horas.
- `exigirToken()` é chamada no início de cada rota protegida; logout apaga o token.
- Login com e-mail ou senha errados devolve a mesma mensagem ("E-mail ou senha inválidos").
- Todo acesso ao banco usa **PDO com prepared statements** (`?`); nenhum valor do cliente é concatenado no SQL.
