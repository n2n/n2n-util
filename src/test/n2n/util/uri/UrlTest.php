<?php

namespace n2n\util\uri;

use PHPUnit\Framework\TestCase;
use n2n\util\ex\ParseException;

class UrlTest extends TestCase {
	function testCreateAndAccessComponents(): void {
		$url = Url::create('https://user:password@example.test:8443/a/b?foo=bar#section');

		$this->assertSame('https', $url->getScheme());
		$this->assertSame('user', $url->getAuthority()->getUser());
		$this->assertSame('password', $url->getAuthority()->getPassword());
		$this->assertSame('example.test', $url->getAuthority()->getHost());
		$this->assertSame(8443, $url->getAuthority()->getPort());
		$this->assertSame(['a', 'b'], $url->getPath()->getPathParts());
		$this->assertSame('bar', $url->getQuery()->get('foo'));
		$this->assertSame('section', $url->getFragment());
		$this->assertSame('https://user:password@example.test:8443/a/b?foo=bar#section', (string) $url);
	}

	function testChangesKeepUntouchedComponents(): void {
		$url = Url::create('https://example.test/a?foo=bar#old')
				->chHost('other.test')
				->pathExt('b')
				->queryExt(['baz' => 'qux'])
				->chFragment('new');

		$this->assertSame('https://other.test/a/b?baz=qux&foo=bar#new', (string) $url);
	}

	function testChangeUserInfoKeepsUntouchedComponents(): void {
		$url = Url::create('https://example.test:8443/a?foo=bar#section')->chUserInfo('user:password');

		$this->assertSame('https://user:password@example.test:8443/a?foo=bar#section', (string) $url);
		$this->assertSame('user', $url->getAuthority()->getUser());
		$this->assertSame('password', $url->getAuthority()->getPassword());
	}

	function testEncodedUserInfoRemainsStable(): void {
		$url = Url::create('https://user%20name:p%40ss@example.test');

		$this->assertSame('https://user%20name:p%40ss@example.test', (string) $url);
		$this->assertSame('user name', $url->getAuthority()->getUser());
		$this->assertSame('p@ss', $url->getAuthority()->getPassword());
		$this->assertSame('https://user%20name:p%40ss@example.test/a', (string) $url->chPath('/a'));
	}



	function testAuthorityEncoding(): void {
		$this->expectException(\InvalidArgumentException::class);
		Url::create('http://e x ample.com');

	}

	function testPathEncoding(): void {
		try {
			$url = Url::create(' javascript:alert(1)', false);
			$this->fail('not acceptable scheme');
		} catch (\Throwable $e) {
			$this->assertInstanceOf('InvalidArgumentException', $e);
		}

		$url = Url::create('javascript:alert(1)', true);
		$this->assertSame('javascript', $url->getScheme());

		$url = Url::create(' javascript:alert(1)');
		$this->assertFalse($url->hasScheme(), 'lenient by default');
		$this->assertSame('%20javascript%3Aalert%281%29', $url->__toString());

		$url = Url::create("java\tscript:alert(1)", true);
		$this->assertFalse($url->hasScheme());
		$this->assertSame('java_script%3Aalert%281%29', (string) $url->getPath());
		$this->assertSame('java_script%3Aalert%281%29', $url->__toString());

		$url = Url::create('JaVaScRiPt:alert%281%29');
		$this->assertSame('JaVaScRiPt', $url->getScheme());
		$this->assertSame('JaVaScRiPt:alert%281%29', $url->__toString());
	}

	function testValidHosts(): void {
		foreach (['https://example.com/a', 'https://EXAMPLE.com', 'https://exämple.com/a', 'https://a_b.example.com',
				'https://localhost:8080/', 'https://1.2.3.4/a', 'https://[::1]:8080/a', 'https://example.com./a',
				'https://user:pass@example.com/a'] as $str) {
			$this->assertTrue(Url::parse($str)->getAuthority()->hasHost(), $str);
		}
	}

	function testInvalidHostsRejected(): void {
		foreach (['https://ex ample.com/a', 'https://ex<ample.com/', 'https://ex%41mple.com/', 'https://-a.com/',
				'https://x..y/', 'https://[1.2.3.4]/', 'https://' . str_repeat('a', 64) . '.com/'] as $str) {
			foreach ([true, false] as $lenient) {
				try {
					Url::parse($str, $lenient);
					$this->fail('Host should be invalid: ' . $str);
				} catch (ParseException $e) {
					$this->assertStringContainsString('invalid host name', $e->getMessage());
				}

				try {
					Url::create($str, $lenient);
					$this->fail('Host should be invalid: ' . $str);
				} catch (\InvalidArgumentException $e) {
					$this->assertInstanceOf(ParseException::class, $e->getPrevious());
				}
			}
		}
	}

	/**
	 * @throws ParseException
	 */
	function testValidSchemes(): void {
		foreach (['https://example.com/a' => 'https', 'HTTPS://example.com/a' => 'HTTPS', 'mailto:a@b.c' => 'mailto',
				'svn+ssh://example.com/a' => 'svn+ssh', 'a.b-c://example.com/a' => 'a.b-c', 'x1:y' => 'x1'] as $str => $scheme) {
			$this->assertSame($scheme, Url::parse($str)->getScheme(), $str);
		}
	}

	function testInvalidSchemesRejected(): void {
		foreach (['1abc://example.com/', '-x:y', '+x:y', '.x:y'] as $str) {
			foreach ([true, false] as $lenient) {
				try {
					Url::parse($str, $lenient);
					$this->fail('Scheme should be invalid: ' . $str);
				} catch (ParseException $e) {
					$this->assertStringContainsString('invalid scheme', $e->getMessage());
				}
			}
		}

		$this->expectException(\InvalidArgumentException::class);
		Url::create('1abc://example.com/');
	}
}