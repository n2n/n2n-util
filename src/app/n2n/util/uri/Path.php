<?php
/*
 * Copyright (c) 2012-2016, Hofmänner New Media.
 * DO NOT ALTER OR REMOVE COPYRIGHT NOTICES OR THIS FILE HEADER.
 *
 * This file is part of the N2N FRAMEWORK.
 *
 * The N2N FRAMEWORK is free software: you can redistribute it and/or modify it under the terms of
 * the GNU Lesser General Public License as published by the Free Software Foundation, either
 * version 2.1 of the License, or (at your option) any later version.
 *
 * N2N is distributed in the hope that it will be useful, but WITHOUT ANY WARRANTY; without even
 * the implied warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU Lesser General Public License for more details: http://www.gnu.org/licenses/
 *
 * The following people participated in this project:
 *
 * Andreas von Burg.....: Architect, Lead Developer
 * Bert Hofmänner.......: Idea, Frontend UI, Community Leader, Marketing
 * Thomas Günther.......: Developer, Hangar
 */
namespace n2n\util\uri;

use n2n\util\StringUtils;
use n2n\util\type\ArgUtils;
use n2n\util\ex\IllegalStateException;
use n2n\util\ex\ParseException;

class Path {
	const DELIMITER = '/';
// 	const SPECIAL_CHARS = array(':', '?', '#', '[', ']', '@');
	
	/**
	 * @var string[] unencoded path parts
	 */
	private array $pathParts;
	private bool $leadingDelimiter;
	private bool $endingDelimiter;
	
	public function __construct(array $pathParts, bool $leadingDelimiter = false, bool $endingDelimiter = false) {
		$this->pathParts = array();
		$this->applyPathPartArray($pathParts);
		$this->leadingDelimiter = $leadingDelimiter;
		$this->endingDelimiter = $endingDelimiter;
		
		if (empty($this->pathParts) && $this->leadingDelimiter != $this->endingDelimiter) {
			$this->leadingDelimiter = true;
			$this->endingDelimiter = true;
		}
	} 
	
	private function applyPathPartArray(array $pathParts): void {
		foreach ($pathParts as $pathPart) {
			if (null === $pathPart) continue;
			
			if (is_array($pathPart)) {
				$this->applyPathPartArray($pathPart);
				continue;
			}
				
			if ($pathPart instanceof Path) {
				$this->pathParts = array_merge($this->pathParts, $pathPart->getPathParts());
				continue;
			}
			
			$patPartStr = UrlUtils::urlifyPart($pathPart);
			if (mb_strlen($patPartStr)) {
				$this->pathParts[] = $patPartStr;
			}
		}
	}
	
	public function isEmpty(bool $checkDelimiters = false): bool {
		if ($checkDelimiters && ($this->leadingDelimiter || $this->endingDelimiter)) {
			return false;
		}

		return empty($this->pathParts);
	}
	
	public function hasLeadingDelimiter(): bool {
		return $this->leadingDelimiter;
	}
	
	public function hasEndingDelimiter(): bool {
		return $this->endingDelimiter;
	}
	
	/**
	 * @return string[]
	 */
	public function getPathParts(): array {
		return $this->pathParts;
	}
		
	/**
	 * @param bool $required
	 * @throws IllegalStateException
	 * @return string|null
	 */
	public function getFirstPathPart(bool $required = true): ?string {
		$pathParts = $this->getPathParts();
		if (!empty($pathParts)) {
			return reset($pathParts);
		}
		
		if (!$required) return null;
		
		throw new IllegalStateException('Path empty');
	}
	
	/**
	 * @param bool $required
	 * @throws IllegalStateException
	 * @return string|null
	 */
	public function getLastPathPart(bool $required = true): ?string {
		$pathParts = $this->getPathParts();
		if (!empty($pathParts)) {
			return end($pathParts);
		}
		
		if (!$required) return null;
		
		throw new IllegalStateException('Path empty');
	}
	
	/**
	 * @return string[] RFC 3986 encoded path parts (uppercase percent-encoding, unreserved chars unencoded)
	 */
	public function toEncodedArray(): array {
		return array_map('rawurlencode', $this->pathParts);
	}

	public function size(): int {
		return count($this->getPathParts());
	}
	
	public function __toString(): string {
		return $this->toRealString($this->leadingDelimiter, $this->endingDelimiter);
	}
	
	public function toRealString(?bool $leadingDelimiter = null, ?bool $endingDelimiter = null): string {
		if ($leadingDelimiter === null) $leadingDelimiter = $this->leadingDelimiter;
		if ($endingDelimiter === null) $endingDelimiter = $this->endingDelimiter;
		
		$realStr = '';
		if ($leadingDelimiter) {
			$realStr .= self::DELIMITER;
		}
		
		if ($this->isEmpty()) {
// 			if (!$leadingDelimiter && $endingDelimiter) {
// 				$realStr .= self::DELIMITER;
// 			}
			
			return $realStr;
		}
	
		$realStr .= implode(self::DELIMITER, $this->toEncodedArray());

		return $realStr . ($endingDelimiter ? self::DELIMITER : '');
	}
	
	/**
	 * <p>Extends the path. Passed strings are interpreted leniently as (possibly) encoded paths: they are split by
	 * <code>/</code> and each part is decoded (see {@link Path::create()} with <code>$lenient = true</code>). Strings
	 * in arrays are interpreted as unencoded path parts. Passed Paths are appended as they are.</p>
	 *
	 * <p>Use an array if a path part contains <code>/</code> or <code>%</code> that must not be interpreted
	 * (e.g. <code>ext(['a/b'])</code> results in <code>a%2Fb</code>, <code>ext('a/b')</code> in <code>a/b</code>).</p>
	 *
	 * <p>The leading delimiter of the first passed path is ignored; the ending delimiter of the last one is
	 * applied to the result.</p>
	 *
	 * <p>
	 * <strong>Usage examples</strong>
	 * <pre>
	 * $path->ext('path-part-1/path-part-2', 'Path%20Part%203')
	 * </pre>
	 * <pre>
	 * $path->ext(array('unencoded part 1', 'unencoded/part 2'))
	 * </pre>
	 * </p>
	 *
	 * @param mixed ...$pathPartExts Use string (encoded path), Path or array with string (unencoded path part) and
	 * 		Path fields.
	 * @return \n2n\util\uri\Path
	 */
	public function ext(mixed ...$pathPartExts): Path {
		if (empty($pathPartExts)) {
			return $this;
		}
		
//		ArgUtils::valArray($pathPartExts, ['scalar', Path::class, 'array', null]);
		
		$leadingDelimiter = false;
		$endingDelimiter = false;
		$extPathParts = [];

		foreach ($pathPartExts as $part) {
			$part = Path::create($part, true);

			if (empty($extPathParts) && !$leadingDelimiter) {
				$leadingDelimiter = $part->hasLeadingDelimiter();
			}
			$endingDelimiter = $part->hasEndingDelimiter();

			if ($part->isEmpty()) {
				continue;
			}

			array_push($extPathParts, ...$part->getPathParts());
		}

		if (empty($extPathParts)) {
			return $this->chEndingDelimiter($this->endingDelimiter || $leadingDelimiter);
		}

		return new Path(array_merge($this->pathParts, $extPathParts), $this->leadingDelimiter, $endingDelimiter);
	}
	
	/**
	 * <p>Extends the path. Passed strings will be interpreted as encoded paths. Strings in arrays will be interpreted 
	 * as unencoded path parts.</p>
	 * 
	 * <p>
	 * <strong>Usage examples</strong>
	 * <pre>
	 * $path->extEnc('path-part-1/path-part2', 'Path%20Part%203/Path%20Part%204');
	 * </pre>
	 * <pre>
	 * $path->extEnc(array('path-part-1', 'path-part2'))
	 * </pre>
	 * </p>
	 * 
	 * @param mixed ...$pathExts Use string, Path or array with string and Path fields.
	 * @return \n2n\util\uri\Path
	 */
	public function extEnc(mixed ...$pathExts): Path {
		$paths = array();
		foreach ($pathExts as $pathExt) {
			$paths[] = Path::create($pathExt);
		}
		
		return $this->ext(...$paths);
	}
	
	public function getParent(): ?Path {
		$pathParts = $this->getPathParts();
		if (null == array_pop($pathParts)) {
			return null;
		}
		
		return new Path($pathParts, $this->leadingDelimiter);
	}
	
	/**
	 * @param int $num
	 * @return \n2n\util\uri\Path
	 */
	public function reduced(int $num): Path {
		return $this->sub(0, $this->size() - $num);
	}	
		
	/**
	 * @param int $start
	 * @param int $num
	 * @throws \InvalidArgumentException
	 * @return \n2n\util\uri\Path
	 * @todo make new
	 */
	public function sub(int $start, ?int $num = null): Path {
		$pathParts = $this->getPathParts();
		$numPathParts = count($pathParts);
		if ($start < 0) {
			$start = $numPathParts + $start;
		}
		
		if ($start < 0 || $start > $numPathParts) {
			throw new \InvalidArgumentException('Start \'' . $start . '\' is out of bound for path: ' 
					. $this->__toString());
		}
		
		$end = null;
		if ($num === null) {
			$end = $numPathParts;
		} else {
			$end = $start + $num;
		}
		
		$subPathParts = array();
		$i = $start;
		for (; $i < $end; $i++) {
			if ($i >= $numPathParts) {
				throw new \InvalidArgumentException('Start \'' . $start . '\' and num \'' . $num 
						. '\' are out of bounds: ' . $this->__toString());
			}
			$subPathParts[] = $pathParts[$i];
		}
		
		$subPath = new Path($subPathParts,
				$this->leadingDelimiter && $start === 0,
				$this->endingDelimiter && $i === $numPathParts);
		
		return $subPath;
	}
	
	public function toUrl(mixed $query = null, ?string $fragment = null): Url {
		return new Url(null, null, $this, Query::create($query), $fragment);
	}
	
// 	public function toRealString($leadingDelimiter = true, $endingDelimiter = null) {
// 		$str = ($leadingDelimiter ? self::DELIMITER : ''); 
// 		if ($this->isEmpty()) return $str;
		
// 		return $str . $this->__toString() 
// 				. ($endingDelimiter === true || ($this->endingDelimiter && $endingDelimiter !== false) ? self::DELIMITER : '');
// 	}



	public function chLeadingDelimiter(bool $leadingDelimiter): Path {
		if ($this->leadingDelimiter == $leadingDelimiter) return $this;
		return new Path($this->getPathParts(), $leadingDelimiter);
	}
	
	public function chEndingDelimiter(bool $endingDelimiter): Path {
		if ($this->endingDelimiter == $endingDelimiter) return $this;
		return new Path($this->getPathParts(), $this->leadingDelimiter, $endingDelimiter);
	}
	
	public function chPathParts(array $pathParts): Path {
		return new Path($pathParts, $this->leadingDelimiter, $this->endingDelimiter);
	}
	
	public function equals(mixed $obj): bool {
		return $obj instanceof Path && $obj->__toString() === $this->__toString();
	}
	
	/**
	 * Same as {@link self::parse()} but throws an {@link \InvalidArgumentException} instead of a
	 * {@link ParseException}.
	 *
	 * @param mixed $expression
	 * @param bool $lenient
	 * @return Path
	 * @throws \InvalidArgumentException
	 */
	public static function create(mixed $expression, bool $lenient = true): Path {
		if ($expression === null) {
			return new Path([]);
		}

		try {
			return self::parse($expression, $lenient);
		} catch (ParseException $e) {
			throw new \InvalidArgumentException($e->getMessage(), 0, $e);
		}
	}

	/**
	 * @param mixed $expression Path, array of unencoded path parts or encoded path string
	 * @param bool $lenient if true, invalid characters are tolerated and get encoded
	 * @return Path|null null if the passed expression is null
	 * @throws ParseException if the passed path string contains invalid characters
	 */
	public static function parse(mixed $expression, bool $lenient = true): ?Path {
		if ($expression === null || $expression instanceof Path) {
			return $expression;
		}
		
		if (is_array($expression)) {
			return new Path($expression);
		}
		
		$expression = UrlUtils::urlifyPart($expression);
		
		if ($expression === null || !mb_strlen($expression = (string) $expression)) {
			return new Path(array());
		}
		
		if (!$lenient && !self::validatePathString($expression)) {
			throw new ParseException('Path contains invalid characters: ' . $expression);
		}

		return new Path(array_map('rawurldecode', explode(self::DELIMITER, $expression)),
				StringUtils::startsWith(self::DELIMITER, $expression),
				StringUtils::endsWith(self::DELIMITER, $expression));
		
// 		return new Path(explode(self::DELIMITER, $expression));
	}
	
// 	public static function createFromStr($str) {
// 		$str = (string) $str; 
		
// 		if (!self::validatePathString($str)) {
// 			throw new UrlComponentParseException('Invalid path: ' . $str);
// 		}
		
// 		$path = new Path(array());
// 		$path->setStr(trim($str, self::DELIMITER));
// 		$path->leadingDelimiter = StringUtils::startsWith(self::DELIMITER, $str);
// 		$path->endingDelimiter = StringUtils::endsWith(self::DELIMITER, $str);
// 		return $path;
// 	}
	
	public static function validatePathString(string $pathString): bool {
		return (bool) preg_match('#^[a-zA-Z0-9-._~%/]+$#', $pathString);
	}
}
