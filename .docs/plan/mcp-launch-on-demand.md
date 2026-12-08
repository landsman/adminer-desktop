# Plan: the bridge opens the app when an agent needs it

Status: draft, not implemented.

## Problem

- With the app closed, every tool answers *"not running, or database access for agents is switched off"*.
- The agent is told to wait for the user. In practice it reaches the database another way: it opens a tunnel, reads credentials, or "prepares one for later". The tool answer that was meant to stop that is what triggers it.
- So the closed app does not keep the agent out. It pushes it onto a path with none of our guards: no read-only transaction, no Prod lock, no privilege check, no log.

## Idea

- `-mcp` is the app's own binary. When a `tools/call` finds no handshake, the bridge starts the app in the background, waits for the handshake and sends the call.
- Nothing about who can query changes. The call still goes through the window's session and the gate, exactly as if the user had opened the app.
- It only helps for a connection the app can sign in to on its own: adminer's permanent login (`adminer_permanent` cookie, key in `adminer.key`). A connection without a stored password still ends in *"not connected"*, and that is right.

## Conditions, all required

- `SettingKey::Mcp` is on in `settings.json`. Off means off: the bridge never starts the app to find out.
- A new setting, `SettingKey::McpLaunch`, *"Open the app when an agent asks"*, off by default. Shown on the AI access tab under the main switch, disabled while that one is off.
- The request is `tools/call`. `initialize`, `tools/list` and `ping` never launch: a client lists its servers at every start, and that must not open a window.
- The bridge has not already tried in the last N seconds (one attempt per cooldown, so a failing start is not retried by every call).

## Flow

1. `exchange()` gets no handshake.
2. Settings allow a launch: start the app detached from the bridge.
   - macOS: `open -g -a <bundle>`, so it comes up without taking focus and Launch Services reuses a running copy.
   - Windows and Linux: `os.Executable()` without `-mcp`, its own process group, stdio to nothing.
3. Wait for `mcp.json` to appear with a socket that passes `private()`, polling, at most ~15 s (the launcher's own `waitReady` budget).
4. Send the call. If the handshake never came, answer with a new sentence, *"tried to open the app, it did not get as far as a database"*, and status `launch failed` in the log.
5. The cancel path works as before: `notifications/cancelled` stops the wait.

## Open questions to settle before code

- **Does the handshake appear without a click?** It is written "while a connected request is being served". After a launch the window loads the start screen. If that is not a connected request, nothing is written until the user picks a connection, and the launch is useless. Possible fix: the start screen writes it for the first signed-in permanent login, or the launcher opens the last connection.
- **Which connection is the default target** after a background launch? The window has none. Tools without `connection` would need one. Proposal: refuse with "name a connection" and let `list_connections` answer.
- **Does the launched window stay hidden?** Options: hidden until the user opens it from the Dock; or visible but not focused. Hidden is quieter but makes "the agent is in my database" invisible. Proposal: visible, not focused, with an indicator (see below).
- **When does it close?** A window that opened itself stays open until the user closes it. No idle timer in the first version.
- **A second instance.** Nothing stops two launchers today. `open` covers macOS; Windows and Linux need a check that no live handshake exists right before the start, and a lock file around the launch.
- **Permanent login cookie lives in the WebView's store.** It survives a restart today (saved connections rely on it). Confirm on Windows and Linux before promising it there.

## UX

- The AI access tab explains what the switch does in one line, and that only connections with a saved password are reachable this way.
- The window shows that an agent opened it: a line in the title or a banner, *"Opened by an agent"*, until the user interacts.
- `mcp.md` gets a row in *Answers you might get instead* for the new failure, and a bullet under *Register it* about the switch.

## Threats to add to `threats.md`

- **An agent opens the app with nobody at the machine.** Asset: every database with a saved password. Stop: off by default, needs the main switch, permanent logins only; read-only rules unchanged.
- **A stale or planted `mcp.json` during the wait.** Stop: the existing `private()` and `loopback()` checks, applied to the handshake the bridge waits for too.
- **Launching something other than the app.** The bridge starts only `os.Executable()` or its own bundle id, never a path from a file.
- **A loop of launches** (app crashes at start, every call relaunches). Stop: the cooldown.

## Tests

- `bridge_test.go`: no launch when `mcp` is off, when `mcp_launch` is off, for `initialize`/`tools/list`; one launch per cooldown; the wait ends on cancel; a handshake that fails `private()` is not used. The launcher is a function the test replaces.
- `features/shell/mcp-bridge.feature`: app closed, switch on, a call returns data from a permanent-login connection; switch off, the same call answers not running and no app starts.
- Manual on macOS: launched app does not take focus, and `open` does not start a second copy.

## Out of scope

- Running without a window (frankenphp alone). It would need the permanent cookie outside the WebView and a new threat model.
- Closing the app again when the agent is done.

## Also, independent of this

- Tighten the server instructions: no tunnel, no port forward, no "for later". One line in `data.Instructions`, worth doing even if this plan is dropped.
