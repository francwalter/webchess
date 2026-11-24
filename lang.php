<?php

/*
    This file is part of WebChess. http://webchess.sourceforge.net
	Copyright 2010 Jonathan Evraire, Rodrigo Flores

    WebChess is free software: you can redistribute it and/or modify
    it under the terms of the GNU General Public License as published by
    the Free Software Foundation, either version 3 of the License, or
    (at your option) any later version.

    WebChess is distributed in the hope that it will be useful,
    but WITHOUT ANY WARRANTY; without even the implied warranty of
    MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
    GNU General Public License for more details.

    You should have received a copy of the GNU General Public License
    along with WebChess.  If not, see <http://www.gnu.org/licenses/>.
*/

$GETTEXT_SUPPORT = false;

if (!function_exists('getGuiLanguage')) {
    function getGuiLanguage()
    {
        $sessionLanguage = $_SESSION['pref_language'] ?? null;
        if (in_array($sessionLanguage, ['de', 'en'], true))
            return $sessionLanguage;

        $acceptedLanguages = [];
        $header = $_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '';

        foreach (explode(',', $header) as $position => $languageRange) {
            $parts = explode(';', trim($languageRange), 2);
            $language = strtolower(trim($parts[0]));
            $quality = 1.0;

            if (isset($parts[1]) && preg_match('/^\s*q=(0(?:\.\d{1,3})?|1(?:\.0{1,3})?)\s*$/i', $parts[1], $matches))
                $quality = (float)$matches[1];
            elseif (isset($parts[1]))
                continue;

            if ($quality > 0 && preg_match('/^[a-z]{1,8}(?:-[a-z0-9]{1,8})*$/', $language)) {
                $acceptedLanguages[] = [
                    'language' => $language,
                    'quality' => $quality,
                    'position' => $position,
                ];
            }
        }

        usort($acceptedLanguages, static function ($a, $b) {
            return ($b['quality'] <=> $a['quality'])
                ?: ($a['position'] <=> $b['position']);
        });

        foreach ($acceptedLanguages as $acceptedLanguage) {
            $primaryLanguage = explode('-', $acceptedLanguage['language'], 2)[0];
            if (in_array($primaryLanguage, ['de', 'en'], true))
                return $primaryLanguage;
        }

        return 'en';
    }
}

/* optional array-based translations for future use */
$WEBCHESS_TRANSLATIONS = array();
$WEBCHESS_TRANSLATIONS_LANG = null;

if (!function_exists('webchessLoadTranslations')) {
	function webchessLoadTranslations($lang = null)
	{
		global $WEBCHESS_TRANSLATIONS, $WEBCHESS_TRANSLATIONS_LANG;

		if ($lang === null)
			$lang = getGuiLanguage();

		if ($WEBCHESS_TRANSLATIONS_LANG === $lang)
			return;

		$WEBCHESS_TRANSLATIONS = array();
		$translationFile = __DIR__ . '/locale/' . (($lang === 'de') ? 'de' : 'en') . '.php';
		if (is_file($translationFile))
		{
			$loadedTranslations = require $translationFile;
			if (is_array($loadedTranslations))
				$WEBCHESS_TRANSLATIONS = $loadedTranslations;
		}

		$WEBCHESS_TRANSLATIONS_LANG = $lang;
	}
}

webchessLoadTranslations();

if (!function_exists('webchessTranslate')) {
	function webchessTranslate($text)
	{
		global $WEBCHESS_TRANSLATIONS;

		/* Re-load if session language changed after this file was included. */
		webchessLoadTranslations();

		if (isset($WEBCHESS_TRANSLATIONS[$text]))
			return $WEBCHESS_TRANSLATIONS[$text];

		return $text;
	}
}

if ( ! function_exists('gettext')) {
	function gettext($text) {
		return webchessTranslate($text);
	}
}

// Must do some testing before releasing it to mainstream
if($GETTEXT_SUPPORT) {
	$GUI_LANGUAGE = getGuiLanguage();

	/* map GUI setting to locale */
	if ($GUI_LANGUAGE == 'de')
		$LANGUAGE = 'de_DE';
	else
		$LANGUAGE = 'en_US';

	putenv("LANG=$LANGUAGE");
	setlocale(LC_ALL, $LANGUAGE);

	// Set the text domain as 'webchess'
	$domain = 'webchess';
	bindtextdomain($domain, "./locale");
	textdomain($domain);
}