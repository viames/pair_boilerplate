<?php

declare(strict_types=1);

use Pair\Core\Application;
use Pair\Core\Env;
use Pair\Helpers\Translator;
use Pair\Html\Escape;

class Assets {

	/**
	 * Register global CSS, JavaScript, and inline runtime assets.
	 */
	public static function load(): void {

		$app = Application::getInstance();

		// Keep Pair HTML helpers aligned with the Bootstrap template shipped by the boilerplate.
		$app->uiFramework('bootstrap');
		$app->applicationName = Escape::html(Env::get('APP_NAME'));
		$app->assetRevision = rawurlencode(self::suffix());

		// list of common CSS
		$styles = [
			'assets/fontawesome/css/all.min.css',
			URL_PATH . '/assets/pair.css',
			'css/custom.css?' . self::suffix()
		];

		// load all CSS
		foreach ($styles as $style) {
			$app->loadCss($style);
		}

		// list of common JavaScript
		$scripts = [
			'js/pwstrength-bootstrap.min.js',
			'plugins/timeago/jquery.timeago.js',
			'js/pair.js?' . self::suffix(),
			'js/custom.js?' . self::suffix()
		];

		$languageCode = Translator::getCurrentLanguageCode();

		// check about localization files
		if ($languageCode and is_file(APPLICATION_PATH . '/public/plugins/timeago/jquery.timeago.' . $languageCode . '.js')) {
			$scripts[] = 'plugins/timeago/jquery.timeago.' . $languageCode . '.js';
		}

		// load all JavaScript
		foreach ($scripts as $script) {
			$app->loadScript($script);
		}

		// cookiePrefix
		$app->addScript('let cookiePrefix = ' . Escape::json($app->getCookiePrefix()) . ';');

		// izitoast
		$app->loadScript('https://cdnjs.cloudflare.com/ajax/libs/izitoast/1.4.0/js/iziToast.min.js', true);
		$app->loadCss('https://cdnjs.cloudflare.com/ajax/libs/izitoast/1.4.0/css/iziToast.min.css');

		// sweetalert
		$app->loadScript('https://cdn.jsdelivr.net/npm/sweetalert2@11', true);
		$app->loadCss('https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css');

	}

	/**
	 * Return the cache-busting suffix for local assets.
	 */
	public static function suffix(): string {
		
		return 'production' != Application::getEnvironment()
			? (string)time()
			: (string)Env::get('APP_VERSION');
		
	}

}
