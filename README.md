# Confere Muriaé

[![Tests](https://github.com/GuilhermeRisson/confere-muriae/actions/workflows/tests.yml/badge.svg)](https://github.com/GuilhermeRisson/confere-muriae/actions/workflows/tests.yml)

Plataforma para o cidadão conferir, **antes de fazer um Pix**, se um telefone, chave Pix ou perfil de Instagram/TikTok pertence de verdade a um vendedor verificado da cidade.

Nasceu de um problema real em Muriaé (MG): golpistas copiam os vídeos e fotos que lojas e vendedores postam nas redes e usam o conteúdo para pedir Pix de compradores. O golpista consegue copiar o vídeo, o nome e as fotos, mas não consegue colocar o Pix dele na base oficial.

**Stack:** Laravel 13 · PHP 8.3 · Filament 5 · SQLite (dev) / MySQL (produção) · Blade · PHPUnit

![Página inicial com a consulta](docs/prints/inicio.png)

| Resultado da consulta | Perfil oficial do vendedor |
| --- | --- |
| ![Resultado de uma consulta: vendedor verificado, canal novo](docs/prints/resultado.png) | ![Perfil público com os canais oficiais mascarados](docs/prints/perfil.png) |

| O que cada resposta quer dizer | Painel de análise (2FA obrigatório) |
| --- | --- |
| ![Legenda das respostas da consulta](docs/prints/respostas.png) | ![Painel do analista com o resumo dos cadastros](docs/prints/painel.png) |

## Como funciona

```
cidadão cola "(32) 99999-1234"
        │
        ▼
 normaliza ──► +5532999991234 ──► impressão HMAC ──► procura em `canais`
        │
        ▼
 oficial · canal novo · @ parecido · não consta · suspenso
```

- **Consulta pública** (`POST /confere`): aceita telefone em qualquer formato, chave Pix (CPF, CNPJ, e-mail, telefone, aleatória) ou @/link de perfil.
- **Perfil oficial** (`/vendedor/{slug}`): nome, nível do selo, data da verificação e canais mascarados.
- **Busca por nome** (`/buscar?nome=`): só vendedores verificados.

## Decisões de segurança

**Conferir sem listar.** Telefones, chaves Pix e documentos não são guardados em texto. Cada valor é normalizado e vira uma impressão HMAC-SHA256 com um segredo fora do banco (`App\Support\Impressao`). A consulta só responde "bate ou não bate", e uma cópia do banco não revela as chaves Pix. Com um SHA-256 sem segredo, daria para testar todos os celulares do Brasil em minutos.

**Normalizar antes de comparar.** `(32) 9999-1234`, `+55 32 99999-1234` e `032999991234` são o mesmo número. Sem normalização a consulta erraria justamente no caso que importa.

**Detecção de homóglifos.** `@fulan0veiculos`, `@fulano.veiculos` e `@fulanovelculos` imitam `@fulanoveiculos`. O sistema compara um "esqueleto" do @ (sem pontos, com 0→o, 1/i→l, rn→m) e a distância de edição, e responde apontando o perfil verdadeiro.

**CNPJ alfanumérico.** A validação já aceita o formato que a Receita emite desde julho de 2026 (`12.ABC.345/01DE-35`).

**"Não consta" não é "é golpe".** Um vendedor honesto pode não estar cadastrado. A resposta orienta a não pagar antes de confirmar, sem acusar ninguém.

**Documentos de verificação cifrados em envelope.** Fotos de documento e selfie são cifradas com AES-256-GCM antes de tocar o disco, cada arquivo com uma chave aleatória própria. Essa chave fica no banco cifrada por uma chave mestra que só existe no `.env` do servidor (`App\Support\Cofre\Cofre`). O id do documento entra como dado autenticado (AAD), então um arquivo trocado de lugar no disco não abre. Os arquivos ficam no disco privado com nome aleatório, toda abertura exige motivo e vai para um registro de auditoria que não aceita alteração, e tudo é apagado no fim da análise ou em 30 dias. Ao apagar, a chave do arquivo é destruída (crypto-shredding), então nem um backup antigo do disco abre. A chave mestra pode ser trocada sem recifrar os arquivos (`php artisan documentos:rotacionar-chave`).

**Painel de análise com 2FA obrigatório.** O painel (`/painel`, Filament) só aceita usuários com papel `analista`, que só nascem pelo comando `confere:criar-analista`, nunca pelo site. No primeiro acesso o analista é obrigado a configurar um app autenticador, e o segredo do 2FA fica cifrado no banco. Para ver um documento, o analista escolhe o motivo e recebe um link assinado que vale 5 minutos e só funciona para ele. O arquivo é decifrado na memória e entregue com `Cache-Control: no-store`. Aprovar ou recusar apaga os documentos na hora.

**Canal só conta depois de verificado**, vendedor em análise não aparece, canal recém-adicionado é sinalizado (proteção contra conta invadida) e a rota pública tem limite de 10 consultas por minuto por IP.

## Como rodar

```bash
composer install
cp .env.example .env
php artisan key:generate
php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"   # cole em CONFERE_SEGREDO no .env
touch database/database.sqlite
php artisan migrate --seed
php artisan confere:criar-analista voce@exemplo.com   # pede a senha
php artisan serve
```

- Site e consulta: http://localhost:8000
- Cadastro de vendedor: http://localhost:8000/criar-conta
- Painel de análise: http://localhost:8000/painel (pede para configurar o 2FA no primeiro acesso)

Abra http://localhost:8000 e teste com os dados de demonstração:

| Digite | Resultado |
| --- | --- |
| `(32) 99999-1234` | oficial |
| `11.222.333/0001-81` | oficial (Pix CNPJ) |
| `@fulano.veiculos` | perfil parecido, aponta o oficial |
| `(32) 91111-2222` | não consta |
| `(32) 98888-7777` | vendedor suspenso |

## Testes

```bash
php artisan test
```

## Próximos passos

- Confirmação de e-mail e recuperação de senha do vendedor
- Verificação de canal: código por SMS/WhatsApp, código na bio, Pix de R$ 0,01
- Consulta pelo WhatsApp
- Aviso aos canais antigos quando um canal novo é adicionado
