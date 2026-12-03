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


json.dump(results, open(os.path.join(HERE, "out", "verify-followups.json"), "w"), indent=1)
print(f"\n{sum(r['ok'] for r in results)}/{len(results)} passed")
