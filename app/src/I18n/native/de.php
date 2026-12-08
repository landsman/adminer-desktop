<?php
declare(strict_types=1);

// Native-shell strings, German. IDs mirror en.php (the base); an ID left out here falls back to
// English, so `make i18n-check` lists what is still missing. Adminer and Editor are product names
// and stay untranslated.

return [
	// Menu bar.
	'menu.about' => 'Über',
	'menu.settings' => 'Einstellungen…',
	'menu.open_logs' => 'Protokolle öffnen',
	'menu.quit' => 'Adminer Desktop beenden',
	'menu.edit' => 'Bearbeiten',
	'menu.undo' => 'Rückgängig',
	'menu.redo' => 'Wiederholen',
	'menu.cut' => 'Ausschneiden',
	'menu.copy' => 'Kopieren',
	'menu.paste' => 'Einfügen',
	'menu.select_all' => 'Alles auswählen',
	'menu.help' => 'Hilfe',
	'menu.shortcuts' => 'Tastenkürzel',
	'menu.adminer_website' => 'Adminer-Website',
	'menu.github' => 'adminer-desktop auf GitHub',
	'menu.report_issue' => 'Fehler melden',

	// About panel credits. %1$@ Adminer-Version, %2$@ FrankenPHP-Version, %3$@ App-Version.

	// JavaScript alert/confirm/prompt buttons.
	'dialog.ok' => 'OK',
	'dialog.cancel' => 'Abbrechen',

	// Export download UI. %@ ist der Name der gespeicherten Datei.
	'download.save_title' => 'Export speichern',
	'download.saved' => '%@ gespeichert',
	'download.cancel_confirm' => 'Diesen Download abbrechen?',
	'download.cancel_button' => 'Download abbrechen',
	'download.keep' => 'Download fortsetzen',
];
