<?php

declare(strict_types=1);

namespace Flexsyscz\FileSystem\Directories;

use Flexsyscz\FileSystem\Exceptions\InvalidArgumentException;
use Nette\Utils\FileSystem;


abstract class Directory
{
	protected string $dirPath;
	private DocumentRoot $documentRoot;


	public function __construct(string $dirPath, DocumentRoot $documentRoot, bool $autoCreateDir = true)
	{
		$this->dirPath = DocumentRoot::normalizeDirPath($dirPath);
		$this->documentRoot = $documentRoot;

		if ($autoCreateDir && !$this->exists()) {
			$this->createDir('');
		}
	}


	/**
	 * Returns the path relative to the document root, always with forward slashes (suitable for URLs).
	 * @throws InvalidArgumentException if the path is outside the directory or the directory is outside the document root
	 */
	public function getRelativePath(string $path): string
	{
		$absolutePath = $this->getAbsolutePath($path);
		$root = $this->documentRoot->path;
		if (!self::isInside($absolutePath, $root)) {
			throw new InvalidArgumentException(sprintf("Path '%s' is outside the document root '%s'.", $absolutePath, $root));
		}

		return ltrim(str_replace(DIRECTORY_SEPARATOR, '/', substr($absolutePath, strlen($root))), '/');
	}


	/**
	 * Returns the normalized absolute path; null or empty string returns the directory itself.
	 * @throws InvalidArgumentException if the path points outside the directory (e.g. '../secret')
	 */
	public function getAbsolutePath(?string $relativePath = null): string
	{
		if ($relativePath === null || $relativePath === '') {
			return $this->dirPath;
		}

		$path = FileSystem::normalizePath($this->dirPath . DIRECTORY_SEPARATOR . $relativePath);
		if (!self::isInside($path, $this->dirPath)) {
			throw new InvalidArgumentException(sprintf("Path '%s' is outside the directory '%s'.", $relativePath, $this->dirPath));
		}

		return $path;
	}


	public function read(string $relativePath): string
	{
		return FileSystem::read($this->getAbsolutePath($relativePath));
	}


	public function readLines(string $relativePath, bool $stripNewLines = true): \Generator
	{
		return FileSystem::readLines($this->getAbsolutePath($relativePath), $stripNewLines);
	}


	public function write(string $relativePath, string $data, ?int $mode = 0o666): void
	{
		FileSystem::write($this->getAbsolutePath($relativePath), $data, $mode);
	}


	public function rename(string $origin, string $target, bool $overwrite = true): void
	{
		FileSystem::rename($this->getAbsolutePath($origin), $this->getAbsolutePath($target), $overwrite);
	}


	public function copy(string $origin, string $target, bool $overwrite = true): void
	{
		FileSystem::copy($this->getAbsolutePath($origin), $this->getAbsolutePath($target), $overwrite);
	}


	public function createDir(string $relativePath, int $mode = 0o777): void
	{
		FileSystem::createDir($this->getAbsolutePath($relativePath), $mode);
	}


	/**
	 * Deletes the file or directory; without an argument deletes the whole directory.
	 */
	public function delete(?string $relativePath = null): void
	{
		FileSystem::delete($this->getAbsolutePath($relativePath));
	}


	public function exists(?string $relativePath = null): bool
	{
		return file_exists($this->getAbsolutePath($relativePath));
	}


	private static function isInside(string $path, string $dirPath): bool
	{
		return $path === $dirPath
			|| str_starts_with($path, rtrim($dirPath, '/\\') . DIRECTORY_SEPARATOR);
	}
}
