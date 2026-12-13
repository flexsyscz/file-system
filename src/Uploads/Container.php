<?php declare(strict_types=1);

namespace Flexsyscz\FileSystem\Uploads;

use Flexsyscz\FileSystem\Exceptions\InvalidArgumentException;
use Flexsyscz\FileSystem\Files\FileObject;
use Flexsyscz\FileSystem\Files\ImageFile;
use Flexsyscz\FileSystem\Files\ImageHelper;
use Nette\Http\FileUpload;
use Nette\Utils\Image;
use Nette\Utils\ImageException;
use Nette\Utils\Random;


final class Container implements ImageFile
{
	use FileObject;

	public readonly string $name;
	public readonly int $size;
	public readonly ?string $type;


	public function __construct(
		private readonly FileUpload $fileUpload,
	) {
		$this->name = $fileUpload->getSanitizedName();
		$this->size = $fileUpload->getSize();
		$this->type = $fileUpload->getContentType();
		$this->isImage = $fileUpload->isImage();
	}


	public function isOk(): bool
	{
		return $this->fileUpload->isOk();
	}


	public function getError(): int
	{
		return $this->fileUpload->getError();
	}


	public function moveUpload(string $dest): void
	{
		$this->fileUpload->move($dest);
	}


	/**
	 * Returns the path to the uploaded file; after moveUpload() it is the new location.
	 */
	public function getTemporaryFile(): string
	{
		return $this->fileUpload->getTemporaryFile();
	}


	/**
	 * Returns the contents of the uploaded file, or null if the upload was not successful.
	 */
	public function getContents(): ?string
	{
		return $this->fileUpload->getContents();
	}


	/**
	 * Returns the file extension (without the dot) corresponding to the MIME type detected from the content,
	 * or null if it cannot be detected.
	 */
	public function getSuggestedExtension(): ?string
	{
		return $this->fileUpload->getSuggestedExtension();
	}


	/**
	 * Returns the sanitized name prefixed with a random string, e.g. 'k3j9x0a1b2_photo.jpg'.
	 * @param (callable(string $prefix, string $name): mixed)|null $mapper custom composition of the prefix and the name,
	 *     must return a string
	 * @throws InvalidArgumentException
	 */
	public function getRandomizedName(int $length = 10, string $charsetMask = '0-9a-z', ?callable $mapper = null): string
	{
		if ($length < 1) {
			throw new InvalidArgumentException('Length must be equal or greater than 1.');
		}

		if (empty($charsetMask)) {
			throw new InvalidArgumentException('Mask of charset must be defined.');
		}

		$prefix = Random::generate($length, $charsetMask);
		if ($mapper === null) {
			return sprintf('%s_%s', $prefix, $this->name);
		}

		$name = $mapper($prefix, $this->name);
		if (!is_string($name)) {
			throw new InvalidArgumentException(sprintf('Mapper must return a string, %s returned.', get_debug_type($name)));
		}

		return $name;
	}


	/**
	 * @param int-mask-of<Image::OrSmaller|Image::OrBigger|Image::Stretch|Image::Cover|Image::ShrinkOnly> $flags
	 * @throws ImageException
	 */
	public function getOptimizedImage(
		int|string|null $width = null,
		int|string|null $height = null,
		int $flags = Image::OrSmaller,
	): Image
	{
		return ImageHelper::getOptimizedImage($this->fileUpload, $width, $height, $flags);
	}
}
