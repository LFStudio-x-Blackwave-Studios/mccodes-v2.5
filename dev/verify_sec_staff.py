#!/usr/bin/env python3
"""Security regression checks for the staff tools, search areas and themes group
(H1, H2, H3, M1, M2, L1, L3, L4, K3, staff_roles CSRF, K35). See docs/security-fixes/staff.md.
Run after verify_seed.py (run_all.sh runs it after the extended checks). Writes out/verify-sec_staff.json.

Every probe is harmless: canary files the step creates inside the disposable site, rows the step
inserts itself, and requests that must be refused. Nothing contacts another host."""
import os, re, subprocess, sys, threading, time
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from mcclib import (Session, ENV, HERE, sql, one, Steps, clean, body, U, setu, parse_forms, post_form,
                    make_player, player_pw, web)

steps = Steps("sec_staff")
A = Session(ENV["ADMIN_USER"], ENV["ADMIN_PASS"])
RUN = str(int(time.time()))[-5:]
ASSISTANT = int(one("select id from staff_roles where name='Assistant'")["id"])
HELPER = int(one("select id from staff_roles where name='Helper'")["id"])
DENY = "You cannot access this area"

# A staff member who is not an administrator (Assistant role), and a plain player.
SID = make_player(A, "secstaff", player_pw("secstaff"), money=1000, crystals=10)
sql(f"delete from users_roles where userid={SID}")
sql(f"insert into users_roles (userid, staff_role) values ({SID}, {ASSISTANT})")
SS = Session("secstaff", player_pw("secstaff"))
PID = make_player(A, "secplayer", player_pw("secplayer"), money=1000, crystals=10)
sql(f"delete from users_roles where userid={PID}")
SP = Session("secplayer", player_pw("secplayer"))

PNG = bytes.fromhex("89504e470d0a1a0a0000000d4948445200000001000000010806000000"
                    "1f15c4890000000d49444154789c6360000002000154a24f5d0000000049454e44ae426082")


def exists(path):
    return web(f"test -e '{path}'")[0] == 0


def put(path, content):
    """Create a canary file inside the site (as the web user)."""
    p = subprocess.run(["docker", "compose", "exec", "-T", "-u", "www-data", "-w", "/var/www/html", "web",
                        "sh", "-c", f"cat > '{path}'"], input=content if isinstance(content, bytes) else content.encode(),
                       capture_output=True, cwd=HERE)
    assert p.returncode == 0, p.stderr
    return path


def rm(*paths):
    web("rm -rf " + " ".join(f"'{p}'" for p in paths), user="root")


def verf(page):
    m = re.search(r"name=['\"]verf['\"] value=['\"]([^'\"]+)", page)
    return m.group(1) if m else ""


def refused(b, what):
    assert DENY in b, f"{what} was not refused: {body(b, 160)}"

# ---------------------------------------------------------------- H1 image managers


@steps("H1: a non-admin staff role can't use the image managers")
def _():
    put("images/sareas/seccanary1.png", PNG)
    try:
        for page in ("testviewer.php", "sareauploader.php"):
            st, b = SS.get(page)
            refused(b, page)
        # the creator's own flow: remember a folder, then delete a file in it
        SS.post("sareauploader.php?start=finding", {"find": "images/sareas/"})
        SS.post("sareauploader.php?start=finding", {"delete": "Delete", "fname": "seccanary1.png"})
        assert exists("images/sareas/seccanary1.png"), "an Assistant deleted a search-area image"
        return "both pages refused, canary image still there"
    finally:
        rm("images/sareas/seccanary1.png")


@steps("H1: the image managers only work inside their own folder")
def _():
    put("sec_canary_root.txt", b"canary")
    put("sec_canary_root.php", b"<?php // canary")
    try:
        for folder in (".", "..", "../", "/var/www/html", "images/../"):
            st, b = A.post("testviewer.php?start=finding", {"find": folder, "folder": folder})
            st, b = A.get("testviewer.php?start=finding")
            A.post("testviewer.php?start=finding", {"find": folder, "folder": folder, "delete": "Delete",
                                                    "fname": "sec_canary_root.txt", "verf": verf(b)})
            assert exists("sec_canary_root.txt"), f"testviewer deleted a file in the web root (folder {folder!r})"
        st, b = A.get("testviewer.php?start=finding")
        A.post("testviewer.php?start=finding", {"rename_image": "", "old_path": "sec_canary_root.php",
                                                "old_name": "../../sec_canary_root.php", "new_name": "sec_canary_root.txt",
                                                "verf": verf(b)})
        assert exists("sec_canary_root.php") and not exists("images/sec_canary_root.txt"), "testviewer renamed a file outside images/"
        return "deletes and renames outside the image folders refused"
    finally:
        rm("sec_canary_root.txt", "sec_canary_root.php", "sec_canary_root.txt", "images/sec_canary_root.txt")


@steps("H1: an image can't be renamed to another extension")
def _():
    put("images/sareas/seccanary2.png", PNG)
    try:
        A.post("sareauploader.php?start=finding", {"find": "images/sareas/"})
        st, b = A.get("sareauploader.php?start=finding")
        A.post("sareauploader.php?start=finding", {"rename_image": "", "old_name": "seccanary2.png",
                                                   "new_name": "seccanary2.php", "verf": verf(b)})
        assert not exists("images/sareas/seccanary2.php"), "renamed .png to .php"
        assert exists("images/sareas/seccanary2.png"), "the image went missing"
        return "rename to .php refused"
    finally:
        rm("images/sareas/seccanary2.png", "images/sareas/seccanary2.php")


@steps("H1: only image files can be uploaded")
def _():
    A.post("sareauploader.php?start=finding", {"find": "images/sareas/"})
    st, b = A.get("sareauploader.php?start=finding")
    st, b = A.upload("sareauploader.php?start=finding", {"submit": "Upload File", "verf": verf(b)},
                     {"file": ("secnote.txt", b"<?php echo 1;", "text/plain")})
    rc, out = web("ls images/sareas | grep -i secnote")
    rm(*[f"images/sareas/{n.strip()}" for n in out.split() if n.strip()])
    assert rc != 0, f"a .txt file was stored: {out.strip()}"
    return "secnote.txt refused"


@steps("H1: deleting an image needs the form's token")
def _():
    put("images/sareas/seccanary3.png", PNG)
    try:
        A.post("sareauploader.php?start=finding", {"find": "images/sareas/"})
        A.post("sareauploader.php?start=finding", {"delete": "Delete", "fname": "seccanary3.png"})
        assert exists("images/sareas/seccanary3.png"), "deleted without a CSRF token"
        return "refused without a token"
    finally:
        rm("images/sareas/seccanary3.png")


@steps("H1: the search-area image manager still uploads, renames and deletes images")
def _():
    st, b = A.get("sareauploader.php"); clean(b, "sareauploader")
    st, b = A.upload("sareauploader.php", {"submit": "Upload File", "verf": verf(b)},
                     {"file": ("secup.png", PNG, "image/png")})
    clean(b, "upload")
    rc, out = web("ls images/sareas | grep secup")
    assert rc == 0, f"png not stored: {body(b)}"
    name = out.split()[0]
    try:
        st, b = A.get("sareauploader.php")
        st, b = A.post("sareauploader.php", {"rename_image": "", "old_name": name, "new_name": f"secren{RUN}", "verf": verf(b)})
        clean(b, "rename")
        assert exists(f"images/sareas/secren{RUN}.png"), f"rename failed: {body(b)}"
        st, b = A.get("sareauploader.php")
        st, b = A.post("sareauploader.php", {"delete": "Delete", "fname": f"secren{RUN}.png", "verf": verf(b)})
        clean(b, "delete")
        assert not exists(f"images/sareas/secren{RUN}.png"), f"delete failed: {body(b)}"
        st, b = A.get("testviewer.php"); clean(b, "testviewer")
        assert "sareas" in b, "testviewer doesn't offer the images/sareas folder"
        return f"uploaded {name}, renamed to secren{RUN}.png, deleted; testviewer lists the image folders"
    finally:
        rm(f"images/sareas/{name}", f"images/sareas/secren{RUN}.png")

# ---------------------------------------------------------------- H2 search admin pages and upgrader

SEARCH_ADMIN = ["addsareas.php", "addsoutcomes.php", "editsearching.php", "editsearches.php", "searcharealist.php",
                "searchoutcomelist.php", "createsearchareas.php", "outcomehelp.php", "upgrader.php"]


@steps("H2: search admin pages and the upgrader are administrator-only")
def _():
    for page in SEARCH_ADMIN:
        st, b = SS.get(page)
        refused(b, page)
    area = f"secnoadmin{RUN}"
    SS.post("addsoutcomes.php?page=addsearchoutcome", {"area": area, "chance": 5, "type": "good", "outcome": "x",
                                                       "sqlsyntax": "UPDATE users SET money=money+1 WHERE userid=:myid:"})
    assert not one(f"select id from s_outcomes where area='{area}'"), "an Assistant added a search outcome"
    return f"{len(SEARCH_ADMIN)} pages refused for an Assistant; outcome POST refused"


@steps("H2: search admin forms need the CSRF token")
def _():
    area = f"seccsrf{RUN}"
    A.post("addsareas.php?page=addsearcharea", {"display_name": "Forged", "url": area, "level": 1, "Locked": "unlocked",
                                                "display": f"images/sareas/{area}.jpg", "description": "forged"})
    A.post("addsoutcomes.php?page=addsearchoutcome", {"area": area, "chance": 5, "type": "good", "outcome": "x",
                                                      "sqlsyntax": "UPDATE users SET money=money+1 WHERE userid=:myid:"})
    assert not one(f"select id from s_areas where url='{area}'"), "area added without a token"
    assert not one(f"select id from s_outcomes where area='{area}'"), "outcome added without a token"
    sql(f"insert into s_outcomes (area, chance, type, outcome, sqlsyntax) values ('{area}', 7, 'neutral', 'orig', '')")
    oid = one(f"select id from s_outcomes where area='{area}'")["id"]
    sql(f"insert into s_areas (url, display, display_name, level, description, Locked) values "
        f"('{area}', 'x.jpg', 'Orig', 1, 'orig', 'Locked')")
    aid = one(f"select id from s_areas where url='{area}'")["id"]
    try:
        A.post("editsearches.php?page=editsearchoutcome", {"id": oid, "area": area, "chance": 9, "type": "good",
                                                           "outcome": "forged", "sqlsyntax": "UPDATE users SET money=money+1"})
        A.post("editsearching.php?page=editsearchoutcome", {"id": aid, "url": area, "display": "x.jpg", "display_name": "Forged",
                                                            "level": 1, "description": "forged", "Locked": "Unlocked"})
        r = one(f"select outcome, sqlsyntax from s_outcomes where id={oid}")
        a = one(f"select display_name from s_areas where id={aid}")
        assert r["outcome"] == "orig" and r["sqlsyntax"] == "", f"outcome edited without a token: {r}"
        assert a["display_name"] == "Orig", f"area edited without a token: {a}"
        return "add area / add outcome / edit outcome / edit area all refused without a token"
    finally:
        sql(f"delete from s_outcomes where area='{area}'")
        sql(f"delete from s_areas where url='{area}'")


@steps("H2: an administrator still edits outcomes and areas through the forms, and the lists load")
def _():
    area = f"secedit{RUN}"
    sql(f"insert into s_outcomes (area, chance, type, outcome, sqlsyntax) values ('{area}', 7, 'neutral', 'orig', '')")
    oid = one(f"select id from s_outcomes where area='{area}'")["id"]
    sql(f"insert into s_areas (url, display, display_name, level, description, Locked) values "
        f"('{area}', 'x.jpg', 'Orig', 1, 'orig', 'Locked')")
    aid = one(f"select id from s_areas where url='{area}'")["id"]
    try:
        st, b = A.post("editsearches.php?page=startoutcomeedit", {"id": oid}); clean(b, "edit outcome form")
        f = next(f for f in parse_forms(b) if "editsearchoutcome" in f["action"])
        st, b = post_form(A, "editsearches.php", f, outcome="It's edited", chance=900); clean(b, "edit outcome")
        r = one(f"select outcome, chance from s_outcomes where id={oid}")
        assert r == {"outcome": "It's edited", "chance": "900"}, f"{r}: {body(b)}"
        st, b = A.post("editsearching.php?page=startoutcomeedit", {"id": aid}); clean(b, "edit area form")
        f = next(f for f in parse_forms(b) if "editsearchoutcome" in f["action"])
        st, b = post_form(A, "editsearching.php", f, display_name="Edited", level=3); clean(b, "edit area")
        a = one(f"select display_name, level from s_areas where id={aid}")
        assert a == {"display_name": "Edited", "level": "3"}, f"{a}: {body(b)}"
        for page in ("searcharealist.php", "searchoutcomelist.php", "upgrader.php", "createsearchareas.php", "outcomehelp.php"):
            st, b = A.get(page); clean(b, page)
        return "outcome and area edited with the form's token; list, help and upgrader pages load"
    finally:
        sql(f"delete from s_outcomes where area='{area}'")
        sql(f"delete from s_areas where url='{area}'")


@steps("H2: editsearches.php treats the id as a number")
def _():
    st, b = A.post("editsearches.php?page=startoutcomeedit", {"id": "0 OR 1=1"})
    clean(b, "editsearches id")
    st, b = A.get("editsearches.php?page=startoutcomeedit&id=0%20UNION%20SELECT%201,2,3,4,5,6,7")
    clean(b, "editsearches id by GET")
    assert "value='5'" not in b, "UNION injected values were shown"
    return "no SQL error, nothing injected"


@steps("H2: the upgrader only runs .sql files listed in upgrade/")
def _():
    put("sec_canary.sql", b"INSERT INTO announcements (a_text, a_time) VALUES ('sec-canary-upgrader', 1);\n")
    try:
        creds = {"driver": "mysqli", "hostname": "db", "username": "root", "password": "rootpass1", "database": "mccv2"}
        st, b = A.get("upgrader.php")
        for name in ("../sec_canary", "..%2Fsec_canary", "/var/www/html/sec_canary"):
            st, b2 = A.post("upgrader.php?code=install", dict(creds, sqlname=name, verf=verf(b)))
            st, b = A.get("upgrader.php")
        n = int(one("select count(*) c from announcements where a_text='sec-canary-upgrader'")["c"])
        assert n == 0, "the upgrader ran a .sql file from outside upgrade/"
        return "paths outside upgrade/ refused"
    finally:
        rm("sec_canary.sql")
        sql("delete from announcements where a_text='sec-canary-upgrader'")


@steps("H2: the upgrader still runs a file from upgrade/ by its exact name")
def _():
    put(f"upgrade/secok{RUN}.sql", b"-- harmless test file\nINSERT INTO announcements (a_text, a_time) VALUES ('sec-upgrader-ok', 2);\n")
    try:
        st, b = A.get("upgrader.php"); clean(b, "upgrader")
        assert f"secok{RUN}" in b, "file not offered"
        st, b = A.submit("upgrader.php", "code=install", hostname="db", username="root", password="rootpass1",
                         database="mccv2", sqlname=f"secok{RUN}")
        clean(b, "upgrader run")
        n = int(one("select count(*) c from announcements where a_text='sec-upgrader-ok'")["c"])
        assert n == 1, f"file not run ({n}): {body(b)}"
        return f"secok{RUN}.sql ran once"
    finally:
        rm(f"upgrade/secok{RUN}.sql")
        sql("delete from announcements where a_text='sec-upgrader-ok'")


def search_area(tag, sqlsyntax, typ="good", outcome="You find something."):
    area = f"{tag}{RUN}"
    if not one(f"select id from s_areas where url='{area}'"):
        sql(f"insert into s_areas (url, display, display_name, level, description, Locked) values "
            f"('{area}', 'images/sareas/{area}.jpg', '{tag}', 1, '{tag}', 'Unlocked')")
        sql(f"insert into s_outcomes (area, chance, type, outcome, sqlsyntax) values "
            f"('{area}', 1000, '{typ}', '{outcome}', '{sqlsyntax}')")
    return area


@steps("H2: a broken outcome query is not shown to the player")
def _():
    area = search_area("secerr", "UPDATE users SET no_such_col = 1 WHERE userid = :myid:")
    setu("searches=5, energy=maxenergy, jail=0, hospital=0, level=1", PID)
    st, b = SP.get(f"searching.php?area={area}&x=2&y=2")
    assert "no_such_col" not in b and "UPDATE users" not in b, f"SQL shown to the player: {body(b, 200)}"
    assert "Uncaught" not in b and "Critical Error" not in b, f"error page: {body(b, 200)}"
    return "generic message, no SQL"

# ---------------------------------------------------------------- H3 searches are spent atomically


@steps("H3: parallel searches can't spend more searches than the player has")
def _():
    area = search_area("secrace", "UPDATE users SET money = money + 10 WHERE userid = :myid:", outcome="Ten coins.")
    setu("searches=1, energy=maxenergy, jail=0, hospital=0, level=1", PID)
    sessions = [Session("secplayer", player_pw("secplayer")) for _ in range(6)]
    m0 = int(U("money", PID))
    go = threading.Event()

    def hit(s):
        go.wait()
        s.get(f"searching.php?area={area}&x=1&y=1")
    ts = [threading.Thread(target=hit, args=(s,)) for s in sessions]
    for t in ts:
        t.start()
    go.set()
    for t in ts:
        t.join()
    m1, s1 = int(U("money", PID)), int(U("searches", PID))
    setu("searches=25", PID)
    assert s1 == 0 and m1 - m0 == 10, f"6 parallel searches with 1 left: searches 1->{s1}, money +{m1 - m0}"
    return "one search spent, one outcome applied"

# ---------------------------------------------------------------- M1 theme creator


@steps("M1: a non-admin staff role can't open the theme editor")
def _():
    st, b = SS.post("staff_themecreator.php?action=editthemeform", {"ThemeAdmin": "8"})
    refused(b, "editthemeform")
    st, b = SS.get("staff_themecreator.php?action=newtheme")
    refused(b, "newtheme")
    return "refused"


@steps("M1: the theme creator refuses folder names outside themes/")
def _():
    try:
        for bad in ("../sec_canary_dir", "sec/../../sec_canary_dir", ".."):
            st, b = A.get("staff_themecreator.php?action=newtheme")
            A.post("staff_themecreator.php?action=newthemesub", {"ThemeTITLE": f"Sec bad {RUN}", "ThemeDATA": "secbad",
                                                                 "ThemeLOCK": "Yes", "FolderName": bad, "PrevName": "",
                                                                 "verf": verf(b)})
        assert not exists("sec_canary_dir"), "a theme folder was made outside themes/"
        assert not one(f"select ThemeID from theme where ThemeTITLE='Sec bad {RUN}'"), "theme row saved for a bad folder name"
        return "refused, nothing written"
    finally:
        rm("sec_canary_dir", "themes/secbad.css")
        sql(f"delete from theme where ThemeTITLE='Sec bad {RUN}'")


@steps("M1: theme fields are escaped (a quote in the title is saved as text)")
def _():
    th = f"SecQ{RUN}"
    try:
        st, b = A.submit("staff_themecreator.php?action=newtheme", "newthemesub", ThemeTITLE="Bob's theme", ThemeDATA=th,
                         ThemeLOCK="Yes", FolderName=th)
        clean(b, "newthemesub with a quote")
        r = one(f"select ThemeTITLE from theme where FolderName='{th}'")
        assert r and r["ThemeTITLE"] == "Bob's theme", f"row {r}: {body(b)}"
        return "saved as Bob's theme"
    finally:
        sql(f"delete from theme where FolderName='{th}'")
        rm(f"themes/{th}")


@steps("M1: theme actions need the CSRF token")
def _():
    th = f"SecC{RUN}"
    try:
        A.post("staff_themecreator.php?action=newthemesub", {"ThemeTITLE": "Forged", "ThemeDATA": th, "ThemeLOCK": "No",
                                                             "FolderName": th, "PrevName": ""})
        assert not one(f"select ThemeID from theme where FolderName='{th}'"), "theme created without a token"
        assert not exists(f"themes/{th}"), "theme folder created without a token"
        return "refused"
    finally:
        sql(f"delete from theme where FolderName='{th}'")
        rm(f"themes/{th}")


@steps("M1: editing a theme can't move files outside themes/")
def _():
    th = f"SecR{RUN}"
    put("sec_canary_mv.txt", b"canary")
    web(f"mkdir -p themes/{th}")
    sql(f"insert into theme (ThemeTITLE, ThemeDATA, ThemeLOCK, FolderName, PrevName) values ('Sec rename', '{th}', 'Yes', '{th}', '{th}')")
    tid = one(f"select ThemeID from theme where FolderName='{th}'")["ThemeID"]
    try:
        st, b = A.post("staff_themecreator.php?action=editthemeform", {"ThemeAdmin": tid})
        A.post("staff_themecreator.php?action=editthemesub", {"ThemeID": tid, "ThemeTITLE": "Sec rename", "ThemeDATA": th,
                                                              "ThemeLOCK": "Yes", "PrevName": "../sec_canary_mv.txt",
                                                              "FolderName": f"SecMv{RUN}", "verf": verf(b)})
        assert exists("sec_canary_mv.txt"), "editthemesub moved a file from the web root"
        st, b = A.post("staff_themecreator.php?action=editthemeform", {"ThemeAdmin": tid})
        A.post("staff_themecreator.php?action=editthemesub", {"ThemeID": tid, "ThemeTITLE": "Sec rename", "ThemeDATA": th,
                                                              "ThemeLOCK": "Yes", "PrevName": th, "FolderName": "../../secout",
                                                              "verf": verf(b)})
        assert not exists("../secout") and not exists("secout"), "theme folder renamed outside themes/"
        return "canary untouched, rename outside themes/ refused"
    finally:
        sql(f"delete from theme where ThemeID={tid}")
        rm("sec_canary_mv.txt", f"themes/{th}", f"themes/SecMv{RUN}", "secout", "../secout")

# ---------------------------------------------------------------- M2 staff.php


@steps("M2: basic settings, announcements and the staff notepad need the CSRF token")
def _():
    name0 = one("select conf_value v from settings where conf_name='game_name'")["v"]
    pad0 = one("select conf_value v from settings where conf_name='staff_pad'")
    A.post("staff.php?action=basicset", {"submit": "1", "game_name": f"Forged {RUN}"})
    A.post("staff.php?action=announce", {"text": f"sec-forged-ann {RUN}"})
    A.post("staff.php", {"pad": f"sec-forged-pad {RUN}"})
    name1 = one("select conf_value v from settings where conf_name='game_name'")["v"]
    ann = one(f"select a_time from announcements where a_text='sec-forged-ann {RUN}'")
    pad1 = one("select conf_value v from settings where conf_name='staff_pad'")
    bad = []
    if name1 != name0:
        sql(f"update settings set conf_value='{name0}' where conf_name='game_name'")
        bad.append("basic settings")
    if ann:
        sql(f"delete from announcements where a_text='sec-forged-ann {RUN}'")
        sql("update users set new_announcements=greatest(new_announcements-1,0)")
        bad.append("announcement")
    if pad1 != pad0:
        bad.append("notepad")
    assert not bad, "changed without a token: " + ", ".join(bad)
    return "all three refused without a token"


@steps("M2: the staff notepad still saves through its form")
def _():
    st, b = A.submit("staff.php", "staff.php", pad=f"Notes {RUN}"); clean(b, "notepad")
    r = one("select conf_value v from settings where conf_name='staff_pad'")
    assert r and r["v"] == f"Notes {RUN}", f"{r}: {body(b)}"
    return "staff_pad saved"


@steps("M2: the cron log viewer only shows the four cron logs, as text")
def _():
    put("sec_canary.log", b"<?php echo 'SEC' . 'CANARY'; ?>")
    put("crons/logs/sec-canary.log", b"<?php echo 'SEC' . 'CANARY2'; ?>")
    try:
        for v in ("../../sec_canary", "sec-canary", "<i>secxss</i>"):
            st, b = A.post("staff.php?action=cron_view_accept", {"view": v})
            assert "SECCANARY" not in b, f"view={v!r} ran a file as PHP"
            assert "<i>secxss</i>" not in b, "view name echoed unescaped"
        return "other files refused, nothing included or echoed raw"
    finally:
        rm("sec_canary.log", "crons/logs/sec-canary.log")


@steps("M2: staff.php admin areas use the administrator role, not user_level")
def _():
    setu("user_level=2", SID)
    try:
        st, b = SS.get("staff.php?action=basicset")
        assert "name='game_name'" not in b and 'name="game_name"' not in b, "an Assistant with user_level 2 opened Basic Settings"
        st, b = SS.get("staff.php?action=announce")
        assert "name='text'" not in b and 'name="text"' not in b, "an Assistant with user_level 2 opened Add Announcement"
        return "refused"
    finally:
        setu("user_level=1", SID)

# ---------------------------------------------------------------- L1 announcements.php


@steps("L1: announcements can't be deleted by GET or by a player with user_level 2")
def _():
    t = 1000000 + int(RUN)
    sql(f"insert into announcements (a_text, a_time) values ('sec-ann {RUN}', {t})")
    try:
        setu("user_level=2", PID)
        SP.get(f"announcements.php?ID={t}")
        setu("user_level=1", PID)
        assert one(f"select a_time from announcements where a_time={t}"), "a player with user_level 2 deleted an announcement"
        A.get(f"announcements.php?ID={t}")
        assert one(f"select a_time from announcements where a_time={t}"), "deleted by a GET link"
        st, b = A.get("announcements.php"); clean(b, "announcements")
        f = next((f for f in parse_forms(b) if "announcements.php" in f["action"] and any(x["name"] == "verf" for x in f["fields"])
                  and any(x["name"] == "box[]" for x in f["fields"])), None)
        assert f, "no delete form with a token"
        st, b = post_form(A, "announcements.php", f, ID=t); clean(b, "delete announcement")
        assert not one(f"select a_time from announcements where a_time={t}"), f"admin delete by POST failed: {body(b)}"
        return "GET and user_level 2 refused; admin POST with token deletes"
    finally:
        setu("user_level=1", PID)
        sql(f"delete from announcements where a_time={t}")

# ---------------------------------------------------------------- L3, L4, K3, staff_roles


@steps("L3: staff_logs.php marks only the given cron failure as handled")
def _():
    sql("insert into logs_cron_fails (cron, method, message, handled) values ('sec-test', 'a', 'one', 0), ('sec-test', 'b', 'two', 0)")
    ids = [r["id"] for r in sql("select id from logs_cron_fails where cron='sec-test' order by id")]
    try:
        st, b = A.get(f"staff_logs.php?action=cron-fails&handled=1&id={ids[0]}%20OR%201=1")
        h = {r["id"]: r["handled"] for r in sql("select id, handled from logs_cron_fails where cron='sec-test'")}
        assert h[ids[1]] == "0", f"other rows marked handled: {h}"
        return f"only row {ids[0]} touched: {h}"
    finally:
        sql("delete from logs_cron_fails where cron='sec-test'")


@steps("L4: staff edit user saves a guild name with a quote and a numeric guild_points")
def _():
    gid = make_player(A, "secguild", player_pw("secguild"), money=1000, crystals=10)
    st, b = A.submit("staff_users.php?action=edituser", "edituserform", user=gid)
    clean(b, "edit user form")
    f = next((f for f in parse_forms(b) if "editusersub" in f["action"]), None)
    assert f, f"no edit form: {body(b)}"
    st, b = post_form(A, "staff_users.php?action=edituser", f, guild="O'Brien", guild_points="7")
    clean(b, "edit user submit")
    g, gp = U("guild", gid), U("guild_points", gid)
    assert g == "O'Brien" and gp == "7", f"guild {g!r}, points {gp!r}: {body(b)}"
    return "guild O'Brien, guild_points 7"


@steps("K3: staff_fileviewer.php is administrator-only")
def _():
    st, b = SS.get("staff_fileviewer.php")
    refused(b, "staff_fileviewer.php")
    assert "staff_users.php" not in b, "file list shown to an Assistant"
    st, b = A.get("staff_fileviewer.php"); clean(b, "fileviewer admin")
    return "refused for an Assistant, still opens for the admin"


@steps("M11 (staff_roles): grant and revoke need the CSRF token")
def _():
    sql(f"delete from users_roles where userid={PID}")
    try:
        A.post("staff_roles.php?action=grant", {"user": PID, "role": HELPER, "submit": ""})
        assert not one(f"select id from users_roles where userid={PID}"), "role granted without a token"
        st, b = A.submit("staff_roles.php?action=grant", "action=grant", submit=("submit", ""), user=PID, role=HELPER)
        clean(b, "grant")
        assert one(f"select id from users_roles where userid={PID} and staff_role={HELPER}"), f"grant with token failed: {body(b)}"
        A.post("staff_roles.php?action=revoke", {"user": PID, "role": HELPER, "submit": ""})
        assert one(f"select id from users_roles where userid={PID}"), "role revoked without a token"
        st, b = A.submit("staff_roles.php?action=revoke", "action=revoke", submit=("submit", ""), user=PID, role=HELPER)
        clean(b, "revoke")
        assert not one(f"select id from users_roles where userid={PID}"), f"revoke with token failed: {body(b)}"
        return "tokenless grant and revoke refused; with the token both work"
    finally:
        sql(f"delete from users_roles where userid={PID}")

# ---------------------------------------------------------------- K35 outcome chance help text


@steps("K35: the outcome form explains that a higher chance comes up more often")
def _():
    st, b = A.get("addsoutcomes.php"); clean(b, "addsoutcomes")
    assert "hard as hell" not in b, "old, reversed help text still shown"
    assert "higher chance" in b.lower(), "no explanation of the chance number"
    return "help text matches the code"


for t in ("secerr", "secrace"):
    sql(f"delete from s_outcomes where area='{t}{RUN}'")
    sql(f"delete from s_areas where url='{t}{RUN}'")
sql(f"delete from users_roles where userid in ({SID}, {PID})")
steps.done()
