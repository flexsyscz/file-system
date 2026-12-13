<?php declare(strict_types=1);

namespace Tests\Uploads;

use Flexsyscz\FileSystem\Exceptions\InvalidArgumentException;
use Flexsyscz\FileSystem\Files\ImageFile;
use Flexsyscz\FileSystem\Uploads\Container;
use Flexsyscz\FileSystem\Uploads\Receiver;
use Nette\Http\FileUpload;
use Nette\Utils\FileSystem;
use Nette\Utils\Image;
use Nette\Utils\ImageColor;
use Tester\Assert;
use Tester\TestCase;

require __DIR__ . '/../bootstrap.php';


/**
 * @testCase
 */
class ContainerTest extends TestCase
{
	public function tearDown(): void
	{
		FileSystem::delete(TempDir);
	}


	public function testTextFile(): void
	{
		$container = new Container($this->createUpload('My Document.txt', 'hello world'));

		Assert::true($container->isOk());
		Assert::same(UPLOAD_ERR_OK, $container->getError());
		Assert::same('My-Document.txt', $container->name);
		Assert::same(11, $container->size);
		Assert::same('text/plain', $container->type);
		Assert::false($container->isImage);
		Assert::false($container->isImage());
	}


	public function testImageFile(): void
	{
		$container = new Container($this->createImageUpload('photo.png', 200, 100));

		Assert::type(ImageFile::class, $container);
		Assert::same('image/png', $container->type);
		Assert::true($container->isImage);
		Assert::true($container->isImage());
	}


	public function testImageWithWrongExtension(): void
	{
		// type is detected from the content, the extension is fixed by FileUpload::getSanitizedName()
		$container = new Container($this->createImageUpload('photo.txt', 10, 10));

		Assert::same('image/png', $container->type);
		Assert::true($container->isImage());
		Assert::same('photo.png', $container->name);
	}


	public function testFailedUpload(): void
	{
		$container = new Container(new FileUpload([
			'name' => 'big.jpg',
			'size' => 0,
			'tmp_name' => '',
			'error' => UPLOAD_ERR_INI_SIZE,
		]));

		Assert::false($container->isOk());
		Assert::same(UPLOAD_ERR_INI_SIZE, $container->getError());
		Assert::null($container->type);
		Assert::false($container->isImage());
	}


	public function testGetOptimizedImageResizes(): void
	{
		$container = new Container($this->createImageUpload('photo.png', 200, 100));

		$image = $container->getOptimizedImage(50);
		Assert::same(50, $image->getWidth());
		Assert::same(25, $image->getHeight());

		$image = $container->getOptimizedImage(50, 50, Image::Stretch);
		Assert::same(50, $image->getWidth());
		Assert::same(50, $image->getHeight());

		$image = $container->getOptimizedImage();
		Assert::same(200, $image->getWidth());
		Assert::same(100, $image->getHeight());
	}


	public function testMoveUpload(): void
	{
		$upload = $this->createUpload('file.txt', 'content');
		$source = $upload->getTemporaryFile();
		$container = new Container($upload);

		$dest = TempDir . '/storage/sub/file.txt';
		$container->moveUpload($dest);

		Assert::false(is_file($source));
		Assert::same('content', FileSystem::read($dest));
		Assert::same($dest, $container->getTemporaryFile(), 'points to the new location after move');
		Assert::same('content', $container->getContents());
	}


	public function testTemporaryFileAndContents(): void
	{
		$upload = $this->createUpload('file.txt', 'hello world');
		$container = new Container($upload);

		Assert::same($upload->getTemporaryFile(), $container->getTemporaryFile());
		Assert::same('hello world', $container->getContents());
	}


	public function testSuggestedExtension(): void
	{
		// detected from the content, not from the name
		Assert::same('png', (new Container($this->createImageUpload('photo.txt', 10, 10)))->getSuggestedExtension());

		$image = TempDir . '/upload/photo.bin';
		Image::fromBlank(10, 10)->save($image, type: Image::JPEG);
		Assert::same('jpeg', (new Container(self::fileUploadFromPath($image)))->getSuggestedExtension());
	}


	public function testFailedUploadHasNoContents(): void
	{
		$container = new Container(new FileUpload([
			'name' => 'big.jpg',
			'size' => 0,
			'tmp_name' => '',
			'error' => UPLOAD_ERR_INI_SIZE,
		]));

		Assert::same('', $container->getTemporaryFile());
		Assert::null($container->getContents());
		Assert::null($container->getSuggestedExtension());
	}


	public function testRandomizedName(): void
	{
		$container = new Container($this->createUpload('photo.txt', 'x'));

		Assert::match('~^[0-9a-z]{10}_photo\.txt$~', $container->getRandomizedName());
		Assert::match('~^[A-F]{4}_photo\.txt$~', $container->getRandomizedName(4, 'A-F'));
		Assert::match(
			'~^photo\.txt\.[0-9a-z]{6}$~',
			$container->getRandomizedName(6, mapper: fn(string $prefix, string $name): string => "$name.$prefix"),
		);
	}


	public function testRandomizedNameInvalidArguments(): void
	{
		$container = new Container($this->createUpload('photo.txt', 'x'));

		Assert::exception(fn() => $container->getRandomizedName(0), InvalidArgumentException::class);
		Assert::exception(fn() => $container->getRandomizedName(10, ''), InvalidArgumentException::class);
		Assert::exception(
			fn() => $container->getRandomizedName(mapper: fn() => 123),
			InvalidArgumentException::class,
			'Mapper must return a string, int returned.',
		);
	}


	public function testReceiver(): void
	{
		$receiver = new Receiver;
		$upload = $this->createUpload('file.txt', 'content');

		Assert::type(Container::class, $receiver->getContainer($upload));

		$receivedName = null;
		$receiver->save($upload, function (Container $container) use (&$receivedName): void {
			$receivedName = $container->name;
		});
		Assert::same('file.txt', $receivedName);
	}


	private function createUpload(string $name, string $content): FileUpload
	{
		$path = TempDir . '/upload/' . $name;
		FileSystem::write($path, $content);
		return self::fileUploadFromPath($path);
	}


	/**
	 * @param int<1, max> $width
	 * @param int<1, max> $height
	 */
	private function createImageUpload(string $name, int $width, int $height): FileUpload
	{
		$path = TempDir . '/upload/' . $name;
		FileSystem::createDir(dirname($path));
		Image::fromBlank($width, $height, ImageColor::rgb(255, 0, 0))->save($path, type: Image::PNG);
		return self::fileUploadFromPath($path);
	}


	/**
	 * new FileUpload(string $path) is not supported by nette/http 3.3.0, the array form works in all 3.3.x
	 */
	private static function fileUploadFromPath(string $path): FileUpload
	{
		return new FileUpload([
			'name' => basename($path),
			'size' => (int) filesize($path),
			'tmp_name' => $path,
			'error' => UPLOAD_ERR_OK,
		]);
	}
}

(new ContainerTest)->run();
