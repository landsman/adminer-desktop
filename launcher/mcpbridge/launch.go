package mcpbridge

import (
	"context"
	"encoding/json"
	"errors"
	"fmt"
	"net"
	"os"
	"path/filepath"
	"time"
)

// opened brings the app up for a tool call that found nothing to reach, and says why not when it
// may not or could not.
//
// A closed app answering "not running" did not keep agents out: they opened a tunnel to the
// database instead, past every guard here. So when the user allowed it, the bridge opens the app,
// and the call goes through the window's session and the gate like any other. What an app the
// agent opened may do is narrower (read-only, no Prod, see Desktop\Mcp\Endpoint), and quitting it
// stops the next launch (launchStopped).
//
// The bool is false with the status and the sentence to answer with.
func (b *Bridge) opened(ctx context.Context, message rpcMessage) (call, bool, string, string) {
	if message.method != "tools/call" || b.launch == nil || b.dir == "" {
		return call{}, false, statusNotRunning, "mcp.agent_not_running"
	}
	on, launch := b.launchSettings()
	if !on {
		return call{}, false, statusNotRunning, "mcp.agent_not_running"
	}
	if !launch {
		return call{}, false, statusNotRunning, "mcp.agent_launch_off"
	}
	if _, err := os.Lstat(filepath.Join(b.dir, launchStopped)); err == nil {
		return call{}, false, statusNotRunning, "mcp.agent_user_closed"
	}
	// One launch per bridge at a time: the other calls in flight wait here and find the app up.
	select {
	case b.launching <- struct{}{}:
		defer func() { <-b.launching }()
	case <-ctx.Done():
		return call{}, false, statusCancelled, "mcp.agent_still_opening"
	}
	if c, ok := b.reachable(ctx); ok {
		return c, true, "", ""
	}
	switch b.claim(time.Now()) {
	case claimed:
		if err := b.launch(); err != nil {
			// Nothing is opening, so nothing to wait for: the next call may try again.
			os.Remove(filepath.Join(b.dir, launchLock)) //nolint:errcheck // a leftover only costs a minute
			return call{}, false, statusNotRunning, "mcp.agent_launch_failed"
		}
	case refused:
		return call{}, false, statusNotRunning, "mcp.agent_not_running"
	case recent:
		// Another bridge launched it moments ago: wait for that one, never start a second.
	}
	deadline := time.NewTimer(b.launchWait)
	defer deadline.Stop()
	tick := time.NewTicker(200 * time.Millisecond)
	defer tick.Stop()
	for {
		select {
		case <-ctx.Done():
			return call{}, false, statusCancelled, "mcp.agent_still_opening"
		case <-deadline.C:
			return call{}, false, statusLaunching, "mcp.agent_still_opening"
		case <-tick.C:
			if c, ok := b.reachable(ctx); ok {
				return c, true, "", ""
			}
		}
	}
}

// reachable is a handshake whose socket answers. After a crash or a kill -9 the handshake and the
// socket file stay behind and still pass private(): only a connect tells a live app from that.
func (b *Bridge) reachable(ctx context.Context) (call, bool) {
	c, ok := b.handshake()
	if !ok {
		return call{}, false
	}
	var d net.Dialer
	dialCtx, cancel := context.WithTimeout(ctx, time.Second)
	defer cancel()
	conn, err := d.DialContext(dialCtx, "unix", c.socket)
	if err != nil {
		return call{}, false
	}
	conn.Close() //nolint:errcheck // only asked whether anyone listens
	return c, true
}

// launchSettings is the main switch and the launch switch, both strictly true. phpBool() is right
// for what the app reads the same way, but reads "false" as on, and these two decide whether an
// app opens with nobody at the machine.
func (b *Bridge) launchSettings() (on, launch bool) {
	raw, err := os.ReadFile(filepath.Join(b.dir, "settings.json"))
	if err != nil {
		return false, false
	}
	var settings map[string]any
	if json.Unmarshal(raw, &settings) != nil {
		return false, false
	}
	return settings["mcp"] == true, settings["mcp_launch"] == true
}

type claim int

const (
	claimed claim = iota // this bridge launches
	recent               // one launched within launchCooldown: wait for it
	refused              // something is in the lock's place that this bridge did not put there
)

// claim takes the launch lock, shared by every bridge on the machine: each agent session spawns
// its own, so a lock in memory would let five sessions open five apps. Created exclusively in the
// data dir, which is the user's own 0700 folder and never the shared /tmp; its age is the cooldown,
// so an app that dies at start is not reopened by every call.
func (b *Bridge) claim(now time.Time) claim {
	path := filepath.Join(b.dir, launchLock)
	if info, err := os.Lstat(path); err == nil {
		if !info.Mode().IsRegular() {
			return refused // a link: never follow it, never launch past it
		}
		if now.Sub(info.ModTime()) < launchCooldown {
			return recent
		}
		if os.Remove(path) != nil {
			return refused
		}
	}
	f, err := os.OpenFile(path, os.O_CREATE|os.O_EXCL|os.O_WRONLY, 0o600)
	if err != nil {
		if errors.Is(err, os.ErrExist) {
			return recent // another bridge took it between the two lines above
		}
		return refused
	}
	fmt.Fprintf(f, "%d\n", os.Getpid()) //nolint:errcheck // the pid is for a person reading it
	f.Close()                           //nolint:errcheck // its existence is the lock
	return claimed
}

const (
	launchLock    = "launch.lock"
	launchStopped = "launch-stopped" // the launcher writes it when an app the agent opened is quit
	// Long enough for frankenphp, the first render and, on a first launch, Gatekeeper's check: the
	// launcher's own 15 s ends when frankenphp answers, before any of the page is drawn.
	defaultLaunchWait = 30 * time.Second
	launchCooldown    = time.Minute
)
