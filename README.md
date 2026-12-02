# Tamagon

Jogo web de cuidar de criaturas (estilo Tamagotchi) com batalhas por turnos de 3 contra 3, combos e evolução em dois caminhos.

- **Endereço do sistema:** PREENCHER (ex.: https://seudominio.com.br/tamagon)
- **Repositório git (público):** https://github.com/GuiTorres3000/tamagon

## Arquitetura em uma frase

**Toda a interface é React com React Router; o PHP é só a API (MVC/Controller) e o `index.php`, que entrega o HTML inicial com as meta tags certas de cada rota.**

```
Navegador
  └─ index.php ............ HTML inicial + meta SEO/OG/plágio da rota pedida (lido por robôs sem rodar JS)
       └─ app/ ............ React compilado (BrowserRouter: /, /criaturas, /loja, /detalhe/especie/1, /time...)
            └─ fetch ...... MVC/Controller/*Controller.class.php?command=...  (JSON)
                 ├─ Base/ ............ bootstrap, Sessao, Validador, Resposta, Log, Email
                 ├─ Model/Classes/ ... regras e SQL (PDO)
                 └─ Model/Engine/ .... motor de batalha puro + serviço Batalha
                      └─ MySQL 8 (9 tabelas)
```

## Requisitos do trabalho e onde estão

| Requisito | Onde |
|---|---|
| Login, recuperação de senha, foto salva em arquivo | Rotas `/entrar`, `/recuperar-senha`, `/redefinir-senha`, `/perfil` (foto em `uploads/`) |
| Cadastro com validação no front e no back | `/cadastro` (atributos HTML + `useFormulario`) e `Validador` no PHP |
| Termos e política de plágio (LGPD) | `/termos` (seções `#termos`, `#privacidade`, `#plagio`) |
| Fale conosco com e-mail via PHP | `/contato` → `contatoController` → `Email` (`mail()`) |
| Meta plagiarism e OG nas telas públicas | `index.php` + `MVC/View/metatags.class.php` (por rota, no HTML inicial) |
| Detalhe de 1 registro, 1 PHP para todos | `/detalhe/:tipo/:id` → `catalogoController?command=detalhe&tipo=...&id=...` |
| Carrinho n..n com botão de compra que leva ao carrinho | `/loja` → `/carrinho` (`pedidos` x `itens`) |
| 2 cadastros simples | Espécies, Itens e Habilidades em `/admin` |
| 1 cadastro 1..n | Usuário → Criaturas (e Criatura → Mensagens do chat) |
| 2 cadastros n..n | `pedido_itens` e `criatura_habilidades` |
| 2 listagens públicas | `/criaturas` e `/loja` (com filtros) |
| Recurso com LLM | Chat com a criatura em `/criatura/:id` (`conversaController` + `Personalidade`, Gemini): personalidade por espécie, humor pela fome e energia e memória da conversa na tabela `mensagens` |
| Log em arquivo de todas as ações | `logs/app.log`. Tela ao vivo em `/admin/logs` |
| Arquivo PHP só para conexão | `MVC/Model/Classes/conexao.class.php` |
| React + React Router, AJAX e SPA | Todo o `frontend/` (fonte) e `app/` (compilado) |
| Banco com 6 a 8 tabelas | 9 tabelas em `sql/tamagon.sql` (as 8 do jogo + `mensagens`, do chat) |

## Estrutura

```
index.php                 entrada do site (HTML inicial do React com meta tags por rota)
.htaccess                 manda toda URL que não é arquivo para o index.php
app/                      React compilado (gerado por: cd frontend && npm run build)
frontend/src/             código do React
  main.jsx                rotas
  api.js, sessao.jsx      cliente da API e sessão (usuário + token CSRF)
  componentes/            Layout, Formulario, RotaProtegida, Barra, Icone (pixel art), Criatura (ilustração PNG)
  paginas/                uma página por rota
  3d/                     modelos 3D (three.js) usados só para gerar os PNGs das criaturas (render.html)
MVC/Controller/           API: um controller por assunto, comandos via ?command=
MVC/Controller/Base/      bootstrap, Sessao, Validador, Resposta, Requisicao, Log, Email, CadastroController
MVC/Model/Classes/        Conexao, Config, Usuario, Criatura, Pedido, Especie, Item, Habilidade, Llm, Mensagem, Personalidade
MVC/Model/Engine/         Motor (puro), Unidade, Bot, Arenas, Batalha
MVC/View/                 MetaTags (título, descrição e imagem de cada rota)
assets/img/               criaturas (PNG dos modelos 3D), mapas das arenas (SVG), favicon, imagem OG
sql/                      tamagon.sql (exportação) e schema_comentado.sql
config/                   config.example.php (o config.php real fica fora do git)
install/criar_admin.php   cria administrador pelo terminal
dev/                      roteador do servidor embutido, gerador do SQL e simulação de equilíbrio
logs/, uploads/           gravados em tempo de execução (protegidos por .htaccess)
```

## Rodar localmente

**Windows, jeito fácil:** extraia o zip numa pasta sem acentos e dê **clique duplo em `INICIAR.bat`**. Ele acha PHP e MySQL, cria o banco e o `config.php`, cria um admin (credenciais em `ACESSO-LOCAL.txt`), sobe o site e abre navegador e VS Code. Pré-requisitos: PHP 8 e MySQL 8 instalados.

**Manual (qualquer sistema):**
1. Crie o banco `tamagon` (utf8mb4) e importe `sql/tamagon.sql`. O XAMPP traz MariaDB; para ficar igual à hospedagem, use MySQL 8.
2. Copie `config/config.example.php` para `config/config.php` e preencha. Em desenvolvimento use `'driver' => 'arquivo'` no e-mail (vai para `logs/email.log`).
3. `php -S 127.0.0.1:8000 -t . dev/router.php` e abra http://127.0.0.1:8000
4. `php install/criar_admin.php "Seu Nome" voce@email.com`
5. Para mudar o React: `cd frontend && npm install && npm run build`.

## Publicar na Locaweb

1. Envie tudo menos `frontend/node_modules` para a pasta pública (ex.: `public_html/tamagon/`).
2. Crie o banco no painel e importe `sql/tamagon.sql` pelo phpMyAdmin.
3. Crie `config/config.php` com o banco, a URL pública em `app.url` (é dela que sai a pasta do site), `email.driver = 'mail'` e a chave do Gemini.
4. Confirme PHP 8.0+, `mod_rewrite` ligado (o `.htaccess` precisa dele) e escrita em `logs/` e `uploads/`.
5. Sem SSH: crie uma conta pelo site e rode no phpMyAdmin `UPDATE usuarios SET papel = 'admin' WHERE email = 'voce@email.com';`

## Log

Uma linha por ação em `logs/app.log`, texto puro:

```
2026-12-01 19:21:40 | 127.0.0.1 | usuário 2 | conversa com a criatura 5 (resposta: gemini)
2026-12-01 19:21:40 | 127.0.0.1 | usuário 2 | POST /MVC/Controller/conversaController.class.php?command=falar -> 200
```

- Toda requisição é registrada automaticamente no fim (`Log::registrarRequisicao`, ligado no `bootstrap.php`).
- Ações importantes ganham uma linha a mais com `Log::registrar('mensagem')`.
- Nunca entram senhas, tokens ou corpo das requisições.

## Como o jogo funciona

- Cada conta começa com 4 criaturas (uma de cada espécie), 3 no time, 120 moedas e um kit de itens.
- **Evolução:** liberar o primeiro nó de um ramo evolui a criatura para a forma daquele ramo; o outro ramo se fecha.
  - Voltuga (tartaruga elétrica): Tartaruga do Tempo ou Tartaruga Trovão
  - Macaquito (macaquinho): Macaco de Grama ou Macaco de Pedra
  - Topeta (foca com topete): Mini Baleia ou Foca Voadora
  - Patocó (pato com espiral): Pato Psíquico ou Pato Coral
- **Batalha:** cada criatura recebe uma ordem; age primeiro quem tem mais velocidade. Combos dependem de quem agiu antes no turno. Toque numa criatura sua para ver a seta do alvo e toque num rival para mirar.
- **Cuidado:** batalhas cansam. Nas arenas, fome e energia baixas reduzem ataque e velocidade; contra pessoas, não contam.
- **Servidor autoritativo:** a batalha vive na sessão PHP e o navegador só manda ordens. O `Motor` é puro e determinístico (semente guardada no estado).

## Segurança

- Senhas com `password_hash`; bloqueio de 5 minutos após 5 erros; mesma resposta e tempo para e-mail existente ou não.
- Token de recuperação de 256 bits, guardado só como hash, válido por 1 hora e de uso único.
- CSRF em toda escrita; sessão com `httponly` e `samesite`; ID de sessão trocado no login.
- Prepared statements em tudo; nomes de coluna nunca vêm de fora (`Crud` filtra pelas colunas conhecidas).
- Upload conferido pelo conteúdo real, com nome aleatório e `uploads/` sem execução de PHP.
- Compra em transação com a linha do usuário travada; preço sempre do catálogo.
- CSP no HTML; pastas internas bloqueadas no `.htaccess`.

## Balanceamento

- `php dev/simular.php 400 bot`: taxa de vitória por arena (de 100% na arena 1 a cerca de 42% na arena 8).

## Pontos para revisão humana

- Testar `mail()`, a chave do Gemini e o `mod_rewrite` na hospedagem real.
- Rotas novas no React precisam de entrada em `MetaTags` se forem públicas (para ter título e OG próprios).
- Balanceamento em `MVC/Model/Engine/arenas.class.php`; confira com `dev/simular.php`.
