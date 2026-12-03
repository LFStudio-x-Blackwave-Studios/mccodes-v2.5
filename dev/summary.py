#!/usr/bin/env python3
"""Prints one line per out/verify-*.json (pass / fail / expected-fail / skip) and lists every step that
is not a plain PASS. Run by run_all.sh at the end; also writes out/summary.txt."""
import glob, json, os

HERE = os.path.dirname(os.path.abspath(__file__))
order = ["seed", "play", "accounts", "social", "economy", "staff", "crons"]
files = sorted(glob.glob(os.path.join(HERE, "out", "verify-*.json")),
               key=lambda f: (order.index(n) if (n := os.path.basename(f)[7:-5]) in order else 99, f))
lines, notes, tot = [], [], {"PASS": 0, "FAIL": 0, "XFAIL": 0, "XPASS": 0, "SKIP": 0}
for f in files:
    name = os.path.basename(f)[7:-5]
    rows = json.load(open(f))
    c = {k: 0 for k in tot}
    for r in rows:
        s = r.get("status") or ("PASS" if r.get("ok") else "FAIL")
        c[s] += 1
        tot[s] += 1
        if s != "PASS":
            notes.append(f"  {s + ('[' + r['known'] + ']' if r.get('known') else ''):12s} {name}: {r['step']}")
    lines.append(f"{name:9s} {len(rows):3d} steps: {c['PASS']:3d} pass, {c['FAIL']} fail, {c['XFAIL']} expected-fail, "
                 f"{c['XPASS']} unexpectedly pass, {c['SKIP']} skip")
n = sum(tot.values())
lines.append(f"{'TOTAL':9s} {n:3d} steps: {tot['PASS']:3d} pass, {tot['FAIL']} fail, {tot['XFAIL']} expected-fail, "
             f"{tot['XPASS']} unexpectedly pass, {tot['SKIP']} skip")
out = "\n".join(["=== summary"] + lines + (["--- not plain PASS:"] + notes if notes else []))
print(out)
open(os.path.join(HERE, "out", "summary.txt"), "w").write(out + "\n")
