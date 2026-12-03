#!/usr/bin/env python3
"""Stage 1 of the functional pass: staff tools create game content and a test player.
Every step goes through the real staff forms (CSRF tokens included) and is checked in the DB.
Writes out/verify-seed.json. Run after reset.sh + install.sh + the imagelog upgrade."""
import json, os, sys, time, traceback
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from mcclib import Session, ENV, sql, one, text, ERR

results = []

def step(name):
    def deco(fn):
        t = time.time()
        try:
            ev = fn()
            results.append({"step": name, "ok": True, "evidence": ev})
            print(f"PASS  {name}: {ev}")
        except Exception as e:
            results.append({"step": name, "ok": False, "evidence": f"{type(e).__name__}: {e}", "tb": traceback.format_exc()[-800:]})
            print(f"FAIL  {name}: {type(e).__name__}: {e}")
        return fn
    return deco

def clean(page, what):
    m = ERR.search(page)
    assert not m, f"{what}: error on page: {text(page[max(0, m.start()-100): m.end()+300])[:300]}"

A = Session(ENV["ADMIN_USER"], ENV["ADMIN_PASS"])
P_USER, P_PASS = "tester1", ENV["ADMIN_PASS"][::-1]

@step("staff: home page loads on a fresh install (K4)")
def _():
    st, b = A.get("staff.php"); clean(b, "staff home")
    assert st == 200, f"status {st}"
    return "staff.php 200, no errors"

@step("staff: create player tester1")
def _():
    st, b = A.submit("staff_users.php?action=newuser", "newusersub", username=P_USER, login_name=P_USER,
                     email="tester1@example.test", userpass=P_PASS, user_level=1, level=1, money=2000000,
                     crystals=500, donatordays=0, gender="Female", strength=10, agility=10, guard=10, labour=10, iq=10)
    clean(b, "newusersub")
    r = one(f"select u.userid,u.money,u.crystals,u.account_type,u.ThemeName,s.strength from users u join userstats s using(userid) where login_name='{P_USER}'")
    assert r, "no users row"
    assert r["account_type"] == "Active", f"staff-made player has account_type {r['account_type']} (should be Active, not Demo)"
    return f"userid {r['userid']} money {r['money']} crystals {r['crystals']} account_type {r['account_type']}"

@step("staff: item type + 3 items (weapon, armour, will potion)")
def _():
    for n in ("Weapons", "Armour", "Potions"):
        st, b = A.submit("staff_items.php?action=newitemtype", "newitemtype", name=n); clean(b, "newitemtype")
    types = {r["itmtypename"]: r["itmtypeid"] for r in sql("select * from itemtypes")}
    assert len(types) >= 3, f"itemtypes {types}"
    st, b = A.submit("staff_items.php?action=newitem", "newitemsub", itmname="Rusty Pipe", itmdesc="A pipe.",
                     itmtype=types["Weapons"], itmbuyable="on", itmbuyprice=1000, itmsellprice=500, weapon=12, armor=0); clean(b, "newitem weapon")
    st, b = A.submit("staff_items.php?action=newitem", "newitemsub", itmname="Leather Vest", itmdesc="A vest.",
                     itmtype=types["Armour"], itmbuyable="on", itmbuyprice=1500, itmsellprice=700, weapon=0, armor=8); clean(b, "newitem armour")
    st, b = A.submit("staff_items.php?action=newitem", "newitemsub", itmname="Will Potion", itmdesc="Refills will.",
                     itmtype=types["Potions"], itmbuyable="on", itmbuyprice=200, itmsellprice=50, weapon=0, armor=0,
                     effect1on=1, effect1stat="will", effect1dir="pos", effect1amount=100, effect1type="percent"); clean(b, "newitem potion")
    rows = sql("select itmid,itmname,itmbuyprice,weapon,armor,effect1_on,effect1 from items")
    assert len(rows) == 3, rows
    return "; ".join(f"{r['itmid']}:{r['itmname']} w{r['weapon']} a{r['armor']} e1={r['effect1_on']}" for r in rows)

@step("staff: city + shop + stock")
def _():
    st, b = A.submit("staff_cities.php?action=addcity", "addcity", name="Harbour", desc="Second city", minlevel=1); clean(b, "addcity")
    st, b = A.submit("staff_shops.php?action=newshop", "newshopsub", sn="General Store", sd="Sells stuff", sl=1); clean(b, "newshop")
    shop = one("select shopID from shops")["shopID"]
    for itm in sql("select itmid from items"):
        st, b = A.submit("staff_shops.php?action=newstock", "newstocksub", shop=shop, item=itm["itmid"]); clean(b, "newstock")
    n = one("select count(*) c from shopitems")["c"]
    assert n == "3", f"shopitems {n}"
    return f"cities {one('select count(*) c from cities')['c']}, shop {shop}, stock rows {n}"

@step("staff: crime group + crime")
def _():
    st, b = A.submit("staff_crimes.php?action=newcrimegroup", "newcrimegroupsub", cgNAME="Petty", cgORDER=1); clean(b, "crimegroup")
    g = one("select cgID from crimegroups")["cgID"]
    st, b = A.submit("staff_crimes.php?action=newcrime", "newcrimesub", name="Pickpocket", brave=1,
                     percform="((WILL*0.8)/2.5)+(LEVEL/4)", money=100, crys=0, group=g,
                     itext="You try a pocket.", stext="You got {money}!", ftext="You failed.", jtext="Caught!",
                     jailtime=2, jailreason="Pickpocketing", crimexp=5); clean(b, "newcrime")
    r = one("select crimeID,crimeNAME,crimeBRAVE,crimeGROUP from crimes")
    assert r, "no crime row"
    return str(r)

@step("staff: course")
def _():
    st, b = A.submit("staff_courses.php?action=addcourse", "addcourse", name="Basic Fitness", desc="Train up", cost=100,
                     energy=1, days=1, str=5, agil=5, gua=5, lab=5, iq=5); clean(b, "addcourse")
    r = one("select * from courses"); assert r, "no course"
    return f"course {r.get('crID')} {r.get('crNAME')} days {r.get('crDAYS')}"

@step("staff: job + rank")
def _():
    st, b = A.submit("staff_jobs.php?action=newjob", "newjob", jNAME="Dock Worker", jDESC="Lift boxes", jOWNER="Harbour Co",
                     jrNAME="Loader", jrPAY=50, jrSTRG=1, jrLABOURG=1, jrIQG=0, jrSTRN=1, jrLABOURN=1, jrIQN=1); clean(b, "newjob")
    j = one("select * from jobs"); r = one("select * from jobranks")
    assert j and r, f"job {j} rank {r}"
    return f"job {j['jID']} firstrank {j.get('jFIRST')} rank {r['jrID']}"

@step("staff: house")
def _():
    st, b = A.submit("staff_houses.php?action=addhouse", "addhouse", name="Flat", price=1000, will=150); clean(b, "addhouse")
    return str(sql("select hID,hNAME,hPRICE,hWILL from houses"))

@step("staff: forum")
def _():
    st, b = A.submit("staff_forums.php?action=addforum", "addforum", name="General", desc="Chat", auth="public"); clean(b, "addforum")
    r = one("select * from forum_forums"); assert r, "no forum"
    return f"forum {r['ff_id']} {r['ff_name']} auth {r['ff_auth']}"

@step("installer: cron clock starts at install time (K16)")
def _():
    rows = sql("select name, last_run, TIMESTAMPDIFF(HOUR, last_run, NOW()) h from cron_times")
    old = [r for r in rows if int(r["h"]) > 24]
    assert not old, f"cron_times still seeded in the past: {old}"
    return "all four crons start within the last day: " + ", ".join(f"{r['name']} {r['last_run']}" for r in rows)

@step("installer: archived copy is locked and its index is valid (K10)")
def _():
    import urllib.request
    def get(path):
        try:
            r = urllib.request.urlopen("http://127.0.0.1:4567/" + path, timeout=30)
            return r.status, r.read().decode("utf-8", "replace")
        except urllib.error.HTTPError as e:
            return e.code, e.read().decode("utf-8", "replace")
    st1, b1 = get("installer_archive/installer.php")
    assert "Fatal error" not in b1 and "Basic Diagnostic" not in b1 and "Configuration" not in b1, f"archived installer: {st1} {text(b1)[:200]}"
    st2, b2 = get("installer_archive/index.php")
    assert "Parse error" not in b2, f"archive index.php: {text(b2)[:200]}"
    st3, b3 = get("installer.php")
    assert "Basic Diagnostic" not in b3, "root installer.php still runs after install"
    return f"archived installer {st1} ({len(b1)} bytes, no output), archive index {st2}, root installer {st3}"

@step("staff: job rank with 0 requirements can be created (K12)")
def _():
    st, b = A.submit("staff_jobs.php?action=newjob", "newjob", jNAME="Courier", jDESC="Deliver parcels", jOWNER="Harbour Co",
                     jrNAME="Runner", jrPAY=20, jrSTRG=0, jrLABOURG=1, jrIQG=0, jrSTRN=0, jrLABOURN=0, jrIQN=0); clean(b, "newjob 0 reqs")
    r = one("select jID from jobs where jNAME='Courier'")
    assert r, "job with zero requirements was not created"
    return f"job {r['jID']} created with requirements 0/0/0"

@step("staff: Fire Cron runs a cron when timestamp mode is off (K6)")
def _():
    sql("update settings set conf_value='0' where conf_name='use_timestamps_over_crons'")
    try:
        n0 = int(one("select count(*) c from logs_cron_runtimes where cron='minute-1'")["c"])
        st, b = A.submit("staff.php?action=fire-cron", "fire-cron", cron="minute-1", submit=("submit", "")); clean(b, "fire-cron")
        n1 = int(one("select count(*) c from logs_cron_runtimes where cron='minute-1'")["c"])
        assert "cron fired" in b and n1 == n0 + 1, f"fired? {'cron fired' in b}, runtimes {n0}->{n1}: {text(b).split('Time is now')[-1][:200]}"
    finally:
        sql("update settings set conf_value='1' where conf_name='use_timestamps_over_crons'")
    st, b = A.get("staff.php?action=fire-cron"); clean(b, "fire-cron blocked")
    blocked = "fire" not in text(b).split("Time is now")[-1].lower() or "timestamp" in b.lower()
    return f"fired minute-1 (runtimes {n0}->{n1}); with timestamp mode on the page explains why it won't fire: {blocked}"

@step("staff: theme creator without an action shows no PHP warning (K11)")
def _():
    st, b = A.get("staff_themecreator.php"); clean(b, "themecreator no action")
    return f"{st}, clean"

json.dump(results, open(os.path.join(os.path.dirname(os.path.abspath(__file__)), "out", "verify-seed.json"), "w"), indent=1)

print(f"\n{sum(r['ok'] for r in results)}/{len(results)} passed")
