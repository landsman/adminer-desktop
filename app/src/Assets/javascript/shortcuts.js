/**
 * Keyboard shortcuts for Adminer Desktop.
 *
 * These run in the page, not the native shell, so one file covers macOS, Windows and
 * Linux identically -- the WebViews wire none of these up themselves, so without this the
 * page could not be driven from the keyboard on any platform.
 */

/**
 * Reload the page on the shortcut every browser uses: F5, and Cmd/Ctrl+R.
 * metaKey is macOS's Cmd, ctrlKey is Windows and Linux.
 *
 * @param {KeyboardEvent} e
 */
function reloadShortcut(e) {
	if (
		e.key === "F5" ||
		((e.metaKey || e.ctrlKey) && (e.key === "r" || e.key === "R"))
	) {
		e.preventDefault();
		location.reload();
	}
}

addEventListener("keydown", reloadShortcut);

/**
 * Open the list of shortcuts on ?, the key GitHub, Gmail and most web apps use for it: the
 * settings dialog, on its shortcuts tab.
 *
 * Not while typing — ? is a character there — and not over another dialog. The list itself is
 * src/Shortcuts/, printed for the platform the app runs on; a shortcut added here gets a row
 * there.
 *
 * @param {KeyboardEvent} e
 */
function helpShortcut(e) {
	if (
		e.key !== "?" ||
		e.metaKey ||
		e.ctrlKey ||
		e.altKey ||
		/** @type {Element} */ (e.target).closest?.(
			"input, textarea, select, [contenteditable]",
		) ||
		document.querySelector("dialog[open]")
	) {
		return;
	}
	e.preventDefault();
	window.adminer.page.openShortcuts();
}

/**
 * Open settings on one tab; the menus call this too (menu_darwin.go, menu_windows.go). With
 * settings already open it only switches the tab, so the menu item never looks dead.
 *
 * @param {string} name
 */
const openSettingsTab = (name) => {
	const tab = document.querySelector(`#desktop-tab-${name}`);
	if (
		!(tab instanceof HTMLInputElement) ||
		document.querySelector("dialog[open]:not(#desktop-settings)")
	) {
		return;
	}
	// Checked before opening: the tabs are radios, so this is the whole of switching to it.
	tab.checked = true;
	window.adminer.page.openDialog("desktop-settings");
};
window.adminer.page.openShortcuts = () => openSettingsTab("shortcuts");
window.adminer.page.openAbout = () => openSettingsTab("about");

addEventListener("keydown", helpShortcut);

/**
 * Open settings on Cmd/Ctrl+, — where every mac app keeps them. Unlike ? it is no character, so
 * it works from a field too; not over another dialog.
 *
 * @param {KeyboardEvent} e
 */
function settingsShortcut(e) {
	if (e.key !== "," || !(e.metaKey || e.ctrlKey) || e.altKey || e.shiftKey) {
		return;
	}
	e.preventDefault();
	window.adminer.page.openSettings();
}

/** Open settings, unless another dialog is up; the mac menu calls this too (menu_darwin.go). */
window.adminer.page.openSettings = () => {
	if (!document.querySelector("dialog[open]")) {
		window.adminer.page.openDialog("desktop-settings");
	}
};

addEventListener("keydown", settingsShortcut);
