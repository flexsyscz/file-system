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
