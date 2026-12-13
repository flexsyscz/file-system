<?php

declare(strict_types=1);

namespace Flexsyscz\FileSystem\Files;

use Nette\Utils\Image;
use Nette\Utils\ImageType;


/**
 * The using class must declare property `?string $type` with the MIME type of the file.
 * Image detection is the same as in Nette\Http\FileUpload::isImage(): the type must be supported by GD.
 */
trait FileObject
{
	public readonly bool $isImage;


	public function isImage(): bool
	{
		if (!isset($this->isImage)) {
			/** @var list<ImageType::*> $supportedTypes Nette declares ImageType[], but returns the int constants */
			$supportedTypes = Image::getSupportedTypes();
			$types = array_map(fn(int $type): string => Image::typeToMimeType($type), $supportedTypes);
			$this->isImage = isset($this->type) && in_array($this->type, $types, true);
		}

		return $this->isImage;
	}
}
