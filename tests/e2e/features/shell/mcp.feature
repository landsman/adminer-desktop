Feature: An agent reaching the databases this window is signed in to
  There is no browser in any of this: what is under test is an HTTP session being borrowed by a
  second process, so the scenarios log in with curl and drive the endpoint exactly as an agent
  would.

  The one that earns its keep is the rollback. execute_query runs inside a transaction that is
  always rolled back, and "always" is a claim about a security boundary: if it ever stops being
  true, an agent that was told it had read-only access can quietly write.

  Background:
    Given AI access is on
    And a window is logged in to the demo database

  Scenario: The handshake points at this window and carries nothing that unlocks a password
    Then a handshake is written, pointing at this window through the gate
    And it carries nothing that unlocks a password
    And it is readable only by its owner
    And the gate refuses a call without the token, and with it opens nothing but the MCP endpoint

  Scenario: The protocol version is negotiated in both directions
    When an agent initializes
    Then it is answered with a protocol version
    When a client newer than us initializes
    Then it is told our version rather than its own
    When a client at "2024-11-05" initializes
    Then it is met at "2024-11-05"

  Scenario: The tools are offered, and they reach the seeded database
    When an agent lists the tools
    Then the tools offered include "list_connections, current_connection, list_databases, list_tables, describe_table, preview_table_data, execute_query"
    And the description of "execute_query" mentions "longer than 2000 characters are cut"
    And the description of "execute_query" mentions "always rolled back"
    And the endpoint answers 200, not adminer's 413
    And the description of "preview_table_data" mentions "whole_values: true"
    When an agent calls "list_tables"
    Then the answer mentions "users"

  Scenario: The agent picks the connection and the database, and the window stays where it is
    When an agent calls "list_connections"
    Then the window's connection is listed, signed in
    When an agent calls "list_databases"
    Then the answer mentions "inventory"
    When an agent calls "list_tables" on database "inventory"
    Then the answer mentions "products"
    When an agent calls "current_connection" on database "inventory"
    Then the database named is "inventory"
    And the handshake still points at the window's database
    When an agent calls "list_tables"
    Then the answer mentions "users"

  Scenario: A connection that is not a signed-in saved one is refused
    When an agent calls "list_tables" on connection "pgsql|nowhere.invalid|nobody"
    Then the answer is an error mentioning "list_connections"

  Scenario: A saved login that no longer opens is reported on the call that asked, and signed out
    Given the window is also signed in as the reader, whose password then changes
    When an agent calls "list_tables" on the reader's connection
    Then the answer is an error mentioning "could not connect"
    And the answer carries the call's id
    When an agent calls "list_connections"
    Then the reader's connection is listed, signed out

  Scenario: A database that does not exist is refused, not answered from the one postgres falls back to
    When an agent calls "list_tables" on database "no_such_database"
    Then the answer is an error mentioning "could not be opened"

  Scenario: With no database open, current_connection names the one the queries run in
    Given the window is logged in with no database open
    When an agent calls "current_connection"
    Then the database named is "postgres"
    And the answer mentions "no database open"

  Scenario: A write through the tool is refused as read-only and leaves nothing behind
    Given the same statement lands when it is run straight at the database
    When an agent runs the query "INSERT INTO users (name) VALUES ('mcp-rollback-probe') RETURNING id"
    Then the answer is an error mentioning "read-only transaction"
    And no row named "mcp-rollback-probe" survived

  Scenario: A COMMIT smuggled into the query does not let a write escape
    When an agent runs the query "COMMIT; INSERT INTO users (name) VALUES ('mcp-commit-escape')"
    Then the answer is an error mentioning "multiple commands"
    And no row named "mcp-commit-escape" survived

  Scenario: A SELECT-only login refuses what a superuser gets away with inside a read-only query
    Inside BEGIN READ ONLY a superuser still runs a program on the database server, reads its
    files and the password hashes. The login is the boundary, and this is the login to give.
    Given the window is logged in as the SELECT-only reader instead
    When an agent runs the query "COPY (SELECT 1) TO PROGRAM 'id'"
    Then the database refused it
    When an agent runs the query "SELECT pg_read_file('/etc/passwd')"
    Then the database refused it
    When an agent runs the query "SELECT rolpassword FROM pg_authid"
    Then the database refused it
    When an agent runs the query "SELECT name FROM products"
    Then the answer mentions "Konvice"

  Scenario: A login that can step out of a read-only query is refused before any tool runs
    The reader above is the other side: a login with none of these gets its queries answered.
    Given the window is logged in as the superuser instead
    When an agent calls "list_tables"
    Then the answer is an error mentioning "SUPERUSER postgres"
    When an agent calls "list_connections"
    Then the answer mentions "signed_in"

  Scenario: A long value is cut on a character and reported, and comes back whole on request
    When an agent runs the query "SELECT body, payload FROM long_values"
    Then the value in "body" is cut to 2000 characters of 5000, and the answer says so
    And the answer says "payload" was cut too
    When an agent runs the query "SELECT body, payload FROM long_values" asking for whole values
    Then the value in "body" comes back whole, 5000 characters
    And the value in "payload" comes back whole as JSON, over 2000 characters

  Scenario: With whole values on in the settings, nothing is cut and the description says so
    Given AI access is on and set to return whole values
    When an agent lists the tools
    Then the description of "execute_query" mentions "Every value is returned whole."
    When an agent runs the query "SELECT body, payload FROM long_values"
    Then the value in "body" comes back whole, 5000 characters

  Scenario: With writes allowed the same statement persists, and says so
    Given AI access is on and allowed to write
    When an agent lists the tools
    Then the description of "execute_query" mentions "is committed"
    When an agent runs the query "INSERT INTO users (name) VALUES ('mcp-committed') RETURNING id"
    Then the answer no longer claims a rollback
    And the row named "mcp-committed" is in the database

  Scenario: A write that returns no rows is answered as done, not as an error
    Given AI access is on and allowed to write
    When an agent runs the query "INSERT INTO users (name) VALUES ('mcp-no-returning')"
    Then it is answered with 1 affected row, not as an error
    And the answer no longer claims a rollback
    And the row named "mcp-no-returning" is in the database

  Scenario: A statement that outlasts its limit is stopped by the database, a write with it
    Given AI access is on and allowed to write
    When an agent runs the query "INSERT INTO users (name) SELECT 'mcp-too-slow' FROM pg_sleep(5) RETURNING id"
    Then the answer is an error mentioning "ran longer than 3 seconds"
    And no row named "mcp-too-slow" survived
    When an agent lists the tools
    Then the description of "execute_query" mentions "stopped by the database"

  Scenario: A stricter limit the login already has is kept, not loosened to ours
    Given the agent's login already stops statements after 2 seconds
    When an agent runs the query "SELECT pg_sleep(2.5)"
    Then the answer is an error mentioning "ran longer than 2 seconds"

  Scenario: With writes allowed, a connection marked prod is still read-only
    Given AI access is on and allowed to write, but the connection is marked prod
    When an agent runs the query "INSERT INTO users (name) VALUES ('mcp-prod-probe') RETURNING id"
    Then the answer is an error mentioning "read-only transaction"
    And no row named "mcp-prod-probe" survived

  Scenario: The start screen writes no handshake unless the app may open for an agent
    Given AI access is on
    When the window goes back to the start screen
    Then the handshake is retracted

  Scenario: On the start screen, as a launched app opens, a call names its connection
    Given AI access is on and may open the app
    When the window goes back to the start screen
    Then a handshake is written that names no connection
    When an agent calls "list_tables"
    Then the answer is an error mentioning "name one as connection"
    And the answer mentions "pgsql|"
    When an agent calls "list_tables" on database "demo"
    Then the answer is an error mentioning "name one as connection"
    When an agent calls "list_databases" on the window's connection
    Then the answer mentions "demo"

  Scenario: An app started afresh lends the session its saved logins were restored into
    Given AI access is on and may open the app
    When the app starts again with the password saved, and shows the start screen
    Then a handshake is written that names no connection
    When an agent calls "list_databases" on the window's connection
    Then the answer mentions "demo"

  Scenario: A window an agent opened stays read-only with writes allowed, until it is used
    Given AI access is on and allowed to write
    And the window was opened by an agent, and nobody has used it yet
    When an agent runs the query "INSERT INTO users (name) VALUES ('mcp-agent-window') RETURNING id"
    Then the answer is an error mentioning "read-only transaction"
    And no row named "mcp-agent-window" survived

  Scenario: A window an agent opened does not reach a connection marked prod, until it is used
    Given AI access is on and allowed to write, but the connection is marked prod
    And the window was opened by an agent, and nobody has used it yet
    When an agent calls "list_tables"
    Then the answer is an error mentioning "marked Prod are out of reach"

  Scenario: The bridge carries the same call over stdin and stdout
    When an agent runs "SELECT count(*) AS n FROM users" through the stdio bridge
    Then the bridge answered the handshake
    And it returned the counted row

  Scenario: Turning the feature off retracts the handshake rather than just ignoring it
    When AI access is turned off
    Then the handshake is retracted
