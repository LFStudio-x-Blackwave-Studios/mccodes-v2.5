#!/usr/bin/env python3
"""Tiny logged-in client for the local MCCodes v2.5 site.
Usage: python3 -I mcc.py [--user U --pass P] GET <path> | POST <path> k=v [k=v ...]
Logs in as the installer admin from test-accounts.env unless --user/--pass are given; prints the page as text."""
import html, http.cookiejar, os, re, sys, urllib.parse, urllib.request
import os as _os
BASE = _os.environ.get("MCC_BASE") or "http://127.0.0.1:" + _os.environ.get("MCC_WEB_PORT", "4567")
here = os.path.dirname(os.path.abspath(__file__))
env = dict(l.strip().split("=", 1) for l in open(os.path.join(here, "test-accounts.env")) if "=" in l)
args = sys.argv[1:]
user, pw, raw = env["ADMIN_USER"], env["ADMIN_PASS"], False
while args and args[0].startswith("--"):
    flag = args.pop(0)
    if flag == "--raw": raw = True; continue
    val = args.pop(0)
    if flag == "--user": user = val
    if flag == "--pass": pw = val
jar = http.cookiejar.CookieJar()
op = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(jar))
def req(path, data=None):
    d = urllib.parse.urlencode(data).encode() if data is not None else None
    try:
        r = op.open(urllib.request.Request(BASE + "/" + path.lstrip("/"), data=d), timeout=60)
        return r.status, r.read().decode("utf-8", "replace")
    except urllib.error.HTTPError as e:
        return e.code, e.read().decode("utf-8", "replace")
_, b = req("login.php")
tok = re.search(r"name='verf' value='([^']+)'", b).group(1)
req("authenticate.php", {"username": user, "password": pw, "verf": tok, "save": "OFF"})
method, path = args[0], args[1]
data = dict(a.split("=", 1) for a in args[2:]) if method == "POST" else None
if method == "POST" and not data: data = {}
code, body = req(path, data)
if raw:
    print(body)
else:
    text = re.sub(r"(?is)<(script|style).*?</\1>", " ", body)
    text = re.sub(r"<br\s*/?>|</(p|tr|h\d|div|li)>", "\n", text, flags=re.I)
    text = html.unescape(re.sub(r"<[^>]+>", " ", text))
    print(f"[{code}]"); print("\n".join(l.strip() for l in text.splitlines() if l.strip()))
