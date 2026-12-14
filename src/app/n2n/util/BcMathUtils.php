<?php

namespace n2n\util;

class BcMathUtils {

	static function baseConvert(string $str, int $fromBase, int $toBase): string {
		$str = trim($str);
		if ($fromBase !== 10) {
			$len = strlen($str);
			$q = '0';
			for ($i = 0; $i < $len; $i++) {
				$r = base_convert($str[$i], $fromBase, 10);
				$q = bcadd(bcmul($q, (string) $fromBase), $r);
			}
		} else {
			$q = $str;
		}

		if ($toBase !== 10) {
			$s = '';
			while (bccomp($q, '0', 0) > 0) {
				$r = bcmod($q, (string) $toBase);
				$s = base_convert($r, 10, $toBase) . $s;
				$q = bcdiv($q, (string) $toBase, 0);
			}
		} else {
			$s = $q;
		}

		return $s === '' ? '0' : $s;
	}
}