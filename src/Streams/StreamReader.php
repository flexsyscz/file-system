<?php declare(strict_types=1);

namespace Flexsyscz\FileSystem\Streams;


interface StreamReader
{
	function open(string $filePath): self;

	function read(): mixed;

	function close(): self;
}
