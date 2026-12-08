<?php
declare(strict_types=1);

// Native-shell strings, Romanian. IDs mirror en.php (the base); an ID left out here falls back to
// English, so `make i18n-check` lists what is still missing. Adminer and Editor are product names
// and stay untranslated.

return [
	// Menu bar.
	'menu.about' => 'Despre',
	'menu.settings' => 'Setări…',
	'menu.open_logs' => 'Deschide jurnalele',
	'menu.quit' => 'Închide Adminer Desktop',
	'menu.edit' => 'Editare',
	'menu.undo' => 'Anulează',
	'menu.redo' => 'Refă',
	'menu.cut' => 'Decupează',
	'menu.copy' => 'Copiază',
	'menu.paste' => 'Lipește',
	'menu.select_all' => 'Selectează tot',
	'menu.help' => 'Ajutor',
	'menu.shortcuts' => 'Comenzi rapide',
	'menu.adminer_website' => 'Site-ul Adminer',
	'menu.github' => 'adminer-desktop pe GitHub',
	'menu.report_issue' => 'Raportează o problemă',

	// About panel credits. %1$@ versiunea Adminer, %2$@ versiunea FrankenPHP, %3$@ versiunea aplicației.

	// JavaScript alert/confirm/prompt buttons.
	'dialog.ok' => 'OK',
	'dialog.cancel' => 'Anulează',

	// Export download UI. %@ este numele fișierului salvat.
	'download.save_title' => 'Salvează exportul',
	'download.saved' => 'Salvat %@',
	'download.cancel_confirm' => 'Anulați această descărcare?',
	'download.cancel_button' => 'Anulează descărcarea',
	'download.keep' => 'Continuă descărcarea',
];
