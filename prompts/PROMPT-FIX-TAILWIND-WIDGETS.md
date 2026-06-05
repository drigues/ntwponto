# Prompt — Corrigir compilação Tailwind nos widgets do dashboard

**Objetivo:** os widgets "Presença de hoje" e "Horas da semana" têm classes Tailwind no Blade mas nenhum estilo é aplicado no browser. O HTML renderiza sem formatação. O problema é de compilação CSS, não de código.

**Problema raiz:** o Tailwind JIT/purge não está a encontrar as classes Tailwind usadas nos ficheiros Blade dos widgets Filament, porque esses ficheiros não estão no array `content` do `tailwind.config.js` ou o CSS não foi recompilado.

---

## Diagnóstico — executa por esta ordem

### Passo 1 — Verificar `tailwind.config.js`

Abre `tailwind.config.js` e verifica o array `content`. Deve incluir **todos** os paths onde há classes Tailwind:

```js
// tailwind.config.js
export default {
    content: [
        './resources/**/*.blade.php',        // views normais
        './resources/**/*.js',               // Alpine, etc.
        './app/Filament/**/*.php',           // classes Filament que usam Tailwind inline
        './app/Livewire/**/*.php',           // componentes Livewire
        './vendor/filament/**/*.blade.php',  // views internas do Filament
    ],
    // ...
}
```

**Problemas comuns:**
- Falta `'./app/Filament/**/*.php'` — widgets que definem classes em PHP (ex: `->extraAttributes(['class' => '...'])`)
- Falta `'./vendor/filament/**/*.blade.php'` — componentes Filament internos
- O path dos widgets views pode estar fora do padrão `resources/**/*.blade.php` (ex: se estão em `app/Filament/Widgets/`)

### Passo 2 — Verificar onde estão as views dos widgets

Confirma os paths exactos das views:

```bash
find . -name "*.blade.php" | grep -i -E "(presenca|horas|widget)" | head -20
find . -path "*/Filament/Widgets/*" -name "*.php" | head -20
```

Se as views estão em `resources/views/filament/widgets/` → já devem estar cobertas por `./resources/**/*.blade.php`.

Se as views estão inline no PHP do widget (método `render()` com `view('...')`) → o path da view precisa de estar coberto.

### Passo 3 — Recompilar

```bash
npm run build
```

Ou se estás em modo dev:

```bash
# Parar o processo Vite actual (Ctrl+C) e reiniciar
npm run dev
```

Verifica no browser se os estilos aparecem. Se sim, o problema era só a compilação. Se não, continua.

### Passo 4 — Verificar se o Filament usa o CSS da app ou o seu próprio

O Filament 3 tem o seu próprio pipeline de CSS. Os painéis Filament carregam os assets Filament, **não os assets Vite da app**. Isto significa que o `app.css` compilado pelo Vite pode não ser carregado nas páginas do painel admin.

**Solução A — Registar o CSS da app no painel Filament:**

Em `app/Providers/Filament/AdminPanelProvider.php`:

```php
use Filament\Support\Facades\FilamentAsset;
use Filament\Support\Assets\Css;

public function panel(Panel $panel): Panel
{
    return $panel
        // ... configuração existente ...
        ->viteTheme('resources/css/app.css');  // carrega o CSS Vite no painel
}
```

Ou com assets manuais:

```php
->assets([
    Css::make('app-styles', resource_path('css/app.css')),
])
```

**Solução B — Usar o tema Filament com Tailwind custom:**

Se o projecto tem um tema Filament customizado:

```bash
php artisan filament:install --scaffold
# ou
php artisan make:filament-theme
```

Isto cria `resources/css/filament/admin/theme.css` e actualiza o `tailwind.config.js` com um preset Filament. Neste caso, as classes Tailwind custom são compiladas pelo Filament.

Se `resources/css/filament/admin/theme.css` já existe, verifica se o `postcss.config.js` e `tailwind.config.js` estão a processar este ficheiro.

### Passo 5 — Verificar o HTML no browser

Abre o DevTools (F12) → Elements → inspeciona um dos elementos do widget (ex: o avatar circular ou um badge).

**Se as classes Tailwind estão no HTML mas sem efeito:**
→ O CSS compilado não contém estas classes → problema de content/purge no Tailwind config.

**Se as classes Tailwind NÃO estão no HTML:**
→ O Blade não está a renderizar correctamente → problema no componente PHP, não no CSS.

**Se o `<link>` do CSS Vite não aparece no `<head>` da página admin:**
→ O painel Filament não está a carregar o CSS da app → Solução A ou B acima.

---

## Correcção — o que implementar

Depois do diagnóstico, aplica as correcções necessárias. O cenário mais provável é:

### Cenário mais provável: Filament não carrega o CSS Vite da app

1. No `AdminPanelProvider.php`, adicionar:
```php
->viteTheme('resources/css/app.css')
```

2. Garantir que `tailwind.config.js` tem todos os paths:
```js
content: [
    './resources/**/*.blade.php',
    './resources/**/*.js',
    './app/Filament/**/*.php',
    './app/Livewire/**/*.php',
    './vendor/filament/**/*.blade.php',
],
```

3. Recompilar:
```bash
npm run build
```

4. Limpar cache do Filament:
```bash
php artisan filament:assets
php artisan view:clear
php artisan cache:clear
```

5. Verificar no browser que os estilos aparecem.

### Se usar tema Filament custom

1. Verificar que `resources/css/filament/admin/theme.css` existe com:
```css
@import '/vendor/filament/filament/resources/css/theme.css';

@config 'tailwind.config.js';
```

2. No `AdminPanelProvider.php`:
```php
->viteTheme('resources/css/filament/admin/theme.css')
```

3. Recompilar:
```bash
npm run build
```

---

## VALIDAR

```bash
# Recompilar assets
npm run build

# Limpar caches
php artisan filament:assets
php artisan view:clear
php artisan cache:clear

# Testes
./vendor/bin/pint --test
./vendor/bin/phpstan analyse --level=6
./vendor/bin/pest --parallel --coverage --min=80
```

---

## Critérios de aceitação

- [ ] Abrir `/admin` no browser → secção "Presença de hoje" mostra avatares circulares com iniciais em fundo laranja
- [ ] Badges coloridos visíveis: "A trabalhar" em azul, "Dia concluído" em verde
- [ ] Ausentes aparecem como chips cinza inline
- [ ] Tabela "Horas da semana" tem colunas separadas com headers visíveis
- [ ] Coluna do dia actual com fundo laranja subtil
- [ ] Coluna "Total" com fundo cinza
- [ ] Hover nas linhas da tabela muda o fundo
- [ ] Inspecionar o HTML no DevTools confirma que as classes Tailwind estão presentes E aplicadas
- [ ] O `<head>` da página admin contém o `<link>` ou `<style>` com as classes Tailwind compiladas
