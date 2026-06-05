# Prompt — Botão mostrar/esconder password nos formulários de autenticação

**Objetivo:** adicionar toggle de visibilidade de password (ícone olho) em todos os campos de password da aplicação: login e alteração de password.
**Lê:** `PILAR-4-UI-UX.md` (acessibilidade, touch targets 44×44, contraste, responsividade).

---

## Ecrãs afectados

1. **Login** (`/login`) — campo "Password"
2. **Alterar password** (`/password/change`) — campos "Password actual", "Nova password", "Confirmar nova password"

---

## RED — testes

Actualiza ou cria testes nos ficheiros de autenticação existentes:

```php
// tests/Feature/Auth/LoginTest.php
it('password field has toggle visibility button')
it('password toggle has aria-label "Mostrar password"')

// tests/Feature/Auth/ForcePasswordChangeTest.php
it('all three password fields have toggle visibility buttons')
it('password toggles have accessible aria-labels')
```

---

## GREEN — implementação

### Componente reutilizável

Criar um partial Blade ou componente para o input de password com toggle — usado em todos os formulários. Evitar duplicação.

**Blade component** `resources/views/components/password-input.blade.php`:

```html
@props(['name', 'label', 'help' => null, 'wireModel' => null])

<div x-data="{ show: false }" class="relative">
    <label for="{{ $name }}" class="block text-sm font-medium text-gray-700 mb-1">
        {{ $label }}
    </label>
    <div class="relative">
        <input
            :type="show ? 'text' : 'password'"
            id="{{ $name }}"
            name="{{ $name }}"
            @if($wireModel) wire:model="{{ $wireModel }}" @endif
            {{ $attributes->merge(['class' => 'block w-full rounded-lg border border-gray-300 bg-white
                px-3 py-2.5 pr-12 text-gray-900 text-base
                focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 focus:outline-none']) }}
        >
        <button
            type="button"
            @click="show = !show"
            class="absolute inset-y-0 right-0 flex items-center justify-center w-11 h-full
                   text-gray-400 hover:text-gray-600 transition-colors"
            :aria-label="show ? 'Esconder password' : 'Mostrar password'"
            :title="show ? 'Esconder password' : 'Mostrar password'"
        >
            {{-- Ícone olho aberto (mostrar) --}}
            <svg x-show="!show" xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none"
                 viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                <path stroke-linecap="round" stroke-linejoin="round"
                      d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                <path stroke-linecap="round" stroke-linejoin="round"
                      d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
            </svg>
            {{-- Ícone olho fechado (esconder) --}}
            <svg x-show="show" x-cloak xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none"
                 viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                <path stroke-linecap="round" stroke-linejoin="round"
                      d="M3.98 8.223A10.477 10.477 0 001.934 12c1.292 4.338 5.31 7.5 10.066 7.5.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88" />
            </svg>
        </button>
    </div>
    @if($help)
        <p class="mt-1 text-sm text-gray-500">{{ $help }}</p>
    @endif
    @error($name)
        <p class="mt-1 text-sm text-red-600" role="alert">{{ $message }}</p>
    @enderror
</div>
```

### Aplicar nos formulários

**Login** — substituir o input de password actual por:
```html
<x-password-input
    name="password"
    label="Password"
    wire:model="password" />
```

**Alterar password** — substituir os 3 inputs por:
```html
<x-password-input
    name="current_password"
    label="Password actual"
    wire:model="current_password" />

<x-password-input
    name="password"
    label="Nova password"
    wire:model="password"
    help="Mínimo 8 caracteres, letras maiúsculas e minúsculas, e números." />

<x-password-input
    name="password_confirmation"
    label="Confirmar nova password"
    wire:model="password_confirmation" />
```

### Detalhes técnicos

- **Alpine.js** `x-data="{ show: false }"` — cada campo tem o seu toggle independente
- **`x-cloak`** no segundo SVG para evitar flash do ícone errado no carregamento
- **Touch target:** o botão do olho tem `w-11` (44px) para cumprir o mínimo de 44×44px (PILAR-4)
- **`pr-12`** no input para dar espaço ao botão sem sobrepor o texto
- **`type="button"`** no toggle — impede submit acidental do form ao clicar
- **Acessibilidade:**
  - `aria-label` dinâmico que muda entre "Mostrar password" e "Esconder password"
  - `title` para tooltip no hover
  - O botão é focável via Tab
  - Funciona com leitor de ecrã (anuncia a acção)
- **Contraste:** ícone em `text-gray-400` (decorativo) com hover `text-gray-600` — o ícone acompanha a acção, não transmite informação sozinho (o `aria-label` faz isso)
- **Consistência:** o mesmo componente usado em todos os campos password da app — se aparecerem novos campos de password no futuro, usam `<x-password-input>`

### Verificar e adaptar

- Os formulários actuais podem usar `wire:model`, `wire:model.defer`, `wire:model.live`, ou `name` simples sem Livewire — adaptar o componente conforme o que já está implementado.
- Se o login usa formulário HTML nativo (não Livewire), o componente deve funcionar igual com `name` e sem `wire:model`.
- Verificar que o `x-cloak` tem o CSS correspondente (`[x-cloak] { display: none !important; }`) no stylesheet ou no layout.

---

## VALIDAR

```bash
./vendor/bin/pint --test
./vendor/bin/phpstan analyse --level=6
./vendor/bin/pest --parallel --coverage --min=80
```

---

## Critérios de aceitação

- [ ] Campo password do login tem ícone de olho que alterna entre mostrar/esconder
- [ ] Os 3 campos de password no ecrã de alteração têm ícone de olho independente
- [ ] Cada toggle funciona independentemente dos outros
- [ ] Ícone muda entre olho aberto e olho fechado conforme o estado
- [ ] Touch target do ícone >= 44×44px
- [ ] `aria-label` muda dinamicamente ("Mostrar password" ↔ "Esconder password")
- [ ] Clicar no ícone não submete o formulário
- [ ] Funciona com teclado (Tab para focar, Enter/Space para alternar)
- [ ] Testado a 320px — ícone não sobrepõe o texto da password
- [ ] Sem flash do ícone errado ao carregar a página (`x-cloak` activo)
