# Run MCCodes v2.5 locally

There are two ways to run it: the dev harness in this repo (recommended), or the `docker-compose.yml` that ships in the zip.

## Option A: the dev harness (recommended)

You need Docker with Compose and Python 3. Nothing else is installed on your machine.

```bash
cd dev
./run_all.sh
```

That one command:

1. Copies the game files (the repo root, without `.git`, `.github`, `dev` and `docs`) into `dev/site/`. Your checkout is never touched.
2. Builds a PHP 8.3 + Apache image with `mysqli` and `gd`, and full error reporting.
3. Starts MySQL 8.0 on tmpfs, so every run is a clean database.
4. Runs the web installer the way a person would. A random admin password is saved in `dev/test-accounts.env`, which git ignores.
5. Runs every check (`verify_seed`, `verify_play`, the extended scripts, the security regression checks and the follow-ups), then a crawl of every page. `dev/out/summary.txt` has one line per script.

Then open <http://127.0.0.1:4567/login.php> and log in with the admin details from `dev/test-accounts.env`, or as `tester1`, whose password is the admin password reversed.

Useful knobs:

| Setting | Default | Meaning |
|---|---|---|
| `DB_IMAGE` | `mysql:8.0` | e.g. `mariadb:10.11`, `mariadb:10.6` |
| `SQL_MODE` | `loose` | `strict` keeps the database's default strict mode |
| `MCC_PAYPAL_MOCK` | off | `1` adds a local stand-in for PayPal's post-back, so the PayPal checks run instead of skipping |
| `MCC_SUBNET` | `10.250.67.0/24` | Docker network for the stack; change it if it clashes |
| `MCC_WEB_PORT`, `MCC_DB_PORT`, `COMPOSE_PROJECT_NAME` | `4567`, `33067`, `mcc25` | Run a second stack next to the first |

Other scripts:

- `./reset.sh`: fresh copy and empty database, with no install.
- `./install.sh`: run the installer only.
- `./matrix.sh`: run every DB and mode.
- `python3 -I mcc.py GET staff.php`: fetch any page as the admin and print it as text. Add `--user tester1 --pass …` to fetch as the player.
- `python3 -I dumpforms.py gym.php …`: list the forms and fields on pages.

Ports are bound to `127.0.0.1` only: the web server on 4567 and MySQL on 33067 (user `root`, password `rootpass1`, database `mccv2`). These are throwaway local values.

Stop it with `docker compose down -v` (inside `dev/`).

### Things you will notice

- Ticks run "cronless", on page loads, because the installer turns timestamp mode on. Staff can switch to real crontab mode in Basic Settings.
- The installer moves itself into a backup folder inside the game folder and writes `installer.lock`. To install again, delete `installer.lock`.

## Option B: the shipped `docker-compose.yml`

This is how the creator set it up. From the repo root:

```bash
docker compose up -d --build
```

Then open <http://localhost:4567/>. The installer starts by itself. For the database, enter host `db`, user `root`, password `rootpass1` and database `mccv2`. phpMyAdmin is at <http://localhost:4569/>. All three ports are bound to this machine only.

This mounts your checkout into the container. The installer writes `config.php` and `installer.lock` into it and moves `installer.php` (plus its header and footer) into a folder you name, so your working tree changes. Use a copy if you want to keep the checkout clean.

## Option C: shared hosting

Follow `READ ME FIRST.txt` and `README.md` in the repo root, which are the creator's own notes. Before you put a game online, read [SECURITY.md](../.github/SECURITY.md).
