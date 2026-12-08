package mcpbridge

import (
	"errors"
	"os"
	"os/exec"
	"path/filepath"
)

// openApp opens the bundle this bridge is part of, in the background, as an agent's app.
//
// By its path, never its bundle id: an id lets Launch Services pick another copy, an old one left
// in Downloads. Through open(1) rather than as our child: Launch Services starts it with the
// user's session environment and / as its folder, so nothing from the agent's environment
// (PHPRC, ADMINER_DESKTOP_DEBUG) or its working directory reaches the app, and it outlives the
// agent. -g keeps the focus where it is; a build with no bundle around it has none to open, and
// webview would bring an unbundled app to the front anyway.
func openApp() func() error {
	exe, err := os.Executable()
	if err != nil {
		return nil
	}
	if exe, err = filepath.EvalSymlinks(exe); err != nil {
		return nil
	}
	bundle := bundleOf(exe)
	if bundle == "" {
		return nil
	}
	return func() error {
		out, err := exec.Command("/usr/bin/open", "-g", bundle, "--args", "-agent").CombinedOutput()
		if err != nil {
			return errors.New(string(out))
		}
		return nil
	}
}

// bundleOf is the .app an executable sits in, or "" when it is not in one.
func bundleOf(exe string) string {
	macos := filepath.Dir(exe)
	contents := filepath.Dir(macos)
	bundle := filepath.Dir(contents)
	if filepath.Base(macos) != "MacOS" || filepath.Base(contents) != "Contents" || filepath.Ext(bundle) != ".app" {
		return ""
	}
	return bundle
}
