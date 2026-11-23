#!/usr/bin/env python3
"""
fix_slate_blue2.py - Second pass: more specific slate/blue/indigo replacements.
Keeps semantic color-coded items (severity, category badges) but replaces
decorative/structural blue/indigo with rs tokens.
"""

import re, os, glob

BASE = "/home/abarox/Desktop/projectAI/backend/resources/views"
SKIP_PATTERNS = ["landing", "auth/", "errors", "chat-ai", "chat-widget", "welcome", "pdf", "emails", "legal"]

REPLACEMENTS = [
    # slate/neutral neutral-ish
    ("bg-slate-500/10",  "bg-[--rs-surface-2]/30"),
    ("bg-slate-500/15",  "bg-[--rs-surface-2]/40"),
    ("bg-slate-500/20",  "bg-[--rs-surface-2]/50"),
    ("bg-slate-500",     "bg-[--rs-text-3]"),

    # Indigo structural replacements (not semantic category color)
    # indigo-600 button → rs-red (CTA action)
    ("bg-indigo-600/20 hover:bg-indigo-600/30 text-indigo-300 border border-indigo-500/30", 
     "bg-[--rs-surface-3] hover:bg-[--rs-surface-2] text-[--rs-text-2] border border-[--rs-border]"),
    # hover:text-indigo-300 → hover:text-[--rs-text]
    ("hover:text-indigo-300", "hover:text-[--rs-text]"),
    # text-indigo-300 alone
    ("text-indigo-300",  "text-[--rs-text-2]"),
    # text-indigo-200/80
    ("text-indigo-200/80", "text-[--rs-text-2]/80"),
    # text-indigo-200
    ("text-indigo-200",  "text-[--rs-text-2]"),
    # bg-indigo-500/10, /15, /20
    ("bg-indigo-500/10", "bg-[--rs-surface-2]/30"),
    ("bg-indigo-500/15", "bg-[--rs-surface-2]/40"),
    ("bg-indigo-500/20", "bg-[--rs-surface-2]/50"),
    # border-indigo-500/30, /20
    ("border-indigo-500/30", "border-[--rs-border]"),
    ("border-indigo-500/20", "border-[--rs-border-subtle]"),
    ("border-indigo-500/50", "border-[--rs-border-strong]"),
    # bg-indigo-600 hover:bg-indigo-500 (structural nav buttons)
    ("bg-indigo-600 hover:bg-indigo-500 text-white rounded-lg font-semibold text-sm transition-all shadow-[0_0_15px_rgba(79,70,229,0.4)]",
     "bg-[--rs-surface-3] hover:bg-[--rs-surface-2] text-[--rs-text] rounded-lg font-semibold text-sm transition-all"),
    # peer-checked:bg-indigo-600 → rs-red (toggle)
    ("peer-checked:bg-indigo-600", "peer-checked:bg-[--rs-red-400]"),
    # border border-indigo-500/30 hover:bg-indigo-500/10 (button variant)
    ("border border-indigo-500/30 hover:bg-indigo-500/10", "border border-[--rs-border] hover:bg-[--rs-surface-2]"),
    # insiden/index indigo severity category (keep semantic) → replace with rs-sev-info
    ("bg-indigo-500/15",  "bg-[--rs-sev-info]/10"),
    ("border-indigo-500/30",  "border-[--rs-sev-info]/30"),
    # Blue structural (not in progress bar semantic)
    ("bg-blue-500/10",   "bg-[--rs-surface-2]/30"),
    ("bg-blue-500/5",    "bg-[--rs-surface-2]/15"),
    ("border-blue-500/20",  "border-[--rs-border-subtle]"),
    ("border-blue-500/15",  "border-[--rs-border-subtle]"),
    ("border-blue-500/25",  "border-[--rs-border]"),
    ("border-blue-500/30",  "border-[--rs-border]"),
    ("border-blue-800/30",  "border-[--rs-border-subtle]"),
    # blue-500/10 badge for LLM chart legend dot keep as-is? → replace with rs-sev-info
    ("w-2 h-2 rounded-sm bg-blue-500", "w-2 h-2 rounded-sm bg-[--rs-sev-info]"),
    ("h-full rounded-full bg-blue-500",  "h-full rounded-full bg-[--rs-sev-info]"),
    ("h-full bg-blue-500 rounded-full",  "h-full bg-[--rs-sev-info] rounded-full"),
    ("w-2 h-2 rounded-full bg-blue-400", "w-2 h-2 rounded-full bg-[--rs-sev-info]"),
]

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

