<?php
declare(strict_types=1);

// Native-shell strings, Czech. IDs mirror en.php (the base); an ID left out here falls back to
// English, so `make i18n-check` lists what is still missing. Adminer and Editor are product names
// and stay untranslated.

return [
	// Menu bar.
	'menu.about' => 'O aplikaci',
	'menu.settings' => 'Nastavení…',
	'menu.open_logs' => 'Otevřít logy',
	'menu.quit' => 'Ukončit Adminer Desktop',
	'menu.edit' => 'Úpravy',
	'menu.undo' => 'Zpět',
	'menu.redo' => 'Znovu',
	'menu.cut' => 'Vyjmout',
	'menu.copy' => 'Kopírovat',
	'menu.paste' => 'Vložit',
	'menu.select_all' => 'Vybrat vše',
	'menu.help' => 'Nápověda',
	'menu.shortcuts' => 'Zkratky',
	'menu.adminer_website' => 'Web Admineru',
	'menu.github' => 'adminer-desktop na GitHubu',
	'menu.report_issue' => 'Nahlásit chybu',

	// About panel credits. %1$@ verze Admineru, %2$@ verze FrankenPHP, %3$@ verze aplikace.

	// JavaScript alert/confirm/prompt buttons.
	'dialog.ok' => 'OK',
	'dialog.cancel' => 'Zrušit',

	// Export download UI. %@ je název uloženého souboru.
	'download.save_title' => 'Uložit export',
	'download.saved' => 'Uloženo %@',
	'download.cancel_confirm' => 'Zrušit toto stahování?',
	'download.cancel_button' => 'Zrušit stahování',
	'download.keep' => 'Pokračovat ve stahování',
];
