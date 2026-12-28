# Viagens COINPEL

Sistema web para gerenciar as viagens de turismo de uma empresa fictícia: viagens, pacotes, veículos, motoristas, clientes, contratos e os administradores que usam o sistema. Também tem uma API que lista as viagens em JSON.

Foi desenvolvido como teste prático para a COINPEL (Companhia de Informática de Pelotas), seguindo o design do Figma fornecido.

- **Sistema no ar:** https://coinpel.lambrecht.com.br
- **Vídeo de apresentação:** https://drive.google.com/file/d/14acb6o6vASbe9oQ9k58mr3PTOeo2LPYl/view

| Login | Viagens |
| ----- | ------- |
| ![Tela de login](docs/screens/04-login/login.png) | ![Lista de viagens](docs/screens/08-trips/list.png) |
| **Página da viagem** | **No celular** |
| ![Página da viagem](docs/screens/08-trips/form.png) | ![Lista, sino e página da viagem no celular](docs/screens/08-trips/mobile.png) |

**Neste arquivo:** [Tecnologias](#tecnologias) · [Como executar](#como-executar) · [Primeiro acesso](#primeiro-acesso) · [API](#api) · [Requisitos do teste](#requisitos-do-teste) · [Estrutura](#estrutura) · [Banco de dados](#banco-de-dados) · [Decisões](#decisões) · [Testes](#testes) · [Publicar em um servidor](#publicar-em-um-servidor) · [Problemas comuns](#problemas-comuns)

## Tecnologias

| Tecnologia | Para que serve |
| ---------- | -------------- |
| PHP 8.2 ou mais novo | Linguagem do servidor |
| Laravel 12 | Framework, em modo monolítico, com telas em Blade |
| Laravel Sanctum 4 | Tokens de acesso da API |
| PostgreSQL 17 | Banco de dados, em um container do Docker |
| Tailwind CSS 4 | Estilo das telas |
| Alpine.js 3 | Menus, gavetas e máscaras dos campos |
| [ViaCEP](https://viacep.com.br) | Busca o endereço pelo CEP. É gratuito e não pede cadastro nem chave |
| Vite 7 | Build do CSS e do JavaScript |
| PHPUnit 11 e Laravel Pint | Testes e estilo do código |
| GitHub Actions | Roda testes, estilo e build em cada pull request |

## Como executar

### O que precisa estar instalado

- **PHP 8.2 ou mais novo**, com as extensões `pdo_pgsql` e `curl` ativas
- **Composer 2**
- **Node.js** 20.19 ou mais novo da linha 20, ou 22.12 em diante
- **Docker**, aberto antes de começar

### Instalação

Os comandos são os mesmos no Linux, no Mac e no PowerShell do Windows.

```bash
git clone https://github.com/GuilhermeLambrecht/viagens-coinpel.git
cd viagens-coinpel
cp .env.example .env
docker compose up -d --wait
composer setup
```

O `docker compose` sobe o banco de dados. O `composer setup` instala as dependências, cria as tabelas e o primeiro administrador e gera o CSS e o JavaScript.

### Dados de exemplo (opcional)

O sistema começa com as listas vazias. Este comando cadastra 6 clientes, 5 veículos, 5 motoristas, 19 viagens, 5 pacotes, 13 contratos e 9 custos fictícios, com pagamentos recebidos, a vencer e um atrasado, e dois clientes a reembolsar:

```bash
php artisan db:seed --class=DemoSeeder
```

As datas são calculadas a partir do dia em que ele roda. Em janeiro, boa parte das viagens fica no ano anterior, e para ver essas nas **Estatísticas** é só trocar o ano no filtro.

Ele só funciona enquanto não houver nenhum cliente, veículo, motorista ou viagem.

### Abrir o sistema

```bash
php artisan serve
```

O sistema abre em http://localhost:8000. Para parar o banco, `docker compose down`.

## Primeiro acesso

| E-mail | Senha provisória |
| ------ | ---------------- |
| `admin@example.com` | `provisoria123` |

Ao entrar, o sistema pede uma nova senha, com pelo menos 8 caracteres, uma letra e um número. Nenhuma outra tela abre antes da troca. Estes dados vêm das linhas `ADMIN_*` do `.env` e podem ser mudados antes do `composer setup`.

Os outros administradores são cadastrados pelo próprio sistema, clicando no nome no canto superior direito e em **Usuários**.

## API

| Endereço | O que faz |
| -------- | --------- |
| `POST /api/login` | Recebe `email` e `password` e devolve um token que vale por 24 horas |
| `GET /api/trips` | Recebe o token e devolve todas as viagens |

> **Antes de usar a API, entre no site e troque a senha provisória.** Até lá, ela responde com o erro 403.

**No PowerShell:**

```powershell
$login = Invoke-RestMethod http://localhost:8000/api/login -Method Post -Body @{ email = 'admin@example.com'; password = 'SUA_SENHA' }
$trips = Invoke-RestMethod http://localhost:8000/api/trips -Headers @{ Authorization = "Bearer $($login.token)" }
$trips.data | ConvertTo-Json -Depth 5
```

**No Linux ou no Mac:**

```bash
curl http://localhost:8000/api/login -d 'email=admin@example.com' -d 'password=SUA_SENHA'
curl http://localhost:8000/api/trips -H 'Authorization: Bearer TOKEN'
```

**Resposta de `GET /api/trips`:**

```json
{
  "data": [
    {
      "id": 8,
      "name": "ChocoFest",
      "status": "in_progress",
      "status_label": "Em andamento",
      "rule": "tourism",
      "rule_label": "Turismo",
      "origin": "Pelotas",
      "destination": "Gramado",
      "departure_at": "2026-12-28T15:00:00-03:00",
      "arrival_at": "2026-12-28T22:00:00-03:00",
      "ticket_price": "40.00",
      "vehicle": { "prefix": 202, "plate": "IVS-2622", "type": "Ônibus Rodoviário", "capacity": 46 },
      "driver": { "name": "Carlos Vinícius" }
    }
  ]
}
```

Os erros também vêm em JSON, com o motivo no campo `message`:

| Código | Quando |
| ------ | ------ |
| 401 | Token ausente, errado ou vencido |
| 403 | Usuário bloqueado ou com a senha provisória |
| 404 e 405 | Endereço que não existe, ou que não aceita o método usado |
| 422 | E-mail ou senha errados, ou campo vazio |
| 429 | Muitas tentativas erradas em 1 minuto no mesmo IP: 5 com o mesmo e-mail ou 20 no total |

## Requisitos do teste

| Requisito | Onde está |
| --------- | --------- |
| **RF01** Gerenciar viagens | Menu **Viagens**, com todos os campos do design e o horário de chegada. O menu "..." de cada viagem mostra os passageiros, os custos e o lucro |
| **RF02** Gerenciar veículos | Menu **Veículos** |
| **RF03** Gerenciar motoristas | Menu **Motoristas** |
| **RF04** Gerenciar administradores | Clique no nome, no canto superior direito, e em **Usuários** |
| **RF05** Autenticação | Tela de login. Sem entrar, nenhuma página abre |
| **RF06** Nova senha no primeiro acesso | Janela obrigatória depois do login com a senha provisória |
| **RF07** Ver todos os módulos | Todos aparecem no menu. **Clientes** cadastra quem viaja, **Pacotes** monta ofertas com itens inclusos, **Contratos** registra o que cada cliente comprou, como ele paga, quem vendeu e o que é devolvido em um cancelamento, com um comprovante para imprimir, e **Estatísticas** resume as viagens e o lucro de cada ano |
| **RNF01** Senhas criptografadas | O banco guarda só o hash da senha, feito com bcrypt |
| **RNF02** Laravel 12 monolítico | Telas, regras e API no mesmo projeto |
| **RNF03** API REST com a lista de viagens | `GET /api/trips` |
| **RNF05** PostgreSQL | `compose.yaml` |
| **RNF06** Tailwind | `resources/css/app.css`, com as cores e fontes do Figma |
| **RNF07** Responsivo | No celular, as tabelas viram cartões, e o menu abre por um botão |

O documento do teste não tem RNF04.

## Estrutura

O projeto segue o MVC do Laravel. O código está em inglês, e os comentários, em português.

```
app/
├── Enums/              Status, regra, tipo de veículo e outras listas fixas
├── Http/
│   ├── Controllers/    Um por módulo. Os da API ficam em Api/
│   ├── Middleware/     Usuário bloqueado, senha provisória, uma gravação por vez, formulário vencido ou desatualizado e texto inválido
│   ├── Requests/       Validação e mensagens de cada formulário
│   └── Resources/      Formato da viagem na API
├── Models/             Usuário, veículo, motorista, cliente, viagem, pacote, contrato, pagamento, reembolso, custo e log de atividade
├── Policies/           Quem pode bloquear, deletar e usar a API
├── Rules/              Confere CPF e telefone
└── Services/           Regras da venda, dos pagamentos e da CNH, contas da viagem e do comprovante, veículo e motorista livres para a viagem, limite de senhas erradas e busca do CEP
database/
├── migrations/         Tabelas
└── seeders/            Primeiro administrador e dados de exemplo
resources/
├── css/app.css         Cores, fontes e sombras do Figma
└── views/components/   Peças usadas em todas as telas
routes/
├── web.php             Endereços do site
└── api.php             Endereços da API
tests/Feature/          Testes por módulo
```

## Banco de dados

Cada viagem usa um veículo e um motorista. Ela é vendida por passagem avulsa ou por pacote, e cada venda é um contrato de um cliente, feito por um usuário e pago em uma ou mais vezes. Se ele for cancelado, o que o cliente pagou é devolvido em um reembolso. O que a agência gasta com a viagem fica nos custos dela.

```mermaid
erDiagram
    vehicles ||--o{ trips : "faz"
    drivers ||--o{ trips : "dirige"
    trips ||--o{ packages : "tem"
    trips ||--o{ contracts : "é vendida em"
    trips ||--o{ trip_costs : "custa"
    packages |o--o{ contracts : "é vendido em"
    clients ||--o{ contracts : "compra"
    users |o--o{ contracts : "vende"
    contracts ||--o{ payments : "é pago em"
    users |o--o{ payments : "recebe"
    contracts ||--o| refunds : "é devolvido em"
    users ||--o{ refunds : "devolve"
    users ||--o{ trip_costs : "cadastra"
    users ||--o{ personal_access_tokens : "usa a API com"

    vehicles {
        bigint id PK
        integer prefix UK "prefixo"
        varchar name "nome de identificação"
        char plate UK "placa"
        varchar model "modelo"
        varchar chassis "chassi"
        smallint capacity "passageiros"
        varchar type "tipo de ônibus"
        varchar seat_type "bancada"
        smallint year "ano"
        jsonb amenities "comodidades"
    }

    drivers {
        bigint id PK
        varchar name "nome completo"
        date birth_date "nascimento"
        varchar registration_number UK "matrícula"
        char cpf UK
        varchar rg
        char zip_code "CEP"
        varchar street "logradouro"
        varchar street_number "número"
        varchar city "cidade"
        char state "estado"
        varchar email UK
        varchar phone "telefone"
        char license_number UK "CNH, opcional"
        varchar license_category "categoria, opcional"
        date license_expires_at "validade, opcional"
        varchar photo_path "foto, opcional"
    }

    trips {
        bigint id PK
        varchar name "nome da viagem"
        varchar status "em andamento, concluída ou cancelada"
        varchar rule "turismo ou faculdade"
        varchar origin "origem"
        varchar destination "destino"
        timestamp departure_at "saída"
        timestamp arrival_at "chegada"
        numeric ticket_price "passagem avulsa"
        bigint vehicle_id FK
        bigint driver_id FK
    }

    packages {
        bigint id PK
        varchar name "nome"
        bigint trip_id FK
        numeric price "valor"
        jsonb items "itens inclusos"
    }

    clients {
        bigint id PK
        varchar name "nome"
        char cpf UK
        varchar phone "telefone"
        varchar email "opcional"
        varchar city "cidade"
        char state "estado"
        date birth_date "nascimento, vazio nos mais antigos"
    }

    contracts {
        bigint id PK
        bigint client_id FK
        bigint trip_id FK
        bigint package_id FK "vazio na passagem avulsa"
        numeric price "o que o cliente paga, já com o desconto"
        varchar status "pendente, pago ou cancelado"
        bigint seller_id FK "quem vendeu, vazio nos mais antigos"
        numeric discount "desconto"
        numeric cancellation_fee "multa de quem desistiu"
    }

    payments {
        bigint id PK
        bigint contract_id FK
        numeric amount "valor"
        date due_date "vencimento"
        timestamp received_at "quando foi recebido, vazio se falta receber"
        varchar method "pix, cartão ou dinheiro, vazio se falta receber"
        bigint receiver_id FK "quem recebeu, vazio se falta receber"
    }

    refunds {
        bigint id PK
        bigint contract_id FK "só um por contrato"
        numeric amount "valor devolvido"
        varchar method "pix, cartão ou dinheiro"
        bigint refunder_id FK "quem devolveu"
        boolean canceled_contract "se cancelou o contrato junto"
    }

    trip_costs {
        bigint id PK
        bigint trip_id FK
        varchar type "combustível, pedágio, hospedagem, motorista ou outros"
        varchar description "opcional, menos em outros"
        numeric amount "valor"
        bigint creator_id FK "quem cadastrou"
    }

    users {
        bigint id PK
        varchar name "nome"
        varchar email UK
        varchar password "só o hash"
        boolean must_change_password "senha provisória"
        timestamp blocked_at "bloqueio, opcional"
    }

    personal_access_tokens {
        bigint id PK
        bigint tokenable_id "usuário"
        varchar token UK "só o hash"
        timestamp expires_at "vence em 24 horas"
    }

    activities {
        bigint id PK
        bigint user_id "quem fez, vazio se não identificado"
        varchar user_name "nome no momento"
        varchar action "cadastro, edição, entrada e outras"
        varchar module "parte do sistema"
        bigint record_id "registro, vazio no acesso"
        text description "o que fez"
        text details "o que mudou, opcional"
        varchar ip_address "IP, opcional"
        timestamp created_at "quando"
    }
```

- **PK** identifica o registro, **FK** aponta para outra tabela, e **UK** não se repete.
- **O banco também protege os dados:** ele não apaga um registro que outra tabela usa, um cliente não tem dois contratos ativos na mesma viagem, e um contrato não é reembolsado duas vezes.
- **O log de atividade (`activities`) não se liga a nenhuma tabela,** para continuar completo mesmo depois que um usuário ou um cadastro é deletado.
- **Ficaram fora do desenho** as datas de criação e alteração, os campos que só o Laravel usa e as tabelas de apoio dele, como sessões e cache.

## Decisões

- **Horário de chegada:** o teste pede, mas o design não tem o campo. Data e horário de chegada ficam no fim de "Informações da viagem", porque há viagens que chegam no dia seguinte.
- **O que já foi usado não pode ser deletado,** para não perder o histórico: veículo ou motorista com viagem, viagem com pacote ou custo, e cliente, viagem, pacote ou usuário com contrato. O usuário que já vendeu, recebeu um pagamento, fez um reembolso ou cadastrou um custo pode ser bloqueado. O sistema avisa o motivo, e o banco também impede.
- **O mesmo veículo ou motorista não fica em duas viagens ao mesmo tempo.** Só uma viagem cancelada libera os dois, e uma pode sair no minuto em que a outra chega.
- **A CNH do motorista precisa servir para a viagem:** valer até o dia da chegada e ter a categoria do veículo. Com mais de 8 passageiros, o Código de Trânsito exige D ou E ([artigo 143](https://www.ctbdigital.com.br/artigo/art143)), que só podem ser tiradas a partir dos 21 anos ([artigo 145](https://www.ctbdigital.com.br/artigo/art145)). Até 8, só a de moto não serve.
- **Enquanto a viagem não chega, a CNH que ela exige fica protegida.** O motorista não pode perder, rebaixar nem encurtar essa CNH, e o veículo não passa de 8 lugares se quem vai dirigir não tem D ou E.
- **Uma viagem só pode ser concluída depois da saída.** Assim, nenhuma viagem que ainda tem passageiros para embarcar escapa do limite de lugares. O sino mostra as que já chegaram e falta concluir. Depois da chegada, uma viagem concluída ou cancelada não volta para "Em andamento".
- **Uma viagem dura no máximo 90 dias, e não pode ser marcada em andamento com a chegada no passado.** São limites contra data digitada errada: um ano a mais na chegada deixaria o veículo e o motorista ocupados até lá. A duração aparece embaixo da data de chegada.
- **Remarcar, cancelar ou reabrir uma viagem já vendida pede uma confirmação,** que mostra quantas pessoas compraram e, ao cancelar, quanto já foi pago. Tudo isso é permitido, porque imprevistos acontecem, mas alguém precisa avisar os clientes. Mudar a rota pede a mesma confirmação.
- **Quando duas pessoas salvam ao mesmo tempo, a segunda espera a primeira terminar** e é conferida com os dados já atualizados. Sem isso, as duas venderiam o último lugar ou usariam o mesmo veículo. A trava é do PostgreSQL e se abre sozinha no fim, mesmo se der erro. Se o servidor falhar no meio, nada fica salvo pela metade.
- **Quem salva uma página aberta há tempo não desfaz o que outra pessoa mudou.** Se o cadastro mudou depois que a página abriu, nada é salvo, e ela volta com os dados atuais e um aviso.
- **As Estatísticas contam a viagem pela data de saída.** As canceladas ficam fora dos gráficos, porque não aconteceram, mas o dinheiro delas entra nas contas do ano. O design não tem esta tela, então ela usa as cores e as peças das outras.
- **O cadastro de clientes pede só o que o sistema usa,** porque são dados pessoais. O e-mail é opcional e pode se repetir, já que uma família pode usar o mesmo. A data de nascimento serve para apontar quem é menor de idade. O design não tem esta tela, então ela segue a de Veículos.
- **O pacote é outra forma de vender a mesma viagem.** O design chama o preço da viagem de "passagem avulsa". O pacote soma itens, como hospedagem e ingressos, por um valor fechado. Só dá para criar pacote de uma viagem em andamento que ainda não saiu. O design não tem esta tela, então ela também segue a de Veículos.
- **O contrato registra a venda de uma viagem a um cliente,** por passagem avulsa ou por pacote. Cada um vale por uma pessoa e guarda o valor do dia da venda, mesmo que o preço mude depois. Se o valor, o horário, a rota ou os itens mudarem durante a venda, o sistema avisa antes de salvar. Feita a venda, só dá para receber os pagamentos, cancelar e devolver o dinheiro, e o cancelamento é definitivo: o lugar já pode ter sido vendido, então quem muda de ideia compra de novo. Em pacote já vendido, só mudam o nome e o valor. O design não tem esta tela, então ela também segue a de Veículos.
- **O contrato guarda quem fez a venda:** é quem estava no sistema na hora, sem campo para preencher e sem troca depois. Aparece ao abrir o contrato e no filtro **Vendido por**. A busca não procura por esse nome, porque a lista não o mostra: "ana" traria as vendas da Ana junto com as compras da cliente Ana. Ao abrir um contrato de antes dessa regra, aparece "Não informado".
- **O cliente paga de uma vez ou em até 12 parcelas,** uma por mês, com desconto e entrada opcionais. A data de cada parcela pode mudar, mas a última vence até o dia da saída, para ninguém viajar devendo. As contas são em centavos, então a soma sempre bate com o contrato: R$ 100,00 em três vezes são 33,34, 33,33 e 33,33.
- **Ninguém marca um contrato como pago.** Cada pagamento é recebido com a forma (Pix, cartão ou dinheiro), e o sistema guarda o dia e quem recebeu. Quando não falta nenhum, o contrato fica "Pago" sozinho. Um recebimento marcado por engano pode ser desfeito, e o log guarda as duas ações.
- **Quem passou do vencimento aparece como "Atrasado"** na lista de contratos, que tem um filtro para isso, e nos passageiros da viagem. Se a viagem passar a sair antes, o que venceria depois passa a vencer no dia da saída. O sistema diz quantos pagamentos mudam antes de salvar.
- **O comprovante mostra ao cliente o que ele comprou, o que já pagou e o que falta.** Abre em **Ver comprovante**, no menu "..." do contrato ou ao editar, e o próprio navegador imprime ou salva em PDF. Tem o CPF, para dizer quem pagou, e não tem os dados da agência, que o sistema não guarda. Depois de um cancelamento, não cobra nada: mostra a multa e o que foi ou será devolvido. Não é documento fiscal. O design não tem esta tela, então ela segue a lista de embarque.
- **Contrato com pagamento recebido não pode ser deletado,** porque registra um dinheiro que entrou, nem o cancelado, que conta uma venda desfeita. Os outros podem, porque podem ser um engano.
- **Quem desiste pode pagar uma multa, e o resto é devolvido.** Ao cancelar um contrato com algum pagamento, o sistema pede a multa, que é opcional e vai até o valor já pago, e mostra quanto devolver. A regra da multa é da agência, então ela é digitada, e não calculada. Um erro nela pode ser corrigido até o reembolso.
- **Se a agência cancela a viagem, quem ia viajar recebe tudo de volta,** sem multa. Quem já tinha desistido continua com a multa combinada, que a agência pode mudar.
- **O reembolso registra que o dinheiro voltou.** Quem tem algo a receber aparece como "A reembolsar" na lista de contratos, que tem um filtro para isso, e nos passageiros da viagem cancelada. O valor é sempre o total que falta, e o sistema guarda a forma, o dia e quem devolveu. Ele não faz o Pix nem o estorno do cartão.
- **Quem já recebeu o dinheiro sai da viagem.** O contrato é cancelado junto com o reembolso, então, se a viagem for reaberta, o cliente não volta. Um reembolso marcado por engano pode ser desfeito. Se a viagem continua cancelada, o contrato volta a valer, a não ser que ela tenha voltado a ser vendida nesse meio-tempo e o lugar já seja de outro contrato.
- **Contratos de antes dos pagamentos ganham um só, no valor todo.** O pago aparece como recebido na data da última mudança dele, sem a forma nem quem recebeu, e o pendente vence no dia da saída.
- **Uma viagem não vende mais lugares do que o veículo tem.** Contrato pendente ou pago ocupa um lugar, e o cancelado libera. Por isso, a viagem não troca para um veículo pequeno demais, e a capacidade do veículo não fica abaixo do que já foi vendido.
- **Cada viagem mostra quem vai nela.** Em **Ver passageiros**, no menu "..." da viagem, aparecem os lugares vendidos e livres, quanto já foi pago, quanto falta receber e os dados de cada passageiro. O contrato cancelado não entra. Se a viagem for cancelada, a tela mostra quem precisa ser avisado ou reembolsado, inclusive quem já tinha pago e desistido, com o total pago, as multas, o que já foi devolvido e o que falta. Editar o contrato ou o cadastro de um passageiro volta para esta tela. O design não tem esta tela, então ela usa as peças das outras.
- **A lista de embarque é feita para o papel,** com espaço para marcar quem embarcou. Ela vai na mão do motorista ou do guia, então não mostra valores nem quem está devendo. Não é o documento oficial da ANTT.
- **Cada viagem mostra se deu lucro.** Em **Custos e lucro**, no menu "..." da viagem, a agência cadastra o que gastou e vê o que recebeu, o que falta receber e o resultado. O recebido é só o que fica com ela: os pagamentos e as multas, sem o que já voltou ou ainda vai voltar para os clientes. Um prejuízo aparece com o sinal de menos, em vermelho. O design não tem esta tela, então ela usa as peças das outras.
- **Todo custo pode ser cadastrado, corrigido ou deletado a qualquer momento,** também depois da viagem ou se ela for cancelada, porque a conta do posto pode chegar depois e o hotel pode não devolver a reserva. O log guarda quem mudou o quê.
- **O lucro do ano conta cada viagem no mês em que ela sai,** e não no mês do pagamento, para o dinheiro ficar junto dos custos que ele pagou. Só entram os custos das viagens: aluguel, salários e outras contas da agência ficam fora.
- **Quem ainda não fez 18 anos no dia da saída aparece como "Menor de idade",** para a agência conferir se a pessoa precisa de autorização para viajar. Clientes de antes da data de nascimento aparecem como "Não informado" até a próxima edição, que exige a data. Eles ainda podem comprar.
- **A venda começa de onde a pessoa estiver.** O menu "..." de uma viagem ou de um cliente abre a venda com ele já escolhido. O cliente é achado enquanto se digita o nome ou o CPF, e quem não tem cadastro é cadastrado junto com a compra. Se a venda for recusada, o cliente novo também não é salvo.
- **Duplicar uma viagem ou criar a volta só preenche o cadastro.** Nada é salvo até enviar o formulário, com todas as regras de sempre. As datas ficam em branco, para ninguém salvar a antiga sem querer. Os pacotes não são copiados.
- **Viagens, pacotes e contratos começam pelas viagens que ainda não chegaram,** da mais próxima para a mais distante. As outras vêm depois, da mais nova para a mais antiga. O design não define uma ordem. A API continua listando da mais nova para a mais antiga.
- **A busca procura palavra por palavra,** sem diferenciar maiúsculas nem acentos. "ana martins" acha Ana Paula Martins, e "maria chocofest" acha o contrato da Maria nessa viagem. Com um filtro ligado, o botão **Filtrar** mostra uma bolinha, e a lista oferece **Limpar busca e filtros**.
- **O que foi digitado não se perde sem aviso.** Se algo mudou, o sistema pergunta antes de fechar a gaveta com Esc ou clicando fora, de abrir outro link, de voltar e de recarregar. No iPhone, voltar e recarregar não permitem a pergunta. Só **Cancelar** e o **X** saem direto. Se a página ficar parada por mais de duas horas, a sessão termina, mas os dados voltam ao formulário depois do login. Senha e foto não ficam guardadas e precisam ser informadas de novo.
- **Usuário bloqueado sai na hora:** na próxima página que abrir, ele volta para o login. Os tokens da API também param de funcionar.
- **Senhas erradas têm limite:** por minuto, em um mesmo IP, cinco com o mesmo e-mail e vinte no total, somando o site e a API. O segundo limite é mais alto porque os computadores de uma agência costumam usar a mesma internet. Se o sistema ficar atrás de um proxy, ele precisa ser informado em `TRUSTED_PROXIES`, no `.env`, senão todos parecem ter o mesmo IP.
- **Mudar o próprio e-mail ou a própria senha pede a senha atual.** Assim, quem encontra o computador aberto não toma a conta. A senha nova precisa de letra e número.
- **O navegador não guarda as páginas do sistema.** Depois de sair, o botão "voltar" abre o login, e não a última lista, que pode ter CPFs.
- **Ninguém bloqueia nem deleta a própria conta,** então sempre sobra um administrador ativo.
- **O log de atividade mostra quem fez o quê, e quando.** Ele registra o que é cadastrado, editado e deletado, os bloqueios, as entradas, as saídas e as tentativas de login recusadas. Do que foi deletado, guarda também o que havia no registro. Fica no menu do nome, em **Atividades**, com busca e filtros por pessoa, ação, módulo e período. O design não tem esta tela, então ela segue a de Usuários.
- **O log só pode ser lido e guarda o mínimo de dados pessoais:** os nomes, para dizer de quem é cada registro, o IP de quem fez e o e-mail digitado em um login recusado. Senha nunca aparece. De CPF, telefone, e-mail e endereço dos cadastros, ele diz só que mudaram. A mudança e o registro dela são salvos juntos: se um falhar, o outro também não vale.
- **O CEP preenche o endereço do motorista.** Rua, cidade e estado vêm do ViaCEP e continuam editáveis. Quem consulta é o servidor, e ele envia só o CEP. Um CEP que não existe é recusado, mas, se o serviço não responder em 3 segundos, o cadastro segue com o endereço digitado, sem esperar de novo ao salvar.
- **A foto do motorista fica fora da pasta pública,** porque é um dado pessoal. Só abre para quem entrou no sistema, e o navegador guarda uma cópia por até uma hora.
- **A API exige um token,** porque o resto do sistema é fechado. Do motorista, ela mostra só o nome.
- **Versão de celular:** o design só tem telas de computador, então a adaptação foi feita a partir dele.

Os detalhes de cada módulo, com prints e motivos, estão nos [pull requests](https://github.com/GuilhermeLambrecht/viagens-coinpel/pulls?q=is%3Apr+is%3Amerged).

### Fluxo de trabalho

A `main` é a produção e a `homolog` é a homologação. Cada funcionalidade tem a própria branch e entra na `homolog` por pull request. As regras estão em [CONTRIBUTING.md](CONTRIBUTING.md).

## Testes

```bash
php artisan test
```

Os testes usam o PostgreSQL do Docker, em um banco separado, e não mexem nos dados do sistema. Os que enviam foto também precisam da extensão `gd`. Para conferir o estilo do código, `php vendor/bin/pint --test`.

## Publicar em um servidor

O servidor só precisa do Docker e de um proxy com HTTPS, como o Nginx ou o Caddy, apontado para `127.0.0.1:8080`.

```bash
git clone https://github.com/GuilhermeLambrecht/viagens-coinpel.git
cd viagens-coinpel
cp .env.production.example .env
```

Preencher no `.env` o endereço do site, a chave, a senha do banco e o primeiro administrador. O próprio arquivo diz como criar a chave e a senha. Depois:

```bash
docker compose up -d --build --wait
docker compose exec app php artisan db:seed --force
```

O primeiro comando sobe o sistema e cria as tabelas. O segundo cria o administrador, só na primeira vez. Os dados de exemplo são opcionais: `docker compose exec app php artisan db:seed --class=DemoSeeder --force`.

Para atualizar, `git pull` e `docker compose up -d --build --wait`. Os cadastros e as fotos ficam em volumes do Docker e continuam lá.

## Problemas comuns

| O que aparece | Como resolver |
| ------------- | ------------- |
| `requires PHP extension` ou `could not find driver` | Ativar no `php.ini` a extensão que falta, `pdo_pgsql` ou `curl` |
| A porta 5432 já está em uso | Trocar `DB_PORT` no `.env`, por exemplo para `5433`, e rodar `docker compose up -d --wait` de novo |
| A porta 8000 já está em uso | `php artisan serve --port=8001` |
| `npm` bloqueado no PowerShell | Usar `npm.cmd` no lugar de `npm` |
| `Vite manifest not found` | `npm run build` |
