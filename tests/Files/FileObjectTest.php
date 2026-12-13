<?php

declare(strict_types=1);

namespace Tests\Files;

use Flexsyscz\FileSystem\Files\FileObject;
use Flexsyscz\FileSystem\Files\ImageFile;
use Tester\Assert;

require __DIR__ . '/../bootstrap.php';


final class TestFile implements ImageFile
{
	use FileObject;

	public function __construct(
		public readonly ?string $type,
	) {
	}
}


// lazy detection, result is cached in the readonly property
$file = new TestFile('image/png');
Assert::true($file->isImage());
Assert::true($file->isImage);
Assert::true($file->isImage());

Assert::true((new TestFile('image/jpeg'))->isImage());
Assert::true((new TestFile('image/gif'))->isImage());
Assert::false((new TestFile('image/svg+xml'))->isImage(), 'SVG is not supported by GD');
Assert::false((new TestFile('text/plain'))->isImage());
Assert::false((new TestFile(null))->isImage());
