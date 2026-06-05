# Prompts de Correção — Executa um de cada vez no Claude Code

---

## Prompt A — Corrigir layout do Relatório Geral

**Objetivo:** a página `/admin/relatorios-geral` está com layout completamente partido — headers da tabela colados sem espaçamento, filtros desalinhados, sem estilo Filament. Corrigir para usar componentes nativos do Filament 3 com layout profissional.

**Lê:** `PILAR-4-UI-UX.md` (4 estados, copy, responsividade), `CLAUDE.md` §9.2.

### Problemas actuais

1. Headers da tabela colados sem espaçamento: "Funcionário CargoDias trabalhadosTotal horasMédia diáriaInconsistências" — ilegível.
2. Filtros (De, Até, Funcionários, botão "Filtrar período") mal alinhados, sem grid nem espaçamento.
3. A tabela não usa componentes Filament — parece HTML raw sem classes.
4. Falta estilo visual coerente com o resto do painel admin Filament.

### O que implementar

**Secção de filtros:**
- Grid responsivo: 3 colunas em desktop (De | Até | Funcionários), 1 coluna em mobile.
- Usar componentes Filament Forms (`DatePicker`, `Select`) dentro de um `FilamentForm` ou equivalente Livewire com classes Filament.
- Botão "Filtrar período" com estilo Filament (`primary`), texto "Filtrar" com ícone.
- Espaçamento adequado entre filtros e tabela (`mb-6` ou `gap-4`).

**Tabela de resultados:**
- Usar Filament `Table` component nativo se possível, OU uma `<table>` com classes Tailwind correctas:
  - `w-full`, `table-auto` ou `table-fixed`
  - `<th>` com `px-4 py-3 text-left text-sm font-medium text-gray-500` (style Filament)
  - `<td>` com `px-4 py-3 text-sm`
  - Alternância de cor nas linhas (`even:bg-gray-50`)
  - Border-bottom nas linhas
- Colunas: Funcionário | Cargo | Dias trabalhados | Total horas | Média diária | Inconsistências | Ações
- Coluna "Inconsistências": mostrar badge vermelho se > 0, traço "—" se zero.
- Coluna "Ações": link "Ver detalhe" → relatório individual do funcionário com o mesmo período.
- Responsive: scroll horizontal em mobile (`overflow-x-auto`).

**4 estados (PILAR-4):**
- LOADING: skeleton table com `animate-pulse`
- EMPTY: ícone + "Sem dados para o período seleccionado" + "Ajuste as datas ou verifique se existem marcações registadas."
- ERROR: mensagem com problema + solução
- FILLED: tabela com dados

**Totais (rodapé da tabela):**
- Linha de resumo no final: total de funcionários, soma de dias, soma de horas.

**Copy (PILAR-4):**
- Título da página: "Relatório geral" (sentence case, sem ponto) ✅ já está
- Botões: "Filtrar" (verbo), "Ver detalhe" (verbo + objecto)
- Labels: sentence case, sem dois pontos

### VALIDAR

```bash
./vendor/bin/pint --test
./vendor/bin/phpstan analyse --level=6
./vendor/bin/pest --parallel --coverage --min=80
```

### Critérios de aceitação

- Tabela com colunas alinhadas e espaçadas — legível em desktop e mobile.
- Filtros em grid responsivo com componentes Filament.
- Estado vazio com mensagem clara e CTA quando o período não tem dados.
- Testado a 320px sem cortes horizontais na tabela (scroll horizontal OK).
- Todos os testes existentes continuam verdes.

---

## Prompt B — Gestão de passwords no CRUD de funcionários

**Objetivo:** o formulário de funcionários (`FuncionarioResource`) não tem campo de password na criação nem acção de redefinição. Implementar conforme a especificação do Prompt 3 original.

**Lê:** `PILAR-3-SEGURANCA.md` (password policy), `PILAR-4-UI-UX.md` (copy), `CLAUDE.md` §5.

### Problemas actuais

1. Formulário de criar funcionário não tem campo de password.
2. Formulário de editar funcionário não permite redefinir password.
3. Não existe acção "Redefinir password" na tabela/vista de funcionários.
4. Ao criar funcionário sem password explícita, deveria gerar uma aleatória forte e mostrá-la ao admin uma única vez.

### RED — testes a verificar/adicionar

Em `tests/Feature/Admin/FuncionariosTest.php`, confirma que estes testes existem e passam (adicionar os que faltam):

- `it('creates funcionario with password and must_change_password true')`
- `it('generates a strong random password when password field is empty')`
- `it('shows generated password to admin after creation')`
- `it('resets password and sets must_change_password back to true')`
- `it('enforces password policy on manual password')` — mín. 8, mixed case, números, uncompromised

### GREEN — implementação

**Formulário de criação (`FuncionarioResource::form`):**
- Adicionar campo `password` do tipo `TextInput::make('password')->password()->revealable()`.
- Label: "Password" — com helper text: "Deixe vazio para gerar automaticamente."
- Validação (quando preenchido): `Password::min(8)->letters()->mixedCase()->numbers()->uncompromised()`.
- No `mutateFormDataBeforeCreate()` ou hook equivalente:
  - Se password vazio → gerar password aleatória forte (`Str::password(16)`).
  - Hash com `Hash::make()`.
  - Guardar password raw temporariamente para mostrar ao admin.
  - Definir `must_change_password = true` sempre.
- Após criar: mostrar Notification Filament com a password gerada (se foi gerada automaticamente), com botão de copiar se possível. Usar `Notification::make()->title('Funcionário criado')->body('Password: XXXXXX — copie agora, não será mostrada novamente.')->persistent()->send()`.

**Formulário de edição:**
- Campo password NÃO aparece na edição (não faz sentido editar password inline).
- Em vez disso, usar uma **Action** dedicada.

**Action "Redefinir password" na tabela (`FuncionarioResource::table`):**
- `Tables\Actions\Action::make('redefinirPassword')` com ícone `heroicon-o-key`.
- Label: "Redefinir password"
- Confirmação obrigatória: "Tem a certeza? O funcionário será obrigado a definir uma nova password no próximo acesso."
- Ao confirmar:
  - Gerar nova password aleatória forte.
  - `$record->update(['password' => Hash::make($nova), 'must_change_password' => true])`.
  - Mostrar Notification persistente com a nova password.
  - Registar no `activity_log`.

**Action "Redefinir password" na página de edição (header action):**
- Mesma lógica da action da tabela, acessível também na vista de edição do funcionário.

**Segurança (PILAR-3):**
- Passwords nunca logadas.
- Password mostrada ao admin via Notification (client-side only), nunca persistida em plain text.
- `must_change_password = true` sempre que password é definida/redefinida.

**Copy (PILAR-4):**
- Botão: "Redefinir password" (verbo + objecto) ✅
- Confirmação: problema + consequência, sem "Clica aqui" nem "Por favor"
- Notification: directa, com instrução "copie agora, não será mostrada novamente"
- Labels de formulário: sentence case, sem dois pontos
- Campo opcional marcado com "(opcional)" — mas password na criação é especial: helper text explica o comportamento

### VALIDAR

```bash
./vendor/bin/pint --test
./vendor/bin/phpstan analyse --level=6
./vendor/bin/pest --parallel --coverage --min=80
```

### Critérios de aceitação

- Admin cria funcionário sem password → password gerada aparece em Notification persistente.
- Admin cria funcionário com password manual → validação de política aplicada, `must_change_password = true`.
- Admin clica "Redefinir password" na lista → nova password gerada, Notification persistente, `must_change_password = true`.
- Funcionário após reset faz login → é forçado a mudar password antes de aceder à app.
- Todas as alterações registadas no `activity_log`.
- Todos os testes existentes + novos passam.
