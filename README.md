# Mãos à Obra - APP

Projeto acadêmico em **PHP**, **MySQL**, **jQuery (AJAX/JSON)** e **Bootstrap**, integrado ao **Google Maps**, para conectar quem precisa de um serviço manual (pedreiro, eletricista, encanador…) a quem presta esse serviço, por proximidade.

Desenvolvido por [Luís Otávio](https://github.com/LuisSilvaDEV01) — trabalho final de PROGRAMAÇÃO II.

> **Projeto acadêmico.** Não é um produto em produção: o pagamento online não existe de verdade (só o cadastro do cartão) e os dados de exemplo são fictícios.

> *O profissional certo, na hora em que a obra pede.*

## Sobre o projeto

Hoje é difícil encontrar mão de obra qualificada para serviços manuais: a pessoa depende de indicação, não sabe quem está por perto e não tem como conferir quem vai entrar na sua casa. Do outro lado, o profissional precisa de um jeito simples de ser encontrado.

O **Mãos à Obra** é um marketplace nos moldes do iFood/Uber, mas para serviços gerais e construção. Existem dois tipos de conta:

- **Contratante** — procura profissionais perto de si, filtra por ofício e acompanha os pedidos.
- **Prestador** ("um Mãos à Obra") — aparece no mapa para quem está por perto e acompanha os serviços prestados.

A confiança vem de validações reais no cadastro: documento em PDF do prestador, celular e e-mail conferidos, senha forte e endereço validado de verdade (CEP + mapa).

## Funcionalidades

**Visitante**
- Home com chamada para "Quero Contratar" ou "Quero Ser um Mãos à Obra"
- Cadastro em etapas (Dados → Documento, só para prestador → Localização), enviado por uma única requisição AJAX
- Validação no navegador **e** no servidor: senha (8+ caracteres, maiúscula, minúscula e especial), e-mail com domínio existente, celular com DDD válido, e-mail e celular únicos
- Documento do prestador em PDF (até 5 MB, conferido por tipo e assinatura do arquivo)
- Localização digitada (CEP preenche o endereço pelo ViaCEP) **ou** "Usar minha localização" (GPS do navegador)
- Depois do cadastro a pessoa já entra logada e vai para a Home

**Área logada** (toda página tem **duas versões**: Contratante e Prestador)
- **Home** — mapa do Google Maps com pins de quem está por perto, lista de proximidade, filtro de distância (5 a 100 km) e de ofício, atalhos e últimos serviços
- **Perfil** — editar nome, celular e endereço; o prestador também edita ofício e "sobre mim"
- **Histórico** — serviços contratados (Contratante) ou prestados (Prestador)
- **Pagamentos / Cartões** — cadastrar, listar, definir principal e remover cartões de crédito ou débito (até 5)
- Login com freio de tentativas, logout por `POST` com token CSRF e tema claro/escuro

**Privacidade**
- Na busca por proximidade os nomes saem abreviados ("Carlos B."), a distância é arredondada e os pins são aproximados em uma grade de cerca de 330 m
- O centro da busca é sempre o endereço de quem pergunta, nunca um ponto enviado pelo navegador
- E-mail, celular e endereço exato de outras pessoas nunca são expostos
- Do cartão só são guardados bandeira, 4 últimos dígitos, titular e validade — **nunca** o número completo nem o CVV

## Requisitos do trabalho

| Requisito | Como foi atendido |
|-----------|-------------------|
| Banco de dados estruturado | MySQL com 7 tabelas, chaves estrangeiras e índices (`database/schema.sql`) |
| AJAX / jQuery / JSON | Cadastro, login, perfil, cartões e busca por proximidade respondem JSON via jQuery |
| Bootstrap | Bootstrap 5.3 + tokens próprios em `public/assets/css/app.css` |
| PHP orientado a objetos | Classes em `src/` (Core, Models, Controllers, Services), PDO com *prepared statements* |
| Login / logout | Sessão com cookie `httponly`, `SameSite` e regeneração de id ao entrar |
| CRUD | Perfil (ler/atualizar) e cartões (criar/listar/atualizar principal/remover) |
| Integração externa | Google Maps JavaScript API, ViaCEP e Nominatim/OpenStreetMap |

## Tecnologias

- PHP 8 (orientado a objetos, sem framework)
- MySQL e PDO
- HTML5, CSS3 e JavaScript
- jQuery 3.7 (AJAX/JSON)
- Bootstrap 5.3
- Google Maps JavaScript API
- ViaCEP e Nominatim (OpenStreetMap)
- Git e GitHub

## Como usar

Requisitos: **PHP 8+** (extensões `pdo_mysql`, `curl` e `fileinfo`) e **MySQL**. Foi desenvolvido com o Laragon no Windows.

1. Clone o repositório:

```bash
git clone https://github.com/LuisSilvaDEV01/Maos-a-Obra-APP.git
cd Maos-a-Obra-APP
```

2. Crie o banco e as tabelas (o script cria a base `maos_a_obra`):

```bash
mysql -u root < database/schema.sql
```

3. Ajuste o acesso ao banco, se necessário. O padrão é `127.0.0.1`, usuário `root` e sem senha; para mudar, use as variáveis de ambiente `MAO_DB_HOST`, `MAO_DB_PORT`, `MAO_DB_NAME`, `MAO_DB_USER` e `MAO_DB_PASS`.

4. Configure a chave do Google Maps. Copie o arquivo de exemplo e cole a sua chave:

```bash
cp config/config.local.example.php config/config.local.php
```

> A chave é criada no Google Cloud Console, com a **Maps JavaScript API** ativada. O arquivo `config/config.local.php` fica fora do Git. Sem chave, a Home mostra um aviso no lugar do mapa e a lista de proximidade continua funcionando. A chave também pode vir da variável `MAO_GOOGLE_MAPS_KEY`.

5. Suba o servidor embutido do PHP:

```bash
php -S localhost:8000 -t public
```

6. Acesse `http://localhost:8000`.

**Dados de demonstração (opcional)** — cria contratantes, prestadores e serviços em Montes Claros/MG (concentrados no bairro Carmelo e arredores):

```bash
php database/seeds/demo.php            # cria as contas
php database/seeds/demo.php --limpar   # apaga tudo que o script criou
```

**Contas de demonstração** — todas usam a senha `Demo@1234`:

| Tipo | Login (e-mail) | Nome | Ofício | Bairro |
|------|----------------|------|--------|--------|
| Contratante | `cliente@demo.maosaobra.test` | Ana Paula Ribeiro | — | Vila Real |
| Contratante | `cliente2@demo.maosaobra.test` | Marcos Vinícius Teixeira | — | Carmelo |
| Contratante | `cliente3@demo.maosaobra.test` | Juliana Alves | — | Santa Laura |
| Contratante | `cliente4@demo.maosaobra.test` | Roberto Figueiredo | — | Centro |
| Prestador | `pedreiro@demo.maosaobra.test` | Carlos Eduardo Pereira | Pedreiro | Santa Laura |
| Prestador | `eletricista@demo.maosaobra.test` | Wanderson Lima | Eletricista | Carmelo |
| Prestador | `encanadora@demo.maosaobra.test` | Rita de Cássia Barbosa | Encanador | Monte Carmelo |
| Prestador | `pintor@demo.maosaobra.test` | Edmilson Gomes | Pintor | Guarujá |
| Prestador | `marceneiro@demo.maosaobra.test` | Sebastião Rocha | Marceneiro | Esplanada do Aeroporto |
| Prestador | `gesseiro@demo.maosaobra.test` | Fabrício Mendes | Gesseiro | Carmelo |
| Prestador | `serralheiro@demo.maosaobra.test` | Adriano Cardoso | Serralheiro | Ipiranga |
| Prestador | `diarista@demo.maosaobra.test` | Luciana Prado | Diarista | Esplanada do Aeroporto |
| Prestador | `telhadista@demo.maosaobra.test` | Josué Antunes | Telhadista | Guarujá |
| Prestador | `pedreiro2@demo.maosaobra.test` | Paulo Henrique Souza | Pedreiro | Vila Real |
| Prestador | `azulejista@demo.maosaobra.test` | Cláudia Neves | Azulejista | Monte Alegre |
| Prestador | `jardineiro@demo.maosaobra.test` | Anderson Souto | Jardineiro | Centro |
| Prestador | `eletricista2@demo.maosaobra.test` | Gilmar Santos | Eletricista | Centro |

## Estrutura do projeto

```
├── public/                    # Raiz do servidor web
│   ├── index.php              # Home do visitante
│   ├── cadastro.php, login.php, logout.php
│   ├── home.php, perfil.php, historico.php, pagamentos.php
│   ├── api/                   # Endpoints que respondem JSON
│   └── assets/                # CSS, JS (um arquivo por página) e imagens
├── views/
│   ├── cliente/               # Versão Contratante das páginas logadas
│   ├── prestador/             # Versão Prestador das páginas logadas
│   └── partials/              # Peças repetidas (nav, mapa, endereço, cartões…)
├── src/
│   ├── Core/                  # Sessão, Auth, CSRF, Config, Database, Resposta…
│   ├── Models/                # Usuario, Categoria, Servico, Cartao, Proximidade
│   ├── Controllers/           # Cadastro, Auth, Perfil, Cartao, Proximidade…
│   └── Services/              # ViaCEP, Nominatim, validação de endereço, documentos
├── config/                    # config.php e exemplo de config.local.php
├── database/                  # schema.sql, migrações e seed de demonstração
├── storage/                   # Uploads privados (fora de public/, não versionado)
├── assets/brand/              # Folha original da logo
└── README.md
```

## Observações

- Projeto com fins acadêmicos, feito individualmente para a disciplina de Programação II
- O **pagamento online não é real**: não há gateway; só o cadastro do cartão (`cartoes.token_gateway` está reservado para quando houver)
- O conteúdo do documento do prestador **não é analisado** — só o tipo e o tamanho do arquivo; ele fica com status `pendente` em `storage/documentos/`, fora de `public/`
- O ViaCEP e o Nominatim não exigem chave; o Nominatim limita a 1 requisição por segundo
- A Home de cada tipo de conta ainda é um **esboço**; "Novos pedidos" e a contratação de serviços de fato ainda não foram implementados
- Os dados de exemplo (`demo.php`) são fictícios

## Autor

**Luís Otávio de Souza e Silva**  
GitHub: [LuisSilvaDEV01](https://github.com/LuisSilvaDEV01)

Curso de Sistemas de Informação - Universidade Estadual de Montes Claros
