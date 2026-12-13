<?php

declare(strict_types=1);

namespace Flexsyscz\FileSystem\Directories;

use Flexsyscz\FileSystem\Exceptions\InvalidArgumentException;
use Nette\Utils\FileSystem;


final class DocumentRoot
{
	public readonly string $path;


	public function __construct(string $path)
	{
		$this->path = self::normalizeDirPath($path);
	}


	/**
	 * Normalizes the path and strips the trailing separator (except for the filesystem root).
	 * @internal
	 * @throws InvalidArgumentException if the path is empty after normalization (e.g. '' or '.')
	 */
	public static function normalizeDirPath(string $path): string
	{
		$path = FileSystem::normalizePath($path);
		if ($path === '') {
			throw new InvalidArgumentException('Directory path must not be empty.');
		}

		$trimmed = rtrim($path, '/\\');
		return $trimmed === '' || str_ends_with($trimmed, ':') ? $path : $trimmed;
	}
}
