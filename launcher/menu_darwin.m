#import <Cocoa/Cocoa.h>
#include "menu_darwin.h"

// Implemented in Go, exported via //export.
void goMenuAdminer(void);
void goMenuEditor(void);
void goMenuSettings(void);
void goMenuShortcuts(void);
void goMenuLogs(void);
void goMenuAdminerSite(void);
void goMenuRepo(void);
void goMenuIssues(void);
void goAppWillTerminate(void);
void goAppDidBecomeActive(void);

static NSString *aboutVersion = nil;
static NSString *aboutCredits = nil;

// NSMenuItem is target-action, not blocks, so reaching Go needs an object with real
// selectors on it. This class is the whole bridge.
@interface AdminerMenuTarget : NSObject
- (void)openAdminer:(id)sender;
- (void)openEditor:(id)sender;
- (void)openSettings:(id)sender;
- (void)openShortcuts:(id)sender;
- (void)openLogs:(id)sender;
- (void)openAbout:(id)sender;
- (void)openAdminerSite:(id)sender;
- (void)openRepo:(id)sender;
- (void)openIssues:(id)sender;
@end

@implementation AdminerMenuTarget
- (void)openAdminer:(id)sender { goMenuAdminer(); }
- (void)openEditor:(id)sender { goMenuEditor(); }
- (void)openSettings:(id)sender { goMenuSettings(); }
- (void)openShortcuts:(id)sender { goMenuShortcuts(); }
- (void)openLogs:(id)sender { goMenuLogs(); }
- (void)openAdminerSite:(id)sender { goMenuAdminerSite(); }
- (void)openRepo:(id)sender { goMenuRepo(); }
- (void)openIssues:(id)sender { goMenuIssues(); }

// The standard About panel, not a window of our own: it already renders a version, a
// scrollable credits field and the app icon, and it looks like every other mac app.
- (void)openAbout:(id)sender {
	[NSApp activateIgnoringOtherApps:YES];
	[NSApp orderFrontStandardAboutPanelWithOptions:@{
		@"ApplicationName": @"Adminer Desktop",
		@"ApplicationVersion": aboutVersion,
		// Blank, or the panel appends its own build number after ours.
		@"Version": @"",
		@"Credits": [[NSAttributedString alloc] initWithString:aboutCredits],
	}];
}
@end

// Retained for the process lifetime: NSMenu does not own its items' targets, and a
// collected target turns every menu click into a silent no-op.
static AdminerMenuTarget *menuTarget = nil;

static void addItem(NSMenu *menu, NSString *title, SEL action, NSString *key, id target) {
	NSMenuItem *item = [[NSMenuItem alloc] initWithTitle:title action:action keyEquivalent:key];
	[item setTarget:target];
	[menu addItem:item];
}

// Quit (Cmd+Q, the Dock, logout) exits inside -[NSApp terminate:], so the run loop never returns
// and the launcher's deferred cleanup never runs. The notification is the last moment to run it.
void watchTermination(void) {
	[[NSNotificationCenter defaultCenter] addObserverForName:NSApplicationWillTerminateNotification
		object:nil queue:nil usingBlock:^(NSNotification *n) { goAppWillTerminate(); }];
}

void watchActivation(void) {
	[[NSNotificationCenter defaultCenter] addObserverForName:NSApplicationDidBecomeActiveNotification
		object:nil queue:nil usingBlock:^(NSNotification *n) { goAppDidBecomeActive(); }];
}

void installMenu(const char *version, const char *adminerVersion, const char *frankenphpVersion) {
	aboutVersion = [NSString stringWithUTF8String:version];
	// Assembled here rather than in Go so that every user-visible string in the app lives
	// in Localizable.strings and a translator has exactly one file to work with.
	// Short key, unlike the menu items: a multi-line format string makes a poor key, and
	// en.lproj always ships so there is nothing to fall back to.
	aboutCredits = [NSString stringWithFormat:NSLocalizedString(@"about.credits", nil),
		[NSString stringWithUTF8String:adminerVersion],
		[NSString stringWithUTF8String:frankenphpVersion],
		[NSString stringWithUTF8String:version]];

	// macOS titles the application menu from the process name, not from any NSMenu title
	// we set. Unbundled that name is the executable, so the menu would read
	// "adminer-desktop". Setting it here fixes the bundle and `make run` alike.
	[[NSProcessInfo processInfo] setProcessName:@"Adminer Desktop"];

	menuTarget = [[AdminerMenuTarget alloc] init];

	NSMenu *bar = [[NSMenu alloc] init];

	NSMenuItem *appItem = [[NSMenuItem alloc] init];
	[bar addItem:appItem];
	NSMenu *appMenu = [[NSMenu alloc] initWithTitle:@"Adminer Desktop"];
	// Also in the app menu, because that is where mac users reflexively look for it.
	addItem(appMenu, NSLocalizedString(@"menu.about", nil), @selector(openAbout:), @"", menuTarget);
	[appMenu addItem:[NSMenuItem separatorItem]];
	addItem(appMenu, NSLocalizedString(@"menu.settings", nil), @selector(openSettings:), @",", menuTarget);
	[appMenu addItem:[NSMenuItem separatorItem]];
	addItem(appMenu, @"Adminer", @selector(openAdminer:), @"1", menuTarget);
	addItem(appMenu, @"Editor", @selector(openEditor:), @"2", menuTarget);
	[appMenu addItem:[NSMenuItem separatorItem]];
	addItem(appMenu, NSLocalizedString(@"menu.open_logs", nil), @selector(openLogs:), @"l", menuTarget);
	[appMenu addItem:[NSMenuItem separatorItem]];
	// nil target: Quit travels the responder chain to NSApp, which is what makes Cmd-Q
	// behave like every other mac app.
	addItem(appMenu, NSLocalizedString(@"menu.quit", nil), @selector(terminate:), @"q", nil);
	[appItem setSubmenu:appMenu];

	// Cmd-V in a WKWebView is not the system doing it: AppKit only delivers cut/copy/paste
	// because these menu items carry the key equivalents, and dispatches them down the
	// responder chain to the web view. No Edit menu, no clipboard in any form field.
	// nil target for the same reason Quit uses one — the chain finds the first responder.
	NSMenuItem *editItem = [[NSMenuItem alloc] init];
	[bar addItem:editItem];
	NSMenu *editMenu = [[NSMenu alloc] initWithTitle:NSLocalizedString(@"menu.edit", nil)];
	addItem(editMenu, NSLocalizedString(@"menu.undo", nil), @selector(undo:), @"z", nil);
	// Uppercase key equivalent: AppKit reads that as Shift-Cmd-Z on its own.
	addItem(editMenu, NSLocalizedString(@"menu.redo", nil), @selector(redo:), @"Z", nil);
	[editMenu addItem:[NSMenuItem separatorItem]];
	addItem(editMenu, NSLocalizedString(@"menu.cut", nil), @selector(cut:), @"x", nil);
	addItem(editMenu, NSLocalizedString(@"menu.copy", nil), @selector(copy:), @"c", nil);
	addItem(editMenu, NSLocalizedString(@"menu.paste", nil), @selector(paste:), @"v", nil);
	addItem(editMenu, NSLocalizedString(@"menu.select_all", nil), @selector(selectAll:), @"a", nil);
	[editItem setSubmenu:editMenu];

	NSMenuItem *helpItem = [[NSMenuItem alloc] init];
	[bar addItem:helpItem];
	NSMenu *helpMenu = [[NSMenu alloc] initWithTitle:NSLocalizedString(@"menu.help", nil)];
	addItem(helpMenu, NSLocalizedString(@"menu.about", nil), @selector(openAbout:), @"", menuTarget);
	[helpMenu addItem:[NSMenuItem separatorItem]];
	addItem(helpMenu, NSLocalizedString(@"menu.shortcuts", nil), @selector(openShortcuts:), @"", menuTarget);
	[helpMenu addItem:[NSMenuItem separatorItem]];
	addItem(helpMenu, NSLocalizedString(@"menu.adminer_website", nil), @selector(openAdminerSite:), @"", menuTarget);
	addItem(helpMenu, NSLocalizedString(@"menu.github", nil), @selector(openRepo:), @"", menuTarget);
	addItem(helpMenu, NSLocalizedString(@"menu.report_issue", nil), @selector(openIssues:), @"", menuTarget);
	[helpItem setSubmenu:helpMenu];

	[NSApp setMainMenu:bar];
}

// 60% of the main screen's usable area (excludes the menu bar and Dock), so the app opens
// large on a big display but never bigger than the screen it lands on.
void defaultWindowSize(int *width, int *height) {
	NSScreen *screen = [NSScreen mainScreen];
	if (!screen) {
		*width = 0;
		*height = 0;
		return;
	}
	NSRect frame = [screen visibleFrame];
	*width = (int)(frame.size.width * 0.6);
	*height = (int)(frame.size.height * 0.6);
}

/* -dev only: the window opens on the laptop's own display, filling it, out of the way of the
 * screen being worked on. 0 when there is no built-in display (a desktop Mac, the lid shut). */
int moveToBuiltinScreen(void *nsWindow) {
	for (NSScreen *screen in [NSScreen screens]) {
		CGDirectDisplayID id = [[screen deviceDescription][@"NSScreenNumber"] unsignedIntValue];
		if (CGDisplayIsBuiltin(id)) {
			[(NSWindow *) nsWindow setFrame:[screen visibleFrame] display:YES];
			return 1;
		}
	}
	return 0;
}
