<?php declare(strict_types=1);

namespace Flexsyscz\FileSystem\Streams\Csv;

use Flexsyscz\FileSystem\Exceptions\StreamReaderException;
use Flexsyscz\FileSystem\Streams\StreamReader;
use Nette\Utils\ArrayHash;


class CsvStreamReader implements StreamReader
{
	public const Delimiter = ';';

	/** @var resource|null */
	private $file;
	private bool $checkBom = false;


	public function __destruct()
	{
		if ($this->file !== null) {
			@flock($this->file, LOCK_UN); // @ - destructor must not throw
			@fclose($this->file); // @ - destructor must not throw
		}
	}


	/**
	 * Opens the file for reading with a shared lock. A previously opened file is closed first.
	 * @throws StreamReaderException
	 */
	public function open(string $filePath): static
	{
		$this->close();

		$file = @fopen($filePath, 'r'); // @ - failure is converted to exception
		if ($file === false) {
			throw new StreamReaderException(sprintf('Unable to open a stream to the file %s', $filePath));
		}

		if (!flock($file, LOCK_SH)) {
			fclose($file);
			throw new StreamReaderException(sprintf('Unable to set a lock on the file %s', $filePath));
		}

		$this->file = $file;
		$this->checkBom = true;
		return $this;
	}


	/**
	 * Reads the next row; returns false at the end of the file. A leading UTF-8 BOM is skipped.
	 * @param int<0, max> $length maximum line length, 0 = unlimited
	 * @return array<int, string|null>|false
	 * @throws StreamReaderException
	 */
	public function read(
		int $length = 0,
		string $delimiter = self::Delimiter,
		string $enclosure = "'",
		string $escapeChar = '\\',
	): array|false
	{
		$file = $this->getFile();
		if ($this->checkBom) {
			$this->checkBom = false;
			if (fread($file, strlen(CsvStreamWriter::UtfBomSequence)) !== CsvStreamWriter::UtfBomSequence) {
				rewind($file);
			}
		}

		$result = fgetcsv($file, $length, $delimiter, $enclosure, $escapeChar);
		if ($result === false && !feof($file)) {
			throw new StreamReaderException('Unable to read the data from the CSV stream.');
		}

		return $result;
	}


	/**
	 * Releases the lock and closes the file. Does nothing if no file is open.
	 * @throws StreamReaderException
	 */
	public function close(): static
	{
		if ($this->file === null) {
			return $this;
		}

		$file = $this->file;
		$this->file = null;
		$unlocked = flock($file, LOCK_UN);
		fclose($file);

		if (!$unlocked) {
			throw new StreamReaderException('Unable to release the file\'s lock.');
		}

		return $this;
	}


	/**
	 * @param array<mixed> $data
	 * @param array<string|int> $mapper
	 * @return ArrayHash<mixed>
	 */
	public function map(array $data, array $mapper): ArrayHash
	{
		$row = new ArrayHash;
		foreach ($mapper as $key => $name) {
			$row->offsetSet($name, $data[$key] ?? null);
		}

		return $row;
	}


	/**
	 * @return resource
	 */
	private function getFile()
	{
		if ($this->file === null) {
			throw new StreamReaderException('The stream is not open, call open() first.');
		}

		return $this->file;
	}
}
