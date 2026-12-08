package main

import (
	"os"
	"path/filepath"
)

// The two files that tell the rest of the app an agent opened it (launcher/mcpbridge, launch.go).
const (
	// agentWindowFile exists while a window an agent opened has not been touched by the user. PHP
	// reads it per call (Desktop\Mcp\Endpoint): read-only and no Prod until then, because the
	// launch was nobody's consent.
	agentWindowFile = "agent-window"
	// launchStoppedFile is written when an app the agent opened is quit: the user said no, and
	// the bridge opens nothing until they open the app themselves.
	launchStoppedFile = "launch-stopped"
)

// markAgentWindow records how this run started, and returns what quitting it has to leave behind.
// Opened by hand, it clears both files: the user is here, and has said yes to the app again.
func markAgentWindow(dir string, byAgent bool) (touched, quit func()) {
	window := filepath.Join(dir, agentWindowFile)
	stopped := filepath.Join(dir, launchStoppedFile)
	if !byAgent {
		os.Remove(window)  //nolint:errcheck // absent is the usual case
		os.Remove(stopped) //nolint:errcheck // likewise
		return func() {}, func() {}
	}
	os.WriteFile(window, nil, 0o600)       //nolint:errcheck // without it the window is the user's, which only widens what the agent was given by the user's own switch
	touched = func() { os.Remove(window) } //nolint:errcheck // already gone is fine
	quit = func() {
		os.Remove(window)                 //nolint:errcheck // the next start decides afresh
		os.WriteFile(stopped, nil, 0o600) //nolint:errcheck // nothing to tell anyone at quit
	}
	return touched, quit
}
