# AI agents

There are three ways for an AI agent to work with NewsMAN through this package.

## 1. An agent that writes PHP

[`AGENTS.md`](../../AGENTS.md) at the root of the package is written for coding agents: how to
find an operation, how calls are shaped, the traps, the safety rules. Point your agent at
`vendor/newsman/newsman-sdk-php/AGENTS.md`, or copy the parts you need into your project's own
agent notes. [`llms.txt`](../../llms.txt) is the index of the documentation in the format agents
expect.

Every generated method carries the API's description, parameters, answer and error codes in its
docblock, so an agent that reads the source needs no other reference.

## 2. An agent with a terminal

The [command line tool](cli.md) was built with agents in mind:

- `newsman list-methods` and `newsman describe <operation>` answer "what can I call and how";
- results are JSON on the standard output, errors are JSON with `--json`, and the exit code
  tells the kind of failure;
- `--dry-run` shows a request without sending it;
- `NEWSMAN_READ_ONLY=1` in the agent's environment makes every change impossible.

## 3. An MCP server

`newsman mcp` is a [Model Context Protocol](https://modelcontextprotocol.io) server on the
standard input and output. Configuration for an MCP client:

```json
{
  "mcpServers": {
    "newsman": {
      "command": "vendor/bin/newsman",
      "args": ["mcp"],
      "env": { "NEWSMAN_API_TOKEN": "<user id>-<api key>" }
    }
  }
}
```

The server offers four tools instead of 218, so it does not fill the agent's context:

| Tool                         | What it does                                                    |
|------------------------------|-----------------------------------------------------------------|
| `newsman_list_operations`    | The operations, by namespace or search word, with their effect  |
| `newsman_describe_operation` | Parameters, answer and errors of one operation                  |
| `newsman_read`               | Runs an operation that only reads                               |
| `newsman_write`              | Runs an operation that changes something                        |

### What the agent may do

- **By default the server is read-only**: `newsman_write` is not offered at all.
- `"args": ["mcp", "--allow-writes"]` adds `newsman_write`. An operation that sends messages or
  deletes still runs only when the agent passes `"confirm": true`, which gives the MCP client a
  moment to ask you. `"dry_run": true` shows the request without sending it.
- `--allow=PATTERN` (may be repeated) narrows what is offered: `--allow='subscriber.*'`,
  `--allow=list.all`.
- Long lists are cut to `max_items` (100 unless the agent asks for more, 1000 at most) and to
  about 60,000 characters, the size MCP clients take in one result. The answer says so and
  gives the number of items NewsMAN returned.

Give an agent the smallest set that does its job, and a key of a test account while you try
things out: an email sent to a list cannot be taken back.
