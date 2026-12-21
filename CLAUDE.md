# CLAUDE.md

Knihovna `flexsyscz/file-system`: správa adresářů aplikace, uploadů (nad `nette/http`), CSV streamů a úprav obrázků (nad `nette/utils`).

Společná pravidla knihoven (PHP verze, DressCode, CI, konvence, vydávání) jsou v nadřazeném `../CLAUDE.md`. Tady je jen to, co je specifické pro tento balíček.

## Prostředí

- Větev `3.0-dev` podporuje **PHP 8.4 a vyšší** (testuje se 8.4–8.6), řada 2.x na `main` zůstává na 8.1–8.4. Composer a PHPStan spouštět pod PHP 8.4. Lokální `vendor` je společný pro obě větve, po přepnutí větve spustit `composer update`.
- Povinná rozšíření: `ext-gd`, `ext-fileinfo`. Volitelné (`suggest`): `ext-exif`, bez něj `ImageHelper` neopravuje orientaci fotek. Všechna jsou ve všech brew verzích.
- Závislosti: `nette/http ^3.4.3`, `nette/utils ^4.0.4`. Dev: `nette/tester`, `phpstan/phpstan-nette` (PHPStan 2).
- Autoload: PSR-4 `Flexsyscz\FileSystem\` → `src/`. Cesta k souboru musí odpovídat namespace.
- `@` musí mít komentář s důvodem na stejném řádku: `// @ - důvod`.

## Příkazy

```sh
# testy na všech podporovaných verzích PHP
for v in 8.4 8.5 8.6; do
  PHP="$(brew --prefix)/opt/php@$v/bin/php"
  echo "== PHP $v"; "$PHP" vendor/bin/tester -p "$PHP" -C tests || break
done

# statická analýza (level 9, src/ i tests/)
"$(brew --prefix)/opt/php@8.4/bin/php" vendor/bin/phpstan analyse

./check-cs.sh            # DressCode kontrola
./fix-cs.sh              # DressCode oprava
```

## Struktura

- `src/Directories/`: abstraktní `Directory` (operace s relativní cestou přes `Nette\Utils\FileSystem`), `DocumentRoot` (kořen pro `getRelativePath()`), konkrétní final třídy `App/Assets/Config/Data/Log/Temp/WwwDirectory` (jen typové rozlišení pro DI autowiring).
- `src/Uploads/`: `Receiver` (vytváří `Container` z `FileUpload`), `Container` (readonly obal nad `FileUpload`).
- `src/Files/`: `ImageFile` (interface), `FileObject` (trait s `isImage()`), `ImageHelper` (EXIF orientace a resize).
- `src/Streams/`: interfacy `StreamReader`/`StreamWriter` a implementace `Csv/CsvStreamReader`, `Csv/CsvStreamWriter`.
- `src/Exceptions/`: vlastní výjimky knihovny.
- `tests/`: Nette Tester, `tests/bootstrap.php`; testy jsou `*Test.php` a používají `TestCase` s anotací `@testCase` (každá metoda běží ve vlastním procesu).
  - Dočasné soubory patří jen do konstanty `TempDir` (`tests/temp/<pid>`, definuje ji bootstrap). Test ji v `tearDown()` maže přes `FileSystem::delete(TempDir)`.
  - `tests/temp`, `tests/log` a `tests/*/output` jsou v `tests/.gitignore`.

## Stav projektu

- Aktuální verze je **v2.2** (tag na `main`, vydaná 2026-12-13 přes PR #1), větev `release/2.2`. `branch-alias` `dev-main: 2.2-dev`.
- Body z analýzy z 2026-12-13, které jdou udělat bez rozbití zpětné kompatibility, jsou hotové. Další změny zatím nejsou naplánované.
- Změny se dělají ve vlastní větvi a do `main` jdou přes pull request na GitHubu.

## Plán pro 3.0 (změny, které rozbijí zpětnou kompatibilitu, odložené rozhodnutím uživatele)

- Trait `FileObject`: nahradit `public readonly bool $isImage` soukromou cache a nechat jen metodu `isImage()`. Pak půjdou z `phpstan.neon` odstranit obě výjimky (`property.readOnlyAssignNotInConstructor`, `property.uninitializedReadonly`).
- CSV streamy: výchozí uvozovky `'` → `"` a escape znak `'\\'` → `''` (RFC 4180). Ve 2.x zůstávají `'` a `'\\'`, protože by jinak přestaly jít číst existující soubory.
