# Prompt — Correções de UX no header, relatório e detalhes da saída

**Objetivo:** corrigir 4 problemas de UX identificados no ecrã do funcionário e no relatório individual.
**Dependências:** Prompt anterior (saída com detalhes + foto) já executado.
**Lê:** `PILAR-4-UI-UX.md` (copy, contraste 4.5:1, botões verbo+objecto, confirmação destrutiva, estados), `PILAR-3-SEGURANCA.md` (uploads, MIME, autorização), `CLAUDE.md` §7.5, §8.1, §9.1.

---

## PROBLEMA 1 — Header: texto e ordem

### O que está errado
- O link diz "O meu histórico" — deve dizer **"Relatório"**
- A ordem actual é: `Ponto Eletrónico ... O meu histórico | Thiago | Sair`
- A ordem correcta é: `Ponto Eletrónico ... Olá, Thiago | Relatório | Sair`

### O que implementar

Editar o layout Blade do funcionário (`resources/views/components/layouts/app.blade.php` ou equivalente):

```
Desktop:
[Ponto Eletrónico]                    [Olá, Thiago]  [Relatório]  [Sair]

Mobile (< 768px) — menu hamburger:
[Ponto Eletrónico]                                         [☰]
  → Olá, Thiago (não clicável, texto informativo)
  → Relatório
  → Sair
```

- **"Olá, Thiago"** — usar `auth()->user()->name`. Não é link, é texto informativo. Cor neutra (text-gray-700).
- **"Relatório"** — link para `/relatorio`. Estilo de link de navegação.
- **"Sair"** — link/botão de logout. Estilo de link, pode ser vermelho subtil ou neutro.

### Testes

```php
it('displays greeting with user name in header as "Olá, {name}"')
it('shows "Relatório" link in header pointing to /relatorio')
it('shows "Sair" as last item in header')
```

---

## PROBLEMA 2 — Campos de data com baixo contraste

### O que está errado
Os inputs de data ("De" / "Até") no filtro do relatório têm estilo nativo do browser sem CSS — o texto e os borders são de baixo contraste, difíceis de ler. PILAR-4 exige contraste mínimo de **4.5:1** para texto normal.

### O que implementar

Aplicar estilos Tailwind explícitos nos inputs de data do componente de relatório:

```html
<input type="date"
       class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5
              text-gray-900 text-base
              focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20
              focus:outline-none
              placeholder:text-gray-400"
       wire:model="dataInicio">
```

Regras:
- **Border:** `border-gray-300` no mínimo (contraste 3:1 contra fundo branco para componentes UI — PILAR-4)
- **Texto:** `text-gray-900` (contraste > 4.5:1 contra branco)
- **Font-size:** `text-base` (16px) — evita zoom automático no iOS
- **Focus:** ring visível com cor do brand (laranja), `focus:outline-none` só com alternativa visual
- **Labels "De" / "Até":** `text-gray-700 font-medium text-sm` — contraste > 4.5:1
- **Layout:** labels acima dos inputs (não ao lado), com `gap-1` entre label e input
- Aplicar o mesmo estilo ao botão "Filtrar período" — manter consistência com o brand (laranja)

Também verificar e corrigir o estilo do botão "Filtrar período":
- Se já está com o estilo laranja (brand), manter
- Texto do botão: mudar de "Filtrar período" para **"Filtrar"** (mais curto, o contexto já é claro)

### Testes

```php
it('date inputs have text-gray-900 class for adequate contrast')
it('date inputs have border-gray-300 class for visible borders')
it('date inputs have text-base class to prevent iOS zoom')
```

---

## PROBLEMA 3 — Foto exibida directamente na página

### O que está errado
Actualmente a foto aparece como um link "Ver foto" — o utilizador tem que clicar para ver. A foto deve ser exibida directamente na página como thumbnail/imagem inline dentro do card do dia.

### O que implementar

No componente de relatório individual, dentro do card de cada dia que tenha `foto_path`:

1. **Mostrar a foto inline** como thumbnail clicável:
   ```html
   @if($dia->foto_path)
       <div class="mt-4">
           <p class="text-sm font-medium text-gray-500 mb-2">Foto</p>
           <a href="{{ $dia->fotoUrlAssinada() }}" target="_blank" title="Abrir foto em tamanho completo">
               <img src="{{ $dia->fotoUrlAssinada() }}"
                    alt="Foto da saída de {{ $dia->data->format('d/m/Y') }}"
                    class="rounded-lg max-w-xs max-h-48 object-cover border border-gray-200
                           hover:opacity-90 transition-opacity cursor-pointer"
                    loading="lazy"
                    width="320" height="192">
           </a>
       </div>
   @endif
   ```

2. **Dimensões do thumbnail:**
   - Max width: 320px (`max-w-xs`)
   - Max height: 192px (`max-h-48`)
   - `object-cover` para manter proporção sem distorcer
   - Border subtil + rounded
   - Clicar abre a foto em tamanho completo (nova tab ou lightbox simples)

3. **Remover o link "Ver foto"** — já não é necessário com a imagem inline.

4. **Responsividade:**
   - Em mobile (< 640px): foto com `max-w-full` para usar largura disponível
   - `loading="lazy"` para não atrasar o carregamento da página
   - `width` e `height` atributos para evitar CLS (PILAR-4 Core Web Vitals)

5. **Acessibilidade:**
   - `alt` descritivo com a data
   - Link com `title` explicativo

### Testes

```php
it('displays foto as inline image when foto_path exists')
it('does not show "Ver foto" link — shows image directly')
it('foto image has alt attribute with date')
it('foto image has loading lazy attribute')
it('foto links to full size image')
```

---

## PROBLEMA 4 — Editar e eliminar detalhes e foto da saída

### O que está errado
O funcionário não pode corrigir os detalhes nem a foto depois de registar a saída. Se errar no texto ou enviar a foto errada, fica preso.

### O que implementar

**Regra de negócio — novo:** o funcionário pode editar os seus próprios **detalhes** e **foto** da marcação de saída **apenas no próprio dia** (data_civil = hoje em America/Fortaleza). Após a meia-noite de Fortaleza, fica read-only para o funcionário — apenas o admin pode alterar. Isto mantém coerência com o CLAUDE.md §7.1 ("após saída, dia fechado para o funcionário") mas permite correcção imediata de erros no mesmo dia.

**Na página de relatório (`/relatorio`) e/ou no painel `/ponto` após "Dia concluído":**

1. **Se a saída é de hoje**, mostrar botões de acção junto aos detalhes e foto:

   ```
   Detalhes
   sdfsfs fs fsd sdf sdafasdfas fas f
   [Editar detalhes]  [Eliminar detalhes]

   Foto
   [imagem thumbnail inline]
   [Substituir foto]  [Eliminar foto]
   ```

2. **Se a saída é de dias anteriores**, não mostrar botões (read-only).

3. **Botões (PILAR-4 copy — verbo + objecto):**
   - "Editar detalhes" — abre o textarea inline para edição, com "Guardar" e "Cancelar"
   - "Eliminar detalhes" — confirmação obrigatória: modal com "Tens a certeza que queres eliminar os detalhes desta saída?" + botão vermelho "Eliminar detalhes" + botão neutro "Cancelar"
   - "Substituir foto" — abre input file, mesmas validações (MIME real, max 5MB, resize 1920px)
   - "Eliminar foto" — confirmação obrigatória: "Tens a certeza que queres eliminar a foto desta saída?" + botão vermelho "Eliminar foto"

4. **Actions Livewire:**

   ```php
   // No componente do relatório ou num componente dedicado
   
   public function editarDetalhes(int $marcacaoId): void
   {
       // Verificar que a marcação é do user autenticado
       // Verificar que a marcação é tipo=saida
       // Verificar que data_civil = hoje (America/Fortaleza)
       // Abrir modo edição inline
   }
   
   public function guardarDetalhes(int $marcacaoId): void
   {
       $this->validate(['detalhesEditados' => ['nullable', 'string', 'max:2000']]);
       // Actualizar marcação
       // Registar no activitylog
       // Toast de sucesso: "Detalhes actualizados" (auto-dismiss 4s)
   }
   
   public function eliminarDetalhes(int $marcacaoId): void
   {
       // Mesmas verificações de ownership + dia
       // $marcacao->update(['detalhes' => null]);
       // Activitylog
       // Toast: "Detalhes eliminados" (auto-dismiss 4s)
   }
   
   public function substituirFoto(int $marcacaoId): void
   {
       // Validar MIME real + max 5MB
       // Eliminar foto antiga do storage
       // Processar nova (resize 1920px)
       // Guardar path
       // Activitylog
   }
   
   public function eliminarFoto(int $marcacaoId): void
   {
       // Verificações de ownership + dia
       // Eliminar ficheiro do storage
       // $marcacao->update(['foto_path' => null]);
       // Activitylog
       // Toast: "Foto eliminada" (auto-dismiss 4s)
   }
   ```

5. **Segurança (PILAR-3):**
   - Verificar **sempre** server-side que `$marcacao->user_id === auth()->id()`
   - Verificar **sempre** que `data_civil` é hoje (America/Fortaleza)
   - Validação MIME real na substituição de foto (mesmas regras do upload original)
   - Ao eliminar foto, apagar o ficheiro do storage (não deixar órfãos)
   - Todas as alterações registadas no `activitylog` com diff (PILAR-2)

6. **UX (PILAR-4):**
   - Acções destrutivas (eliminar) sempre com confirmação modal
   - Modal mostra o que será afectado: "os detalhes desta saída" / "a foto desta saída"
   - Botão destrutivo em vermelho, cancelar em neutro
   - Toast de sucesso auto-dismiss 4s, erro persistente
   - Loading state nos botões durante operação ("A guardar…", disabled)

### Testes

```php
// Edição de detalhes
it('allows employee to edit own saida detalhes on same day')
it('rejects edit of detalhes from a previous day')
it('rejects edit of detalhes from another user')
it('validates max 2000 chars on detalhes edit')
it('logs activity on detalhes edit')

// Eliminação de detalhes
it('allows employee to delete own saida detalhes on same day')
it('sets detalhes to null on delete')
it('rejects delete of detalhes from previous day')

// Substituição de foto
it('allows employee to replace own saida foto on same day')
it('validates MIME real on foto replacement')
it('rejects foto larger than 5MB on replacement')
it('resizes replacement foto to max 1920px width')
it('deletes old foto file from storage on replacement')
it('rejects foto replacement from previous day')
it('logs activity on foto replacement')

// Eliminação de foto
it('allows employee to delete own saida foto on same day')
it('removes foto file from storage on delete')
it('sets foto_path to null on delete')
it('rejects foto delete from previous day')
it('rejects foto delete from another user')
```

---

## VALIDAR

```bash
./vendor/bin/pint --test
./vendor/bin/phpstan analyse --level=6
./vendor/bin/pest --parallel --coverage --min=80
```

---

## Critérios de aceitação — testar manualmente

### Header
- [ ] Header mostra "Olá, Thiago" (texto, não link) → "Relatório" (link para /relatorio) → "Sair"
- [ ] Em mobile, menu hamburger com os 3 items na ordem correcta
- [ ] "Relatório" leva à página de relatório individual

### Campos de data
- [ ] Inputs de data com borders visíveis (gray-300 ou mais escuro)
- [ ] Texto das datas em gray-900 — legível sem esforço
- [ ] Font-size 16px nos inputs (sem zoom iOS)
- [ ] Focus com ring laranja visível
- [ ] Labels "De" / "Até" com contraste adequado

### Foto inline
- [ ] Foto exibida como thumbnail no card do dia (não como link "Ver foto")
- [ ] Clicar na foto abre em tamanho completo
- [ ] Foto com loading lazy e dimensões definidas (sem CLS)
- [ ] Sem foto → secção não aparece (não mostra placeholder vazio)

### Editar/eliminar detalhes e foto
- [ ] No dia de hoje: botões "Editar detalhes", "Eliminar detalhes" visíveis
- [ ] No dia de hoje com foto: botões "Substituir foto", "Eliminar foto" visíveis
- [ ] Em dias anteriores: sem botões de edição (read-only)
- [ ] Editar detalhes → textarea inline → guardar → toast de sucesso
- [ ] Eliminar detalhes → modal de confirmação → confirmar → detalhes removidos
- [ ] Substituir foto → input file → validação MIME + tamanho → foto substituída
- [ ] Eliminar foto → modal de confirmação → confirmar → foto removida do storage e da BD
- [ ] Tentativa de editar marcação de outro utilizador (via manipulação) → bloqueada server-side
- [ ] Todas as alterações registadas no activity_log
