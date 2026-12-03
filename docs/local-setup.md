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
5. Adds the missing `imagelog` table through the game's own **Install/Upgrade SQLS** page (known issue K4).
6. Runs the staff and player checks and a crawl of every page. Results go to `dev/out/`.

Then open <http://127.0.0.1:4567/login.php> and log in with the admin details from `dev/test-accounts.env`, or as `tester1`, whose password is the admin password reversed.

Useful knobs:

| Setting | Default | Meaning |
|---|---|---|
| `DB_IMAGE` | `mysql:8.0` | e.g. `mariadb:10.11`, `mariadb:10.6` |
| `SQL_MODE` | `loose` | `strict` keeps the database's default strict mode, which breaks sign-up (K3) |
| `MCC_SUBNET` | `10.250.67.0/24` | Docker network for the stack; change it if it clashes |

Other scripts:

- `./reset.sh`: fresh copy and empty database, with no install.
- `./install.sh`: run the installer only.
- `./matrix.sh`: run every DB and mode.
- `python3 -I mcc.py GET staff.php`: fetch any page as the admin and print it as text. Add `--user tester1 --pass …` to fetch as the player.
- `python3 -I dumpforms.py gym.php …`: list the forms and fields on pages.

Ports are bound to `127.0.0.1` only: the web server on 4567 and MySQL on 33067 (user `root`, password `rootpass1`, database `mccv2`). These are throwaway local values.

Stop it with `docker compose down -v` (inside `dev/`).

### Things you will notice

- **Logout sends you to `https://127.0.0.1:4567/…`, which fails.** The game hard-codes https in its redirects (K7). Go to `http://127.0.0.1:4567/login.php` yourself.
- **Energy and the other bars never refill**, and daily things never happen (K1, K2).
- **Sign-up fails** if you run with `SQL_MODE=strict` (K3).

## Option B: the shipped `docker-compose.yml`

This is how the creator set it up. From the repo root:

```bash
docker compose up -d
docker compose exec web bash -c "apt-get update && apt-get install -y libpng-dev && docker-php-ext-install mysqli gd"
docker compose restart web
```

Then open <http://localhost:4567/>. The installer starts by itself. For the database, enter host `db`, user `root`, password `rootpass1` and database `mccv2`.

Be aware of three things:

- This mounts your checkout into the container. The installer writes `config.php` into it and moves `installer.php` (plus its header and footer) into a folder you name. Your working tree changes. Use a copy if you want to keep the checkout clean.
- It uses the `mysql` image's latest tag, which runs in strict mode (K3).
- It publishes MySQL on all interfaces at port 3306, with a known root password.

## Option C: shared hosting

Follow `READ ME FIRST.txt` and `README.md` in the repo root, which are the creator's own notes. Before you put a game online, read [SECURITY.md](../.github/SECURITY.md).
