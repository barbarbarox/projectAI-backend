#!/usr/bin/env python3
"""
fix_slate_blue.py - Replace Tailwind slate-* and blue-* classes with rs-* token equivalents.
"""

import re, os, glob

BASE = "/home/abarox/Desktop/projectAI/backend/resources/views"
SKIP_PATTERNS = ["landing", "auth/", "errors", "chat-ai", "chat-widget", "welcome", "pdf", "emails", "legal"]

REPLACEMENTS = [
    # slate backgrounds
    ("bg-slate-900",    "bg-[--rs-canvas]"),
    ("bg-slate-800/60", "bg-[--rs-surface-1]/60"),
    ("bg-slate-800/50", "bg-[--rs-surface-1]/50"),
    ("bg-slate-800/40", "bg-[--rs-surface-1]/40"),
    ("bg-slate-800/30", "bg-[--rs-surface-1]/30"),
    ("bg-slate-800",    "bg-[--rs-surface-2]"),
    ("bg-slate-750",    "bg-[--rs-surface-2]"),
    ("bg-slate-700/50", "bg-[--rs-surface-2]/50"),
    ("bg-slate-700/40", "bg-[--rs-surface-2]/40"),
    ("bg-slate-700/30", "bg-[--rs-surface-2]/30"),
    ("bg-slate-700",    "bg-[--rs-surface-3]"),
    ("bg-slate-600",    "bg-[--rs-surface-3]"),
    # slate borders
    ("border-slate-800", "border-[--rs-border-subtle]"),
    ("border-slate-700", "border-[--rs-border]"),
    ("border-slate-600", "border-[--rs-border]"),
    ("border-slate-500", "border-[--rs-border-strong]"),
    # slate text
    ("text-slate-100", "text-[--rs-text]"),
    ("text-slate-200", "text-[--rs-text]"),
    ("text-slate-300", "text-[--rs-text-2]"),
    ("text-slate-400", "text-[--rs-text-3]"),
    ("text-slate-500", "text-[--rs-text-4]"),
    ("text-slate-600", "text-[--rs-text-4]"),
    # blue/indigo - replace with rs equivalents (not brand blue)
    ("bg-blue-900",   "bg-[--rs-surface-1]"),
    ("bg-blue-800",   "bg-[--rs-surface-2]"),
    ("bg-blue-700",   "bg-[--rs-surface-3]"),
    ("bg-indigo-900", "bg-[--rs-surface-1]"),
    ("bg-indigo-800", "bg-[--rs-surface-2]"),
    ("text-blue-400", "text-[--rs-text-3]"),
    ("text-blue-300", "text-[--rs-text-2]"),
    ("text-blue-500", "text-[--rs-text-3]"),
    ("text-indigo-400", "text-[--rs-text-3]"),
    ("border-blue-700", "border-[--rs-border]"),
    ("border-blue-600", "border-[--rs-border]"),
    ("border-indigo-700", "border-[--rs-border]"),
    # Alpine :class ternary string values (slate)
    ("'bg-slate-700 text-white shadow'", "'bg-[--rs-surface-3] text-white shadow'"),
    ("'text-slate-400 hover:text-slate-200'", "'text-[--rs-text-3] hover:text-white'"),
    ("'text-slate-400 hover:text-white'", "'text-[--rs-text-3] hover:text-white'"),
    # Black bg for inputs (keep as canvas or surface)
    ("bg-black border border-slate-700", "bg-[--rs-surface-1] border border-[--rs-border]"),
]

SKIP_FILES = []

def should_skip(path):
    for pat in SKIP_PATTERNS:
        if pat in path:
            return True
    return False

files = glob.glob(os.path.join(BASE, "**/*.blade.php"), recursive=True)
total_changed = 0

for fpath in sorted(files):
    if should_skip(fpath):
        continue
    with open(fpath, 'r', encoding='utf-8') as f:
        original = f.read()
    content = original
    for old, new in REPLACEMENTS:
        content = content.replace(old, new)
    if content != original:
        with open(fpath, 'w', encoding='utf-8') as f:
            f.write(content)
        rel = fpath.replace(BASE + "/", "")
        print(f"FIXED: {rel}")
        total_changed += 1

print(f"\nTotal files changed: {total_changed}")

