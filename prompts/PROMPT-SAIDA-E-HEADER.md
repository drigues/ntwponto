# Prompt — Saída com detalhes + foto + melhorias de header

**Objetivo:** corrigir o fluxo de "Marcar saída" no `PainelPonto` — actualmente o botão existe mas não funciona. Implementar o form expandido com campo de observações (texto) e upload de foto, ambos opcionais. Adicionalmente, melhorar o header do layout do funcionário com nome do utilizador e link para o histórico/relatório.

**Dependências:** Prompts 1–5 já executados.

**Lê antes de implementar:**
- `PILAR-3-SEGURANCA.md` — secções de uploads (validar MIME real, não apenas extensão) e storage (sem hardcode de disk)
- `PILAR-4-UI-UX.md` — 4 estados, copy (sentence case, verbo+objecto, placeholder útil), acessibilidade, responsividade
- `CLAUDE.md` §7.5 (detalhes e foto), §8.1 (fluxo do botão contextual)

---

## PARTE 1 — Form de saída com detalhes + foto

### RED — testes a escrever primeiro

Cria ou actualiza `tests/Feature/Livewire/SaidaTest.php`:

```php
// Cenários obrigatórios:
it('shows expanded form with detalhes and foto when proximo tipo is saida')
it('accepts saida with no detalhes and no foto')
it('accepts saida with detalhes only')
it('accepts saida with foto only')
it('accepts saida with both detalhes and foto')
it('rejects detalhes longer than 2000 chars')
it('rejects foto larger than 5MB')
it('rejects file with falsified mime extension') // ficheiro .php renomeado para .jpg
it('accepts jpeg, png, webp')
it('resizes foto to max 1920px width keeping aspect ratio')
it('stores foto via default filesystem driver — not hardcoded')
it('returns signed url with 30min expiration for stored foto')
it('shows character counter on detalhes textarea')
it('shows "Dia concluído" after saida is registered successfully')
it('captures GPS coordinates when available on saida')
it('registers saida with gps_indisponivel=true when GPS denied')
```

Confirma que **todos falham** antes de implementar (RED).

### GREEN — implementação

**Diagnóstico primeiro:** verifica o componente `PainelPonto` actual e identifica por que razão o botão "Marcar saída" não funciona. Causas prováveis:
- O botão dispara a mesma action `registar()` dos outros tipos mas `saida` precisa de campos adicionais (detalhes, foto) que não existem no form
- A action Livewire pode estar a falhar silenciosamente por validação ou excepção não tratada
- O form expandido pode nunca ter sido implementado (só existia o botão simples do Prompt 5)

**Corrigir o componente `PainelPonto`:**

1. Quando `proximoTipoEsperado()` devolver `saida`, o botão "Marcar saída" **não dispara directamente** — em vez disso, **expande um formulário** abaixo/dentro do botão com:
   - `textarea` para `detalhes`:
     - `wire:model="detalhes"` (ou `wire:model.defer`)
     - Placeholder: `"O que fizeste hoje? (opcional)"`
     - Max 2000 caracteres
     - Contador de caracteres visível: `"X / 2000"` actualizado em tempo real
     - `font-size >= 16px` (evitar zoom iOS)
   - `input file` para `foto`:
     - `wire:model="foto"`
     - Aceita: `accept="image/jpeg,image/png,image/webp"`
     - Label: `"Foto (opcional)"`
     - Preview da imagem após selecção (thumbnail)
     - Indicador de loading durante upload do ficheiro para o Livewire temp
   - Botão de submissão: **"Marcar saída"** (verbo + objecto, estilo primário, laranja/brand)
   - Captura GPS em Alpine.js antes do submit (mesmo padrão dos outros tipos):
     - `navigator.geolocation.getCurrentPosition(...)` com timeout 5s
     - Sucesso: passar `{lat, lng}` para o Livewire
     - Erro/negação/timeout: passar `null`, `gps_indisponivel = true`

2. **Action Livewire `registarSaida()`** (separada da `registar()` genérica):
   ```php
   public ?string $detalhes = null;
   public $foto = null; // Livewire TemporaryUploadedFile
   
   public function registarSaida(?float $latitude = null, ?float $longitude = null): void
   {
       $this->validate([
           'detalhes' => ['nullable', 'string', 'max:2000'],
           'foto'     => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
       ]);
       
       // Validar MIME real (não apenas extensão)
       if ($this->foto) {
           $mimeType = $this->foto->getMimeType();
           $allowed = ['image/jpeg', 'image/png', 'image/webp'];
           if (!in_array($mimeType, $allowed)) {
               $this->addError('foto', 'Tipo de ficheiro não permitido. Aceita: JPG, PNG ou WebP.');
               return;
           }
       }
       
       // Processar foto: redimensionar + guardar
       $fotoPath = null;
       if ($this->foto) {
           $fotoPath = $this->processarFoto($this->foto);
       }
       
       // Chamar MarcacaoService::registar() com dados extra
       // O service deve aceitar detalhes e foto_path opcionais para tipo=saida
       // ...
   }
   ```

3. **Método `processarFoto()`** no componente ou num service dedicado:
   - Redimensionar com Intervention Image: largura máxima **1920px**, manter proporção
   - Nome do ficheiro: `marcacoes/fotos/{user_id}/{timestamp}-{hash}.{ext}`
   - `Storage::put($path, $content)` — **sem hardcode de disk**
   - Retornar o path relativo guardado

4. **Actualizar `MarcacaoService::registar()`** para aceitar parâmetros opcionais de `saida`:
   ```php
   public function registar(
       User $user,
       TipoMarcacao $tipo,
       ?Coordenadas $coords,
       ?string $detalhes = null,
       ?string $fotoPath = null,
   ): Marcacao
   ```
   - Só guardar `detalhes` e `foto_path` quando `tipo === TipoMarcacao::Saida`
   - Se tentarem passar detalhes/foto noutro tipo, ignorar silenciosamente

5. **Helper no Model `Marcacao`** para URL assinada da foto:
   ```php
   public function fotoUrlAssinada(): ?string
   {
       if (!$this->foto_path) return null;
       return Storage::temporaryUrl($this->foto_path, now()->addMinutes(30));
   }
   ```
   Nota: `temporaryUrl()` requer driver S3 ou similar. Para **desenvolvimento local** com driver `local`, implementar fallback: rota autenticada que serve o ficheiro ou `Storage::url()` com middleware de auth.

6. **UX do form (PILAR-4):**
   - Transição suave ao expandir o form (accordion, max 300ms)
   - `prefers-reduced-motion` respeitado
   - Loading state no botão durante o upload/processamento ("A registar…", botão disabled)
   - Toast de sucesso após gravar: "Saída registada. Bom descanso!" (auto-dismiss 4s)
   - Toast de erro se falhar: persistente até fechar
   - `aria-live="polite"` nas mensagens dinâmicas
   - Touch targets >= 44×44px em todos os botões e inputs
   - Testado a 320px sem cortes

---

## PARTE 2 — Melhorias no header do layout do funcionário

### RED — testes

Actualiza `tests/Feature/Livewire/PainelPontoTest.php` (ou cria novos):

```php
it('displays authenticated user name in the header')
it('shows link to relatorio/historico in the header')
it('link to relatorio points to /relatorio route')
```

### GREEN — implementação

Editar o layout Blade do funcionário (`resources/views/components/layouts/app.blade.php` ou equivalente):

1. **Nome do funcionário no header:**
   - Mostrar `auth()->user()->name` na barra de navegação, à esquerda do link "Sair"
   - Formato: nome visível, sem "Olá" — apenas o nome (ex: "João Silva")
   - Em mobile: pode truncar nomes longos com `truncate` do Tailwind

2. **Link para histórico/relatório:**
   - Adicionar link **"O meu histórico"** na navegação, entre o nome e o "Sair"
   - Aponta para `/relatorio` (rota do Relatório Individual do Prompt 8)
   - Se a rota `/relatorio` ainda não existir, criar uma rota placeholder que devolve uma view com estado vazio:
     ```
     [ícone de calendário — 48px]
     "Ainda sem relatórios"
     "Quando tiveres marcações, o teu histórico aparece aqui."
     ```
   - Estilo: link normal na nav, sem destaque excessivo
   - Mobile: visível no menu (não escondido)

3. **Estrutura final do header:**
   ```
   [Ponto Eletrónico]          [O meu histórico]  [João Silva]  [Sair]
   ```
   Em mobile (< 768px):
   ```
   [Ponto Eletrónico]                              [☰ menu]
   → O meu histórico
   → João Silva
   → Sair
   ```

4. **Copy (PILAR-4):**
   - "O meu histórico" — sentence case, descritivo ✅
   - "Sair" — verbo, claro ✅
   - Sem "Clica aqui", sem "Por favor"

---

## VALIDAR

```bash
./vendor/bin/pint --test
./vendor/bin/phpstan analyse --level=6
./vendor/bin/pest --parallel --coverage --min=80
```

---

## Critérios de aceitação — testar manualmente após os testes automatizados

### Saída
- [ ] Após `fim_pausa`, o botão "Marcar saída" expande formulário com textarea + upload de foto
- [ ] Submeter sem detalhes nem foto → saída registada com sucesso
- [ ] Submeter com texto de 100 caracteres → saída registada, detalhes guardados
- [ ] Submeter com foto JPG de 2MB → foto redimensionada para max 1920px largura, guardada no storage
- [ ] Submeter com ficheiro `.php` renomeado para `.jpg` → erro: "Tipo de ficheiro não permitido"
- [ ] Submeter foto de 6MB → erro: tamanho máximo excedido
- [ ] Após saída registada, ecrã mostra "Dia concluído" sem botão de acção
- [ ] GPS capturado ou marcado como indisponível (sem bloquear)
- [ ] Contador de caracteres funciona em tempo real
- [ ] Preview da foto aparece antes de submeter

### Header
- [ ] Nome do funcionário visível no header
- [ ] Link "O meu histórico" presente e funcional
- [ ] Layout não parte em 320px
- [ ] Menu mobile funcional com os 3 items (histórico, nome, sair)

### Qualidade
- [ ] Sem `dd()`, `var_dump()`, `dump()` no código
- [ ] Sem `Storage::disk('local')` hardcoded — usar `Storage::put()`
- [ ] Todos os testes existentes continuam verdes
- [ ] Pint + PHPStan + Pest ≥ 80% verdes
