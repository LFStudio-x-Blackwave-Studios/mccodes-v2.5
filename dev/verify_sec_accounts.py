#!/usr/bin/env python3
"""Security regression checks for the accounts and payments group (C1, C2, M3, M7, M8, M9).
See docs/security-fixes/accounts.md. Run after verify_seed.py. Writes out/verify-sec_accounts.json.
Every input is harmless and every check runs only against the local disposable stack: unknown theme
names, a canary file this script makes inside dev/site, legacy hashes of throwaway test players, and
IPNs answered by the local fake PayPal (MCC_PAYPAL_MOCK=1; without it those steps are skipped)."""
import hashlib, http.cookiejar, json, os, re, sys, threading, time, urllib.parse, urllib.request
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from mcclib import (BASE, Session, ENV, sql, one, text, Steps, Skip, clean, body, U, setu, setting, set_settings,
                    parse_forms, post_form, make_player, player_pw, web, HERE)

steps = Steps("sec_accounts")
A = Session(ENV["ADMIN_USER"], ENV["ADMIN_PASS"])
AID = int(one(f"select userid from users where login_name='{ENV['ADMIN_USER']}'")["userid"])
RUN = str(int(time.time()))[-5:]
SU = "secacct"
SID = make_player(A, SU, player_pw(SU))
S = Session(SU, player_pw(SU))


def set_conf(name, value):
    """Change a setting row directly (for limits the staff form doesn't show). Returns the old value."""
    old = setting(name)
    sql(f"update settings set conf_value='{value}' where conf_name='{name}'")
    return old


def logged_in(s):
    st, loc = s.peek("index.php")
    return st == 200


def try_login(user, pw):
    """Log in through the real form. Returns (logged in?, authenticate.php page)."""
    s = Session()
    _, b = s.get("login.php")
    tok = re.search(r"name='verf' value='([^']+)'", b).group(1)
    st, page = s.post("authenticate.php", {"username": user, "password": pw, "verf": tok, "save": "OFF"})
    return logged_in(s), page, s


def set_cookies(path, data=None, headers=None, jar=None):
    """Raw request without following redirects; returns the Set-Cookie headers for MCCSID."""
    class NoRedirect(urllib.request.HTTPRedirectHandler):
        def redirect_request(self, *a, **k):
            return None
    op = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(jar or http.cookiejar.CookieJar()), NoRedirect)
    h = {"User-Agent": "mcc25-verify/1"}
    h.update(headers or {})
    d = urllib.parse.urlencode(data).encode() if data is not None else None
    try:
        r = op.open(urllib.request.Request(BASE + "/" + path, data=d, headers=h), timeout=60)
        hdrs, page = r.headers, r.read().decode("utf-8", "replace")
    except urllib.error.HTTPError as e:
        hdrs, page = e.headers, e.read().decode("utf-8", "replace")
    return [c for c in (hdrs.get_all("Set-Cookie") or []) if c.startswith("MCCSID=")], page


def cookie_flags(c):
    return {p.strip().split("=")[0].lower(): (p.strip().split("=", 1) + [""])[1].lower() for p in c.split(";")[1:]}


def exists(path):
    return web(f"test -e {path}")[0] == 0


# ---------------------------------------------------------------- C1 theme change

def theme_post(**over):
    st, b = S.submit("preferences.php?action=themechange", "themechange2", **over)
    return b


@steps("C1 theme: an unknown theme name is refused and ThemeName is unchanged")
def _():
    setu("ThemeName='Default'", SID)
    try:
        b = theme_post(Theme=f"NoSuchTheme{RUN}")
        got = U("ThemeName", SID)
        assert got == "Default", f"ThemeName became {got!r}"
        return "refused, still Default"
    finally:
        setu("ThemeName='Default'", SID)


@steps("C1 theme: a value with a quote is refused without an SQL error")
def _():
    setu("ThemeName='Default'", SID)
    try:
        b = theme_post(Theme="Dark'")
        clean(b, "theme change with a quote")
        got = U("ThemeName", SID)
        assert got == "Default", f"ThemeName became {got!r}"
        return "refused, still Default, no error"
    finally:
        setu("ThemeName='Default'", SID)


@steps("C1 theme: a locked theme can't be picked")
def _():
    setu("ThemeName='Default'", SID)
    sql("update theme set ThemeLOCK='Yes' where ThemeDATA='Dark'")
    try:
        b = theme_post(Theme="Dark")
        got = U("ThemeName", SID)
        assert got == "Default", f"locked theme accepted: ThemeName {got!r}"
        return "locked Dark refused"
    finally:
        sql("update theme set ThemeLOCK='No' where ThemeDATA='Dark'")
        setu("ThemeName='Default'", SID)


@steps("C1 theme: the change needs the form's CSRF token")
def _():
    setu("ThemeName='Default'", SID)
    try:
        st, b = S.post("preferences.php?action=themechange2", {"Theme": "Dark"})
        got = U("ThemeName", SID)
        assert got == "Default", f"tokenless POST changed ThemeName to {got!r}"
        return "tokenless POST refused"
    finally:
        setu("ThemeName='Default'", SID)


@steps("C1 theme: picking an unlocked theme through the form still works")
def _():
    setu("ThemeName='Default'", SID)
    try:
        b = theme_post(Theme="Dark")
        assert U("ThemeName", SID) == "Dark", U("ThemeName", SID)
        st, b = S.get("index.php"); clean(b, "index on Dark")
        assert "themes/Dark/Dark.css" in b, "Dark.css not linked"
        return "Dark saved and linked"
    finally:
        setu("ThemeName='Default'", SID)


@steps("C1 header: a bad stored ThemeName falls back to Default on player and staff pages")
def _():
    out = []
    try:
        for bad in ("../../lib", 'No"><i>x', f"Missing{RUN}"):
            sql(f"update users set ThemeName='{bad}' where userid in ({SID}, {AID})")
            for who, s, page in (("player", S, "index.php"), ("staff", A, "staff.php")):
                st, b = s.get(page)
                clean(b, f"{page} with ThemeName {bad!r}")
                assert "themes/Default/Default.css" in b, f"{who} page does not fall back to Default.css for {bad!r}"
                assert bad not in b, f"{who} page prints the stored value {bad!r}"
            out.append(bad)
        return f"fell back to Default for {out}"
    finally:
        sql(f"update users set ThemeName='Default' where userid in ({SID}, {AID})")


# ---------------------------------------------------------------- C2 image delete, upload CSRF

def _png(w=2, h=2):
    import struct, zlib
    def chunk(t, d):
        return struct.pack(">I", len(d)) + t + d + struct.pack(">I", zlib.crc32(t + d) & 0xffffffff)
    raw = b"".join(b"\x00" + b"\x20\x80\xe0" * w for _ in range(h))
    return (b"\x89PNG\r\n\x1a\n" + chunk(b"IHDR", struct.pack(">IIBBBBB", w, h, 8, 2, 0, 0, 0))
            + chunk(b"IDAT", zlib.compress(raw)) + chunk(b"IEND", b""))


def upload_fields(s):
    """Hidden fields of the upload form on preferences.php (the CSRF token, once there is one)."""
    _, b = s.get("preferences.php?action=uploadAvatar")
    f = next((f for f in parse_forms(b) if "attackimageuploader.php" in f["action"]), None)
    assert f, "no upload form on preferences.php?action=uploadAvatar"
    return {x["name"]: x["value"] for x in f["fields"] if x["type"] == "hidden"}


def delete_form(s, fname):
    st, b = s.get("preferences.php?action=delete_image")
    f = next((f for f in parse_forms(b) if any(x["name"] == "fname" for x in f["fields"])), None)
    assert f, f"no delete form: {body(b)}"
    return post_form(s, "preferences.php?action=delete_image", f, fname=fname)


DIR = f"images/display_pic/{SID}"
CANARY = f"sec_canary_{RUN}.txt"


@steps("C2 setup: the player uploads an image through the real form, and a canary file is made in the web root")
def _():
    setu("jail=0, attack_image=''", SID)
    st, b = S.upload("attackimageuploader.php", upload_fields(S), {"files[]": ("dot.png", _png(), "image/png")})
    clean(b, "upload")
    assert exists(f"{DIR}/dot.png"), f"upload did not store dot.png: {body(b)}"
    rc, out = web(f"echo canary > {CANARY}")
    assert rc == 0 and exists(CANARY), out
    return f"{DIR}/dot.png and {CANARY} exist"


@steps("C2 delete image: a path-like name can't remove a file outside the player's folder")
def _():
    if not exists(CANARY):
        raise Skip("no canary")
    st, b = delete_form(S, f"../../../{CANARY}")
    assert exists(CANARY), "the canary file in the web root was deleted"
    return "canary still there"


@steps("C2 delete image: only images can be removed (the folder's index.php stays)")
def _():
    if not exists(f"{DIR}/index.php"):
        raise Skip("no index.php in the folder")
    st, b = delete_form(S, "index.php")
    assert exists(f"{DIR}/index.php"), "index.php was deleted"
    return "index.php kept"


@steps("C2 delete image: a delete without the CSRF token is refused")
def _():
    st, b = S.post("preferences.php?action=delete_image", {"delete": "Delete Image", "fname": "dot.png"})
    assert exists(f"{DIR}/dot.png"), "tokenless POST deleted dot.png"
    return "dot.png kept"


@steps("C2 delete image: deleting one of your own images still works")
def _():
    st, b = delete_form(S, "dot.png")
    clean(b, "delete own image")
    assert not exists(f"{DIR}/dot.png"), f"dot.png not deleted: {body(b)}"
    return "dot.png deleted"


@steps("C2 upload: attackimageuploader.php without the token changes nothing")
def _():
    setu("attack_image='keep.png'", SID)
    try:
        st, b = S.post("attackimageuploader.php", {"x": "1"})
        got1 = U("attack_image", SID)
        st, b = S.get("attackimageuploader.php")
        got2 = U("attack_image", SID)
        assert got1 == "keep.png" and got2 == "keep.png", f"attack_image reset (POST -> {got1!r}, GET -> {got2!r})"
        return "attack_image kept for a tokenless POST and a GET"
    finally:
        setu("attack_image=''", SID)
        web(f"rm -f {CANARY}")


# ---------------------------------------------------------------- M3 demo accounts

def demo_count():
    return int(one("select count(*) c from users where account_type='Demo'")["c"])


def demo_submit(**over):
    s = Session()
    return s.submit("dummy_account.php", "dummy_account", password="abc12345x", cpassword="abc12345x", **over)


@steps("M3 demo: a sign-up without the CSRF token makes no account")
def _():
    n0 = demo_count()
    st, b = Session().post("dummy_account.php", {"username": f"Demo_t{RUN}", "password": "abc12345x", "cpassword": "abc12345x"})
    n1 = demo_count()
    assert n1 == n0, f"demo rows {n0}->{n1}"
    return "refused"


@steps("M3 demo: with regcap_on=1 the form shows the captcha and a sign-up without it is refused")
def _():
    set_settings(A, regcap_on=1)
    try:
        s = Session()
        st, b = s.get("dummy_account.php"); clean(b, "demo form with captcha")
        assert "captcha_verify.php" in b and "name='captcha'" in b, "no captcha on the demo form"
        n0 = demo_count()
        st, b = s.submit("dummy_account.php", "dummy_account", password="abc12345x", cpassword="abc12345x", captcha="nope")
        clean(b, "demo submit with a wrong captcha")
        assert demo_count() == n0, "account made with a wrong captcha"
        return "captcha shown, wrong answer refused"
    finally:
        set_settings(A, regcap_on=0)


@steps("M3 demo: the per-IP limit (setting demo_ip_limit) stops more demo accounts from one address")
def _():
    n0 = demo_count()
    st, b = demo_submit(); clean(b, "demo submit")
    assert demo_count() == n0 + 1, f"first demo not made: {body(b)}"
    ip = one("select lastip_signup from users where account_type='Demo' order by userid desc limit 1")["lastip_signup"]
    c = int(one(f"select count(*) c from users where account_type='Demo' and lastip_signup='{ip}' "
                f"and signedup > unix_timestamp() - 86400")["c"])
    old = set_conf("demo_ip_limit", c)
    try:
        st, b = demo_submit(); clean(b, "demo submit over the limit")
        assert demo_count() == n0 + 1, f"limit {c} not applied: demo rows {n0 + 1}->{demo_count()}"
        return f"{c} demo accounts from {ip} today; the next one was refused"
    finally:
        if old is not None:
            set_conf("demo_ip_limit", old)


# ---------------------------------------------------------------- M7 cookies

@steps("M7 login.js: the password is no longer saved in a cookie, the username still is")
def _():
    st, js = Session().get("js/login.js")
    assert st == 200, st
    assert not re.search(r"SetCookie\(\s*['\"]password", js), "login.js still saves the password"
    assert re.search(r"SetCookie\(\s*['\"]username", js), "login.js no longer remembers the username"
    return "no password cookie, username kept"


@steps("M7 session cookie: HttpOnly and SameSite=Lax, and no Secure over plain http, wherever a session starts")
def _():
    seen = {}
    for page in ("login.php", "index.php", "staff.php", "captcha_verify.php"):
        cs, _ = set_cookies(page)
        assert cs, f"{page}: no MCCSID cookie set for a new visitor"
        seen[page] = cs
    jar = http.cookiejar.CookieJar()
    _, b = set_cookies("login.php", jar=jar)
    tok = re.search(r"name='verf' value='([^']+)'", b).group(1)
    cs, _ = set_cookies("authenticate.php", {"username": SU, "password": player_pw(SU), "verf": tok, "save": "OFF"}, jar=jar)
    assert cs, "authenticate.php: no new MCCSID cookie after log-in"
    seen["authenticate.php"] = cs
    bad = {p: c for p, cs in seen.items() for c in cs
           if not ("httponly" in cookie_flags(c) and cookie_flags(c).get("samesite") == "lax" and "secure" not in cookie_flags(c))}
    assert not bad, f"cookie flags wrong: {bad}"
    return "; ".join(f"{p}: {cs[0].split(';', 1)[1].strip()}" for p, cs in seen.items())


@steps("M7 session cookie: Secure is added when the request came over https (X-Forwarded-Proto)")
def _():
    cs, _ = set_cookies("login.php", headers={"X-Forwarded-Proto": "https"})
    assert cs and "secure" in cookie_flags(cs[0]), f"no Secure flag: {cs}"
    return cs[0].split(";", 1)[1].strip()


# ---------------------------------------------------------------- M8 passwords and log-in throttling

def is_modern(h):
    return h.startswith("$2y$") or h.startswith("$argon2")


def row(login):
    return one(f"select userid, userpass, pass_salt from users where login_name='{login}'")


@steps("M8 register: a new player's password is stored with password_hash and logs in")
def _():
    set_settings(A, regcap_on=0, game_register="Yes")
    name, pw = f"secreg{RUN}", ENV["ADMIN_PASS"][::-1] + "r"
    st, b = Session().submit("register.php", "register.php", username=name, password=pw, cpassword=pw,
                             email=f"{name}@example.test", gender="Male")
    assert "You have signed up" in b, body(b)
    r = row(name)
    assert is_modern(r["userpass"]) and r["pass_salt"] == "", f"stored {r['userpass'][:12]}... salt {r['pass_salt']!r}"
    ok, page, _ = try_login(name, pw)
    assert ok, f"can't log in: {body(page)}"
    return f"{r['userpass'][:7]}..., salt '', log-in ok"


@steps("M8 staff Create user stores password_hash")
def _():
    name = f"secnew{RUN}"
    make_player(A, name, player_pw(name))
    r = row(name)
    assert is_modern(r["userpass"]) and r["pass_salt"] == "", f"stored {r['userpass'][:12]}... salt {r['pass_salt']!r}"
    ok, page, _ = try_login(name, player_pw(name))
    assert ok, f"can't log in: {body(page)}"
    return f"{r['userpass'][:7]}..., log-in ok"


@steps("M8 demo accounts store password_hash")
def _():
    st, b = demo_submit(); clean(b, "demo submit")
    m = re.search(r"Your Username is <font color='blue'>\s*([^<]+?)\s*</font>", b)
    assert m, f"no demo made: {body(b)}"
    r = row(m.group(1))
    assert is_modern(r["userpass"]) and r["pass_salt"] == "", f"stored {r['userpass'][:12]}... salt {r['pass_salt']!r}"
    return f"{m.group(1)}: {r['userpass'][:7]}..."


@steps("M8 installer admin password is a password_hash (rehashed at the latest on log-in)")
def _():
    r = row(ENV["ADMIN_USER"])
    assert is_modern(r["userpass"]), f"admin stored {r['userpass'][:12]}..."
    return r["userpass"][:7] + "..."


@steps("M8 legacy salted md5 password still logs in and is rehashed with password_hash")
def _():
    name = f"secleg{RUN}"
    pw = player_pw(name)
    make_player(A, name, pw)
    salt = "ab12cd34"
    legacy = hashlib.md5((salt + hashlib.md5(pw.encode()).hexdigest()).encode()).hexdigest()
    sql(f"update users set userpass='{legacy}', pass_salt='{salt}' where login_name='{name}'")
    bad, _, _ = try_login(name, pw + "x")
    assert not bad and row(name)["userpass"] == legacy, "wrong password accepted or hash touched"
    ok, page, _ = try_login(name, pw)
    assert ok, f"legacy log-in failed: {body(page)}"
    r = row(name)
    assert is_modern(r["userpass"]) and r["pass_salt"] == "", f"not rehashed: {r['userpass'][:12]}... salt {r['pass_salt']!r}"
    ok, page, _ = try_login(name, pw)
    assert ok, "can't log in after the rehash"
    return "logged in, rehashed, logs in again"


@steps("M8 legacy v2 unsalted md5 password still logs in and is rehashed with password_hash")
def _():
    name = f"secv2{RUN}"
    pw = player_pw(name)
    make_player(A, name, pw)
    sql(f"update users set userpass='{hashlib.md5(pw.encode()).hexdigest()}', pass_salt='' where login_name='{name}'")
    ok, page, _ = try_login(name, pw)
    assert ok, f"v2 log-in failed: {body(page)}"
    r = row(name)
    assert is_modern(r["userpass"]) and r["pass_salt"] == "", f"not rehashed: {r['userpass'][:12]}... salt {r['pass_salt']!r}"
    return "logged in, rehashed"


@steps("M8 preferences password change stores password_hash and the new password works")
def _():
    old, new = player_pw(SU), player_pw(SU) + "N"
    st, b = S.submit("preferences.php?action=passchange", "passchange2", oldpw=old, newpw=new, newpw2=new)
    clean(b, "password change")
    assert "Password changed" in b, body(b)
    r = row(SU)
    try:
        assert is_modern(r["userpass"]), f"stored {r['userpass'][:12]}..."
        ok_new, _, _ = try_login(SU, new)
        ok_old, _, _ = try_login(SU, old)
        assert ok_new and not ok_old, f"new works {ok_new}, old works {ok_old}"
        return "hashed; new password works, old one doesn't"
    finally:
        s2 = Session(SU, new)
        s2.submit("preferences.php?action=passchange", "passchange2", oldpw=new, newpw=old, newpw2=old)


def clear_attempts():
    try:
        sql("delete from login_attempts")
    except RuntimeError:
        pass


@steps("M8 log-in throttle per account (setting login_max_account)")
def _():
    name = f"secthr{RUN}"
    pw = player_pw(name)
    make_player(A, name, pw)
    clear_attempts()
    old = set_conf("login_max_account", 3)
    try:
        for i in range(3):
            ok, _, _ = try_login(name, pw + "wrong")
            assert not ok, "wrong password accepted"
        ok, page, _ = try_login(name, pw)
        assert not ok, "the right password still got in after 3 failures"
        assert "Too many failed log-in attempts" in page, body(page)
        clear_attempts()
        ok, page, _ = try_login(name, pw)
        assert ok, f"can't log in once the attempts are gone: {body(page)}"
        return "blocked after 3 failures, fine once they expire"
    finally:
        clear_attempts()
        if old is not None:
            set_conf("login_max_account", old)


@steps("M8 log-in throttle per IP (setting login_max_ip)")
def _():
    clear_attempts()
    old = set_conf("login_max_ip", 3)
    try:
        for i in range(3):
            ok, _, _ = try_login(f"nosuch{RUN}{i}", "whatever1")
            assert not ok
        ok, page, _ = try_login(ENV["ADMIN_USER"], ENV["ADMIN_PASS"])
        assert not ok and "Too many failed log-in attempts" in page, f"admin still logged in from a throttled IP: {body(page)}"
        return "3 failures on other names block the address"
    finally:
        clear_attempts()
        if old is not None:
            set_conf("login_max_ip", old)


@steps("M8 CSRF tokens come from random_bytes")
def _():
    php = ('$f = new ReflectionFunction("request_csrf_code"); '
           '$l = file($f->getFileName()); '
           'echo implode("", array_slice($l, $f->getStartLine() - 1, $f->getEndLine() - $f->getStartLine() + 1));')
    rc, src = web(f"php -r 'require \"global_func.php\"; {php}'")
    assert rc == 0 and "function request_csrf_code" in src, src[:300]
    assert "random_bytes" in src and "mt_rand" not in src, src
    return "request_csrf_code uses random_bytes"


# ---------------------------------------------------------------- M9 / K34 PayPal IPN

MOCK = os.environ.get("MCC_PAYPAL_MOCK") == "1"
STATE = os.path.join(HERE, "out", "paypal")


def need_mock():
    if not MOCK:
        raise Skip("fake PayPal not enabled (run with MCC_PAYPAL_MOCK=1)")
    with open(os.path.join(STATE, "mode"), "w") as f:
        f.write("VERIFIED")


def mock_log():
    try:
        return [json.loads(l) for l in open(os.path.join(STATE, "ipn.log"))]
    except OSError:
        return []


def ipn(handler, pack, amount, txn, kind="DP"):
    host = BASE.split("//", 1)[1]
    data = {"mc_gross": amount, "payment_status": "Completed", "business": setting("paypal"), "receiver_email": setting("paypal"),
            "txn_id": txn, "txn_type": "web_accept", "item_name": f"{host}|{kind}|{pack}|{SID}", "mc_currency": setting("currcode"),
            "payer_email": "buyer@example.test", "quantity": "1", "item_number": ""}
    st, h, b = Session().raw(handler, data)
    return st, b.decode("utf-8", "replace")


@steps("M9 IPN: the post-back is a POST to /cgi-bin/webscr on ipnpb.paypal.com (MCC_PAYPAL_IPN_URL points it at the mock)")
def _():
    need_mock()
    n0 = len(mock_log())
    st, page = ipn("ipn_donator.php", 2, "3.00", f"SECDP{RUN}A")
    clean(page, "ipn_donator")
    new = mock_log()[n0:]
    assert new, "no post-back reached the fake PayPal"
    e = new[-1]
    assert e["method"] == "POST" and e["uri"] == "/cgi-bin/webscr" and e["host"] == "ipnpb.paypal.com", e
    assert e["body"].startswith("cmd=_notify-validate&") and f"txn_id=SECDP{RUN}A" in e["body"], e["body"][:200]
    assert one(f"select dpID from dps_accepted where dpTXN='SECDP{RUN}A'"), "pack not credited"
    return f"{e['method']} {e['host']}{e['uri']}, credited"


@steps("M9 IPN: without MCC_PAYPAL_IPN_URL the post-back goes to https://ipnpb.paypal.com with certificate checks on")
def _():
    rc, out = web("env -u MCC_PAYPAL_IPN_URL php -r 'require \"lib/paypal_ipn.php\"; echo paypal_ipn_url();'")
    assert rc == 0 and out.strip() == "https://ipnpb.paypal.com/cgi-bin/webscr", out[:300]
    rc, src = web("cat lib/paypal_ipn.php")
    assert re.search(r"CURLOPT_SSL_VERIFYPEER\s*=>\s*true", src) and re.search(r"CURLOPT_SSL_VERIFYHOST\s*=>\s*2", src), \
        "certificate checks not switched on"
    rc, handlers = web("cat ipn_donator.php ipn_wp.php")
    assert "fsockopen" not in handlers and handlers.count("paypal_ipn_verify(") == 2, "a handler still posts back its own way"
    return out.strip()


@steps("M9 IPN: each txn_id has a unique key, so the record-first insert can only win once")
def _():
    out = []
    for t in ("dps_accepted", "willps_accepted"):
        r = sql(f"show index from `{t}` where Column_name='dpTXN' and Non_unique=0")
        assert r, f"{t}.dpTXN has no unique key"
        out.append(f"{t}.{r[0]['Key_name']}")
    return ", ".join(out)


@steps("M9 IPN: the same VERIFIED notification sent five times at once credits the pack once")
def _():
    need_mock()
    txn = f"SECPAR{RUN}"
    m0 = int(U("money", SID))
    res = []
    th = [threading.Thread(target=lambda: res.append(ipn("ipn_donator.php", 1, "3.00", txn))) for _ in range(5)]
    for t in th:
        t.start()
    for t in th:
        t.join()
    rows = int(one(f"select count(*) c from dps_accepted where dpTXN='{txn}'")["c"])
    gained = int(U("money", SID)) - m0
    assert rows == 1 and gained == 5000, f"{rows} rows, money +{gained}"
    return "1 row, money +5000"


steps.done()
