# Fluxo de trabalho

## Branches

| Branch | Papel | Recebe |
| ------ | ----- | ------ |
| `main` | Produção: só o que já foi validado | PR da `homolog` |
| `homolog` | Homologação: onde cada mudança é reunida e testada | PR das branches de trabalho |
| `tipo/descricao` | Trabalho: uma funcionalidade ou correção por branch | Commits |

Ninguém envia commits direto para `main` ou `homolog`. Tudo entra por pull request.

```
feat/login ────┐
feat/vehicles ─┼──> homolog ──> main
fix/trip-date ─┘
```

## Nomes de branches e commits

Em inglês, com o mesmo tipo nos dois, seguindo o [Conventional Commits](https://www.conventionalcommits.org/pt-br/v1.0.0/).

| Tipo | Quando usar | Branch | Commit |
| ---- | ----------- | ------ | ------ |
| `feat` | Funcionalidade nova | `feat/login` | `feat: add login page` |
| `fix` | Correção de erro | `fix/trip-date` | `fix: reject arrival before departure` |
| `refactor` | Melhoria no código sem mudar o comportamento | `refactor/trip-form` | `refactor: extract trip form` |
| `test` | Só testes | `test/trip-rules` | `test: cover canceled trips` |
| `docs` | Documentação | `docs/setup` | `docs: describe local setup` |
| `ci` | Verificações automáticas | `ci/cache` | `ci: cache dependencies` |
| `chore` | Configuração e dependências | `chore/laravel-setup` | `chore: install laravel` |

## Do código à produção

1. Criar a branch de trabalho a partir da `homolog` atualizada.
2. Abrir o PR para a `homolog`, com o modelo preenchido.
3. Fazer o merge quando as três verificações passarem: estilo, testes e build.
4. Testar a funcionalidade na `homolog`.
5. Abrir o PR da `homolog` para a `main`, listando os PRs incluídos.

Erro urgente em produção: a branch `fix/...` sai da `main`, volta para ela por PR e depois a `main` é levada para a `homolog`, também por PR.
