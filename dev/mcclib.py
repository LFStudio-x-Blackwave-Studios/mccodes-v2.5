"""Shared helpers for the MCCodes v2.5 verification scripts (stdlib only).

Session: a logged-in (or anonymous) browser-like client with cookie jar.
  .get(path) -> (status, html)
  .forms(path) -> list of forms on that page (action, method, fields with defaults)
  .submit(path, action_contains, **overrides) -> (status, html): loads the page,
      picks the first form whose action contains the text, keeps every default
      (hidden CSRF tokens included), applies overrides, posts it.
sql(query) -> list of row dicts, run against the test database in the db container.
text(html) -> readable text.
"""
import html as _html, http.cookiejar, json, os, re, subprocess, urllib.parse, urllib.request
from html.parser import HTMLParser

import os as _os
BASE = _os.environ.get("MCC_BASE") or "http://127.0.0.1:" + _os.environ.get("MCC_WEB_PORT", "4567")
HERE = os.path.dirname(os.path.abspath(__file__))
ENV = dict(l.strip().split("=", 1) for l in open(os.path.join(HERE, "test-accounts.env")) if "=" in l)


class _Forms(HTMLParser):
    def __init__(self):
        super().__init__(convert_charrefs=True)
        self.forms, self.cur, self.sel, self.ta = [], None, None, None

    def handle_starttag(self, tag, a):
        a = dict(a)
        if tag == "form":
            self.cur = {"action": a.get("action", ""), "method": (a.get("method") or "get").lower(), "fields": [], "submits": []}
            self.forms.append(self.cur)
        elif self.cur is None:
            return
        elif tag == "input":
            t = (a.get("type") or "text").lower()
            name = a.get("name")
            if t == "submit":
                if name:
                    self.cur["submits"].append((name, a.get("value", "")))
                return
            if not name:
                return
            if t in ("radio", "checkbox"):
                self.cur["fields"].append({"name": name, "type": t, "value": a.get("value", "on"), "checked": "checked" in a})
            else:
                self.cur["fields"].append({"name": name, "type": t, "value": a.get("value", "")})
        elif tag == "select" and a.get("name"):
            self.sel = {"name": a["name"], "type": "select", "options": [], "value": None}
            self.cur["fields"].append(self.sel)
        elif tag == "option" and self.sel is not None:
            v = a.get("value")
            self.sel["options"].append(v)
            if "selected" in a or self.sel["value"] is None:
                if "selected" in a or not self.sel.get("_picked"):
                    self.sel["value"] = v
                    if "selected" in a:
                        self.sel["_picked"] = True
        elif tag == "textarea" and a.get("name"):
            self.ta = {"name": a["name"], "type": "textarea", "value": ""}
            self.cur["fields"].append(self.ta)

    def handle_data(self, d):
        if self.ta is not None:
            self.ta["value"] += d
        if self.sel is not None and self.sel["options"] and self.sel["options"][-1] is None:
            self.sel["options"][-1] = d.strip()
            if self.sel["value"] is None or self.sel["value"] == "":
                self.sel["value"] = d.strip()

    def handle_endtag(self, tag):
        if tag == "select":
            self.sel = None
        elif tag == "textarea":
            self.ta = None
        elif tag == "form":
            self.cur = None


def parse_forms(page):
    p = _Forms()
    p.feed(page)
    return p.forms


def text(page):
    t = re.sub(r"(?is)<(script|style).*?</\1>", " ", page)
    t = re.sub(r"<br\s*/?>|</(p|tr|h\d|div|li|table)>", "\n", t, flags=re.I)
    t = _html.unescape(re.sub(r"<[^>]+>", " ", t))
    return "\n".join(re.sub(r"\s+", " ", l).strip() for l in t.splitlines() if l.strip())


ERR = re.compile(r"Fatal error|Uncaught|Parse error|<b>Warning</b>|<b>Notice</b>|<b>Deprecated</b>|Critical Error|SQL syntax", re.I)


class Session:
    def __init__(self, user=None, pw=None):
        self.jar = http.cookiejar.CookieJar()
        self.op = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(self.jar))
        self.last = ""
        if user:
            self.login(user, pw)

    def _req(self, path, data=None):
        url = path if path.startswith("http") else BASE + "/" + path.lstrip("/")
        d = urllib.parse.urlencode(data, doseq=True).encode() if data is not None else None
        try:
            r = self.op.open(urllib.request.Request(url, data=d, headers={"User-Agent": "mcc25-verify/1"}), timeout=60)
            st, body = r.status, r.read().decode("utf-8", "replace")
        except urllib.error.HTTPError as e:
            st, body = e.code, e.read().decode("utf-8", "replace")
        self.last = body
        return st, body

    def get(self, path):
        return self._req(path)

    def peek(self, path):
        """GET without following redirects: returns (status, Location)."""
        class NoRedirect(urllib.request.HTTPRedirectHandler):
            def redirect_request(self, *a, **k):
                return None
        op = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(self.jar), NoRedirect)
        try:
            r = op.open(BASE + "/" + path.lstrip("/"), timeout=60)
            return r.status, r.headers.get("Location")
        except urllib.error.HTTPError as e:
            return e.code, e.headers.get("Location")

    def post(self, path, data):
        return self._req(path, data)

    def login(self, user, pw):
        _, b = self.get("login.php")
        tok = re.search(r"name='verf' value='([^']+)'", b).group(1)
        st, b = self.post("authenticate.php", {"username": user, "password": pw, "verf": tok, "save": "OFF"})
        if "loggedin" not in b and "Welcome" not in b and st != 200:
            raise RuntimeError(f"login failed for {user}: {st}")
        return st, b

    def forms(self, path):
        _, b = self.get(path)
        return parse_forms(b)

    def submit(self, path, action_contains="", form_index=None, submit=None, **over):
        _, b = self.get(path)
        forms = parse_forms(b)
        cands = [f for f in forms if action_contains in f["action"]] if action_contains else forms
        if not cands:
            raise RuntimeError(f"no form with action ~ {action_contains!r} on {path}; forms: {[f['action'] for f in forms]}")
        f = cands[form_index or 0]
        data = {}
        for fld in f["fields"]:
            if fld["type"] in ("radio", "checkbox"):
                if fld["checked"] and fld["name"] not in data:
                    data[fld["name"]] = fld["value"]
                elif fld["type"] == "radio" and fld["name"] not in data and not any(x["name"] == fld["name"] and x.get("checked") for x in f["fields"]):
                    data[fld["name"]] = fld["value"]
            else:
                data.setdefault(fld["name"], fld["value"] or "")
        if submit is not None:
            data[submit[0]] = submit[1]
        elif f["submits"]:
            data.setdefault(*f["submits"][0])
        data.update({k: str(v) for k, v in over.items()})
        base = BASE + "/" + path.lstrip("/")
        target = urllib.parse.urljoin(base, _html.unescape(f["action"])) if f["action"] else base
        if f["method"] == "get":
            sep = "&" if "?" in target else "?"
            return self.get(target + sep + urllib.parse.urlencode(data))
        return self.post(target, data)


def sql(query):
    out = subprocess.run(["docker", "compose", "-f", os.path.join(HERE, "compose.yml"), "exec", "-T", "db",
                          "mysql", "-uroot", "-prootpass1", "mccv2", "--batch", "-e", query],
                         capture_output=True, text=True)
    lines = [l for l in out.stdout.splitlines()]
    if out.returncode != 0:
        raise RuntimeError(out.stderr.strip())
    if not lines:
        return []
    cols = lines[0].split("\t")
    return [dict(zip(cols, l.split("\t"))) for l in lines[1:]]


def one(query):
    rows = sql(query)
    return rows[0] if rows else None
