<?php
declare(strict_types=1);

// Plugin UI strings, English — the base locale. Keys are stable dotted IDs (topic.name), not the
// English text, so the wording can change here without touching every call site. Fed to Adminer's
// Plugin::lang() as AdminerDesktop::$translations, so a $desktop->t('settings.save') on the login
// page or in the settings dialog resolves against these; a missing ID degrades to the English here.
//
// This is the runtime-served counterpart to the compiled native/ strings; both share the Locale
// enum and the Catalog loader. The plugin description is not here: Adminer takes English from the
// AdminerDesktop class docblock (its '' translation lives in cs.php only).

return [
	// The plugin's own description, shown in Adminer's plugin list (AdminerDesktop::description()).
	'plugin.description' => "Adapt Adminer's defaults to running as a desktop app.",

	// Settings dialog shell (settings-dialog.latte, Dialog.php).
	'settings.title' => 'Settings',
	'settings.tab_theme' => 'Appearance',
	'settings.tab_plugins' => 'Plugins',
	'settings.tab_shortcuts' => 'Shortcuts',
	'settings.tab_about' => 'About',
	'settings.save' => 'Save',
	'settings.close' => 'Cancel',
	// The × in every modal's header (src/Assets/modal.latte): its accessible name and tooltip.
	'modal.close' => 'Close',
	// {n}, not %d: Adminer's lang() runs the string through sprintf, which would replace %d with 0
	// before the browser (which fills in {n}) ever sees it.
	'settings.reset' => 'Reset to defaults',
	'settings.reset_confirm' => 'Reset every setting back to its default? The theme, the plugins and the widths you resized are all forgotten. Adminer\'s own language and saved servers are kept.',
	'settings.load_failed' => 'Settings could not be loaded.',

	// Data list pager (src/Assets/javascript/table-pager.js): "1-20 of 50", the rows on screen
	// out of the rows there are.
	'js.pager.of' => 'of',

	// A long select narrowed by typing (src/Assets/javascript/select-filter.js).
	'js.select_filter.placeholder' => 'Type part of a name',
	'js.select_filter.none' => 'Nothing matches',

	// What a screen reader announces for the activity indicator over a page waiting on the
	// server (src/Assets/busy.latte), and the button on it that stops the wait.
	'busy.loading' => 'Loading…',
	'busy.stop' => 'Stop',

	// Saved connections on the login page (src/Connections/).
	'connections.new' => 'New connection',
	// The badge atop the sidebar, which leads back to the saved connections (connection-badge.latte).
	'connections.switch' => 'Change connection',
	'connections.cancel' => 'Cancel',
	'connections.stop_title' => 'Stop connecting?',
	'connections.stop_text' => 'The server has not answered yet. What you typed stays in the form.',
	'connections.keep_waiting' => 'Keep waiting',
	'connections.stop' => 'Stop',
	// Atop the editor that opens on the first page a new connection lands on.
	'connections.added' => 'Connected. Name it, so it is easy to tell apart from the others.',
	'connections.empty' => 'No saved connections yet.',
	'connections.edit' => 'Edit',
	'connections.name' => 'Name',
	'connections.environment' => 'Environment',
	'connections.color' => 'Colour',
	'connections.none' => 'None',
	'connections.logout' => 'Log out',
	'connections.logout_confirm' => 'The password is forgotten. The connection stays on the list and asks for it next time.',
	'connections.forget' => 'Forget',
	'connections.forget_confirm' => 'The connection is removed from the list, with its password, name, environment and colour.',
	'connections.signed_out' => 'logged out',
	'connections.discard_title' => 'Discard changes?',
	'connections.discard_text' => 'What you changed here will be lost.',
	'connections.discard' => 'Discard',
	'connections.keep_editing' => 'Keep editing',

	// Theme panel (theme-panel.latte, Theme.php).
	'theme.appearance' => 'Appearance',
	'theme.appearance_hint' => 'Adminer Desktop follows the system light and dark, or pin it to Light or Dark. Either scheme uses the design chosen for it below.',
	'theme.appearance_auto' => 'Sync with OS',
	'theme.light' => 'Light',
	'theme.dark' => 'Dark',
	'theme.language' => 'Language',
	'theme.density' => 'Row density',
	'theme.density_compact' => 'Compact',
	'theme.density_cozy' => 'Cozy',
	'theme.density_comfortable' => 'Comfortable',
	'theme.scaling' => 'Scaling',
	'theme.design' => 'Design',
	'theme.preview' => 'Preview',
	'theme.builtin_design' => 'Adminer Desktop',

	// Plugins panel (plugins-panel.latte).
	'plugins.col_name' => 'Plugin',
	'plugins.col_desc' => 'What it does',

	// Whole-page import dropzone (AdminerDesktop::head()).
	'js.import.drop_hint' => 'Drop the SQL file to import',

	// The button by the traffic lights on macOS (window-chrome.js).
	'js.sidebar.toggle' => 'Show or hide the sidebar',
	'js.toolbar.search' => 'Search',
	'js.history.back' => 'Back',
	'js.history.forward' => 'Forward',
	'js.pathbar.label' => 'Path',
	'js.sort.none' => 'None',

	// Letting an agent query the open database (Mcp\Panel, mcp-panel.latte).
	'settings.tab_mcp' => 'AI access',
	'mcp.enable' => 'Let an AI agent query this database',
	'mcp.description' => 'An agent you register below can read the saved connections you are signed in to — the one this window is on, or any other it names — the schema, and queries you ask it to run. It cannot write: every query runs in a transaction that is rolled back. Access lasts only while this window is open and logged in.',
	'mcp.status_off' => 'Off. Nothing can reach the database.',
	'mcp.status_waiting' => 'On, but not reachable yet — log in to a database and the agent can query it.',
	'mcp.status_ready' => 'Ready. A registered agent can query the database you are logged into.',
	'mcp.register_on' => 'Register with your agent on',
	'mcp.register_hint' => 'Copy it, then run it once in a terminal. It keeps working after a restart.',
	'mcp.register_add' => 'Add',
	'mcp.register_remove' => 'Remove',
	'mcp.remove_hint' => 'Run it to stop an agent starting the app, or before adding it again once the app has moved: the old registration keeps pointing at the old path, and the agent only reports it as disconnected.',
	'mcp.readonly_note' => 'Rollback undoes data changes. Some databases commit a schema change immediately, so on those it cannot be undone. To make writes impossible rather than undone, log in as a read-only database user.',
	'mcp.whole_enable' => 'Always return long values whole',
	'mcp.whole_note' => 'Values longer than 2000 characters are otherwise cut, so one large column does not fill the agent\'s context. The agent can still ask for whole values per query.',
	'mcp.launch_enable' => 'Open the app when an agent asks and it is closed',
	'mcp.launch_note' => 'An agent\'s call opens the app in the background, signed in to the connections with a saved password. Until you use that window it is read-only and cannot reach a connection marked Prod. Quitting it stops the next launch until you open the app yourself.',
	'mcp.used_moments' => 'Last query: moments ago.',
	'mcp.used_minutes' => 'Last query: within the hour.',
	'mcp.used_hours' => 'Last query: today.',
	'mcp.used_days' => 'Last query: over a day ago.',
	'mcp.copy' => 'Copy',
	'mcp.copied' => 'Copied',
	'mcp.target' => 'The agent would query:',
	// The page of every call an agent made (Mcp/Calls/calls-page.latte) and its link in the panel.
	'mcp.calls_open' => 'See every call an agent made',
	'mcp.calls_title' => 'Agent calls',
	'mcp.calls_intro' => 'Every message an agent sent through Adminer Desktop in the last two weeks, newest first. What a query returned is never recorded.',
	'mcp.calls_all' => 'All',
	'mcp.calls_every_connection' => 'Every connection',
	'mcp.calls_none' => 'No calls yet.',
	'mcp.calls_time' => 'Time (UTC)',
	'mcp.calls_status' => 'Status',
	'mcp.calls_connection' => 'Connection',
	'mcp.calls_method' => 'Tool',
	'mcp.calls_duration' => 'Duration',
	'mcp.calls_summary' => 'Asked',
	'mcp.calls_error' => 'Error',
	'mcp.calls_sql' => 'SQL',
	'mcp.calls_request' => 'Request',
	'mcp.calls_capped' => 'Showing the newest {n}.',
	'mcp.call_ok' => 'ok',
	'mcp.call_error' => 'error',
	'mcp.call_refused' => 'refused',
	'mcp.call_timeout' => 'timed out',
	'mcp.call_window_closed' => 'window closed',
	'mcp.call_not_running' => 'not running',
	'mcp.call_session_expired' => 'session expired',
	'mcp.call_cancelled' => 'cancelled',
	'mcp.call_unknown' => 'unknown',
	'mcp.write_enable' => 'Let it change and permanently delete data (INSERT, UPDATE, DELETE)',
	'mcp.write_on' => 'Writes are committed, except on a connection marked Prod, which stays read-only. The agent decides its own statements, and a wrong DELETE is not recoverable from here.',
	'mcp.write_off' => 'Read-only. Statements that would write are run and then rolled back, so they have no effect.',

	'mcp.register_manual' => 'Any other agent works too: give it the same command as a stdio MCP server in its own configuration file.',

	// What an agent is told, rather than what the panel shows (Mcp\Stdio, Server, Tools,
	// Endpoint). Read by a person through the agent, so translated; the tool names and their
	// descriptions are not — see Desktop\I18n\Strings.
	'mcp.agent_not_running' => 'Adminer Desktop is not running, or database access for agents is switched off in its settings. Open the app, log in, and switch it on under Settings > AI access, then ask again — the next call goes through without reconnecting.',
	'mcp.agent_launch_off' => 'Adminer Desktop is closed. It can open itself for an agent, but that is switched off: ask the user to open the app, or to turn on "Open the app when an agent asks" under Settings > AI access. Do not reach the database another way.',
	'mcp.agent_user_closed' => 'The user closed Adminer Desktop after it opened for an agent, so it will not open again by itself. Ask the user to open it; do not reach the database another way.',
	'mcp.agent_launch_failed' => 'Adminer Desktop is closed and could not open itself for this call. Ask the user to open the app; do not reach the database another way.',
	'mcp.agent_still_opening' => 'Adminer Desktop is opening, or has no saved login to sign in with. Ask again in a moment; if this repeats, ask the user to open the app and sign in.',
	'mcp.agent_pick_connection' => 'Adminer Desktop is on no connection, so name one as connection. Signed in',
	'mcp.agent_prod_needs_user' => 'Adminer Desktop was opened for an agent and nobody has used the window yet, so connections marked Prod are out of reach. Ask the user to bring the window to the front, then ask again.',
	'mcp.agent_window_closed' => 'Adminer Desktop stopped answering — the window was probably closed. Open it again and ask again; nothing needs reconnecting.',
	'mcp.agent_timed_out' => 'Adminer Desktop took longer than a minute to answer, and the call was given up. If it was a write, it may still have been applied — check before running it again.',
	'mcp.agent_statement_too_long' => 'The statement ran longer than {n} seconds, so the database stopped it; on a transactional table nothing it changed was kept. Narrow it (a WHERE, a LIMIT, an index), or ask the user to run it in the Adminer Desktop window, which has no limit.',
	'mcp.agent_session_expired' => 'The Adminer Desktop session has expired. Log in to the database again in the app, then ask again.',
	'mcp.agent_not_connected' => 'Adminer Desktop is not connected to a database. Log in again in the app.',
	'mcp.agent_note_committed' => 'Writes are enabled: anything this statement changed has been committed.',
	'mcp.agent_note_rolled_back' => 'This ran inside a transaction that was rolled back. Nothing was written. Any id returned by RETURNING came from a sequence and does not identify a stored row.',
	'mcp.agent_note_cut' => 'Values listed in truncated_cells were cut so that one large column does not fill your context. Call again with whole_values: true if you need them whole.',
	'mcp.agent_note_no_database' => 'The window has no database open, so the tools run in the server\'s default one, if it has any. To query a particular database, pass it as database: list_databases names them.',
	'mcp.agent_unknown_connection' => 'Not a signed-in saved connection. list_connections names them; one that is not signed in has to be opened in the Adminer Desktop window first',
	'mcp.agent_forward_failed' => 'Adminer Desktop could not answer the call on that connection. The connection is not the problem: the app\'s log has the cause',
	'mcp.agent_connect_failed' => 'Adminer Desktop could not connect with this saved login: its server is down, or the password no longer works. Adminer signs a login out when that happens, so ask the user to sign in to it again in the window once the server is up',
	'mcp.agent_no_database' => 'The database could not be opened with this login',
	'mcp.agent_overprivileged' => 'This login can reach past a read-only query — run a program on the database server, read its files or the password hashes — so Adminer Desktop does not let an agent use it. Log the window in as a role without these, or take them away from this one',
	'mcp.agent_privileges_unknown' => 'Adminer Desktop could not check what this login may do on the server, so it does not let an agent use it',
	'mcp.agent_no_result' => 'the statement returned no result set',
	'mcp.agent_parse_error' => 'parse error',
	'mcp.agent_unknown_method' => 'unknown method',
	'mcp.agent_unknown_tool' => 'unknown tool',
	'mcp.agent_missing_argument' => 'missing required argument',

	// Keyboard shortcuts tab (src/Shortcuts/). Adminer and Editor are product names.
	'shortcuts.group_app' => 'App',
	'shortcuts.group_forms' => 'Forms and SQL',
	'shortcuts.help' => 'Show this list',
	'shortcuts.settings' => 'Open the settings',
	'shortcuts.reload' => 'Reload the page',
	'shortcuts.close' => 'Close a dialog or a menu',
	'shortcuts.adminer' => 'Switch to Adminer',
	'shortcuts.editor' => 'Switch to Editor',
	'shortcuts.logs' => 'Open the logs',
	'shortcuts.quit' => 'Quit',
	'shortcuts.submit' => 'Run the SQL, or save the form',
	'shortcuts.insert_next' => 'Save and insert the next row',
	'shortcuts.field_up' => 'Move to the field above',
	'shortcuts.field_down' => 'Move to the field below',
	'shortcuts.search' => 'Spotlight',
	'shortcuts.jump' => 'Search tables, page sections and data',
	// The About tab (src/Settings/about-panel.latte). FrankenPHP, webview and Latte are product names.
	'about.intro' => 'Adminer Desktop wraps Adminer in an app that looks and behaves like a native macOS, Windows or Linux app, so it works the way the apps you already use do. It also adds what Adminer itself does not have, such as an MCP server for agents like Claude Code and Codex.',
	'about.versions' => 'Versions',
	'about.donate_text' => 'Adminer is the work of Jakub Vrána, and it is free. If it saves you time, consider a voluntary contribution.',
	'about.donate_link' => 'Support Jakub',
	'about.built_on' => 'Built on',
	'about.frankenphp' => 'Runs Adminer\'s PHP inside the app',
	'about.webview' => 'The native window and its web view',
	'about.latte' => 'Templates for the app\'s own screens',

	// Search everywhere, on Shift twice (src/Search/). The kinds label each match.
	'search.title' => 'Search',
	'search.placeholder' => 'Type part of a name',
	'search.table' => 'table',
	'search.view' => 'view',
	'search.database' => 'database',
	'search.schema' => 'schema',
	'search.none' => 'Nothing matches',
];
