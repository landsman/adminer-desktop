//go:build !darwin

package mcpbridge

// openApp is macOS only for now. Elsewhere the app would be our child, and would need a clean
// environment, a fixed folder, a breakaway from the agent's job object on Windows, and on Linux
// cookies that survive a restart, which WebKitGTK has not been shown to keep.
func openApp() func() error {
	return nil
}
