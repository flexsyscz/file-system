<?php declare(strict_types=1);

namespace Flexsyscz\FileSystem\Streams;


interface StreamWriter
{
	function open(string $filePath): self;

	/**
	 * @param array<string>|string $data
	 * @return StreamWriter
	 */
	function write(array|string $data): self;

	function close(): self;
}
