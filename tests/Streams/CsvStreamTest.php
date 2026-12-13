<?php

declare(strict_types=1);

namespace Tests\Streams;

use Flexsyscz\FileSystem\Exceptions\StreamReaderException;
use Flexsyscz\FileSystem\Exceptions\StreamWriterException;
use Flexsyscz\FileSystem\Streams\Csv\CsvStreamReader;
use Flexsyscz\FileSystem\Streams\Csv\CsvStreamWriter;
use Nette\Utils\FileSystem;
use Tester\Assert;
use Tester\TestCase;

require __DIR__ . '/../bootstrap.php';


/**
 * @testCase
 */
class CsvStreamTest extends TestCase
{
	private string $file;


	public function setUp(): void
	{
		FileSystem::createDir(TempDir);
		$this->file = TempDir . '/data.csv';
	}


	public function tearDown(): void
	{
		FileSystem::delete(TempDir);
	}


	public function testRoundTrip(): void
	{
		$rows = [
			['id', 'name', 'note'],
			['1', 'Alice', 'contains ; delimiter'],
			['2', 'Bob', "it's quoted"],
			['3', 'Čeněk', ''],
		];

		$writer = (new CsvStreamWriter)->open($this->file);
		foreach ($rows as $row) {
			$writer->write($row);
		}
		$writer->close();

		Assert::same(CsvStreamWriter::UtfBomSequence, substr(FileSystem::read($this->file), 0, 3));

		$reader = (new CsvStreamReader)->open($this->file);
		$result = [];
		while (($row = $reader->read()) !== false) {
			$result[] = $row;
		}
		$reader->close();

		Assert::same($rows, $result, 'BOM is not part of the first column');
	}


	public function testDefaultFormat(): void
	{
		// defaults are kept for backward compatibility: delimiter ';', enclosure "'", escape '\'
		$writer = (new CsvStreamWriter)->open($this->file, appendBomSequence: false);
		$writer->write(['a', 'b c', 'd;e', 1, null]);
		$writer->close();

		Assert::same("a;'b c';'d;e';1;\n", FileSystem::read($this->file));
	}


	public function testCustomFormat(): void
	{
		$writer = (new CsvStreamWriter)->open($this->file, appendBomSequence: false);
		$writer->write(['a', 'b,c', 'say "hi"'], ',', '"', '');
		$writer->close();

		Assert::same("a,\"b,c\",\"say \"\"hi\"\"\"\n", FileSystem::read($this->file));

		$reader = (new CsvStreamReader)->open($this->file);
		Assert::same(['a', 'b,c', 'say "hi"'], $reader->read(0, ',', '"', ''));
		Assert::false($reader->read(0, ',', '"', ''));
		$reader->close();
	}


	public function testReadWithoutBom(): void
	{
		FileSystem::write($this->file, "a;b\n");

		$reader = (new CsvStreamReader)->open($this->file);
		Assert::same(['a', 'b'], $reader->read());
		Assert::false($reader->read());
		$reader->close();
	}


	public function testReadShortAndEmptyFile(): void
	{
		FileSystem::write($this->file, 'x');
		$reader = (new CsvStreamReader)->open($this->file);
		Assert::same(['x'], $reader->read());
		Assert::false($reader->read());

		FileSystem::write($this->file, '');
		$reader->open($this->file);
		Assert::false($reader->read());
		$reader->close();
	}


	public function testWriterTruncatesExistingFile(): void
	{
		FileSystem::write($this->file, str_repeat('old content', 100));

		(new CsvStreamWriter)->open($this->file, appendBomSequence: false)
			->write(['new'])
			->close();

		Assert::same("new\n", FileSystem::read($this->file));
	}


	public function testReaderUsesSharedLock(): void
	{
		FileSystem::write($this->file, "a\n");
		$reader = (new CsvStreamReader)->open($this->file);

		$other = $this->openOtherHandle();
		Assert::true(flock($other, LOCK_SH | LOCK_NB), 'another reader can read concurrently');
		flock($other, LOCK_UN);
		Assert::false(flock($other, LOCK_EX | LOCK_NB), 'writer must wait');

		$reader->close();
		Assert::true(flock($other, LOCK_EX | LOCK_NB), 'lock is released by close()');
		fclose($other);
	}


	public function testWriterUsesExclusiveLock(): void
	{
		$writer = (new CsvStreamWriter)->open($this->file);

		$other = $this->openOtherHandle();
		Assert::false(flock($other, LOCK_SH | LOCK_NB));

		$writer->close();
		Assert::true(flock($other, LOCK_SH | LOCK_NB), 'lock is released by close()');
		fclose($other);
	}


	public function testCloseIsIdempotentAndReopenWorks(): void
	{
		FileSystem::write($this->file, "a\n");
		FileSystem::write(TempDir . '/other.csv', "b\n");

		$reader = new CsvStreamReader;
		$reader->close();
		$reader->open($this->file);
		$reader->open(TempDir . '/other.csv'); // closes the previous file
		Assert::same(['b'], $reader->read());
		$reader->close()->close();

		$writer = new CsvStreamWriter;
		$writer->close();
		$writer->open($this->file)->close()->close();
		Assert::same(CsvStreamWriter::UtfBomSequence, FileSystem::read($this->file));
	}


	public function testUsageWithoutOpen(): void
	{
		Assert::exception(fn() => (new CsvStreamReader)->read(), StreamReaderException::class, 'The stream is not open%a%');
		Assert::exception(fn() => (new CsvStreamWriter)->write(['a']), StreamWriterException::class, 'The stream is not open%a%');
	}


	public function testOpenErrors(): void
	{
		Assert::exception(
			fn() => (new CsvStreamReader)->open(TempDir . '/missing.csv'),
			StreamReaderException::class,
			'Unable to open a stream%a%',
		);
		Assert::exception(
			fn() => (new CsvStreamWriter)->open(TempDir . '/missing-dir/file.csv'),
			StreamWriterException::class,
			'Unable to open a stream%a%',
		);
	}


	public function testWriteStringIsRejected(): void
	{
		$writer = (new CsvStreamWriter)->open($this->file);
		Assert::exception(fn() => $writer->write('a;b'), StreamWriterException::class, '%a%only an array%a%');
		$writer->close();
	}


	public function testMap(): void
	{
		$row = (new CsvStreamReader)->map(['1', 'Alice'], ['id', 'name', 'email']);

		Assert::same('1', $row->id);
		Assert::same('Alice', $row->name);
		Assert::null($row->email);
	}


	/**
	 * Opens an independent handle to the file, its locks are not shared with the tested stream.
	 * @return resource
	 */
	private function openOtherHandle()
	{
		$handle = fopen($this->file, 'r');
		if ($handle === false) {
			throw new \RuntimeException("Unable to open $this->file");
		}

		return $handle;
	}
}

(new CsvStreamTest)->run();
