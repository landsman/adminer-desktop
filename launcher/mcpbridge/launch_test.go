package mcpbridge

import (
	"net/http"
	"os"
	"path/filepath"
	"strings"
	"sync"
	"sync/atomic"
	"testing"
	"time"
)

// The bridge opening a closed app for a tool call (launch.go). The launch is a function the test
// replaces: it writes the handshake a launched app would, pointing at a stub that answers.

const launched = `{"jsonrpc":"2.0","id":3,"result":{"content":[{"type":"text","text":"from the launched app"}]}}`

// launching is a bridge whose launch brings up an app answering `launched`, and counts itself.
func launching(t *testing.T, dir string, launches *atomic.Int32) *Bridge {
	t.Helper()
	live := app(t, http.StatusOK, launched)
	b := NewIn(dir)
	b.launchWait = 2 * time.Second
	b.launch = func() error {
		launches.Add(1)
		handshake(t, dir, live)
		return nil
	}
	return b
}

func TestLaunchOpensTheAppAndSendsTheCall(t *testing.T) {
	dir := t.TempDir()
	settings(t, dir, map[string]any{"mcp": true, "mcp_launch": true})
	var launches atomic.Int32
	answer := launching(t, dir, &launches).Exchange(callTool())
	if answer == nil || !strings.Contains(*answer, "from the launched app") {
		t.Fatalf("the call did not reach the launched app: %v", answer)
	}
	if launches.Load() != 1 {
		t.Errorf("launched %d times", launches.Load())
	}
}

// Off means off, and only a real true is on: phpBool reads "false" as on.
func TestLaunchNeedsBothSwitchesStrictlyOn(t *testing.T) {
	for name, values := range map[string]map[string]any{
		"feature off":      {"mcp": false, "mcp_launch": true},
		"launch off":       {"mcp": true},
		"launch as string": {"mcp": true, "mcp_launch": "false"},
		"feature string":   {"mcp": "true", "mcp_launch": true},
	} {
		t.Run(name, func(t *testing.T) {
			dir := t.TempDir()
			settings(t, dir, values)
			var launches atomic.Int32
			launching(t, dir, &launches).Exchange(callTool())
			if launches.Load() != 0 {
				t.Error("launched")
			}
		})
	}
}

// With the feature on and the launch off, the agent is told the switch exists, so the user learns it.
func TestLaunchOffNamesTheSwitch(t *testing.T) {
	dir := t.TempDir()
	settings(t, dir, map[string]any{"mcp": true})
	var launches atomic.Int32
	if text := said(t, launching(t, dir, &launches).Exchange(callTool())); !strings.Contains(text, "Open the app when an agent asks") {
		t.Errorf("the switch is not named: %s", text)
	}
}

func TestOnlyAToolCallLaunches(t *testing.T) {
	dir := t.TempDir()
	settings(t, dir, map[string]any{"mcp": true, "mcp_launch": true})
	var launches atomic.Int32
	b := launching(t, dir, &launches)
	for _, message := range []string{initialize(), listTools(), `{"jsonrpc":"2.0","id":9,"method":"ping"}`, notification()} {
		b.Exchange(message)
	}
	if launches.Load() != 0 {
		t.Error("a client listing its servers opened the app")
	}
}

// Quitting an app the agent opened is the user saying no: nothing opens until they open it.
func TestQuitAppIsNotReopened(t *testing.T) {
	dir := t.TempDir()
	settings(t, dir, map[string]any{"mcp": true, "mcp_launch": true})
	if err := os.WriteFile(filepath.Join(dir, launchStopped), nil, 0o600); err != nil {
		t.Fatal(err)
	}
	var launches atomic.Int32
	text := said(t, launching(t, dir, &launches).Exchange(callTool()))
	if launches.Load() != 0 {
		t.Error("reopened after the user quit it")
	}
	if !strings.Contains(text, "closed Adminer Desktop") {
		t.Errorf("not told the user closed it: %s", text)
	}
}

// Every agent session runs its own bridge, and each runs four calls at once: still one launch.
// A failed open leaves no lock behind, or every call for a minute would wait on a launch that is
// not happening; and the agent is told it failed, not that the feature is off.
func TestFailedLaunchSaysSoAndFreesTheLock(t *testing.T) {
	dir := t.TempDir()
	settings(t, dir, map[string]any{"mcp": true, "mcp_launch": true})
	b := NewIn(dir)
	b.launch = func() error { return os.ErrNotExist }
	text := said(t, b.Exchange(callTool()))
	if !strings.Contains(text, "could not open") {
		t.Errorf("not told the launch failed: %s", text)
	}
	if _, err := os.Lstat(filepath.Join(dir, launchLock)); err == nil {
		t.Error("the lock outlived a launch that failed")
	}
}

func TestManyCallsAndBridgesLaunchOnce(t *testing.T) {
	dir := t.TempDir()
	settings(t, dir, map[string]any{"mcp": true, "mcp_launch": true})
	var launches atomic.Int32
	bridges := []*Bridge{launching(t, dir, &launches), launching(t, dir, &launches)}
	var wg sync.WaitGroup
	for _, b := range bridges {
		for range 4 {
			wg.Add(1)
			go func() {
				defer wg.Done()
				if answer := b.Exchange(callTool()); answer == nil || !strings.Contains(*answer, "from the launched app") {
					t.Errorf("a call did not get through: %v", answer)
				}
			}()
		}
	}
	wg.Wait()
	if launches.Load() != 1 {
		t.Errorf("launched %d times", launches.Load())
	}
}

// After a crash the handshake and the socket file stay, and must not pass for a live app, neither
// as the reason not to launch nor as the launched app having come up.
func TestStaleHandshakeLaunches(t *testing.T) {
	dir := t.TempDir()
	settings(t, dir, map[string]any{"mcp": true, "mcp_launch": true})
	dead := serve(t, http.HandlerFunc(func(http.ResponseWriter, *http.Request) {}))
	url := dead.URL + "/adminer.php"
	dead.Close()
	handshake(t, dir, url)
	var launches atomic.Int32
	answer := launching(t, dir, &launches).Exchange(callTool())
	if answer == nil || !strings.Contains(*answer, "from the launched app") {
		t.Fatalf("a crashed app was not reopened: %v", answer)
	}
}

func TestAppThatNeverComesUpIsStillOpening(t *testing.T) {
	dir := t.TempDir()
	settings(t, dir, map[string]any{"mcp": true, "mcp_launch": true})
	b := NewIn(dir)
	b.launchWait = 300 * time.Millisecond
	b.launch = func() error { return nil }
	if text := said(t, b.Exchange(callTool())); !strings.Contains(text, "is opening") {
		t.Errorf("a slow start reads as a failure: %s", text)
	}
}

// A launch within the cooldown is waited for, never repeated: an app dying at start is not
// reopened by every call.
func TestRecentLaunchIsNotRepeated(t *testing.T) {
	dir := t.TempDir()
	settings(t, dir, map[string]any{"mcp": true, "mcp_launch": true})
	if err := os.WriteFile(filepath.Join(dir, launchLock), nil, 0o600); err != nil {
		t.Fatal(err)
	}
	var launches atomic.Int32
	b := launching(t, dir, &launches)
	b.launchWait = 300 * time.Millisecond
	b.Exchange(callTool())
	if launches.Load() != 0 {
		t.Error("launched again within the cooldown")
	}
}

func TestOldLockIsTakenOver(t *testing.T) {
	dir := t.TempDir()
	lock := filepath.Join(dir, launchLock)
	if err := os.WriteFile(lock, nil, 0o600); err != nil {
		t.Fatal(err)
	}
	old := time.Now().Add(-2 * launchCooldown)
	if err := os.Chtimes(lock, old, old); err != nil {
		t.Fatal(err)
	}
	if got := NewIn(dir).claim(time.Now()); got != claimed {
		t.Errorf("an old lock was not taken over: %v", got)
	}
}

// A link in the lock's place is never followed and never launched past.
func TestLinkedLockIsRefused(t *testing.T) {
	dir := t.TempDir()
	if err := os.Symlink(filepath.Join(t.TempDir(), "elsewhere"), filepath.Join(dir, launchLock)); err != nil {
		t.Skip("no symlinks here:", err)
	}
	if got := NewIn(dir).claim(time.Now().Add(time.Hour)); got != refused {
		t.Errorf("a linked lock was not refused: %v", got)
	}
}
