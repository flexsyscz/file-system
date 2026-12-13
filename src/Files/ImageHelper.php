<?php declare(strict_types=1);

namespace Flexsyscz\FileSystem\Files;

use Nette\Http\FileUpload;
use Nette\Utils\Image;
use Nette\Utils\ImageColor;
use Nette\Utils\ImageException;


class ImageHelper
{
	/**
	 * @param int-mask-of<Image::OrSmaller|Image::OrBigger|Image::Stretch|Image::Cover|Image::ShrinkOnly> $flags
	 * @throws ImageException
	 */
	public static function getOptimizedImage(
		string|FileUpload $file,
		int|string|null $width = null,
		int|string|null $height = null,
		int $flags = Image::OrSmaller,
	): Image
	{
		$exif = function_exists('exif_read_data') // ext-exif is optional, without it the orientation is not fixed
			? @exif_read_data($file instanceof FileUpload ? $file->getTemporaryFile() : $file) // @ - file may not contain EXIF
			: false;
		$image = $file instanceof FileUpload ? $file->toImage() : Image::fromFile($file);
		if (is_array($exif) && isset($exif['Orientation']) && is_numeric($exif['Orientation'])) {
			self::fixOrientation($image, (int) $exif['Orientation']);
		}

		if ($width || $height) {
			$image->resize($width, $height, $flags);
		}

		return $image;
	}


	/**
	 * Transforms the image to be displayed as intended by the EXIF orientation 1–8; mirrored orientations included.
	 * Image::rotate() turns counterclockwise.
	 */
	private static function fixOrientation(Image $image, int $orientation): void
	{
		$black = ImageColor::rgb(0, 0, 0); // not visible, rotations are by right angles
		match ($orientation) {
			2 => $image->flip(IMG_FLIP_HORIZONTAL),
			3 => $image->rotate(180, $black),
			4 => $image->flip(IMG_FLIP_VERTICAL),
			5 => $image->rotate(-90, $black)->flip(IMG_FLIP_HORIZONTAL), // transpose
			6 => $image->rotate(-90, $black),
			7 => $image->rotate(-90, $black)->flip(IMG_FLIP_VERTICAL), // transverse
			8 => $image->rotate(90, $black),
			default => null, // 1 or invalid value: as stored
		};
	}
}
