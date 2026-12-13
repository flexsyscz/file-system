# CLAUDE.md

Knihovna `flexsyscz/file-system`: správa adresářů aplikace, uploadů (nad `nette/http`), CSV streamů a úprav obrázků (nad `nette/utils`).

## Prostředí a podporované verze

- PHP `8.1 - 8.4` (`require.php` v `composer.json`); testuje se na **PHP 8.1, 8.2, 8.3 a 8.4** (brew: `php@8.1` … `php@8.4`, binárky v `$(brew --prefix)/opt/php@X.Y/bin/php`).
- Výchozí `php` v systému je novější (8.6), na testy ho **nepoužívat**. Není to podporovaná verze.
- Povinná rozšíření: `ext-gd`, `ext-fileinfo`. Volitelné (`suggest`): `ext-exif`, bez něj `ImageHelper` neopravuje orientaci fotek. Všechna jsou ve všech brew verzích.
- Závislosti: `nette/http ^3.3`, `nette/utils ^4.0.4`. Dev: `nette/tester`, `phpstan/phpstan-nette` (PHPStan 2). Coding standard (DressCode) není závislost projektu, běží ve vlastním prostředí, viz níže.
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

# coding standard (DressCode, preset nette)
./check-cs.sh            # kontrola, další argumenty jdou do DressCode (cesta, --diff, …)
./fix-cs.sh              # oprava
```

`run-tests.sh` (PHPStan + testy na 8.1–8.4), `check-cs.sh` a `fix-cs.sh` jsou lokální skripty, ignorované v gitu. Jsou v POSIX sh (`#!/usr/bin/env sh`) a fungují přes `sh`, `bash`, `zsh` i `./skript.sh`. Bez bashismů a zshismů: žádná pole ani glob kvalifikátory, žádné spoléhání na rozdělení proměnné na slova (zsh ho nedělá). Testeru se vždy musí předat `-p <php>`, jinak testy poběží na výchozím `php` z PATH (8.6).

### DressCode (coding standard)

- [DressCode](https://dresscode.run) (`dresscode/dresscode ^1.4`) nahradil opuštěný `nette/coding-standard`. Konfigurace je v `dresscode.neon`: preset `nette`, cesty `src` a `tests`.
- Sám běží jen na PHP 8.4–8.6, proto má vlastní prostředí v `temp/dresscode` (ignorované v gitu). `check-cs.sh` a `fix-cs.sh` ho při prvním spuštění založí přes `composer create-project` pod brew `php@8.4`. Aktualizace: smazat `temp/dresscode`.
- Cílovou verzi kódu čte z `require.php` v `composer.json` (hlavička výstupu: `Target PHP 8.1`) a nezapíše syntaxi novější než PHP 8.1.
- Exit kód: 0 čisto, 1 nálezy, 2 chyba souboru, 3 chyba konfigurace nebo příkazu.
- Riskantní opravy (mění chování) se nedělají automaticky: `./fix-cs.sh --fix-risky=<rozhodnutí>` po posouzení.
- `@` musí mít komentář s důvodem na stejném řádku: `// @ - důvod`.
- `dresscode explain <klíč>` vysvětlí pravidlo z nálezu.

## CI

- GitHub Actions `.github/workflows/tests.yml` (remote `github-file-system`, repozitář `flexsyscz/file-system`):
  - testy na PHP 8.1–8.4 s nejnovějšími závislostmi a navíc PHP 8.1 s `--prefer-lowest`;
  - PHPStan na 8.1;
  - coding standard: DressCode na PHP 8.4, instalovaný přes `create-project` do `temp/dresscode`.
- Lock se necommituje, CI vždy řeší závislosti znovu. Nové API závislostí proto používej jen se zvýšením spodní hranice v `composer.json`. Lokálně se to dá ověřit `composer update --prefer-lowest` v kopii projektu pod PHP 8.1.
- `.gitattributes` vyřazuje z dist balíčku testy, CI, skripty, `phpstan.neon`, `dresscode.neon` a `CLAUDE.md`. Nový vývojový soubor do něj přidej.
- Remote `gitlab-docker` je lokální GitLab bez CI.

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

- Nette coding standard (kontroluje DressCode):
  - taby;
  - `<?php declare(strict_types=1);` na prvním řádku;
  - metody rozhraní bez `public`;
  - bez phpDoc anotací, které jen opakují nativní typ;
  - PascalCase konstanty, abecedně řazené `use`, trailing comma ve víceřádkových signaturách.
- PHPStan level 9 musí projít bez chyb. Výjimky dávat do `phpstan.neon`, ne jako `@phpstan-ignore-line`.
- Kód musí běžet na PHP 8.1: žádné typované konstanty, `readonly class`, property hooks, asymetrická viditelnost ani jiné novější funkce.
- Commity: krátká zpráva v angličtině, malými písmeny (viz `git log`).

## Stav projektu

- Aktuální verze je **v2.2** (tag na `main`, vydaná 2026-12-13 přes PR #1). `branch-alias` zůstává `dev-main: 2.2-dev`, zvednout ho až s dalšími změnami.
- Body z analýzy z 2026-12-13, které jdou udělat bez rozbití zpětné kompatibility, jsou hotové. Další změny zatím nejsou naplánované.
- Další krok vždy odsouhlasí uživatel. Změny se dělají ve vlastní větvi a do `main` jdou přes pull request na GitHubu (`gh` je v `/opt/homebrew/bin/gh`, mimo PATH tohoto shellu).
- Tagy jsou lightweight (bez anotace), ve tvaru `vX.Y` nebo `vX.Y.Z`.

## Plán pro 3.0 (změny, které rozbijí zpětnou kompatibilitu, odložené rozhodnutím uživatele)

- Trait `FileObject`: nahradit `public readonly bool $isImage` soukromou cache a nechat jen metodu `isImage()`. Pak půjdou z `phpstan.neon` odstranit obě výjimky (`property.readOnlyAssignNotInConstructor`, `property.uninitializedReadonly`).
- CSV streamy: výchozí uvozovky `'` → `"` a escape znak `'\\'` → `''` (RFC 4180). Ve 2.x zůstávají `'` a `'\\'`, protože by jinak přestaly jít číst existující soubory.
