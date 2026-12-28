<?php

declare(strict_types=1);

// Publish only the files requested by the Pair inspector. The vendor tree stays private.
$root = dirname(__DIR__);
foreach (['pair.css', 'PairLogBar.js'] as $file) {
	$source = $root . '/vendor/viames/pair/assets/' . $file;
	$target = $root . '/public/assets/' . $file;
	if (!copy($source, $target)) {
		fwrite(STDERR, 'Cannot publish Pair asset ' . $file . PHP_EOL);
		exit(1);
	}
}
