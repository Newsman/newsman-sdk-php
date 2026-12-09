# The command line tool

The package installs `vendor/bin/newsman`: every operation of the API from a terminal, a script
or a scheduled job. It needs nothing but PHP.

```sh
vendor/bin/newsman help
vendor/bin/newsman help import
```

`composer build:phar` builds `build/newsman.phar`, one file that runs without Composer.

## The token

The tool looks for the token in this order:

1. `--token=<user id>-<api key>` (other users of the computer can see a command line; prefer
   the next ones)
2. `--profile=NAME`
3. the environment: `NEWSMAN_API_TOKEN`, or `NEWSMAN_USER_ID` with `NEWSMAN_API_KEY`
4. the profile named by `NEWSMAN_PROFILE`, or the default profile

```sh
newsman login                      # asks for the token, checks it, saves it as the default profile
newsman login --profile=client-a   # a second account
newsman profiles
newsman logout --profile=client-a
newsman doctor                     # checks PHP, the token and the connection
```

Profiles are kept in `~/.config/newsman/config.json` (or where `NEWSMAN_CONFIG` points),
readable only by you.

## Exploring the API

```sh
newsman list-methods                    # the 17 namespaces and their 212 operations
newsman list-methods subscriber
newsman describe subscriber.saveSubscribe
```

`describe` shows the parameters, the answer, the errors, the rate limit and an example command.

## Calling an operation

```sh
newsman api list.all
newsman api subscriber.getByEmail --list_id=1000 --email=john@example.org
newsman api subscriber.saveSubscribe --list_id=1000 --email=john@example.org --ip=203.0.113.10 \
    --props:json='{"city":"Cluj"}'
newsman api newsletter.create --data=@newsletter.json
```

| Form                 | Meaning                                                             |
|----------------------|---------------------------------------------------------------------|
| `--name=value`       | One parameter, by its API name                                      |
| `--name:json=JSON`   | The value as JSON: `--firstname:json=null`, `--segments:json='[5]'` |
| `--name:file=PATH`   | The content of a file as the value: `--html:file=newsletter.html`   |
| `-p name=value`      | The same as `--name=value`, for a name that clashes with an option  |
| `--data=JSON`        | All parameters as one JSON object; `@file.json` or `-` for stdin    |

The answer is printed as JSON on the standard output; notes and errors go to the standard error,
so the output can be piped:

```sh
newsman api subscriber.search --list_id=1000 --keywords=example.org --status=subscribed \
    --all --jsonl | jq -r .email
```

`--all` follows the pages of a paged operation; `--max-items=N` stops early; `--jsonl` prints
one item per line; `--csv` asks for CSV where the operation offers it.

## Common jobs

```sh
newsman lists
newsman subscriber 1000 john@example.org
newsman subscribe 1000 john@example.org --firstname=John --prop city=Cluj
newsman unsubscribe 1000 john@example.org
newsman import 1000 subscribers.csv --segment=5 --wait
newsman send-status 1000 d28a6e4a-f0e7-11f1-b74a-f779be742060 john@example.org
```

`import` reads CSV with a header line, JSON Lines or JSON. The column `email` is required; any
column other than `firstname`, `lastname` and `ip` is saved as a property.

`send-status` says what became of a transactional email for one recipient: `pending` (the
history has nothing yet), `sent`, `viewed`, `clicked`, `bounced` or `rejected`, with the reason
and the history entries. It takes the send id NewsMAN answered the send with; `--json` gives
the same for scripts.

## Safety

- `--dry-run` prints the request and sends nothing.
- An operation that sends messages or deletes asks first. In a script nobody can answer, so it
  is refused unless `--yes` is given.
- `--read-only`, or `NEWSMAN_READ_ONLY=1` in the environment, refuses every operation that
  changes something. Use it for jobs and agents that should only look.

## In scripts

`--json` prints results and errors as JSON; `--quiet` prints no notes. The exit code says what
happened:

| Code | Meaning                              | Code | Meaning                                    |
|------|--------------------------------------|------|--------------------------------------------|
| 0    | Done                                 | 4    | NewsMAN answered with an error             |
| 1    | Failed                               | 5    | A rate limit was reached                   |
| 2    | Wrong command line                   | 6    | NewsMAN could not be reached               |
| 3    | Token missing or refused             | 7    | Refused: read-only, or not confirmed       |

```sh
if ! newsman import 1000 export.csv --wait --quiet; then
    echo "The NewsMAN import failed with code $?" >&2
fi
```

## Inside Symfony and Laravel

The bridge packages for Symfony (`newsman/newsman-bridge-symfony-bundle`) and Laravel
(`newsman/newsman-bridge-laravel`) put the same tool in the console of the application:

```sh
bin/console newsman lists
php artisan newsman subscriber 1000 john@example.org
php artisan newsman api list.all --json
```

There it works on the NewsMAN account the application is configured with, so there is no
`newsman login`; `--token` and `--profile` still choose another account. Everything else is
the same: the commands, the options, the safety rules, the exit codes. An option the host
console has too (`--env`, `-v`, `--no-interaction`) stays with the host; write `--` after
`newsman` to hand everything that follows to the tool.

A console command of your own can do the same with `Newsman\Sdk\Cli\EmbeddedTool`:

```php
use Newsman\Sdk\Cli\EmbeddedTool;

$tool = EmbeddedTool::application($config, $transport, $logger);
$exitCode = $tool->run(['lists', '--json']);
```
