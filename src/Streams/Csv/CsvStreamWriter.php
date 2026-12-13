<?php declare(strict_types=1);

namespace Flexsyscz\FileSystem\Streams\Csv;

use Flexsyscz\FileSystem\Exceptions\StreamWriterException;
use Flexsyscz\FileSystem\Streams\StreamWriter;


class CsvStreamWriter implements StreamWriter
{
	public const Delimiter = ';';
	public const UtfBomSequence = "\xEF\xBB\xBF";

	/** @var resource|null */
	private $file;


	public function __destruct()
	{
		if ($this->file !== null) {
			@flock($this->file, LOCK_UN); // @ - destructor must not throw
			@fclose($this->file); // @ - destructor must not throw
		}
	}


	/**
	 * Opens the file for writing with an exclusive lock and truncates it. A previously opened file is closed first.
	 * @throws StreamWriterException
	 */
	public function open(string $filePath, bool $appendBomSequence = true): static
	{
		$this->close();

		// mode 'c' does not truncate the file before the lock is acquired (unlike 'w')
		$file = @fopen($filePath, 'c'); // @ - failure is converted to exception
		if ($file === false) {
			throw new StreamWriterException(sprintf('Unable to open a stream to the file %s', $filePath));
		}

		if (!flock($file, LOCK_EX)) {
			fclose($file);
			throw new StreamWriterException(sprintf('Unable to set a lock on the file %s', $filePath));
		}

		$this->file = $file;
		if (!ftruncate($file, 0)) {
			$this->close();
			throw new StreamWriterException(sprintf('Unable to truncate the file %s', $filePath));
		}

		if ($appendBomSequence && fwrite($file, self::UtfBomSequence) !== strlen(self::UtfBomSequence)) {
			$this->close();
			throw new StreamWriterException(sprintf('Unable to write UTF BOM sequence to a file %s', $filePath));
		}

		return $this;
	}


	/**
	 * Writes one row. Only arrays are accepted, a string throws an exception.
	 * @param array<int|string, scalar|\Stringable|null>|string $data
	 * @throws StreamWriterException
	 */
	public function write(
		array|string $data,
		string $delimiter = self::Delimiter,
		string $enclosure = "'",
		string $escapeChar = '\\',
	): static
	{
		if (!is_array($data)) {
			throw new StreamWriterException('CSV stream writer accepts only an array of values.');
		}

		if (fputcsv($this->getFile(), $data, $delimiter, $enclosure, $escapeChar) === false) {
			throw new StreamWriterException('Unable to write the data into the CSV stream.');
		}

		return $this;
	}


	/**
	 * Releases the lock and closes the file. Does nothing if no file is open.
	 * @throws StreamWriterException
	 */
	public function close(): static
	{
		if ($this->file === null) {
			return $this;
		}

		$file = $this->file;
		$this->file = null;
		$flushed = fflush($file);
		$unlocked = flock($file, LOCK_UN);
		fclose($file);

		if (!$flushed) {
			throw new StreamWriterException('Unable to flush the data into the file.');
		} elseif (!$unlocked) {
			throw new StreamWriterException('Unable to release the file\'s lock.');
		}

		return $this;
	}


	/**
	 * @return resource
	 */
	private function getFile()
	{
		if ($this->file === null) {
			throw new StreamWriterException('The stream is not open, call open() first.');
		}

		return $this->file;
	}
}
