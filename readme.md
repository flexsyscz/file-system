Flexsys File System
===================

[![Tests](https://github.com/flexsyscz/file-system/actions/workflows/tests.yml/badge.svg)](https://github.com/flexsyscz/file-system/actions/workflows/tests.yml)

Using this library helps you to manage your assets, uploads and other resources in [Nette](https://nette.org) applications:

- typed application directories (`AppDirectory`, `DataDirectory`, `WwwDirectory`, …) with safe file operations
- uploaded files wrapper with randomized names and image optimization
- CSV stream reader and writer with file locking

See [CHANGELOG](CHANGELOG.md) for the list of changes.


Requirements
------------

- PHP 8.4 or higher
- extensions `gd` and `fileinfo`
- optional extension `exif` (fixes the orientation of photos in `ImageHelper`)


Installation
------------

```shell
composer require flexsyscz/file-system
```


Directories
-----------

Each directory is a separate class, so they can be autowired independently. All paths passed to their methods are
relative to the directory and must not point outside of it, otherwise `InvalidArgumentException` is thrown.
The directory is created automatically unless `autoCreateDir: false` is passed.

```neon
services:
	- Flexsyscz\FileSystem\Directories\DocumentRoot(%wwwDir%)
	- Flexsyscz\FileSystem\Directories\DataDirectory(%wwwDir%/data)
	- Flexsyscz\FileSystem\Directories\TempDirectory(%tempDir%)
```

```php
use Flexsyscz\FileSystem\Directories\DataDirectory;

final class AvatarStorage
{
	public function __construct(
		private DataDirectory $dataDir,
	) {
	}


	public function save(int $userId, string $content): string
	{
		$file = "avatars/$userId.jpg";
		$this->dataDir->write($file, $content);
		return $this->dataDir->getRelativePath($file); // 'data/avatars/123.jpg', relative to the document root
	}
}
```

Available methods: `getAbsolutePath()`, `getRelativePath()`, `read()`, `readLines()`, `write()`, `rename()`, `copy()`,
`createDir()`, `delete()` and `exists()`. Calling `delete()` without an argument deletes the whole directory.


Uploads
-------

`Container` wraps `Nette\Http\FileUpload` and exposes its sanitized name, size and MIME type detected from the content.

```php
use Flexsyscz\FileSystem\Uploads\Container;
use Flexsyscz\FileSystem\Uploads\Receiver;

$receiver = new Receiver;
$receiver->save($fileUpload, function (Container $file) use ($dataDir): void {
	if (!$file->isOk()) {
		return;
	}

	if ($file->isImage()) {
		$dataDir->createDir('photos'); // Image::save() does not create directories, moveUpload() does
		$file->getOptimizedImage(1920, 1080) // fixes EXIF orientation and shrinks the image
			->save($dataDir->getAbsolutePath('photos/' . $file->getRandomizedName()));
	} else {
		$file->moveUpload($dataDir->getAbsolutePath('files/' . $file->getRandomizedName()));
	}
});
```

`getRandomizedName()` returns the name prefixed with a random string, e.g. `k3j9x0a1b2_photo.jpg`. Length, charset
and the way of composing can be changed: `getRandomizedName(6, '0-9', fn($prefix, $name) => "$name-$prefix")`.

`getTemporaryFile()`, `getContents()` and `getSuggestedExtension()` (detected from the content, e.g. `png`) are
passed through from `FileUpload`; after `moveUpload()` the temporary file is the new location.

`ImageHelper::getOptimizedImage()` can be used directly with a file path as well.


CSV streams
-----------

```php
use Flexsyscz\FileSystem\Streams\Csv\CsvStreamReader;
use Flexsyscz\FileSystem\Streams\Csv\CsvStreamWriter;

$writer = (new CsvStreamWriter)->open('export.csv'); // exclusive lock, UTF-8 BOM is written by default
$writer->write(['id', 'name']);
$writer->write([1, 'Alice']);
$writer->close();

$reader = (new CsvStreamReader)->open('export.csv'); // shared lock, UTF-8 BOM is skipped
while (($row = $reader->read()) !== false) {
	$item = $reader->map($row, ['id', 'name']); // ArrayHash with keys id and name
}
$reader->close();
```

The default format is delimiter `;`, enclosure `'` and escape character `\`. Other values can be passed to `read()`
and `write()`, e.g. `write($row, ',', '"', '')` for RFC 4180.


Development
-----------

```shell
vendor/bin/tester -p php -C tests     # tests
vendor/bin/phpstan analyse            # static analysis, level 9
```

Coding standard is checked by [DressCode](https://dresscode.run) with the Nette preset (`dresscode.neon`).
It runs on PHP 8.4+ in its own environment and reads the target PHP version from `composer.json`:

```shell
composer create-project dresscode/dresscode temp/dresscode --no-dev
php temp/dresscode/bin/dresscode check   # or fix
```


License
-------

New BSD License or GNU GPL 2.0 or 3.0, see [LICENSE](LICENSE).
