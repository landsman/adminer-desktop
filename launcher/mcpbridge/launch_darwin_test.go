package mcpbridge

import "testing"

func TestBundleOf(t *testing.T) {
	for exe, want := range map[string]string{
		"/Applications/Adminer Desktop.app/Contents/MacOS/adminer-desktop": "/Applications/Adminer Desktop.app",
		"/Users/me/build.noindex/adminer-desktop":                          "",
		"/opt/Contents/MacOS/adminer-desktop":                              "",
	} {
		if got := bundleOf(exe); got != want {
			t.Errorf("bundleOf(%q) = %q, want %q", exe, got, want)
		}
	}
}
