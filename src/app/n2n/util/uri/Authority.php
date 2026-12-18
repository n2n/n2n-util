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

use n2n\util\type\ArgUtils;
use Stringable;
use http\Exception\InvalidArgumentException;

class Authority implements Stringable {
	const USER_PASS_SEPARATOR = ':';
	const USER_INFO_SUFFIX = '@';
	const PORT_PREFIX = ':';

	private readonly ?string $user;
	private readonly ?string $password;
	private readonly ?string $host;
	private readonly ?int $port;

	public function __construct(?string $host = null, ?int $port = null, ?string $user = null, ?string $password = null) {
		ArgUtils::assertTrue($user !== null || $password === null);

		if ($host !== null && !self::validateHost($host)) {
			throw new InvalidArgumentException('Illegal host "' . $host . '"');
		}


		$this->user = $user;
		$this->password = $password;
		$this->host = $host;
		$this->port = $port;
	}

	public function getUser(): ?string {
		return $this->user;
	}

	public function hasUserInfo(): bool {
		return $this->user !== null;
	}

	public function getPassword(): ?string {
		return $this->password;
	}

	public function getHost(): ?string {
		return $this->host;
	}

	public function hasHost(): bool {
		return $this->host !== null;
	}

	public function getPort(): ?int {
		return $this->port;
	}

	public function chPort(?int $port = null): Authority {
		if ($this->port === $port) {
			return $this;
		}

		return new Authority($this->host, $port, $this->user, $this->password);
	}

	public function hasPort(): bool {
		return $this->port !== null;
	}

	public function isEmpty(): bool {
		return $this->user === null && $this->host === null && $this->port === null;
	}

	public function chHost(?string $host = null): Authority {
		if ($this->host === $host) return $this;

		return new Authority($host, $this->port, $this->user, $this->password);
	}

	public function __toString(): string {
		return $this->buildString();
	}

	/**
	 * Converts host to IDNA ASCII form.
	 * @return string
	 */
	public function toIdnaAsciiString(): string {
		return $this->buildString(false);
	}

	private function buildString(bool $idn = true): string {
		$str = '';

		if ($this->user !== null) {
			$str = rawurlencode($this->user);
			if ($this->password !== null) {
				$str .= self::USER_PASS_SEPARATOR . rawurlencode($this->password);
			}
			$str .= self::USER_INFO_SUFFIX;
		}

		if ($idn) {
			$str .= $this->host;
		} else {
			$str .= idn_to_ascii($this->host, 0, INTL_IDNA_VARIANT_UTS46);
		}

		if ($this->port !== null) {
			$str .= self::PORT_PREFIX . $this->port;
		}

		return $str;
	}

	/**
	 * Checks if the passed string is a valid host: a domain name (IDN allowed, labels of letters, digits, hyphens and
	 * underscores, max. 63 characters per label and 253 in total, optional trailing dot), an IPv4 address or an IPv6
	 * address in brackets.
	 *
	 * @param string $host
	 * @return bool
	 */
	public static function validateHost(string $host): bool {
		if (str_starts_with($host, '[') && str_ends_with($host, ']')) {
			return false !== filter_var(substr($host, 1, -1), FILTER_VALIDATE_IP, FILTER_FLAG_IPV6);
		}

		$asciiHost = idn_to_ascii($host, IDNA_DEFAULT, INTL_IDNA_VARIANT_UTS46);
		if ($asciiHost === false) {
			return false;
		}

		$asciiHost = rtrim($asciiHost, '.');
		return strlen($asciiHost) <= 253
				&& (bool) preg_match('/^[a-z0-9_-]{1,63}(\\.[a-z0-9_-]{1,63})*$/i', $asciiHost);
	}

	public static function create(mixed $param): Authority {
		if ($param instanceof Authority) {
			return $param;
		}
		
		ArgUtils::valScalar($param);
		
		$urlParam = '//' . $param;
		
		return new Authority(parse_url($urlParam, PHP_URL_HOST), parse_url($urlParam, PHP_URL_PORT), 
				parse_url($urlParam, PHP_URL_USER));
	}
}
