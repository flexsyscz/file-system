<?php

declare(strict_types=1);

namespace Tests\Files;

use Flexsyscz\FileSystem\Directories\AppDirectory;
use Flexsyscz\FileSystem\Directories\AssetsDirectory;
use Flexsyscz\FileSystem\Directories\ConfigDirectory;
use Flexsyscz\FileSystem\Directories\DataDirectory;
use Flexsyscz\FileSystem\Directories\Directory;
use Flexsyscz\FileSystem\Directories\DocumentRoot;
use Flexsyscz\FileSystem\Directories\LogDirectory;
use Flexsyscz\FileSystem\Directories\TempDirectory;
use Flexsyscz\FileSystem\Directories\WwwDirectory;
use Flexsyscz\FileSystem\Exceptions\InvalidArgumentException;
use Nette\Utils\FileSystem;
use Tester\Assert;
use Tester\TestCase;

require __DIR__ . '/../bootstrap.php';


/**
 * @testCase
 */
class DirectoriesTest extends TestCase
{
	private DocumentRoot $documentRoot;


	public function setUp(): void
	{
		$this->documentRoot = new DocumentRoot(TempDir . '/www');
	}


	public function tearDown(): void
	{
		FileSystem::delete(TempDir);
	}


	/**
	 * @return array<array{class-string<Directory>, string, string}>
	 */
	public function getDirectories(): array
	{
		return [
			[AppDirectory::class, 'app', 'bin/test.txt'],
			[ConfigDirectory::class, 'config', 'local/config.neon'],
			[LogDirectory::class, 'log', 'errors/error.log'],
			[TempDirectory::class, 'temp', 'cache/test.txt'],
			[WwwDirectory::class, 'www', 'images/hello.jpg'],
			[AssetsDirectory::class, 'www/assets', 'dist/main.js'],
			[DataDirectory::class, 'www/data', 'users/profile.jpg'],
		];
	}


	/**
	 * @param class-string<Directory> $class
	 * @dataProvider getDirectories
	 */
	public function testBasicOperations(string $class, string $dirName, string $file): void
	{
		$dir = new $class(TempDir . '/' . $dirName, $this->documentRoot);

		Assert::same(FileSystem::normalizePath(TempDir . '/' . $dirName), $dir->getAbsolutePath());
		Assert::true($dir->exists(), 'directory is auto-created');

		$dir->createDir(dirname($file));
		Assert::true($dir->exists(dirname($file)));

		$dir->write($file, 'content');
		Assert::true($dir->exists($file));
		Assert::same('content', $dir->read($file));
		Assert::same(FileSystem::normalizePath(TempDir . '/' . $dirName . '/' . $file), $dir->getAbsolutePath($file));

		$dir->delete();
		Assert::false($dir->exists());
	}


	public function testAutoCreateDisabled(): void
	{
		$dir = new DataDirectory(TempDir . '/www/data', $this->documentRoot, autoCreateDir: false);
		Assert::false($dir->exists());
	}


	public function testRelativePath(): void
	{
		$www = new WwwDirectory(TempDir . '/www', $this->documentRoot);
		Assert::same('images/hello.jpg', $www->getRelativePath('images/hello.jpg'));

		$data = new DataDirectory(TempDir . '/www/data', $this->documentRoot);
		Assert::same('data/users/profile.jpg', $data->getRelativePath('users/profile.jpg'));
	}


	public function testRelativePathOutsideDocumentRoot(): void
	{
		$log = new LogDirectory(TempDir . '/log', $this->documentRoot);
		Assert::exception(
			fn() => $log->getRelativePath('error.log'),
			InvalidArgumentException::class,
			'%a%is outside the document root%a%',
		);

		// sibling directory sharing the document root's name as a prefix
		$sibling = new DataDirectory(TempDir . '/www-data', $this->documentRoot);
		Assert::exception(
			fn() => $sibling->getRelativePath('file.txt'),
			InvalidArgumentException::class,
		);
	}


	public function testTrailingSeparatorIsNormalized(): void
	{
		$documentRoot = new DocumentRoot(TempDir . '/www/');
		Assert::same(FileSystem::normalizePath(TempDir . '/www'), $documentRoot->path);

		$data = new DataDirectory(TempDir . '/www/data/', $documentRoot);
		Assert::same(FileSystem::normalizePath(TempDir . '/www/data'), $data->getAbsolutePath());
		Assert::same('data/a.txt', $data->getRelativePath('a.txt'));
	}


	public function testEmptyDirPathIsRejected(): void
	{
		Assert::exception(fn() => new DocumentRoot(''), InvalidArgumentException::class);
		Assert::exception(fn() => new DataDirectory('.', $this->documentRoot), InvalidArgumentException::class);
	}


	public function testZeroIsValidFileName(): void
	{
		$dir = new DataDirectory(TempDir . '/www/data', $this->documentRoot);
		$dir->write('0', 'zero');
		$dir->write('keep.txt', 'keep');

		Assert::same(FileSystem::normalizePath(TempDir . '/www/data/0'), $dir->getAbsolutePath('0'));
		Assert::same('zero', $dir->read('0'));

		$dir->delete('0');
		Assert::false($dir->exists('0'));
		Assert::true($dir->exists('keep.txt'), 'delete(\'0\') must not delete the whole directory');
	}


	/**
	 * @return array<array{string}>
	 */
	public function getTraversalPaths(): array
	{
		return [
			['..'],
			['../secret.txt'],
			['../../etc/passwd'],
			['sub/../../secret.txt'],
			['..\\secret.txt'],
			['../data-other/file.txt'],
		];
	}


	/**
	 * @dataProvider getTraversalPaths
	 */
	public function testPathTraversalIsRejected(string $path): void
	{
		$dir = new DataDirectory(TempDir . '/www/data', $this->documentRoot);
		FileSystem::write(TempDir . '/www/secret.txt', 'secret');

		Assert::exception(fn() => $dir->getAbsolutePath($path), InvalidArgumentException::class, '%a%is outside the directory%a%');
		Assert::exception(fn() => $dir->read($path), InvalidArgumentException::class);
		Assert::exception(fn() => $dir->write($path, 'x'), InvalidArgumentException::class);
		Assert::exception(fn() => $dir->delete($path), InvalidArgumentException::class);
		Assert::exception(fn() => $dir->exists($path), InvalidArgumentException::class);
		Assert::exception(fn() => $dir->copy('a.txt', $path), InvalidArgumentException::class);
		Assert::exception(fn() => $dir->rename($path, 'b.txt'), InvalidArgumentException::class);

		Assert::same('secret', FileSystem::read(TempDir . '/www/secret.txt'));
	}


	public function testPathsInsideDirectoryAreAllowed(): void
	{
		$dir = new DataDirectory(TempDir . '/www/data', $this->documentRoot);
		$base = FileSystem::normalizePath(TempDir . '/www/data');

		Assert::same($base . DIRECTORY_SEPARATOR . 'b.txt', $dir->getAbsolutePath('a/../b.txt'));
		Assert::same($base . DIRECTORY_SEPARATOR . 'a' . DIRECTORY_SEPARATOR . 'b.txt', $dir->getAbsolutePath('./a//b.txt'));
		Assert::same($base . DIRECTORY_SEPARATOR . 'etc' . DIRECTORY_SEPARATOR . 'passwd', $dir->getAbsolutePath('/etc/passwd'));
		Assert::same($base, $dir->getAbsolutePath('a/..'));
	}


	public function testReadLines(): void
	{
		$dir = new DataDirectory(TempDir . '/www/data', $this->documentRoot);
		$dir->write('lines.txt', "first\nsecond\n");

		Assert::same(['first', 'second'], iterator_to_array($dir->readLines('lines.txt'), false));
		Assert::same(["first\n", "second\n"], iterator_to_array($dir->readLines('lines.txt', stripNewLines: false), false));
	}


	public function testRenameAndCopy(): void
	{
		$dir = new DataDirectory(TempDir . '/www/data', $this->documentRoot);
		$dir->write('a.txt', 'A');

		$dir->copy('a.txt', 'b.txt');
		Assert::same('A', $dir->read('b.txt'));
		Assert::true($dir->exists('a.txt'));

		$dir->rename('b.txt', 'c.txt');
		Assert::false($dir->exists('b.txt'));
		Assert::same('A', $dir->read('c.txt'));

		$dir->delete('c.txt');
		Assert::false($dir->exists('c.txt'));
		Assert::true($dir->exists('a.txt'));
	}
}

(new DirectoriesTest)->run();
