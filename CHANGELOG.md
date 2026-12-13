Changelog
=========

2.2 (2026-12-13)
----------------

**Upgrade notes**

- PHP is limited to 8.1 - 8.4.
- Extension `exif` is optional. Without it `ImageHelper::getOptimizedImage()` does not fix the orientation of photos. Extension `fileinfo` and `nette/utils` 4.0.4 are required.
- Paths pointing outside the directory, e.g. `../file.txt`, throw `InvalidArgumentException`. `getRelativePath()` throws it for a path outside the document root.
- `CsvStreamReader` locks the file with a shared lock, so several readers do not block each other.
- `CsvStreamWriter` truncates the file after it gets the lock. Previously the file was emptied before locking.

**Added**

- `Container::getTemporaryFile()`, `getContents()` and `getSuggestedExtension()`.
- Added documentation, license and continuous integration.

**Fixed**

- Directory: a file named `0` was treated as the directory itself, and `getRelativePath()` returned a wrong path for paths outside the document root.
- `Container::getOptimizedImage()` ignored the width, height and flags.
- `isImage()` detects the same image types as `Nette\Utils\Image`.
- `ImageHelper` fixes mirrored EXIF orientations 2, 4, 5 and 7 too.
- CSV streams close file handles, also when the stream is not closed explicitly, and the reader skips a UTF-8 BOM.


Older versions
--------------

See [commits](https://github.com/flexsyscz/file-system/commits/v2.1).
