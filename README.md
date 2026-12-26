<p align="center">
  <a href="https://capibr.github.io/bibliotecas/cnh"><img src="https://raw.githubusercontent.com/capibr/.github/main/assets/brand/logo.svg" width="96" alt="Capi, a capivara da Capibr"></a>
</p>

<h1 align="center">capibr/cnh</h1>

<p align="center">
  <strong>Validação e geração do número de registro da CNH para PHP.</strong><br>
  Offline, sem dependências de terceiros e com a mesma API em TypeScript, Python e Java.
</p>

<p align="center">
  <a href="https://packagist.org/packages/capibr/cnh"><img src="https://img.shields.io/packagist/v/capibr/cnh?style=flat-square&color=1F9D55&label=packagist" alt="Versão no Packagist"></a>
  <a href="https://github.com/capibr/br/actions/workflows/ci.yml"><img src="https://img.shields.io/github/actions/workflow/status/capibr/br/ci.yml?branch=main&style=flat-square&label=CI" alt="CI"></a>
  <a href="https://github.com/capibr/br/actions/workflows/ci.yml"><img src="https://img.shields.io/badge/cobertura-100%25-1F9D55?style=flat-square" alt="Cobertura 100%"></a>
  <a href="https://www.php.net"><img src="https://img.shields.io/packagist/dependency-v/capibr/cnh/php?style=flat-square&color=15402A&label=php" alt="PHP"></a>
  <a href="https://github.com/capibr/br/blob/main/packages/php/cnh/LICENSE"><img src="https://img.shields.io/badge/licen%C3%A7a-MIT-0E2A1B?style=flat-square" alt="Licença MIT"></a>
</p>

<p align="center">
  <a href="https://capibr.github.io/bibliotecas/cnh"><b>Documentação</b></a> ·
  <a href="https://capibr.github.io/ferramentas/#cnh">Testar no navegador</a> ·
  <a href="https://github.com/capibr/br/tree/main/packages/js/cnh">TypeScript</a> ·
  <a href="https://github.com/capibr/br/tree/main/packages/python/cnh">Python</a> ·
  <a href="https://github.com/capibr/br/tree/main/packages/java/cnh">Java</a>
</p>

<br>

Confere o tamanho (11 dígitos), as sequências reservadas (`11111111111`) e os dois dígitos
verificadores (módulo 11).

## Instalação

```sh
composer require capibr/cnh
```

PHP 8.3 ou mais recente. Sem dependências além de
[`capibr/core`](https://github.com/capibr/br/tree/main/packages/php/core).

## Uso

Atalhos estáticos, os mesmos helpers do pacote TypeScript com o sufixo `Value`:

```php
use Capibr\Cnh\Cnh;

Cnh::isValidValue('22522791508');    // true
Cnh::isValidValue('22522791509');    // false
Cnh::stripValue('225.227.915-08');   // '22522791508'
Cnh::formatValue('225.227.915-08');  // '22522791508' (a CNH não tem máscara)
Cnh::generate();                     // um número de CNH válido

$result = Cnh::validateValue('22522791509');
$result->valid;          // false
$result->reason?->value; // 'bad_check_digit'
$result->normalized;     // '22522791509'
```

Com o objeto você tem listas de permissão e de bloqueio e a versão que lança exceção:

```php
use Capibr\Cnh\Cnh;
use Capibr\Core\Exceptions\ValidationException;

(new Cnh('22522791508'))->denyList(['225.227.915-08'])->validate()->reason; // ReasonCode::Denied
(new Cnh('11111111111'))->allowList(['11111111111'])->isValid();            // true

try {
    (new Cnh('11111111111'))->validateOrFail();
} catch (ValidationException $e) {
    $e->reason; // ReasonCode::KnownInvalid
}
```

As listas comparam só os dígitos: `'225.227.915-08'` e `'22522791508'` são o mesmo valor. A lista
de permissão vence tudo, inclusive o dígito verificador.

## API

| PHP                      | TypeScript    | O que faz                                                                          |
| ------------------------ | ------------- | ---------------------------------------------------------------------------------- |
| `Cnh::isValidValue($v)`  | `isValid(v)`  | `true` quando é um número de CNH válido, com ou sem separadores                    |
| `Cnh::validateValue($v)` | `validate(v)` | `ValidationResult` com `valid`, `reason`, `normalized` e `meta` (sempre `null`)    |
| `Cnh::formatValue($v)`   | `format(v)`   | A CNH não tem máscara: devolve só os dígitos                                       |
| `Cnh::stripValue($v)`    | `strip(v)`    | Tira tudo o que não é dígito                                                       |
| `Cnh::generate()`        | `generate()`  | Um número de CNH válido e aleatório, para dados de teste                           |
| `new Cnh($v)`            | `new Cnh(v)`  | Mesmo comportamento, com `allowList()`, `denyList()`, `validateOrFail()` e `raw()` |

### Motivos de rejeição

Os valores de `Capibr\Core\Contracts\ReasonCode`, na ordem em que são verificados (as listas vêm
antes do cálculo):

| `reason`          | Quando                                                   |
| ----------------- | -------------------------------------------------------- |
| `denied`          | O valor está na lista de bloqueio                        |
| `wrong_length`    | Não sobram 11 dígitos depois de tirar o resto            |
| `known_invalid`   | Os 11 dígitos são iguais (`00000000000` a `99999999999`) |
| `bad_check_digit` | Os dígitos verificadores não batem                       |

Os dígitos verificadores saem dos 9 primeiros dígitos. O primeiro é a soma com pesos de 9 a 1,
módulo 11; o segundo, a soma com pesos de 1 a 9, módulo 11. Quando o primeiro dá 10, ele vira 0 e
o segundo perde 2 (somando 11 se ficar negativo); um segundo dígito 10 vira 0.

`generate()` serve para dados de teste: os números passam na validação, mas são aleatórios e
podem coincidir com a CNH de uma pessoa real.

## Licença

[MIT](https://github.com/capibr/br/blob/main/packages/php/cnh/LICENSE) · Parte da
[Capibr](https://github.com/capibr), ferramentas abertas para o que só existe no Brasil.
