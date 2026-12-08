# Plan: the bridge opens the app when an agent needs it

Status: implemented for macOS. Revised after a security and a UX review.

What the code does differently from the plan below:

- **Quitting blocks only an app the agent opened.** Blocking after every quit would leave the feature working only after a crash: every normal quit would turn it off until the next hand-opened start.
- **No native notification yet.** It needs `UNUserNotificationCenter`, a permission prompt and a signed bundle. The window is not focused, and the bridge's log records the launch.
- **No banner in the window.** The page cannot localise a CSS banner, and the window is the visible sign. Worth adding with the notification.
- **"Used" means brought to the front** (`NSApplicationDidBecomeActiveNotification`), which an app opened with `open -g` never does on its own.
- **One launch per bridge is a one-slot channel, not a singleflight.** The calls behind it wait, then find the app up. A cancelled call stops waiting.
- **The lock holds only the pid.** Its modification time is the time, and the cooldown reads that. A failed `open` removes it, so the next call tries again.
- **The start screen writes a handshake only with the launch switch on.** Without it, leaving the connection still cuts the agent off.
- **The instructions line shipped first**, in [#281](https://github.com/landsman/adminer-desktop/pull/281), without *"the first call can take half a minute"*: the bridge waits for the app, so the agent never sees the delay as an answer.
- **No change to the tool descriptions.** A call without a connection is answered with the names it may use, which reaches the agent when it needs it.

## Problem

- With the app closed, every tool answers *"not running, or database access for agents is switched off"*.
- The agent is told to wait for the user. In practice it reaches the database another way: it opens a tunnel, reads credentials, or "prepares one for later".
- So the closed app does not keep the agent out. It pushes it onto a path with none of our guards: no read-only transaction, no Prod lock, no privilege check, no log.

## Idea

- `-mcp` is the app's own binary. When a `tools/call` finds the app unreachable, the bridge starts the app in the background, waits for a fresh handshake and sends the call.
- The call still goes through the window's session and the gate.
- **This does widen access, and the plan says so.** Today a person opening the window is the consent. After a launch, every saved login adminer restores from `adminer_permanent` (`Connections.php:14`) can be named by a call (`Endpoint::elsewhere()`), with nobody at the machine. The rules below exist to narrow that back.
- Only connections with a saved password are reachable. One without stays *"not connected"*.

## What an agent-opened window may do

- **Read only, whatever `McpWrite` says**, until the user interacts with the window. The launch is not consent to writes.
- **No Prod connection** until the user interacts. Prod is read-only today, not unreachable, and reading Prod unattended is the case worth refusing.
- **No auto-connect.** The window stays on the start screen. Picking "the first" or "the last" connection could pick Prod, and a server with a changed password would see failed logins in a loop (`FAILED_LOGIN_ATTEMPTS`, fail2ban).
- Every call names its `connection`. One without it is refused with the list of signed-in names in the answer, so the agent needs no extra round trip and is not told *"log in again"*, the sentence that sends it to a tunnel today (`en.php:165`).

## Conditions, all required

- `SettingKey::Mcp` on, and a new `SettingKey::McpLaunch`, *"Open the app when an agent asks"*, off by default, disabled on the tab while the main switch is off.
- Both read as strict `=== true` in PHP and in the bridge. `phpBool()` reads `"false"` as true (`bridge.go:404`), and the bridge checks neither owner nor mode of `settings.json`.
- No **"stopped by the user"** marker in the data dir (below).
- The request is `tools/call`. `initialize`, `tools/list` and `ping` stay offline (`bridge.go:339`): a client lists its servers at every start.
- The shared cooldown has passed (below).

## Quitting still cuts the agent off

- Quitting the app, or closing a window that an agent opened, writes `launch-stopped` in the data dir.
- While it exists, the bridge never launches, and the call answers *"the user closed the app; ask them to open it"*.
- Opening the app by hand removes it.
- Without this, quitting is undone by the next call, and an unwanted window keeps coming back.

## Flow

1. **Unreachable** means: no handshake, or a handshake whose socket refuses a connect. After a `kill -9` or a crash `mcp.json` and the socket stay, `private()` still passes (`private_unix.go:13`), and today the call ends as *"window closed"* (`bridge.go:291`).
2. Take the **launch lock**: `launch.lock` in the data dir, created with `O_EXCL`, never through a link, holding the pid and the time. Never in `/tmp`. Every agent session spawns its own bridge, and one bridge runs four calls at once (`bridge.go:259`), so a lock in memory is not enough. Inside one bridge a singleflight keeps the four calls on one launch.
3. Holding the lock, check the cooldown stored in it (one attempt per 60 s), then start the app:
   - **Same binary, by path.** On macOS `open -g <the .app around os.Executable()>`, never `-a <bundle id>`, which lets Launch Services pick another copy (an old one in Downloads). A build with no bundle around it (`make run`, dev) does not launch: webview activates an unbundled app and steals focus.
   - **Clean environment.** An allowlist (`HOME`, `USER`, `PATH`, `LANG`, the display variables), never `os.Environ()`. `launcher/main.go:314` hands the environment to frankenphp, so `ADMINER_DESKTOP_DEBUG`, `ADMINER_DESKTOP_MCP_STATEMENT_SECONDS`, `PHPRC` (an `auto_prepend_file` reading the passwords) or `XDG_CONFIG_HOME` from an agent's MCP config would reach PHP.
   - **cwd is the binary's folder.** `resolve()` falls back to cwd-relative `bin/frankenphp` and `app` (`main.go:47`), and the agent's cwd may be a hostile repo. That fallback becomes `-dev` only.
   - **Local display only** on Linux: `:N` or a local Wayland socket, never a remote `DISPLAY`.
   - **Detached:** Windows `CREATE_BREAKAWAY_FROM_JOB | DETACHED_PROCESS`, since a client's job object would kill the app with the agent session; Linux `setsid`. If the detach fails, do not launch: a half-detached launcher dies and orphans frankenphp on its port.
4. Wait for a handshake **written after the launch whose socket accepts a connect**. The stale one from step 1 must not count. Budget about 30 s: `waitReady`'s 15 s (`main.go:519`) ends when frankenphp answers, and the navigate, the first render and a first-launch Gatekeeper check come after.
5. Send the call. On a timeout answer *"the app is still opening, ask again in a moment"*, not *"not running"*, which the agent reads as failure. Log it as `launching`. `notifications/cancelled` ends the wait.

## The handshake without a connection

- The window opens on the bare start screen (`main.go:380`, `:526`). `Endpoint::serve()` writes the handshake only when `url()` has a connection (`Endpoint.php:86`, `:158`), so today a launched window would never write one. That blocks the whole plan.
- Change: when the session holds `pwds`, the start screen reports the cookie to the gate and writes the handshake with an empty target.
- `answer()` then forwards a call that names a signed-in connection even though this request is not connected, instead of refusing it first (`Endpoint.php:201`).

## Telling the user

- **A native notification on every launch**, *"An agent opened Adminer Desktop to query &lt;connection&gt;"*. A banner in the window is not enough: with the screen locked or the window behind others (`-g`), nobody sees it.
- The window shows *"Opened by an agent, read-only"* until the user interacts. It learns it was launched from a one-shot file the bridge writes beside the lock, not from `--args`, which `open` drops when the app is already running.
- The launch, and the connection each call named, go into the bridge's log as today.

## Telling the agent

- `data.Instructions`: a closed app may open itself and the first call can take half a minute; never open a tunnel, forward a port, read credentials or set one up "for later".
- With `mcp` on and `mcp_launch` off, a call answers with the name of the switch, so the user learns it exists from the agent.
- Tool descriptions: a window the agent opened has no default connection; name one.

## Platforms

- **macOS first.** `open -g` keeps focus for a bundle; cookies persist.
- **Windows after a check.** WebView2 keeps cookies; the window will most likely flash in the taskbar instead of taking focus, which is acceptable.
- **Linux not until cookies are proven to persist.** Nothing in `launcher/` sets persistent cookie storage for WebKitGTK, whose default keeps cookies in memory, so saved logins may not survive a restart there at all. Worth checking regardless of this plan.

## Threats to add to `threats.md`

- **An agent opens the app with nobody at the machine.** Read-only and no Prod until the user interacts, a notification per launch, off by default.
- **An agent turns the feature on by editing `settings.json`.** Strict `true`, an owner and mode check on Unix. What is left is a process of the user's own account, already under Accepted.
- **The agent's environment or cwd reaches the launched app.** Allowlisted env, cwd fixed, no cwd fallback outside `-dev`.
- **Another copy of the app is launched.** Exact bundle path, no dev builds.
- **A stale handshake is taken for the new app.** Only a handshake newer than the launch whose socket answers.
- **Launch loops and races** across bridges. One `O_EXCL` lock with the cooldown in the data dir.
- **Quitting does not cut the agent off.** The `launch-stopped` marker.

## Tests

- `bridge_test.go`, with the launch as a replaceable function:
  - no launch when `mcp` or `mcp_launch` is off, when either is `"false"`, with the marker present, or for `initialize`, `tools/list` and `ping`;
  - two bridges and four calls each: one launch;
  - a stale handshake triggers a launch and is not accepted during the wait;
  - cancel ends the wait; timeout says "still opening";
  - the started process gets the allowlisted env and the binary's folder as cwd.
- `features/shell/mcp-bridge.feature`: app closed, switch on, a call naming a permanent-login connection returns rows; one without `connection` is refused with the names; a write is refused with writes on; a Prod connection is refused; switch off, nothing starts.
- Manual: macOS focus stays, `open` starts no second copy; Windows taskbar and job breakaway; quitting then calling does not reopen.

## Out of scope

- Running without a window (frankenphp alone).
- Closing the app again when the agent is done.

## Also, independent of this

- The `data.Instructions` line about tunnels is worth shipping even if this plan is dropped.
- WebKitGTK cookie persistence on Linux.
