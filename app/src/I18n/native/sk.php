<?php
declare(strict_types=1);

// Native-shell strings, Slovak. IDs mirror en.php (the base); an ID left out here falls back to
// English, so `make i18n-check` lists what is still missing. Adminer and Editor are product names
// and stay untranslated.

return [
	// Menu bar.
	'menu.about' => 'O aplikácii',
	'menu.settings' => 'Nastavenia…',
	'menu.open_logs' => 'Otvoriť logy',
	'menu.quit' => 'Ukončiť Adminer Desktop',
	'menu.edit' => 'Upraviť',
	'menu.undo' => 'Späť',
	'menu.redo' => 'Znova',
	'menu.cut' => 'Vystrihnúť',
	'menu.copy' => 'Kopírovať',
	'menu.paste' => 'Prilepiť',
	'menu.select_all' => 'Vybrať všetko',
	'menu.help' => 'Pomocník',
	'menu.shortcuts' => 'Skratky',
	'menu.adminer_website' => 'Web Admineru',
	'menu.github' => 'adminer-desktop na GitHube',
	'menu.report_issue' => 'Nahlásiť chybu',

	// About panel credits. %1$@ verzia Admineru, %2$@ verzia FrankenPHP, %3$@ verzia aplikácie.

	// JavaScript alert/confirm/prompt buttons.
	'dialog.ok' => 'OK',
	'dialog.cancel' => 'Zrušiť',

	// Export download UI. %@ je názov uloženého súboru.
	'download.save_title' => 'Uložiť export',
	'download.saved' => 'Uložené %@',
	'download.cancel_confirm' => 'Zrušiť toto sťahovanie?',
	'download.cancel_button' => 'Zrušiť sťahovanie',
	'download.keep' => 'Pokračovať v sťahovaní',
];
