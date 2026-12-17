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

use n2n\util\ex\ParseException;

class Query {
	private array $attrs = array();
	private bool $empty = true;
	
	public function __construct(array $attrs) {
		$this->attrs = $this->normalizeAttrs($attrs);
	}
	
	/**
	 * @param array $attrs
	 * @throws \InvalidArgumentException
	 * @return array
	 */
	private function normalizeAttrs(array $attrs): array {
		foreach ($attrs as $key => $value) {
			if ($value === null) continue;
			
			if (is_scalar($value)) {
				$this->empty = false;
				continue;
			}
				
			try {
				if (is_array($value)) {
					$attrs[$key] = $this->normalizeAttrs($value);
					continue;
				}
				
				$attrs[$key] = UrlUtils::urlifyPart($value);
			} catch (\InvalidArgumentException $e) {
				throw new \InvalidArgumentException('Invalid query field: ' . $key);
			}
		}
		
		return $attrs;
	}
	
	public function isEmpty(): bool {
		return $this->empty;
	}
	
	public function contains(string|int $name): bool {
		return array_key_exists($name, $this->attrs);
	}
	
	public function get(string|int $name): mixed {
		if ($this->contains($name)) {
			return $this->attrs[$name];
		}
		return null;
	}
	
	
	/**
	 * 
	 * @param mixed $query array or string 
	 * @return \n2n\util\uri\Query
	 */
	public function ext(mixed $query): Query {
		$query = Query::create($query);
		return new Query($query->toArray() + $this->attrs);
	}
	
	/**
	 * @return array
	 */
	public function toArray(): array {
		return $this->attrs;
	}
	
	public function __toString(): string {
		return http_build_query($this->attrs, '', '&',  PHP_QUERY_RFC3986);
		
// 		$strs = array();
// 		foreach ($this->attrs as $name => $value) {
// 			$strs = array_merge($strs, $this->buildArrayStrs($value, $name, array()));
// 		}
// 		return implode('&', $strs);
	}
	
	private function buildArrayStrs(mixed $value, string|int $name, array $keys): void {
// 		if (!is_array($value)) {
// 			return array($this->buildStr($name, $keys, $value));
// 		}
		
// 		$strs = array();
// 		foreach ($value as $key => $fieldValue) {
// 			$newKeys = $keys;
// 			$newKeys[] = $key;
			
// 			$strs = array_merge($strs, $this->buildArrayStrs($fieldValue, $name, $newKeys));
// 		}
		
// 		return $strs;
	}
	
// 	private function buildStr($name, array $keys, $value) {
// 		$str = urlencode($name);
		
// 		foreach ($keys as $key) {
// 			$str .= '[' . urlencode($key) . ']';
// 		}
		
// 		return $str . '=' . urlencode($value);
// 	}

	/**
	 * Same as {@link self::parse()} but throws an {@link \InvalidArgumentException} instead of a
	 * {@link ParseException}.
	 *
	 * @param mixed $expression
	 * @param bool $lenient
	 * @return Query
	 * @throws \InvalidArgumentException
	 */
	public static function create(mixed $expression, bool $lenient = true): Query {
		if ($expression === null) {
			return new Query([]);
		}

		try {
			return self::parse($expression, $lenient);
		} catch (ParseException $e) {
			throw new \InvalidArgumentException($e->getMessage(), 0, $e);
		}
	}

	/**
	 * @param mixed $expression Query, array of query attributes or query string
	 * @param bool $lenient if true, the query string is not validated
	 * @return Query|null null if the passed expression is null
	 * @throws ParseException if the passed query string is invalid
	 */
	public static function parse(mixed $expression, bool $lenient = true): ?Query {
		if ($expression === null || $expression instanceof Query) {
			return $expression;
		}
	
		if (is_array($expression)) {
			return new Query($expression);
		}

		if (!$lenient && false === filter_var('http://example.com?' . $expression,
					FILTER_VALIDATE_URL, FILTER_FLAG_QUERY_REQUIRED)) {
			throw new ParseException('Invalid query string: ' . $expression);
		}
	
		$attrs = [];
		parse_str((string) $expression, $attrs);
		return new Query($attrs);
	}
	
}
