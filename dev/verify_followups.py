#!/usr/bin/env python3
"""Checks for the follow-up fixes (K36-K40 and the CSRF gaps the fix groups reported).
Runs after the other verify scripts. Writes out/verify-followups.json."""
import json, os, re, subprocess, sys, time, traceback, urllib.parse
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from mcclib import BASE, Session, ENV, sql, one, text, ERR, parse_forms

HERE = os.path.dirname(os.path.abspath(__file__))
results = []


def step(name):
    def deco(fn):
        try:
            ev = fn()
            results.append({"step": name, "ok": True, "evidence": ev, "status": "PASS"}); print(f"PASS  {name}: {ev}")
        except Exception as e:
            results.append({"step": name, "ok": False, "evidence": f"{type(e).__name__}: {e}", "status": "FAIL",
                            "tb": traceback.format_exc()[-600:]})
            print(f"FAIL  {name}: {type(e).__name__}: {e}")
        return fn
    return deco


def clean(page, what):
    m = ERR.search(page)
    assert not m, f"{what}: error on page: {text(page[max(0, m.start()-80): m.end()+260])[:300]}"


def post_form(s, page_url, form, **over):
    """Submit a form already parsed from a page (keeps hidden fields such as verf)."""
    data = {}
    for fld in form["fields"]:
        if fld["type"] in ("radio", "checkbox"):
            if fld.get("checked") and fld["name"] not in data:
                data[fld["name"]] = fld["value"]
        else:
            data.setdefault(fld["name"], fld["value"] or "")
    if form["submits"]:
        data.setdefault(*form["submits"][0])
    data.update({k: str(v) for k, v in over.items()})
    return s.post(urllib.parse.urljoin(BASE + "/" + page_url, form["action"].replace("&amp;", "&")), data)


def web(cmd):
    out = subprocess.run(["docker", "compose", "-f", os.path.join(HERE, "compose.yml"), "exec", "-T", "-w",
                          "/var/www/html", "web", "sh", "-c", cmd], capture_output=True, text=True)
    return out.stdout + out.stderr


A = Session(ENV["ADMIN_USER"], ENV["ADMIN_PASS"])
P_USER, P_PASS = "tester1", ENV["ADMIN_PASS"][::-1]
PID = int(one(f"select userid from users where login_name='{P_USER}'")["userid"])


@step("announcements: staff add one with a header from announcements.php (K36)")
def _():
    st, b = A.submit("announcements.php", "announcements.php", legend="Patch notes", announcementValue="Servers are fine.")
    clean(b, "announcements add")
    r = one("select a_text, poster, legend from announcements order by a_time desc limit 1")
    assert r and r["legend"] == "Patch notes" and r["poster"], f"row {r}"
    st, b = A.get("announcements.php"); clean(b, "announcements list")
    assert "Patch notes" in b, "header not shown"
    return f"saved with poster {r['poster']} and header {r['legend']}"


@step("staff edit user keeps the player's level (K38)")
def _():
    sql(f"update users set level=7 where userid={PID}")
    st, b = A.submit("staff_users.php?action=edituser", "edituserform", form_index=0, user=PID)
    clean(b, "edituserform")
    f = next((f for f in parse_forms(b) if "editusersub" in f["action"]), None)
    assert f, "no edit form"
    st, b = post_form(A, "staff_users.php?action=edituserform", f)
    clean(b, "editusersub")
    lvl = one(f"select level from users where userid={PID}")["level"]
    assert lvl == "7", f"level became {lvl}"
    return "saved the form unchanged, level stayed 7"


@step("staff menu shows grant/revoke to holders of manage_roles (K39)")
def _():
    sql("insert into staff_roles (name, manage_roles) values ('Role keeper', 1)")
    rid = one("select max(id) m from staff_roles")["m"]
    sql(f"insert into users_roles (userid, staff_role) values ({PID}, {rid})")
    try:
        P = Session(P_USER, P_PASS)
        st, b = P.get("staff.php"); clean(b, "staff home as role keeper")
        assert "action=grant" in b, "grant link missing for a manage_roles holder"
        st, b = P.get("staff_roles.php?action=grant"); clean(b, "grant page")
        assert "cannot access" not in b.lower(), "grant page refused"
    finally:
        sql(f"delete from users_roles where staff_role={rid}"); sql(f"delete from staff_roles where id={rid}")
    return "link shown and page opens"


@step("image manager with no image folder yet shows no warnings (K40)")
def _():
    web(f"rm -rf images/display_pic/{PID}")
    P = Session(P_USER, P_PASS)
    out = []
    for path in ("preferences.php?action=uploadAvatar", "preferences.php?action=delete_image", "preferences.php"):
        st, b = P.get(path); clean(b, path); out.append(f"{path.split('=')[-1]} {st}")
    return ", ".join(out)


@step("search outcome types npc and keycode don't crash (K37)")
def _():
    sql("delete from s_outcomes where area in ('k37npc','k37key')")
    sql("delete from s_areas where url in ('k37npc','k37key')")
    for url in ("k37npc", "k37key"):
        sql(f"insert into s_areas (url, display, display_name, level, description, Locked) values ('{url}', 'none', '{url}', 1, 'test', 'Unlocked')")
    sql("insert into s_outcomes (area, chance, type, outcome, sqlsyntax, attack) values ('k37npc', 1000, 'npc', '1', '', 0)")
    sql("insert into s_outcomes (area, chance, type, outcome, sqlsyntax, attack) values ('k37key', 1000, 'keycode', 'A key glints.', '', 0)")
    sql(f"update users set searches=25, energy=maxenergy, level=greatest(level,1), jail=0, hospital=0 where userid={PID}")
    P = Session(P_USER, P_PASS)
    st, loc = P.peek("searching.php?area=k37npc&x=3&y=3")
    assert st in (301, 302) and "attack.php?ID=1" in (loc or ""), f"npc outcome: {st} -> {loc}"
    st, b = P.get("searching.php?area=k37key&x=4&y=4"); clean(b, "keycode outcome")
    assert "A key glints." in b, "keycode text not shown"
    return "npc redirects to attack.php?ID=1; keycode shows its text"


@step("sign-up without the form's token is refused")
def _():
    sql("update settings set conf_value='Yes' where conf_name='game_register'")
    sql("update settings set conf_value='0' where conf_name='regcap_on'")
    anon = Session()
    st, b = anon.post("register.php", {"username": "notoken", "password": "Passw0rd!x", "cpassword": "Passw0rd!x",
                                       "email": "nt@example.test", "gender": "Male"})
    assert not one("select userid from users where login_name='notoken'"), "account made without a token"
    st, b = anon.submit("register.php", "register.php", username="withtoken", password="Passw0rd!x",
                        cpassword="Passw0rd!x", email="wt@example.test")
    assert one("select userid from users where login_name='withtoken'"), f"normal sign-up failed: {text(b)[-200:]}"
    return "no token: refused; normal form: account made"


@step("Fire Cron without the form's token is refused")
def _():
    sql("update settings set conf_value='0' where conf_name='use_timestamps_over_crons'")
    try:
        n0 = int(one("select count(*) c from logs_cron_runtimes where cron='minute-1'")["c"])
        A.post("staff.php?action=fire-cron", {"cron": "minute-1", "submit": ""})
        n1 = int(one("select count(*) c from logs_cron_runtimes where cron='minute-1'")["c"])
        assert n1 == n0, "cron fired without a token"
    finally:
        sql("update settings set conf_value='1' where conf_name='use_timestamps_over_crons'")
    return "refused, no cron run"


@step("role add without the form's token is refused")
def _():
    n0 = int(one("select count(*) c from staff_roles")["c"])
    A.post("staff_roles.php?action=add", {"name": "Forged role", "administrator": "1", "submit": ""})
    n1 = int(one("select count(*) c from staff_roles")["c"])
    assert n1 == n0, "role created without a token"
    st, b = A.get("staff_roles.php?action=add")
    f = next((f for f in parse_forms(b) if "action=add" in f["action"]), None)
    assert f and any(x["name"] == "verf" for x in f["fields"]), "add form has no token"
    return "refused; the add form carries a token"


@step("forum post with [userbox] shows a profile link instead of crashing")
def _():
    t = one("select ft_id from forum_topics order by ft_id limit 1")
    assert t, "no forum topic to reply in"
    P = Session(P_USER, P_PASS)
    st, b = P.submit(f"forums.php?viewtopic={t['ft_id']}", "reply", fp_text="Ask [userbox]1[/userbox] about it")
    clean(b, "reply with userbox")
    st, b = P.get(f"forums.php?viewtopic={t['ft_id']}&lastpost=1"); clean(b, "topic with userbox")
    assert "viewuser.php?u=1" in b, "no profile link rendered"
    return "reply saved and the topic shows a link to user 1"


@step("theme drop-down escapes theme names and titles")
def _():
    sql("insert into theme (ThemeTITLE, ThemeDATA, ThemeLOCK, FolderName, PrevName) values ('<b>Bold</b>', 'Default', 'No', 'Default', 'Default')")
    try:
        P = Session(P_USER, P_PASS)
        st, b = P.get("preferences.php?action=themechange"); clean(b, "theme change form")
        assert "<b>Bold</b>" not in b and "&lt;b&gt;Bold&lt;/b&gt;" in b, "title not escaped"
    finally:
        sql("delete from theme where ThemeTITLE='<b>Bold</b>'")
    return "title shown as text"


def _parallel(n, fn):
    import threading
    ts = [threading.Thread(target=fn) for _ in range(n)]
    [t.start() for t in ts]; [t.join() for t in ts]


@step("gym: parallel training can't spend more energy than the player has")
def _():
    sql(f"update users set energy=2, maxenergy=12, will=100, jail=0, hospital=0 where userid={PID}")
    sql(f"update userstats set strength=10 where userid={PID}")
    sessions = [Session(P_USER, P_PASS) for _ in range(6)]
    forms = []
    for s in sessions:
        st, b = s.get("gym.php")
        f = next((f for f in parse_forms(b) if "gym.php" in f["action"]), None)
        forms.append((s, f))
    it = iter(forms)
    def go():
        s, f = next(it)
        post_form(s, "gym.php", f, stat="Strength", amnt=2)
    _parallel(len(forms), go)
    e = int(one(f"select energy from users where userid={PID}")["energy"])
    assert e >= 0, f"energy went to {e}"
    return f"6 parallel trains of 2 with 2 energy: energy ends at {e}"


@step("school: parallel enrolment can't take the fee twice")
def _():
    cost = int(one("select crCOST from courses where crID=1")["crCOST"])
    sql(f"update users set money={cost}, course=0, cdays=0, jail=0, hospital=0 where userid={PID}")
    sql(f"delete from coursesdone where userid={PID} and courseid=1")
    sessions = [Session(P_USER, P_PASS) for _ in range(6)]
    links = []
    for s in sessions:
        st, b = s.get("education.php")
        m = re.search(r"href=['\"]?(education\.php\?cstart=1[^'\" >]*)", b)
        links.append((s, m.group(1).replace("&amp;", "&") if m else "education.php?cstart=1"))
    it = iter(links)
    def go():
        s, l = next(it)
        s.get(l)
    _parallel(len(links), go)
    m = int(one(f"select money from users where userid={PID}")["money"])
    assert m >= 0, f"money went to {m}"
    return f"6 parallel enrolments with money = fee ({cost}): money ends at {m}"


@step("display picture from a private address is refused")
def _():
    P = Session(P_USER, P_PASS)
    st, b = P.submit("preferences.php?action=picchange", "picchange", newpic="https://127.0.0.1/pic.png")
    clean(b, "picchange private")
    assert one(f"select display_pic from users where userid={PID}")["display_pic"] != "https://127.0.0.1/pic.png", "private address saved"
    return "refused, not saved"


def _login_as(name, pw, xff):
    """Log in through the real form, sending X-Forwarded-For; returns True if the game accepts it."""
    import http.cookiejar, urllib.request
    jar = http.cookiejar.CookieJar()
    op = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(jar))
    hdr = {"X-Forwarded-For": xff, "User-Agent": "mcc25-verify/1"}
    b = op.open(urllib.request.Request(BASE + "/login.php", headers=hdr)).read().decode("utf-8", "replace")
    tok = re.search(r"name='verf' value='([^']+)'", b).group(1)
    data = urllib.parse.urlencode({"username": name, "password": pw, "verf": tok, "save": "OFF"}).encode()
    try:
        b = op.open(urllib.request.Request(BASE + "/authenticate.php", data=data, headers=hdr)).read().decode("utf-8", "replace")
    except Exception as e:
        b = str(e)
    return "loggedin" in b or "Welcome" in b or "General Info" in b


@step("log-in throttle: failures from one address don't lock the player out elsewhere (behind a proxy)")
def _():
    sql("delete from login_attempts")
    sql("update settings set conf_value='HTTP_X_FORWARDED_FOR' where conf_name='client_ip_header'")
    try:
        for _ in range(12):
            _login_as(P_USER, "wrong-password", "203.0.113.5")
        blocked_attacker = not _login_as(P_USER, P_PASS, "203.0.113.5")
        rows = one("select count(*) c, min(ip) ip from login_attempts")
        owner_ok = _login_as(P_USER, P_PASS, "198.51.100.7")
        left = int(one("select count(*) c from login_attempts where ip='203.0.113.5'")["c"])
    finally:
        sql("update settings set conf_value='' where conf_name='client_ip_header'")
        sql("delete from login_attempts")
    assert owner_ok, "the real owner was locked out from another address"
    assert blocked_attacker, "the attacking address was not throttled"
    assert rows["ip"] == "203.0.113.5", f"recorded address {rows['ip']} (expected the proxy header's address)"
    assert left == int(rows["c"]), f"the owner's log-in cleared the other address's failures ({rows['c']} -> {left})"
    return f"attacker address blocked after {rows['c']} failures; owner logs in from another address"


@step("without a proxy header setting, a forged X-Forwarded-For is ignored")
def _():
    sql("delete from login_attempts")
    sql("update settings set conf_value='' where conf_name='client_ip_header'")
    _login_as(P_USER, "wrong-password", "192.0.2.99")
    r = one("select ip from login_attempts order by id desc limit 1")
    sql("delete from login_attempts")
    assert r and r["ip"] != "192.0.2.99", f"stored {r}"
    return f"stored the connection address {r['ip']}"


@step("a second tab's form still works after the first was used")
def _():
    P = Session(P_USER, P_PASS)
    sql(f"update users set brave=maxbrave, jail=0, hospital=0 where userid={PID}")
    st, b1 = P.get("criminal.php")
    st, b2 = P.get("criminal.php")
    l1 = re.search(r"href=['\"]?(docrime\.php\?c=\d+&amp;verf=[0-9a-f]+)", b1).group(1).replace("&amp;", "&")
    l2 = re.search(r"href=['\"]?(docrime\.php\?c=\d+&amp;verf=[0-9a-f]+)", b2).group(1).replace("&amp;", "&")
    st, r2 = P.get(l2); clean(r2, "tab 2 crime")
    sql(f"update users set brave=maxbrave, jail=0, hospital=0 where userid={PID}")
    st, r1 = P.get(l1); clean(r1, "tab 1 crime")
    assert "blocked" not in r1.lower(), "the older tab's link was refused"
    sql(f"update users set brave=maxbrave, jail=0, hospital=0 where userid={PID}")
    st, r1b = P.get(l1)
    assert "blocked" in r1b.lower(), "a used link worked twice"
    return "both tabs' links work once each; reusing one is refused"


@step("Basic Settings shows the currency symbol, not its HTML code")
def _():
    st, b = A.get("staff.php?action=basicset"); clean(b, "basic settings")
    assert "Change the symbol &amp;#163;" not in b, "symbol label double-escaped"
    return "label prints the stored symbol"


@step("staff with manage_users (no admin level) can force a player to log out")
def _():
    sql("insert into staff_roles (name, manage_users) values ('User manager', 1)")
    rid = one("select max(id) m from staff_roles")["m"]
    sql(f"insert into users_roles (userid, staff_role) values ({PID}, {rid})")
    target = one(f"select userid from users where userid not in (1, {PID}) order by userid limit 1")
    assert target, "no third player to log out"
    tid = target["userid"]
    try:
        sql(f"update users set force_logout=0, user_level=1 where userid in ({PID}, {tid})")
        P = Session(P_USER, P_PASS)
        st, b = P.submit("staff_users.php?action=forcelogout", "forcelogout", userid=tid); clean(b, "forcelogout")
        flag = one(f"select force_logout from users where userid={tid}")["force_logout"]
        assert flag != "0", f"force_logout still {flag}: {text(b)[-200:]}"
    finally:
        sql(f"update users set force_logout=0 where userid={tid}")
        sql(f"delete from users_roles where staff_role={rid}"); sql(f"delete from staff_roles where id={rid}")
    return f"player {tid} flagged for log-out by a role holder at player level 1"


@step("profile shows staff duties for role holders and the staff column to punishment managers")
def _():
    sql("insert into staff_roles (name, manage_punishments) values ('Punisher', 1)")
    rid = one("select max(id) m from staff_roles")["m"]
    sql(f"insert into users_roles (userid, staff_role) values ({PID}, {rid})")
    sql("update users set duties='Keeps the peace' where userid=1")
    try:
        P = Session(P_USER, P_PASS)
        st, b = P.get("viewuser.php?u=1"); clean(b, "viewuser as role holder")
        assert "Duties: Keeps the peace" in b, "admin's duties not shown"
        assert "Staff Info" in b, "staff column header missing for a punishment manager"
    finally:
        sql(f"delete from users_roles where staff_role={rid}"); sql(f"delete from staff_roles where id={rid}")
    return "duties and the Staff Info column shown"


@step("no file served by the game carries the old Customer License notice")
def _():
    out = web("grep -rIl 'MCCodes Customer License' --include=*.php --include=*.css --include=*.js . | grep -v '^./installer_archive/' || true").strip()
    assert out == "", f"still in: {out}"
    return "none found"


json.dump(results, open(os.path.join(HERE, "out", "verify-followups.json"), "w"), indent=1)
print(f"\n{sum(r['ok'] for r in results)}/{len(results)} passed")
