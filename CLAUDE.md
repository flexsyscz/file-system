# CLAUDE.md

Knihovna `flexsyscz/file-system`: správa adresářů aplikace, uploadů (nad `nette/http`), CSV streamů a úprav obrázků (nad `nette/utils`).

## Prostředí a podporované verze

- PHP `>=8.1`; testuje se na **PHP 8.1, 8.2, 8.3 a 8.4** (brew: `php@8.1` … `php@8.4`, binárky v `$(brew --prefix)/opt/php@X.Y/bin/php`).
- Výchozí `php` v systému je novější (8.6), na testy ho **nepoužívat**. Není to podporovaná verze.
- Povinná rozšíření: `ext-gd`, `ext-fileinfo`. Volitelné (`suggest`): `ext-exif`, bez něj `ImageHelper` neopravuje orientaci fotek. Všechna jsou ve všech brew verzích.
- Závislosti: `nette/http ^3.3`, `nette/utils ^4.0.4`. Dev: `nette/tester`, `phpstan/phpstan-nette` (PHPStan 2), `nette/coding-standard` (Composer ho hlásí jako abandoned, nástupce je `dresscode/dresscode`).
- Autoload: PSR-4 `Flexsyscz\FileSystem\` → `src/`. Cesta k souboru musí odpovídat namespace.
- `composer.lock` je v gitu ignorovaný. Composer spouštěj pod PHP 8.1 (`"$(brew --prefix)/opt/php@8.1/bin/php" $(which composer) update`), aby dev závislosti šly nainstalovat na všech podporovaných verzích.

## Příkazy

```sh
# testy na všech podporovaných verzích PHP
for v in 8.1 8.2 8.3 8.4; do
  PHP="$(brew --prefix)/opt/php@$v/bin/php"
  echo "== PHP $v"; "$PHP" vendor/bin/tester -p "$PHP" -C tests || break
done

# statická analýza (level 9, src/ i tests/)
"$(brew --prefix)/opt/php@8.1/bin/php" vendor/bin/phpstan analyse

# coding standard (Nette, preset php81): spouštět pod PHP 8.2+
PHP84="$(brew --prefix)/opt/php@8.4/bin/php"
"$PHP84" vendor/nette/coding-standard/ecs check src tests --preset php81        # kontrola
"$PHP84" vendor/nette/coding-standard/ecs check src tests --preset php81 --fix  # oprava (spustit 2×, než se výsledek ustálí)
```

`run-tests.sh` (PHPStan + testy na 8.1–8.4), `check-cs.sh` a `fix-cs.sh` jsou lokální skripty, ignorované v gitu. `run-tests.sh` je v POSIX sh (`#!/usr/bin/env sh`) a funguje přes `sh`, `bash`, `zsh` i `./run-tests.sh`. Bez bashismů a zshismů: žádná pole ani glob kvalifikátory, žádné spoléhání na rozdělení proměnné na slova (zsh ho nedělá). Testeru se vždy musí předat `-p <php>`, jinak testy poběží na výchozím `php` z PATH (8.6).

Coding standard na PHP 8.1 padá: `nette/coding-standard` předává php-cs-fixeru pole souborů a ten na něj volá `iterator_to_array()`, které pole přijímá až od PHP 8.2. Varování fixeru o běhu na novějším PHP je v pořádku, preset `php81` drží pravidla pro 8.1.

## Struktura

- `src/Directories/`: abstraktní `Directory` (operace s relativní cestou přes `Nette\Utils\FileSystem`), `DocumentRoot` (kořen pro `getRelativePath()`), konkrétní final třídy `App/Assets/Config/Data/Log/Temp/WwwDirectory` (jen typové rozlišení pro DI autowiring).
- `src/Uploads/`: `Receiver` (vytváří `Container` z `FileUpload`), `Container` (readonly obal nad `FileUpload`).
- `src/Files/`: `ImageFile` (interface), `FileObject` (trait s `isImage()`), `ImageHelper` (EXIF orientace a resize).
- `src/Streams/`: interfacy `StreamReader`/`StreamWriter` a implementace `Csv/CsvStreamReader`, `Csv/CsvStreamWriter`.
- `src/Exceptions/`: vlastní výjimky knihovny.
- `tests/`: Nette Tester, `tests/bootstrap.php`; testy jsou `*Test.php` a používají `TestCase` s anotací `@testCase` (každá metoda běží ve vlastním procesu).
  - Dočasné soubory patří jen do konstanty `TempDir` (`tests/temp/<pid>`, definuje ji bootstrap). Test ji v `tearDown()` maže přes `FileSystem::delete(TempDir)`.
  - `tests/temp`, `tests/log` a `tests/*/output` jsou v `tests/.gitignore`.

## Konvence

- Nette coding standard: taby, `declare(strict_types=1)`, PascalCase konstanty, abecedně řazené `use`, trailing comma ve víceřádkových signaturách.
- PHPStan level 9 musí projít bez chyb. Výjimky dávat do `phpstan.neon`, ne jako `@phpstan-ignore-line`.
- Kód musí běžet na PHP 8.1: žádné typované konstanty, `readonly class`, property hooks, asymetrická viditelnost ani jiné novější funkce.
- Commity: krátká zpráva v angličtině, malými písmeny (viz `git log`).

## Stav projektu

- Poslední tag `v2.1`. `branch-alias` v `composer.json` (`dev-master: 2.0-dev`) neodpovídá (výchozí větev je `main`).
- Úpravy probíhají po krocích podle analýzy z 2026-12-13. Další krok vždy odsouhlasí uživatel.
- Práce na 2.2 se dělá ve větvi `fixes-v2.2`, bez změn, které by rozbily zpětnou kompatibilitu.

## Plán pro 3.0 (změny, které rozbijí zpětnou kompatibilitu, odložené rozhodnutím uživatele)

- Trait `FileObject`: nahradit `public readonly bool $isImage` soukromou cache a nechat jen metodu `isImage()`. Pak půjdou z `phpstan.neon` odstranit obě výjimky (`property.readOnlyAssignNotInConstructor`, `property.uninitializedReadonly`).
- CSV streamy: výchozí uvozovky `'` → `"` a escape znak `'\\'` → `''` (RFC 4180). Ve 2.x zůstávají `'` a `'\\'`, protože by jinak přestaly jít číst existující soubory.
