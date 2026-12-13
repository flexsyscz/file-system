<?php declare(strict_types=1);

namespace Tests\Files;

use Flexsyscz\FileSystem\Files\ImageHelper;
use Flexsyscz\FileSystem\Uploads\Container;
use Nette\Http\FileUpload;
use Nette\Utils\FileSystem;
use Nette\Utils\Image;
use Nette\Utils\ImageColor;
use Tester\Assert;
use Tester\Environment;
use Tester\TestCase;

require __DIR__ . '/../bootstrap.php';


/**
 * @testCase
 */
class ImageHelperTest extends TestCase
{
	/** stored image: grid of 3 × 2 blocks, each of its own color */
	private const Block = 20;
	private const Columns = 3;
	private const Rows = 2;
	private const Colors = [
		[[255, 0, 0], [0, 255, 0], [0, 0, 255]],
		[[255, 255, 0], [255, 0, 255], [0, 255, 255]],
	];


	public function setUp(): void
	{
		if (!function_exists('exif_read_data')) {
			Environment::skip('ext-exif is required.');
		}

		FileSystem::createDir(TempDir);
	}


	public function tearDown(): void
	{
		FileSystem::delete(TempDir);
	}


	/**
	 * @return array<array{int}>
	 */
	public function getOrientations(): array
	{
		return array_map(fn(int $orientation): array => [$orientation], range(1, 8));
	}


	/**
	 * @dataProvider getOrientations
	 */
	public function testOrientation(int $orientation): void
	{
		$file = $this->createJpeg($orientation);
		$exif = exif_read_data($file);
		Assert::same($orientation, is_array($exif) ? $exif['Orientation'] : null, 'test file contains the EXIF orientation');

		$this->assertDisplayed($orientation, ImageHelper::getOptimizedImage($file));
	}


	public function testWithoutExif(): void
	{
		$file = TempDir . '/plain.jpg';
		$this->createStoredImage()->save($file, 100, Image::JPEG);

		$this->assertDisplayed(1, ImageHelper::getOptimizedImage($file));
	}


	public function testInvalidOrientationIsIgnored(): void
	{
		$this->assertDisplayed(1, ImageHelper::getOptimizedImage($this->createJpeg(9)));
	}


	public function testUploadWithOrientationAndResize(): void
	{
		$file = $this->createJpeg(6); // rotated by 90°, 60 × 40 is displayed as 40 × 60
		$container = new Container(new FileUpload([
			'name' => 'photo.jpg',
			'size' => (int) filesize($file),
			'tmp_name' => $file,
			'error' => UPLOAD_ERR_OK,
		]));

		$image = $container->getOptimizedImage(20);
		Assert::same(20, $image->getWidth());
		Assert::same(30, $image->getHeight());
	}


	/**
	 * Checks the center of every block in the displayed image. The expected position is derived from the EXIF
	 * definition (which side of the stored image is the top and which the left one), independently of the implementation.
	 */
	private function assertDisplayed(int $orientation, Image $image): void
	{
		$width = self::Columns * self::Block;
		$height = self::Rows * self::Block;
		$transposed = $orientation >= 5;
		Assert::same($transposed ? $height : $width, $image->getWidth(), "width for orientation $orientation");
		Assert::same($transposed ? $width : $height, $image->getHeight(), "height for orientation $orientation");

		foreach (self::Colors as $row => $colors) {
			foreach ($colors as $column => $expected) {
				$x = $column * self::Block + intdiv(self::Block, 2);
				$y = $row * self::Block + intdiv(self::Block, 2);
				[$displayedX, $displayedY] = match ($orientation) {
					2 => [$width - 1 - $x, $y],
					3 => [$width - 1 - $x, $height - 1 - $y],
					4 => [$x, $height - 1 - $y],
					5 => [$y, $x],
					6 => [$height - 1 - $y, $x],
					7 => [$height - 1 - $y, $width - 1 - $x],
					8 => [$y, $width - 1 - $x],
					default => [$x, $y],
				};

				$rgb = $image->colorAt($displayedX, $displayedY);
				$actual = [($rgb >> 16) & 0xFF, ($rgb >> 8) & 0xFF, $rgb & 0xFF];
				foreach ($expected as $channel => $value) {
					Assert::true(
						abs($actual[$channel] - $value) < 64, // JPEG is lossy
						sprintf(
							'orientation %d, block [%d, %d]: expected rgb(%s), got rgb(%s)',
							$orientation,
							$column,
							$row,
							implode(', ', $expected),
							implode(', ', $actual),
						),
					);
				}
			}
		}
	}


	private function createStoredImage(): Image
	{
		$image = Image::fromBlank(self::Columns * self::Block, self::Rows * self::Block);
		foreach (self::Colors as $row => $colors) {
			foreach ($colors as $column => [$red, $green, $blue]) {
				$image->filledRectangleWH(
					$column * self::Block,
					$row * self::Block,
					self::Block,
					self::Block,
					ImageColor::rgb($red, $green, $blue),
				);
			}
		}

		return $image;
	}


	/**
	 * Creates a JPEG with an EXIF segment containing only the tag Orientation.
	 */
	private function createJpeg(int $orientation): string
	{
		$jpeg = $this->createStoredImage()->toString(Image::JPEG, 100);

		$tiff = 'MM' . pack('n', 42) . pack('N', 8) // big-endian TIFF header, IFD0 at offset 8
			. pack('n', 1) // one entry
			. pack('nnN', 0x0112, 3, 1) . pack('nn', $orientation, 0) // Orientation, SHORT, count 1, value
			. pack('N', 0); // no next IFD
		$app1 = "Exif\0\0" . $tiff;
		$segment = "\xFF\xE1" . pack('n', strlen($app1) + 2) . $app1;

		$file = TempDir . "/orientation-$orientation.jpg";
		FileSystem::write($file, substr($jpeg, 0, 2) . $segment . substr($jpeg, 2)); // right after SOI
		return $file;
	}
}

(new ImageHelperTest)->run();
