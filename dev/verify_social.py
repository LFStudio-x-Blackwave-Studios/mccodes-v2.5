#!/usr/bin/env python3
"""Extended checks, part 2: gangs, battle tent, polls / newspaper / announcements, search areas,
themes, image upload and the avatar maker. Run after verify_seed.py. Writes out/verify-social.json.
Players tester2 and tester3 are made through staff "Create user"; each step sets its own preconditions."""
import os, re, sys, time
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from mcclib import (Session, ENV, sql, sql_file, sql_rows, one, text, Steps, Skip, clean, body, U, setu, setting, set_settings, parse_forms,
                    post_form, make_player, player_pw, arm, fight, web, HERE)

steps = Steps("social")
A = Session(ENV["ADMIN_USER"], ENV["ADMIN_PASS"])
AID = int(one(f"select userid from users where login_name='{ENV['ADMIN_USER']}'")["userid"])
P1 = int(one("select userid from users where login_name='tester1'")["userid"])
P2 = make_player(A, "tester2", player_pw("tester2"), money=2000000, crystals=200)
P3 = make_player(A, "tester3", player_pw("tester3"), money=200000, crystals=100)
S1, S2, S3 = (Session(n, player_pw(n)) for n in ("tester1", "tester2", "tester3"))
WEAPON = int(one("select itmid from items where weapon > 0 order by itmid limit 1")["itmid"])
STRICT = "STRICT_TRANS_TABLES" in one("select @@GLOBAL.sql_mode m")["m"]
RUN = str(int(time.time()))[-5:]

def ready(*uids, strong=None, weak=None):
    """Fight preconditions: healthy, free, same city, full energy, armed; optional strong/weak stats."""
    for u in uids:
        sql(f"update users set hp=maxhp, hospital=0, jail=0, location=1, energy=maxenergy, attacking=0 where userid={u}")
        arm(u, WEAPON)
    for u in strong or ():
        sql(f"update userstats set strength=1000000, agility=1000000, guard=1000000 where userid={u}")
    for u in weak or ():
        sql(f"update userstats set strength=1, agility=1, guard=1 where userid={u}")
        sql(f"update users set equip_armor=0 where userid={u}")

def gang_of(uid):
    return int(U("gang", uid))

def make_gang(s, uid, name):
    if gang_of(uid):
        return gang_of(uid)
    setu("money=money+600000", uid)
    st, b = s.submit("creategang.php", "creategang", name=name, desc=f"{name} gang"); clean(b, "creategang")
    g = gang_of(uid)
    assert g, f"{name} not created: {body(b)}"
    return g

# ---------------------------------------------------------------- gangs

G = {}

@steps("gangs: tester2 founds gang Alpha through creategang.php")
def _():
    sql(f"update users set gang=0 where userid in ({P2},{P3})")
    G["alpha"] = make_gang(S2, P2, f"Alpha{RUN}")
    g = one(f"select gangNAME, gangPRESIDENT, gangCAPACITY, gangRESPECT from gangs where gangID={G['alpha']}")
    assert g["gangPRESIDENT"] == str(P2), g
    return f"gang {G['alpha']}: {g}"

@steps("gangs: tester3 applies through gangs.php")
def _():
    sql(f"update users set gang=0 where userid={P3}")
    sql(f"delete from applications where appUSER={P3}")
    st, b = S3.submit(f"gangs.php?action=apply&ID={G['alpha']}", "applys", application="Let me in please")
    clean(b, "apply")
    a = one(f"select appID, appGANG, appTEXT from applications where appUSER={P3}")
    assert a and a["appGANG"] == str(G["alpha"]), f"no application row: {body(b)}"
    G["app"] = a["appID"]
    return f"application {a}"

@steps("gangs: the president accepts the application (K22)")
def _():
    if "app" not in G:
        raise Skip("no application")
    st, b = S2.get("yourgang.php?action=staff&act2=apps")
    f = next((f for f in parse_forms(b) if "act2=apps" in f["action"] and any(x["value"] == "accept" for x in f["fields"])), None)
    assert f, f"no Accept button: {body(b)}"
    st, b = post_form(S2, "yourgang.php?action=staff&act2=apps", f)
    g = gang_of(P3)
    assert g == G["alpha"], f"tester3 gang {g} after Accept: {body(b, 200)}"
    clean(b, "accept")
    return f"tester3 now in gang {g}"

def join(uid, gang):
    """Precondition for later steps (accept can fail, see above)."""
    sql(f"update users set gang={gang}, daysingang=0 where userid={uid}")
    sql(f"delete from applications where appUSER={uid}")

@steps("gangs: a member donates money and crystals to the vault")
def _():
    join(P3, G["alpha"])
    setu("money=money+5000, crystals=crystals+10", P3)
    g0 = one(f"select gangMONEY, gangCRYSTALS from gangs where gangID={G['alpha']}")
    m0, c0 = int(U("money", P3)), int(U("crystals", P3))
    st, b = S3.submit("yourgang.php?action=donate", "donate2", money=1500, crystals=4); clean(b, "donate")
    g1 = one(f"select gangMONEY, gangCRYSTALS from gangs where gangID={G['alpha']}")
    m1, c1 = int(U("money", P3)), int(U("crystals", P3))
    assert (int(g1["gangMONEY"]) - int(g0["gangMONEY"]), int(g1["gangCRYSTALS"]) - int(g0["gangCRYSTALS"])) == (1500, 4), (g0, g1)
    assert (m0 - m1, c0 - c1) == (1500, 4), f"player money {m0}->{m1} crystals {c0}->{c1}"
    return f"vault {g0} -> {g1}; player -1500 money, -4 crystals"

@steps("gangs: gang forum opens from yourgang.php (redirect)")
def _():
    join(P3, G["alpha"])
    st, loc = S3.peek("yourgang.php?action=forums")
    G["forum"] = one(f"select ff_id from forum_forums where ff_auth='gang' and ff_owner={G['alpha']}")
    assert st in (301, 302) and loc and loc.startswith("http://"), f"{st} -> {loc}"
    return f"{st} -> {loc}"

@steps("gangs: members post in the gang forum; outsiders can't read it")
def _():
    join(P3, G["alpha"])
    S3.peek("yourgang.php?action=forums")  # creates the board on first visit
    r = one(f"select ff_id from forum_forums where ff_auth='gang' and ff_owner={G['alpha']}")
    assert r, "gang forum not created"
    fid = r["ff_id"]
    st, b = S3.get(f"forums.php?viewforum={fid}"); clean(b, "gang forum")
    link = re.findall(r"href=['\"]?(forums\.php\?act=newtopicform[^'\" >]*)", b)
    assert link, f"no new-topic link: {body(b)}"
    st, b = S3.submit(link[0].replace("&amp;", "&"), "", ft_name=f"Plans {RUN}", ft_desc="secret", fp_text="Meet at the docks")
    clean(b, "gang topic")
    t = one(f"select ft_id from forum_topics where ft_forum_id={fid} and ft_name='Plans {RUN}'")
    assert t, f"no topic: {body(b)}"
    st, b = S1.get(f"forums.php?viewtopic={t['ft_id']}")
    assert "Meet at the docks" not in b, "a non-member can read the gang topic"
    return f"forum {fid}, topic {t['ft_id']}; tester1 (other gang) can't read it: {body(b, 80)}"

@steps("gangs: president starts an organised crime (orgcrimes row made with sql, there is no staff tool)")
def _():
    sql(f"update gangs set gangCRIME=0, gangCHOURS=0 where gangID={G['alpha']}")
    if not one("select ocID from orgcrimes where ocNAME='Bank Job'"):
        sql("insert into orgcrimes (ocNAME, ocUSERS, ocSTARTTEXT, ocSUCCTEXT, ocFAILTEXT, ocMINMONEY, ocMAXMONEY) "
            "values ('Bank Job', 1, 'The gang hits the bank. ', 'They got away with {muny}!', 'The alarm went off.', 1000, 2000)")
    oc = one("select ocID from orgcrimes where ocNAME='Bank Job'")["ocID"]
    G["oc"] = oc
    st, b = S2.submit("yourgang.php?action=staff&act2=crimes", "act2=crimes", crime=oc); clean(b, "start oc")
    g = one(f"select gangCRIME, gangCHOURS from gangs where gangID={G['alpha']}")
    assert g == {"gangCRIME": oc, "gangCHOURS": "24"}, f"{g}: {body(b)}"
    return f"gang crime {g}"

@steps("gangs: the hourly tick pays out the organised crime")
def _():
    oc = G.get("oc") or one("select ocID from orgcrimes limit 1")["ocID"]
    join(P3, G["alpha"])
    sql(f"update gangs set gangCRIME={oc}, gangCHOURS=1 where gangID={G['alpha']}")
    m0 = int(one(f"select gangMONEY from gangs where gangID={G['alpha']}")["gangMONEY"])
    n0 = int(one(f"select count(*) c from oclogs where oclGANG={G['alpha']}")["c"])
    e0 = int(one(f"select count(*) c from events where evUSER={P3}")["c"])
    sql("update cron_times set last_run = now() - interval 61 minute where name='hour-1'")
    S2.get("index.php")
    g = one(f"select gangCRIME, gangCHOURS, gangMONEY from gangs where gangID={G['alpha']}")
    log = one(f"select oclID, oclRESULT, oclMONEY from oclogs where oclGANG={G['alpha']} order by oclID desc limit 1")
    assert int(one(f"select count(*) c from oclogs where oclGANG={G['alpha']}")["c"]) == n0 + 1, f"no oclogs row; gang {g}"
    assert g["gangCRIME"] == "0", g
    gain = int(g["gangMONEY"]) - m0
    if log["oclRESULT"] == "success":
        assert 1000 <= gain <= 2000 and gain == int(log["oclMONEY"]), f"success but gang money +{gain}, log {log}"
    else:
        assert gain == 0, f"failure but gang money +{gain}"
    assert int(one(f"select count(*) c from events where evUSER={P3}")["c"]) > e0, "member got no event"
    st, b = S3.get(f"oclog.php?ID={log['oclID']}"); clean(b, "oclog")
    return f"{log['oclRESULT']}, gang money +{gain}, oclog {log['oclID']} readable"

@steps("gangs: tester1's gang declares war on Alpha")
def _():
    G["testers"] = make_gang(S1, P1, f"Testers{RUN}")
    sql(f"delete from gangwars where warDECLARER in ({G['testers']},{G['alpha']}) or warDECLARED in ({G['testers']},{G['alpha']})")
    st, b = S1.submit("yourgang.php?action=staff&act2=declare", "act2=declare", gang=G["alpha"]); clean(b, "declare")
    w = one(f"select warID from gangwars where warDECLARER={G['testers']} and warDECLARED={G['alpha']}")
    assert w, f"no gangwars row: {body(b)}"
    G["war"] = w["warID"]
    st, b = S3.get("yourgang.php"); clean(b, "yourgang at war")
    assert "war(s)" in b, "Alpha's gang page doesn't show the war"
    return f"war {w['warID']}"

@steps("gangs: a war attack moves 3 respect between the gangs")
def _():
    if "war" not in G:
        raise Skip("no war")
    join(P3, G["alpha"])
    sql(f"update gangs set gangRESPECT=100 where gangID in ({G['alpha']},{G['testers']})")
    ready(P1, P3, strong=[P1], weak=[P3])
    end, b = fight(S1, P3, "attackbeat.php")
    r = {x["gangID"]: int(x["gangRESPECT"]) for x in sql(f"select gangID, gangRESPECT from gangs where gangID in ({G['alpha']},{G['testers']})")}
    assert end == "attackbeat.php", f"ended {end}: {body(b, 200)}"
    assert r[str(G["alpha"])] == 97 and r[str(G["testers"])] == 103, f"respect {r}: {body(b, 200)}"
    return f"tester1 beat tester3; respect Alpha 100->97, Testers 100->103"

@steps("gangs: Alpha surrenders and Testers accept, ending the war")
def _():
    if "war" not in G:
        raise Skip("no war")
    st, b = S2.submit("yourgang.php?action=staff&act2=surrender", "act2=surrender", war=G["war"], msg="We give up"); clean(b, "surrender")
    s = one(f"select surID from surrenders where surWAR={G['war']}")
    assert s, f"no surrenders row: {body(b)}"
    st, b = S1.submit("yourgang.php?action=staff&act2=viewsurrenders", "act2=viewsurrenders", sur=s["surID"]); clean(b, "accept surrender")
    assert not one(f"select warID from gangwars where warID={G['war']}"), f"war still there: {body(b)}"
    assert not one(f"select surID from surrenders where surWAR={G['war']}"), "surrender row left behind"
    return f"surrender {s['surID']} accepted, war {G['war']} gone"

@steps("gangs: a member leaves the gang")
def _():
    join(P3, G["alpha"])
    st, b = S3.submit("yourgang.php?action=leave", "action=leave", submit=("submit", "Yes, leave!")); clean(b, "leave")
    assert gang_of(P3) == 0, f"still in gang {gang_of(P3)}: {body(b)}"
    return "tester3 gang -> 0"

@steps("gangs: the president kicks a member")
def _():
    join(P3, G["alpha"])
    st, b = S2.get("yourgang.php?action=members")
    f = next((f for f in parse_forms(b) if "action=kick" in f["action"] and any(x["name"] == "ID" and x["value"] == str(P3) for x in f["fields"])), None)
    assert f, f"no kick button for tester3: {body(b)}"
    st, b = post_form(S2, "yourgang.php?action=members", f); clean(b, "kick")
    assert gang_of(P3) == 0, f"still in gang: {body(b)}"
    return "tester3 kicked, gang -> 0"

@steps("combat: losing a fight ends on attacklost.php and is logged (K17)")
def _():
    sql(f"update users set gang=0 where userid in ({P2},{P3})")
    ready(P3, P2, strong=[P2], weak=[P3])
    n0 = int(one(f"select count(*) c from attacklogs where attacker={P3}")["c"])
    end, b = fight(S3, P2)
    n1 = int(one(f"select count(*) c from attacklogs where attacker={P3}")["c"])
    assert end == "attacklost.php" and n1 == n0 + 1, f"{end}, attacklogs {n0}->{n1}"
    return "lost, attacklogs row written"

# ---------------------------------------------------------------- battle tent

BOT = {}

@steps("battle tent: staff adds an NPC bot through staff_battletent.php")
def _():
    bid = make_player(A, "tentbot", "botpass123", user_level=0, money=0)
    assert U("account_type", bid) == "NPC", U("account_type", bid)
    if not one(f"select cb_npcid from challengebots where cb_npcid={bid}"):
        st, b = A.submit("staff_battletent.php?action=addbot", "addbot", userid=bid, money=750); clean(b, "addbot")
    r = one(f"select cb_npcid, cb_money from challengebots where cb_npcid={bid}")
    assert r and r["cb_money"] == "750", f"{r}"
    BOT["id"] = bid
    return f"bot {bid}: {r}"

@steps("battle tent: the bot is listed and challengeable")
def _():
    if not BOT:
        raise Skip("no bot")
    ready(P2, BOT["id"])
    sql(f"delete from challengesbeaten where userid={P2}")
    st, b = S2.get("battletent.php"); clean(b, "battletent")
    assert f"attack.php?ID={BOT['id']}" in b, body(b)
    return "Challenge link shown"

@steps("battle tent: a player loses to the bot; nothing is recorded (K17)")
def _():
    if not BOT:
        raise Skip("no bot")
    ready(P3, BOT["id"], strong=[BOT["id"]], weak=[P3])
    sql(f"update users set gang=0 where userid={P3}")
    m0 = int(U("money", P3))
    end, b = fight(S3, BOT["id"])
    n = one(f"select count(*) c from challengesbeaten where userid={P3}")["c"]
    assert end == "attacklost.php" and n == "0" and int(U("money", P3)) == m0, f"{end}, beaten rows {n}: {body(b, 200)}"
    return "lost; no challengesbeaten row, no bounty"

@steps("battle tent: beating the bot pays the bounty and records challengesbeaten (K23)")
def _():
    if not BOT:
        raise Skip("no bot")
    ready(P2, BOT["id"], strong=[P2], weak=[BOT["id"]])
    sql(f"delete from challengesbeaten where userid={P2}")
    sql(f"update users set gang=0 where userid={BOT['id']}")
    m0 = int(U("money", P2))
    end, b = fight(S2, BOT["id"], "attackbeat.php")
    n = one(f"select count(*) c from challengesbeaten where userid={P2} and npcid={BOT['id']}")["c"]
    m1 = int(U("money", P2))
    assert end == "attackbeat.php", f"ended {end}: {body(b, 200)}"
    assert n == "1" and m1 - m0 == 750, f"beaten rows {n}, money {m0}->{m1}: {body(b, 200)}"
    st, b = S2.get("battletent.php")
    assert "<i>Already</i>" in b, "battle tent still offers the challenge"
    return f"bounty +750, challengesbeaten 1, list says Already"

# ---------------------------------------------------------------- polls, newspaper, announcements

@steps("polls: staff with the manage_polls permission can open staff_polls.php (K29)")
def _():
    st, b = A.get("staff_polls.php?action=spoll")
    assert "You cannot access this area" not in b and "name='question'" in b, f"Administrator refused: {body(b, 120)}"
    uid = make_player(A, "pollstaff", player_pw("pollstaff"))
    if not one(f"select id from users_roles where userid={uid}"):
        sql(f"insert into users_roles (userid, staff_role) values ({uid}, 3)")
    st, b = Session("pollstaff", player_pw("pollstaff")).get("staff_polls.php?action=spoll")
    assert "You cannot access this area" in b, f"an Assistant (no manage_polls) got in: {body(b, 120)}"
    return "Administrator sees the form; an Assistant without manage_polls is refused"

def poll_staff():
    """Staff with manage_polls: the Administrator."""
    return A

@steps("polls: staff starts a poll through staff_polls.php")
def _():
    sql("update polls set active='0'")
    st, b = poll_staff().submit("staff_polls.php?action=spoll", "startpoll", question=f"Best city {RUN}?", choice1="Harbour", choice2="Downtown", hidden=0)
    clean(b, "startpoll")
    p = one(f"select id, active, choice1, choice2 from polls where question='Best city {RUN}?'")
    assert p and p["active"] == "1", f"{p}: {body(b)}"
    return str(p)

POLL = lambda: one(f"select * from polls where question='Best city {RUN}?'")

@steps("polls: a player votes once (K24)")
def _():
    p = POLL()
    if not p:
        raise Skip("no poll")
    setu("voted=''", P2)
    st, b = S2.get("polling.php"); clean(b, "polling booth")
    st, b = S2.submit("polling.php", "polling.php", poll=p["id"], choice=2); clean(b, "vote")
    p1 = POLL()
    assert p1["voted2"] == "1" and p1["votes"] == "1", f"{p1}: {body(b)}"
    return f"voted2 {p1['voted2']}, votes {p1['votes']}"

@steps("polls: a second vote in the same poll is refused")
def _():
    p = POLL()
    if not p or p["votes"] == "0":
        raise Skip("the first vote did not land (K24), so a second vote can't be tried")
    # A vote needs its poll's ballot token, and the booth only shows a ballot for a poll you haven't voted in.
    # Hide this player's vote for a moment to get this poll's ballot, put the vote back, then send the ballot:
    # the booth must refuse it for the vote already recorded.
    saved = one(f"select voted from users where userid={P2}")["voted"]
    sql(f"update users set voted='' where userid={P2}")
    try:
        st, b = S2.get("polling.php")
    finally:
        sql("update users set voted='" + saved.replace("\\", "\\\\").replace("'", "''") + f"' where userid={P2}")
    f = next((f for f in parse_forms(b) if f["action"] == "polling.php"
              and any(x["name"] == "poll" and x["value"] == p["id"] for x in f["fields"])), None)
    assert f, f"no ballot for the poll on the booth: {body(b)}"
    assert one(f"select voted from users where userid={P2}")["voted"] == saved, "the vote record was not put back"
    st, b = post_form(S2, "polling.php", f, poll=p["id"], choice=1); clean(b, "second vote")
    p1 = POLL()
    assert "already voted" in b and p1["votes"] == p["votes"], f"{p} -> {p1}: {body(b)}"
    return "You've already voted"

@steps("polls: staff ends the poll")
def _():
    p = POLL()
    if not p:
        raise Skip("no poll")
    st, b = poll_staff().submit("staff_polls.php?action=endpoll", "endpoll", poll=p["id"]); clean(b, "endpoll")
    assert POLL()["active"] == "0", body(b)
    st, b = S3.post("polling.php", {"poll": p["id"], "choice": 1})
    assert POLL()["votes"] == p["votes"], "a vote landed in a closed poll"
    return "active 0, no more votes counted"

@steps("polls: the closed poll shows on polls_view.php (K30)")
def _():
    if not POLL():
        raise Skip("no poll")
    st, b = S2.get("polls_view.php"); clean(b, "polls_view")
    assert f"Best city {RUN}?" in b, "closed poll not on polls_view.php"
    return "listed"

@steps("newspaper: staff edits the paper through staff_special.php and players see it")
def _():
    st, b = A.submit("staff_special.php?action=editnews", "subnews", newspaper=f"Extra! Extra! Run {RUN}"); clean(b, "subnews")
    r = one("select content from papercontent")
    assert r and f"Run {RUN}" in r["content"], r
    st, b = S2.get("newspaper.php"); clean(b, "newspaper")
    assert f"Extra! Extra! Run {RUN}" in b, body(b)
    return "papercontent updated, shown on newspaper.php"

@steps("announcements: staff announcement shows up and bumps every player's counter")
def _():
    before = {r["userid"]: int(r["new_announcements"]) for r in sql("select userid, new_announcements from users")}
    st, b = A.submit("staff.php?action=announce", "announce", text=f"Server maintenance {RUN}"); clean(b, "announce")
    after = {r["userid"]: int(r["new_announcements"]) for r in sql("select userid, new_announcements from users")}
    assert all(after[u] == before[u] + 1 for u in before), "not every player's counter went up by one"
    st, b = S2.get("index.php")
    assert "Announcements (" in b and f"Announcements ({after[str(P2)]})" in b, "menu counter not shown"
    st, b = S2.get("announcements.php"); clean(b, "announcements")
    assert f"Server maintenance {RUN}" in b, body(b)
    n = int(U("new_announcements", P2))
    assert n == 0, f"counter not cleared after reading ({n})"
    return f"counter +1 for {len(after)} users, shown, cleared to 0 after reading"

# ---------------------------------------------------------------- search areas

AREA = f"testarea{RUN}"

@steps("search areas: staff creates an area through addsareas.php")
def _():
    st, b = A.submit("addsareas.php", "addsearcharea", display_name="Test Woods", url=AREA, level=1,
                     display=f"images/sareas/{AREA}.jpg", Locked="unlocked", description="Trees and money")
    clean(b, "addsareas")
    r = one(f"select * from s_areas where url='{AREA}'")
    assert r and r["Locked"].lower() == "unlocked", f"{r}: {body(b)}"
    return f"s_areas {r['id'] if 'id' in r else ''}: {r['display_name']} level {r['level']}"

@steps("search areas: staff adds a good outcome through addsoutcomes.php (benign SQL)")
def _():
    st, b = A.submit("addsoutcomes.php", "addsearchoutcome", area=AREA, chance=1000, type="good",
                     outcome="You find 10 coins under a log.", sqlsyntax="UPDATE users SET money=money+10 WHERE userid=:myid:")
    clean(b, "addsoutcomes")
    r = one(f"select * from s_outcomes where area='{AREA}'")
    assert r and r["type"] == "good" and ":myid:" in r["sqlsyntax"], f"{r}: {body(b)}"
    return f"outcome chance {r['chance']}: {r['sqlsyntax']}"

@steps("search areas: the area is listed and a square search costs one search and applies the outcome")
def _():
    setu("searches=25, energy=maxenergy, jail=0, hospital=0, level=1", P2)
    st, b = S2.get("searching.php"); clean(b, "searching list")
    assert f"area={AREA}" in b, "area not listed"
    m0, s0 = int(U("money", P2)), int(U("searches", P2))
    st, b = S2.get(f"searching.php?area={AREA}&x=3&y=4"); clean(b, "search square")
    m1, s1 = int(U("money", P2)), int(U("searches", P2))
    assert "You find 10 coins" in b and m1 == m0 + 10 and s1 == s0 - 1, f"money {m0}->{m1}, searches {s0}->{s1}: {body(b)}"
    return f"money +10, searches {s0}->{s1}"

@steps("search areas: opening the area map (x=0,y=0) doesn't hand out an outcome for free (K25)")
def _():
    setu("searches=25, energy=maxenergy, jail=0, hospital=0", P2)
    m0, s0 = int(U("money", P2)), int(U("searches", P2))
    st, b = S2.get(f"searching.php?area={AREA}&x=0&y=0"); clean(b, "area map")
    m1, s1 = int(U("money", P2)), int(U("searches", P2))
    assert m1 == m0 and s1 == s0, f"just opening the map ran the outcome: money {m0}->{m1}, searches {s0}->{s1}"
    assert "Click on any area on the map" in b, body(b)
    return "map shown, money and searches unchanged"

@steps("search areas: no searches left is refused")
def _():
    setu("searches=0, energy=maxenergy", P2)
    m0 = int(U("money", P2))
    st, b = S2.get(f"searching.php?area={AREA}&x=5&y=5")
    assert "used all your searches" in b and int(U("money", P2)) == m0, body(b)
    setu("searches=25", P2)
    return "refused at 0 searches"

@steps("search areas: a locked area is hidden and can't be searched by URL")
def _():
    locked = AREA + "L"
    st, b = A.submit("addsareas.php", "addsearcharea", display_name="Closed Mine", url=locked, level=1,
                     display=f"images/sareas/{locked}.jpg", Locked="locked", description="Closed")
    A.submit("addsoutcomes.php", "addsearchoutcome", area=locked, chance=1000, type="neutral", outcome="Dust everywhere.", sqlsyntax="")
    setu("searches=25, energy=maxenergy", P2)
    st, b = S2.get("searching.php")
    listed = f"area={locked}" in b
    s0 = int(U("searches", P2))
    st, b = S2.get(f"searching.php?area={locked}&x=2&y=2")
    s1 = int(U("searches", P2))
    assert not listed, "locked area is listed"
    assert "Locked" in b and s1 == s0, f"locked area searched anyway (searches {s0}->{s1}): {body(b, 160)}"
    return "refused"

@steps("search areas: the starter area upgrade file adds a working level 1 area with all three outcome types")
def _():
    # The file an administrator runs from the staff upgrader.
    upgrade = os.path.join(os.path.dirname(os.path.abspath(__file__)), "..", "upgrade", "starter_search_area.sql")
    assert os.path.isfile(upgrade), f"missing {upgrade}"

    # The map picture ships with the game.
    picture = os.path.join(os.path.dirname(os.path.abspath(__file__)), "..", "images", "sareas", "starter.jpg")
    assert os.path.isfile(picture), f"missing {picture}"
    from PIL import Image
    with Image.open(picture) as im:
        assert im.size == (600, 600), f"starter map is {im.size}, the grid is 10x10 at 60px"

    # Start from nothing, so the file is the thing that adds the area.
    sql("DELETE FROM s_outcomes WHERE area='starter'")
    sql("DELETE FROM s_areas WHERE url='starter'")
    sql_file(upgrade)

    area = one("select * from s_areas where url='starter'")
    assert area, "the starter area was not added"
    assert int(area["level"]) == 1, f"starter area level {area['level']}"
    assert area["Locked"].lower() == "unlocked", f"starter area Locked {area['Locked']}"
    assert "images/sareas/starter.jpg" in area["display"], f"starter area display {area['display']}"

    outcomes = sql_rows("select type, outcome, sqlsyntax from s_outcomes where area='starter'")
    kinds = sorted(o["type"] for o in outcomes)
    assert kinds == ["bad", "good", "neutral"], f"starter area outcome types {kinds}"
    good = next(o for o in outcomes if o["type"] == "good")
    bad = next(o for o in outcomes if o["type"] == "bad")
    assert ":myid:" in good["sqlsyntax"], good["sqlsyntax"]
    assert ":myid:" in bad["sqlsyntax"], bad["sqlsyntax"]

    # A player can search it and each kind of outcome does what it says. Which outcome comes up
    # is random, so each kind is searched for on its own: the other two are given a chance of 0,
    # which can never come up, and then put back afterwards.
    setu("searches=25, energy=maxenergy, jail=0, hospital=0, level=1, money=0", P2)
    st, b = S2.get("searching.php"); clean(b, "searching list")
    assert "area=starter" in b, "the starter area is not listed"

    def only(kind):
        sql("UPDATE s_outcomes SET chance=0 WHERE area='starter' AND type<>'%s'" % kind)
        sql("UPDATE s_outcomes SET chance=1000 WHERE area='starter' AND type='%s'" % kind)

    for kind, marker in (("good", "Good Outcome"), ("bad", "Bad Outcome"), ("neutral", "Neutral Outcome")):
        only(kind)
        setu("searches=25, energy=maxenergy, jail=0, hospital=0, level=1, money=0", P2)
        st, b = S2.get("searching.php?area=starter&x=4&y=4"); clean(b, f"starter search ({kind})")
        assert marker in b, f"the {kind} outcome did not come back: {body(b, 200)}"
        money, jail, searches = int(U("money", P2)), int(U("jail", P2)), int(U("searches", P2))
        if kind == "good":
            assert money == 500 and jail == 0, f"the good outcome did not pay: money {money}, jail {jail}"
        elif kind == "bad":
            assert jail == 30, f"the bad outcome did not jail the player: jail {jail}"
        else:
            assert money == 0 and jail == 0, f"the neutral outcome changed something: money {money}, jail {jail}"
        assert searches == 24, f"searches {searches}"

    # The bad outcome can leave the player in jail, so put them back the way the other checks
    # expect to find them, and put the chances back as the file set them.
    sql("UPDATE s_outcomes SET chance=1000 WHERE area='starter' AND type<>'bad'")
    sql("UPDATE s_outcomes SET chance=500 WHERE area='starter' AND type='bad'")
    setu("money=2000000, crystals=200, jail=0, hospital=0, searches=25, energy=maxenergy", P2)
    landed = "good, bad and neutral"

    # Running it again must not add a second area or a second set of outcomes.
    sql_file(upgrade)
    areas = sql_rows("select id from s_areas where url='starter'")
    outcomes = sql_rows("select id from s_outcomes where area='starter'")
    assert len(areas) == 1, f"the area was added twice ({len(areas)})"
    assert len(outcomes) == 3, f"the outcomes were added twice ({len(outcomes)})"
    return f"area level 1, one good, one neutral and one bad outcome, the map is 600x600, the {landed} outcomes all work, running the file again changes nothing"

# ---------------------------------------------------------------- themes, uploads, avatar maker

@steps("themes: player switches to the shipped Dark theme in preferences and the header links its CSS")
def _():
    setu("ThemeName='Default'", P2)
    st, b = S2.get("preferences.php?action=themechange"); clean(b, "theme form")
    st, b = S2.submit("preferences.php?action=themechange", "themechange2", Theme="Dark"); clean(b, "theme change")
    assert U("ThemeName", P2) == "Dark", U("ThemeName", P2)
    st, b = S2.get("index.php"); clean(b, "index dark")
    assert "themes/Dark/Dark.css" in b, "header does not link themes/Dark/Dark.css"
    st, h, css = S2.raw("themes/Dark/Dark.css")
    assert st == 200 and len(css) > 100, f"Dark.css {st}"
    setu("ThemeName='Default'", P2)
    return f"ThemeName Dark, header links Dark.css ({len(css)} bytes)"

TH = f"Th{RUN}"

@steps("themes: staff creates a theme with staff_themecreator.php (row and folders) (K26)")
def _():
    st, b = A.submit("staff_themecreator.php?action=newtheme", "newthemesub", ThemeTITLE=f"Test {RUN}", ThemeDATA=TH, ThemeLOCK="No", FolderName=TH)
    clean(b, "newthemesub")
    r = one(f"select * from theme where ThemeDATA='{TH}'")
    assert r, f"no theme row: {body(b)}"
    rc, out = web(f"ls -d themes/{TH} themes/{TH}/images/layout themes/{TH}/images/logos")
    assert rc == 0, out
    return f"theme row {r['ThemeID']}, folders made"

@steps("themes: the theme creator writes the starter CSS file")
def _():
    if not one(f"select ThemeID from theme where ThemeDATA='{TH}'"):
        raise Skip("theme not created")
    rc, out = web(f"ls -l themes/{TH}/{TH}.css")
    assert rc == 0, f"themes/{TH}/{TH}.css missing: {out.strip()}"
    return out.strip()

@steps("themes: a player can use a theme made with the theme creator (K27)")
def _():
    if not one(f"select ThemeID from theme where ThemeDATA='{TH}'"):
        raise Skip("theme not created")
    setu(f"ThemeName='{TH}'", P3)
    try:
        st, b = S3.get("index.php")
        clean(b, "index with new theme")
        assert st == 200, st
        st, h, css = S3.raw(f"themes/{TH}/{TH}.css")
        assert st == 200, f"{TH}.css answers {st}"
        return "page renders, CSS served"
    finally:
        setu("ThemeName='Default'", P3)

def _png(w=4, h=4):
    import struct, zlib
    def chunk(t, d):
        return struct.pack(">I", len(d)) + t + d + struct.pack(">I", zlib.crc32(t + d) & 0xffffffff)
    raw = b"".join(b"\x00" + b"\x20\x80\xe0" * w for _ in range(h))
    return (b"\x89PNG\r\n\x1a\n" + chunk(b"IHDR", struct.pack(">IIBBBBB", w, h, 8, 2, 0, 0, 0))
            + chunk(b"IDAT", zlib.compress(raw)) + chunk(b"IEND", b""))

PNG = _png()

def upload_fields(s):
    """Hidden fields (the CSRF token) of the upload form on preferences.php, as a browser would send them."""
    st, b = s.get("preferences.php?action=uploadAvatar"); clean(b, "upload form")
    f = next((f for f in parse_forms(b) if "attackimageuploader.php" in f["action"]), None)
    assert f, f"no upload form: {body(b, 160)}"
    return {x["name"]: x["value"] for x in f["fields"] if x["type"] == "hidden"}

@steps("upload: a small valid PNG becomes the player's image and shows in the side panel")
def _():
    setu("attack_image='', jail=0", P2)
    st, b = S2.upload("attackimageuploader.php", upload_fields(S2), {"files[]": ("dot.png", PNG, "image/png")})
    clean(b, "upload png")
    assert U("attack_image", P2) == "dot.png", f"attack_image {U('attack_image', P2)!r}: {body(b)}"
    st, h, img = S2.raw(f"images/display_pic/{P2}/dot.png")
    assert st == 200 and img == PNG, f"served {st}, {len(img)} bytes"
    st, b = S2.get("index.php")
    assert f"images/display_pic/{P2}/dot.png" in b, "side panel doesn't show the image"
    return "attack_image dot.png, file served byte-for-byte, shown in the side panel"

@steps("upload: a text file renamed .png is refused and costs 5 team points")
def _():
    setu("guild_points=20, jail=0", P2)
    n0 = int(one("select count(*) c from imagelog")["c"])
    st, b = S2.upload("attackimageuploader.php", upload_fields(S2), {"files[]": ("notes.png", b"just some text, not an image\n", "image/png")})
    clean(b, "upload fake png")
    rc, out = web(f"ls images/display_pic/{P2}/notes.png")
    assert rc != 0, "the fake file was stored"
    assert int(U("guild_points", P2)) == 15, f"guild_points 20->{U('guild_points', P2)}"
    assert int(one("select count(*) c from imagelog")["c"]) == n0 + 1, "no imagelog row"
    return "refused, not stored, guild_points 20->15, imagelog row"

@steps("upload: a refused file from a player with no team points jails them cleanly (K28)")
def _():
    setu("guild_points=0, jail=0, jail_reason=''", P3)
    n0 = int(one("select count(*) c from imagelog")["c"])
    st, b = S3.upload("attackimageuploader.php", upload_fields(S3), {"files[]": ("notes.png", b"plain text\n", "image/png")})
    j, why = int(U("jail", P3)), U("jail_reason", P3)
    n1 = int(one("select count(*) c from imagelog")["c"])
    setu("jail=0", P3)
    clean(b, "upload fake png, 0 points")
    assert j == 300 and why and n1 == n0 + 1, f"jail {j}, reason {why!r}, imagelog {n0}->{n1}"
    return f"jail {j}, reason {why!r}, imagelog row"

@steps("avatar maker: create_avatar.php form returns an image from _avatar_created.php")
def _():
    st, b = S2.get("create_avatar.php"); clean(b, "create_avatar")
    f = next((f for f in parse_forms(b) if "_avatar_created.php" in f["action"]), None)
    assert f, "no avatar form"
    data = {x["name"]: x["value"] for x in f["fields"] if x["type"] not in ("radio", "checkbox") or x.get("checked")}
    data.update(color="5", font="02", size=data.get("size") or "30")
    import urllib.parse
    st, h, img = S2.raw("_avatar_created.php?" + urllib.parse.urlencode(data))
    ct = h.get("Content-Type", "")
    assert st == 200 and img[:6] in (b"GIF89a", b"GIF87a", b"\x89PNG\r\n"), f"{st} {ct} {img[:40]!r}"
    return f"{st} {ct}, {len(img)} bytes ({img[:6]!r}) for name={data.get('name')} font=02 bg=5"

steps.done()
