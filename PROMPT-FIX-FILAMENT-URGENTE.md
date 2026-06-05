# Prompt URGENTE — Restaurar painel Filament quebrado

**Problema:** o painel admin Filament está completamente partido — ícones da sidebar a tamanho gigante, layout destruído. O CSS base do Filament foi substituído em vez de estendido. Precisamos reverter e aplicar a abordagem correcta.

---

## Passo 1 — Reverter o que quebrou

Abre `app/Providers/Filament/AdminPanelProvider.php` e **remove** qualquer uma destas linhas que tenha sido adicionada:

```php
// REMOVER se existir:
->viteTheme('resources/css/app.css')
->viteTheme('resources/css/filament/admin/theme.css')
->theme(...)
->assets([...])
```

Depois limpa o cache:

```bash
php artisan filament:assets
php artisan view:clear
php artisan cache:clear
```

Verifica no browser que o painel Filament volta ao normal (ícones normais, sidebar OK). **Não avances sem confirmar isto.**

---

## Passo 2 — Criar o tema Filament da forma correcta

O Filament tem um comando próprio que cria um tema que **estende** o CSS base (não substitui):

```bash
php artisan make:filament-theme admin
```

Este comando:
1. Cria `resources/css/filament/admin/theme.css` com o import correcto do CSS base do Filament
2. Actualiza `tailwind.config.js` com o preset Filament
3. Dá instrução para registar no `AdminPanelProvider`

**Se o comando pedir para instalar dependências, aceita.**

Verifica que o ficheiro criado em `resources/css/filament/admin/theme.css` contém:

```css
@import '/vendor/filament/filament/resources/css/theme.css';

@config 'tailwind.config.js';
```

Se não tiver o `@import` da primeira linha, **adiciona-o** — é isto que garante que os estilos base do Filament são carregados.

---

## Passo 3 — Configurar o `tailwind.config.js`

O `tailwind.config.js` precisa de incluir os paths dos widgets e o preset Filament:

```js
import preset from './vendor/filament/filament/tailwind.config.preset.js'

export default {
    presets: [preset],
    content: [
        './resources/**/*.blade.php',
        './resources/**/*.js',
        './app/Filament/**/*.php',
        './app/Livewire/**/*.php',
        './vendor/filament/**/*.blade.php',
    ],
    // ... resto da config
}
```

**Importante:** se o `tailwind.config.js` já tem outras configurações (theme, plugins, etc.), **mantém-nas** — apenas adiciona o `presets: [preset]` e os paths em falta no `content`.

Se o projecto usa `vite.config.js` com múltiplos entry points, verifica que o tema Filament está incluído:

```js
// vite.config.js
import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                'resources/css/filament/admin/theme.css',  // ← adicionar
            ],
            refresh: true,
        }),
    ],
});
```

---

## Passo 4 — Registar o tema no painel

Em `app/Providers/Filament/AdminPanelProvider.php`, adiciona **apenas** esta linha:

```php
->viteTheme('resources/css/filament/admin/theme.css')
```

**Nota:** é `resources/css/filament/admin/theme.css` (o tema que estende o Filament), **NÃO** `resources/css/app.css` (que substituiria o CSS base).

---

## Passo 5 — Compilar e testar

```bash
npm run build
php artisan filament:assets
php artisan view:clear
php artisan cache:clear
```

Verificar no browser:
1. **Painel Filament funcional** — sidebar com ícones normais, layout intacto
2. **Widgets com estilo** — avatares circulares, badges coloridos, tabela formatada

Se o Passo 1 (reverter) restaurou o painel mas o Passo 4 volta a quebrá-lo, o problema está no ficheiro `theme.css` — verifica que a primeira linha é o `@import` do CSS base do Filament.

---

## VALIDAR

```bash
npm run build
php artisan filament:assets
php artisan view:clear

./vendor/bin/pint --test
./vendor/bin/phpstan analyse --level=6
./vendor/bin/pest --parallel --coverage --min=80
```

## Critérios de aceitação

- [ ] Sidebar do Filament com ícones de tamanho normal
- [ ] Layout do painel intacto (sidebar + conteúdo + header)
- [ ] Widgets "Presença de hoje" com avatares, badges e chips estilizados
- [ ] Widget "Horas da semana" com tabela formatada e colunas separadas
- [ ] Páginas de Funcionários e Marcações continuam funcionais
- [ ] `npm run build` completa sem erros
