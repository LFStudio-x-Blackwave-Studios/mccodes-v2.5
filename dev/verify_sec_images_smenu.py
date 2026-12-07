#!/usr/bin/env python3
"""Security and regression checks for the hardened image uploaders, consolidated staff
image viewers (testviewer.php, avatarviewer.php, userdisplayviewer.php, themeviewer.php),
and staff menu (smenu.php).

Every probe is harmless: temporary canary files and symlinks inside the disposable test
site, throwaway accounts, and requests that must be refused. Run after verify_seed.py.
Writes out/verify-sec_images_smenu.json."""
import os
import re
import struct
import subprocess
import sys
import time
import zlib

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from mcclib import (
    Session, ENV, HERE, sql, one, Steps, clean, body, U, setu, parse_forms,
    make_player, player_pw, web,
)

steps = Steps("sec_images_smenu")
A = Session(ENV["ADMIN_USER"], ENV["ADMIN_PASS"])
RUN = str(int(time.time()))[-5:]
ASSISTANT = int(one("select id from staff_roles where name='Assistant'")["id"])
DENY = "You cannot access this area"

SID = make_player(A, "imgstaff", player_pw("imgstaff"), money=1000, crystals=10)
sql(f"delete from users_roles where userid={SID}")
sql(f"insert into users_roles (userid, staff_role) values ({SID}, {ASSISTANT})")
SS = Session("imgstaff", player_pw("imgstaff"))

PID = make_player(A, "imgplay", player_pw("imgplay"), money=1000, crystals=10)
sql(f"delete from users_roles where userid={PID}")
SP = Session("imgplay", player_pw("imgplay"))

VIEWERS = [
    ("testviewer.php", "images"),
    ("avatarviewer.php", "avatars"),
    ("userdisplayviewer.php", "images/display_pic"),
    ("themeviewer.php", "themes"),
]


def make_png(w=2, h=2, extra_idat_pad=0):
    def chunk(tag, data):
        return struct.pack(">I", len(data)) + tag + data + struct.pack(">I", zlib.crc32(tag + data) & 0xFFFFFFFF)

    raw = b"".join(b"\x00" + b"\x20\x80\xe0" * w for _ in range(h))
    parts = [
        b"\x89PNG\r\n\x1a\n",
        chunk(b"IHDR", struct.pack(">IIBBBBB", w, h, 8, 2, 0, 0, 0)),
        chunk(b"IDAT", zlib.compress(raw)),
    ]
    if extra_idat_pad > 0:
        # Valid PNG ancillary tEXt chunk to reach a target file size without breaking getimagesize/finfo
        parts.append(chunk(b"tEXt", b"Pad\x00" + (b"A" * extra_idat_pad)))
    parts.append(chunk(b"IEND", b""))
    return b"".join(parts)


PNG = make_png()


def exists(path):
    return web(f"test -e '{path}'")[0] == 0


def is_symlink(path):
    return web(f"test -L '{path}'")[0] == 0


def put(path, content):
    p = subprocess.run(
        ["docker", "compose", "exec", "-T", "-u", "www-data", "-w", "/var/www/html", "web",
         "sh", "-c", f"cat > '{path}'"],
        input=content if isinstance(content, bytes) else content.encode(),
        capture_output=True,
        cwd=HERE,
    )
    assert p.returncode == 0, p.stderr
    return path


def rm(*paths):
    web("rm -rf " + " ".join(f"'{p}'" for p in paths), user="root")


def verf(page):
    m = re.search(r"name=['\"]verf['\"] value=['\"]([^'\"]+)", page)
    return m.group(1) if m else ""


def upload_fields(s):
    st, b = s.get("preferences.php?action=uploadAvatar")
    clean(b, "uploadAvatar form")
    f = next((f for f in parse_forms(b) if "attackimageuploader.php" in f["action"]), None)
    assert f, f"no upload form on preferences.php?action=uploadAvatar: {body(b, 160)}"
    return {x["name"]: x["value"] for x in f["fields"] if x["type"] == "hidden"}


# ---------------------------------------------------------------- 1. Consolidated image viewers

@steps("viewers: all four viewers require administrator role (non-admin staff and players refused)")
def _():
    for page, root in VIEWERS:
        st, b = SS.get(page)
        assert DENY in b, f"Assistant opened {page}: {body(b, 140)}"
        st, b = SP.get(page)
        assert "This page cannot be accessed" in b or DENY in b, f"player opened {page}: {body(b, 140)}"
        # POST upload attempt by non-admin staff must also be refused
        st, b = SS.upload(page, {"submit": "Upload File"}, {"file": (f"bad{RUN}.png", PNG, "image/png")})
        assert DENY in b, f"Assistant POST to {page} was not refused"
        rc, out = web(f"ls '{root}' 2>/dev/null | grep -F 'bad{RUN}' || true")
        assert not out.strip(), f"Assistant uploaded file into {root}: {out}"
    return "all 4 viewers refused Assistant and plain player on GET and POST"


@steps("viewers: CSRF token required and scoped per viewer (cross-viewer replay rejected)")
def _():
    put(f"avatars/sec_csrf_{RUN}.png", PNG)
    try:
        # Tokenless delete
        A.post("avatarviewer.php", {"delete": "Delete", "fname": f"sec_csrf_{RUN}.png"})
        assert exists(f"avatars/sec_csrf_{RUN}.png"), "deleted without CSRF token"
        # Cross-viewer token replay (token from testviewer.php used against avatarviewer.php)
        _, tb = A.get("testviewer.php")
        cross_tok = verf(tb)
        assert cross_tok, "no CSRF token on testviewer.php"
        A.post("avatarviewer.php", {"delete": "Delete", "fname": f"sec_csrf_{RUN}.png", "verf": cross_tok})
        assert exists(f"avatars/sec_csrf_{RUN}.png"), "cross-viewer CSRF token deleted avatar"
        return "tokenless and cross-viewer delete refused"
    finally:
        rm(f"avatars/sec_csrf_{RUN}.png")


@steps("viewers: upload, rename, and delete work on all four viewers with cryptographic hex prefixes")
def _():
    summary = []
    for page, root in VIEWERS:
        tag = f"ok{RUN}"
        st, b = A.get(page)
        clean(b, page)
        assert "images/items" not in b, f"{page} still has stale images/items copy"
        assert "</hr>" not in b, f"{page} still contains invalid </hr>"
        tok = verf(b)
        assert tok, f"no token on {page}"
        st, b = A.upload(page, {"submit": "Upload File", "verf": tok}, {"file": (f"{tag}.png", PNG, "image/png")})
        clean(b, f"{page} upload")
        rc, out = web(f"ls '{root}' | grep -F '{tag}.png'")
        assert rc == 0 and out.strip(), f"{page}: upload not stored: {body(b, 160)}"
        stored = out.strip().splitlines()[0]
        assert re.fullmatch(r"[0-9a-f]{10}_" + re.escape(tag) + r"\.png", stored), \
            f"{page}: unexpected filename format {stored!r}"
        renamed = f"ren{RUN}.png"
        try:
            # Rename without specifying extension (keeps .png)
            st, b = A.get(page)
            st, b = A.post(page, {"rename_image": "", "old_name": stored, "new_name": f"ren{RUN}", "verf": verf(b)})
            clean(b, f"{page} rename")
            assert exists(f"{root}/{renamed}") and not exists(f"{root}/{stored}"), f"{page} rename failed: {body(b, 160)}"
            # Delete
            st, b = A.get(page)
            st, b = A.post(page, {"delete": "Delete", "fname": renamed, "verf": verf(b)})
            clean(b, f"{page} delete")
            assert not exists(f"{root}/{renamed}"), f"{page} delete failed: {body(b, 160)}"
            summary.append(page)
        finally:
            rm(f"{root}/{stored}", f"{root}/{renamed}")
    return f"upload/rename/delete verified on {', '.join(summary)}"


@steps("viewers: reject fake images, MIME/extension mismatch, traversal, dotfiles, '..' and oversized files")
def _():
    put("sec_out_canary.png", PNG)
    put(f"themes/sec_keep_{RUN}.png", PNG)
    try:
        # 1. Text pretending to be PNG
        _, b = A.get("avatarviewer.php")
        st, b = A.upload("avatarviewer.php", {"submit": "Upload File", "verf": verf(b)},
                         {"file": (f"fake{RUN}.png", b"<?php echo 1;", "image/png")})
        clean(b, "fake png upload")
        rc, out = web(f"ls avatars | grep -F 'fake{RUN}' || true")
        assert not out.strip(), f"fake png was stored: {out}"

        # 2. Valid PNG bytes with mismatched .jpg extension
        _, b = A.get("avatarviewer.php")
        st, b = A.upload("avatarviewer.php", {"submit": "Upload File", "verf": verf(b)},
                         {"file": (f"mismatch{RUN}.jpg", PNG, "image/jpeg")})
        clean(b, "mime mismatch upload")
        rc, out = web(f"ls avatars | grep -F 'mismatch{RUN}' || true")
        assert not out.strip(), f"PNG bytes stored as .jpg: {out}"

        # 3. Traversal delete / rename
        _, b = A.get("themeviewer.php")
        A.post("themeviewer.php", {"folder": "..", "delete": "Delete", "fname": "sec_out_canary.png", "verf": verf(b)})
        assert exists("sec_out_canary.png"), "traversal folder deleted file outside root"
        _, b = A.get("themeviewer.php")
        A.post("themeviewer.php", {"rename_image": "", "old_name": f"sec_keep_{RUN}.png",
                                   "new_name": f"bad..{RUN}.png", "verf": verf(b)})
        assert exists(f"themes/sec_keep_{RUN}.png"), "rename with '..' succeeded"
        _, b = A.get("themeviewer.php")
        A.post("themeviewer.php", {"rename_image": "", "old_name": f"sec_keep_{RUN}.png",
                                   "new_name": f".dot{RUN}.png", "verf": verf(b)})
        assert exists(f"themes/sec_keep_{RUN}.png"), "rename to dotfile succeeded"

        # 4. Unit-check gameimg_validate_upload for spoofed $_FILES['size'] and non-OK upload error
        probe = r"""
require 'lib/image_viewer.php';
$tmp = tempnam(sys_get_temp_dir(), 'imgsz');
file_put_contents($tmp, str_repeat('A', 5200000));
$r1 = gameimg_validate_upload(['name' => 'big.png', 'tmp_name' => $tmp, 'size' => 10, 'error' => UPLOAD_ERR_OK], 5097152, false);
unlink($tmp);
$r2 = gameimg_validate_upload(['name' => 'x.png', 'tmp_name' => '/dev/null', 'size' => 10, 'error' => UPLOAD_ERR_PARTIAL], 5097152, false);
echo json_encode(['big' => $r1['ok'], 'partial' => $r2['ok']]);
"""
        rc, out = web("php -r " + "'" + probe.replace("'", "'\"'\"'") + "'")
        assert rc == 0 and '"big":false' in out and '"partial":false' in out, f"upload validation probe failed: {out}"
        return "fake image, MIME mismatch, traversal, dotfile, '..', spoofed size, and non-OK error all rejected"
    finally:
        rm("sec_out_canary.png", f"themes/sec_keep_{RUN}.png", f"themes/bad..{RUN}.png", f"themes/.dot{RUN}.png")


@steps("viewers: symlinks are excluded from listing and refused on delete and rename")
def _():
    put("sec_sym_target.png", PNG)
    rc, out = web(f"ln -s ../sec_sym_target.png avatars/sec_sym_{RUN}.png && ln -s ../images avatars/sec_symdir_{RUN}")
    assert rc == 0, f"failed to create test symlinks: {out}"
    try:
        st, b = A.get("avatarviewer.php")
        clean(b, "avatarviewer with symlinks")
        assert f"sec_sym_{RUN}.png" not in b, "symlinked file was listed"
        assert f"sec_symdir_{RUN}" not in b, "symlinked directory was listed"

        # Attempt delete on symlink
        st, b = A.post("avatarviewer.php", {"delete": "Delete", "fname": f"sec_sym_{RUN}.png", "verf": verf(b)})
        clean(b, "delete symlink")
        assert is_symlink(f"avatars/sec_sym_{RUN}.png") and exists("sec_sym_target.png"), \
            "symlink or target was removed by delete"

        # Attempt rename on symlink
        _, b = A.get("avatarviewer.php")
        st, b = A.post("avatarviewer.php", {"rename_image": "", "old_name": f"sec_sym_{RUN}.png",
                                            "new_name": f"sec_sym_ren_{RUN}.png", "verf": verf(b)})
        clean(b, "rename symlink")
        assert is_symlink(f"avatars/sec_sym_{RUN}.png") and not exists(f"avatars/sec_sym_ren_{RUN}.png"), \
            "symlink was renamed"
        return "symlink file and dir hidden from listing; delete and rename refused"
    finally:
        rm(f"avatars/sec_sym_{RUN}.png", f"avatars/sec_sym_ren_{RUN}.png", f"avatars/sec_symdir_{RUN}", "sec_sym_target.png")


@steps("viewers: missing root directory does not throw UnexpectedValueException")
def _():
    rc, out = web("php -r 'require \"lib/image_viewer.php\"; echo json_encode(gameimg_folders(\"no_such_dir_" + RUN + "\"));'")
    assert rc == 0 and out.strip() == '[""]', f"gameimg_folders failed on missing root: rc={rc} out={out!r}"
    # Also ensure lib/image_viewer.php uses random_bytes and not rand()
    rc, src = web("cat lib/image_viewer.php")
    assert "random_bytes(" in src and not re.search(r"\brand\s*\(", src), "lib/image_viewer.php should use random_bytes, not rand()"
    return "missing root returns [''] cleanly; random_bytes used instead of rand()"


# ---------------------------------------------------------------- 2. attackimageuploader.php

USER_DIR = f"images/display_pic/{PID}"


@steps("attackimageuploader: no shell exec, ReflectionObject, setAccessible, or 0777 mkdir")
def _():
    rc, src = web("cat attackimageuploader.php")
    assert rc == 0
    for bad in ("system(", "exec(", "shell_exec(", "passthru(", "ReflectionObject", "setAccessible", "0777", "uploadAvatarImage"):
        assert bad not in src, f"attackimageuploader.php still contains {bad!r}"
    return "no shell execution, reflection hacks, 0777 permissions, or broken uploadAvatarImage link"


@steps("attackimageuploader: folder quota rejects overflow without deleting existing files or wiping attack_image")
def _():
    rm(USER_DIR)
    web(f"mkdir -p '{USER_DIR}'")
    put(f"{USER_DIR}/keep_existing.png", make_png(2, 2, extra_idat_pad=850000))
    setu("attack_image='keep_existing.png', jail=0", PID)
    try:
        big_upload = make_png(2, 2, extra_idat_pad=100000)  # 850KB + 100KB > 902400 bytes
        st, b = SP.upload("attackimageuploader.php", upload_fields(SP), {"files[]": ("overflow.png", big_upload, "image/png")})
        clean(b, "quota overflow")
        assert "exceeded" in b.lower(), f"expected quota message: {body(b, 200)}"
        assert exists(f"{USER_DIR}/keep_existing.png"), "existing file was deleted on quota overflow!"
        assert not exists(f"{USER_DIR}/overflow.png"), "overflow file was saved anyway"
        assert U("attack_image", PID) == "keep_existing.png", f"attack_image was wiped: {U('attack_image', PID)!r}"
        return "quota overflow rejected; existing file and attack_image preserved"
    finally:
        rm(USER_DIR)
        setu("attack_image=''", PID)


@steps("attackimageuploader: blocks dotfiles, '..' filenames, MIME mismatch, and >500KB files")
def _():
    rm(USER_DIR)
    setu("attack_image='keep.png', jail=0, guild_points=20", PID)
    try:
        for bad_name in (".hidden.png", "bad..pic.png"):
            st, b = SP.upload("attackimageuploader.php", upload_fields(SP), {"files[]": (bad_name, PNG, "image/png")})
            clean(b, f"bad filename {bad_name}")
            assert not exists(f"{USER_DIR}/{bad_name}"), f"{bad_name} was saved"
            assert U("attack_image", PID) == "keep.png", f"attack_image changed on {bad_name}"

        # Oversized single file (> 512000 bytes)
        huge = make_png(2, 2, extra_idat_pad=530000)
        st, b = SP.upload("attackimageuploader.php", upload_fields(SP), {"files[]": ("huge.png", huge, "image/png")})
        clean(b, "oversized single file")
        assert not exists(f"{USER_DIR}/huge.png"), "oversized single file was saved"
        assert U("attack_image", PID) == "keep.png", "attack_image changed on oversized file"

        # Valid PNG bytes with .jpg extension -> rejected as invalid image
        st, b = SP.upload("attackimageuploader.php", upload_fields(SP), {"files[]": ("wrong.jpg", PNG, "image/jpeg")})
        clean(b, "mime mismatch")
        assert not exists(f"{USER_DIR}/wrong.jpg"), "MIME/ext mismatch was saved"
        assert U("attack_image", PID) == "keep.png", "attack_image changed on MIME mismatch"
        return "dotfiles, '..', >500KB single file, and MIME/ext mismatch all rejected"
    finally:
        rm(USER_DIR)
        setu("attack_image='', guild_points=20, jail=0", PID)


@steps("attackimageuploader: missing $_FILES keeps attack_image; explicit empty file input reverts cleanly")
def _():
    setu("attack_image='stay.png', jail=0", PID)
    try:
        # 1. Valid CSRF POST without any files[] field (e.g. post_max_size exceeded) -> must NOT wipe attack_image
        fields = upload_fields(SP)
        st, b = SP.post("attackimageuploader.php", fields)
        clean(b, "missing files POST")
        assert U("attack_image", PID) == "stay.png", f"missing files wiped attack_image -> {U('attack_image', PID)!r}"

        # 2. Valid CSRF POST submitting the preferences form with an empty file input (UPLOAD_ERR_NO_FILE) -> reverts
        st, b = SP.upload("attackimageuploader.php", upload_fields(SP), {"files[]": ("", b"", "application/octet-stream")})
        clean(b, "empty file input revert")
        assert U("attack_image", PID) == "", f"empty file input did not revert attack_image: {U('attack_image', PID)!r}"
        assert "preferences.php?action=uploadAvatar" in b and "uploadAvatarImage" not in b, \
            f"fallback link wrong: {body(b, 200)}"
        return "missing $_FILES preserved attack_image; empty form submit reverted with fixed uploadAvatar link"
    finally:
        setu("attack_image=''", PID)


@steps("attackimageuploader: move_uploaded_file runs before DB update and creates folder with 0755")
def _():
    rm(USER_DIR)
    setu("attack_image='', jail=0", PID)
    try:
        # 1. Fresh folder created with 0755 (not 0777)
        st, b = SP.upload("attackimageuploader.php", upload_fields(SP), {"files[]": ("fresh.png", PNG, "image/png")})
        clean(b, "fresh upload")
        assert U("attack_image", PID) == "fresh.png" and exists(f"{USER_DIR}/fresh.png")
        rc, mode = web(f"stat -c '%a' '{USER_DIR}'")
        assert rc == 0 and mode.strip() == "755", f"expected 755 dir permissions, got {mode.strip()!r}"

        # 2. Make folder read-only so move_uploaded_file fails -> attack_image must stay fresh.png
        web(f"chmod 555 '{USER_DIR}'", user="root")
        st, b = SP.upload("attackimageuploader.php", upload_fields(SP), {"files[]": ("blocked.png", PNG, "image/png")})
        clean(b, "blocked move")
        assert U("attack_image", PID) == "fresh.png", \
            f"DB updated even though move_uploaded_file failed: {U('attack_image', PID)!r}"
        return "dir mode 755 verified; failed move leaves attack_image unchanged"
    finally:
        web(f"chmod 755 '{USER_DIR}' 2>/dev/null || true", user="root")
        rm(USER_DIR)
        setu("attack_image=''", PID)


@steps("attackimageuploader: escapes XSS in HTML/events, avoids double-escaping in imagelog, and logs 300 Minutes")
def _():
    orig_name = U("username", PID)
    xss_user = f"img'\"<u{RUN}>"
    sql(f"update users set username='{xss_user.replace(chr(39), chr(92) + chr(39))}', guild_points=0, jail=0, jail_reason='' where userid={PID}")
    try:
        # 1. Valid upload: verify username is escaped in alt/title attributes on attackimageuploader.php
        st, sb = SP.upload("attackimageuploader.php", upload_fields(SP), {"files[]": ("xss_ok.png", PNG, "image/png")})
        clean(sb, "xss good upload")
        assert "!Success" in sb, f"expected success fieldset: {body(sb, 200)}"
        ok_section = sb.split("!Success", 1)[1]
        assert f"<u{RUN}>" not in ok_section, "raw username tag appeared in attackimageuploader.php success output"
        assert f"&lt;u{RUN}&gt;" in ok_section, "escaped username missing in attackimageuploader.php success output"

        # 2. Invalid upload: verify username + filename escaped in HTML & events, un-double-escaped in imagelog, 300 Minutes
        bad_file = f"o'b<x{RUN}>.txt"
        st, b = SP.upload("attackimageuploader.php", upload_fields(SP), {"files[]": (bad_file, b"not an image", "text/plain")})
        clean(b, "xss bad upload")
        assert "File Type !ERROR" in b, f"expected File Type !ERROR fieldset: {body(b, 200)}"
        err_section = b.split("File Type !ERROR", 1)[1]
        assert f"<u{RUN}>" not in err_section and f"<x{RUN}>" not in err_section, \
            "raw tags appeared in attackimageuploader.php error output"
        assert f"&lt;u{RUN}&gt;" in err_section and f"&lt;x{RUN}&gt;" in err_section, \
            "escaped tags missing in attackimageuploader.php error output"
        assert int(U("jail", PID)) == 300, f"expected jail=300, got {U('jail', PID)}"

        log_row = one(f"select action from imagelog where user={PID} order by id desc limit 1")
        assert log_row, "no imagelog row written"
        assert "300 Minutes" in log_row["action"] and "30 Minutes" not in log_row["action"], \
            f"jail duration mismatch in imagelog: {log_row['action']!r}"
        assert "\\'" not in log_row["action"], f"imagelog was double-escaped: {log_row['action']!r}"

        ev_row = one(f"select evTEXT from events where evUSER={PID} order by evID desc limit 1")
        assert ev_row, "no event row written"
        assert f"<x{RUN}>" not in ev_row["evTEXT"] and f"<u{RUN}>" not in ev_row["evTEXT"], \
            f"raw HTML stored in event: {ev_row['evTEXT']!r}"
        assert "\\'" not in ev_row["evTEXT"], f"event was double-escaped: {ev_row['evTEXT']!r}"
        return "HTML and events escaped, imagelog not double-escaped, 300 Minutes matches jail=300"
    finally:
        rm(USER_DIR)
        sql(f"update users set username='{orig_name}', jail=0, guild_points=20, attack_image='' where userid={PID}")


# ---------------------------------------------------------------- 3. smenu.php

@steps("smenu: escapes online staff usernames, links all four viewers for admin only, and outputs valid markup")
def _():
    orig_staff_name = U("username", SID)
    xss_staff = f"stf'\"<sm{RUN}>"
    sql(f"update users set username='{xss_staff.replace(chr(39), chr(92) + chr(39))}', laston=unix_timestamp() where userid={SID}")
    try:
        st, b = A.get("staff.php")
        clean(b, "staff.php with XSS online staff")
        # Stored XSS check
        assert f"<sm{RUN}>" not in b, "raw HTML from online staff username rendered in smenu.php"
        assert f"&lt;sm{RUN}&gt;" in b, "escaped online staff username missing from smenu.php"
        assert f'href="viewuser.php?u={SID}"' in b, "online staff userid link missing"

        # New viewer links present for admin
        for page, _ in VIEWERS:
            assert f"href='{page}'" in b or f'href="{page}"' in b, f"{page} link missing from admin smenu.php"

        # Markup and CSS hygiene checks
        assert b.lower().count("<html") == 1, "nested <html> tag from smenu.php"
        assert "</hr>" not in b.lower(), "invalid </hr> in staff page"
        assert "#ff000;" not in b.lower(), "invalid 5-digit hex #ff000 in smenu.php CSS"
        assert not re.search(r"<button[^>]*>\s*<a\b", b, re.I), "invalid <button><a> nesting in smenu.php"
        assert b.count("staff_users.php?action=edituser") == 1, \
            f"duplicate Edit User link count={b.count('staff_users.php?action=edituser')}"

        # Non-admin staff must NOT see the admin-only viewer links
        st, sb = SS.get("staff.php")
        clean(sb, "staff.php as Assistant")
        for page, _ in VIEWERS:
            assert page not in sb, f"Assistant saw admin-only link {page} in smenu.php"

        # Every .php target linked in smenu.php exists in the web root
        rc, src = web("cat smenu.php")
        targets = sorted(set(re.findall(r"([A-Za-z0-9_]+\.php)", src)))
        missing = [t for t in targets if not exists(t)]
        assert not missing, f"smenu.php links to missing files: {missing}"
        return f"online staff escaped; {len(targets)} linked scripts exist; valid CSS/HTML; admin-only links hidden from Assistant"
    finally:
        sql(f"update users set username='{orig_staff_name}' where userid={SID}")


sql(f"delete from users_roles where userid in ({SID}, {PID})")
steps.done()
