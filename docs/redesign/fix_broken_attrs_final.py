#!/usr/bin/env python3
"""
fix_broken_attrs_final.py
Fixes malformed 'style="..." inside class="..."' in Blade files.

Patterns to fix:
  1. Blade ternary: {{ cond ? '...' : 'style="bg..." border-color...' }}
     → Replace the malformed string with Tailwind arbitrary-value class
  2. x-bind:class with injected style= inside string
  3. Direct class with style= fragments
"""

import re, sys, os

TARGET_FILES = [
    "resources/views/edukasi/tantangan-detail.blade.php",
    "resources/views/edukasi/tantangan.blade.php",
    "resources/views/admin/users/index.blade.php",
    "resources/views/monitoring/show.blade.php",
    "resources/views/monitoring/index.blade.php",
    "resources/views/admin/chat-test.blade.php",
    "resources/views/admin/ai-config.blade.php",
]

BASE = "/home/abarox/Desktop/projectAI/backend"

def fix_tantangan_detail(content):
    # Pattern: 'style=" style="background:var(--rs-surface-N)"border-color:var(--rs-border);"'
    # → 'border-[--rs-border] bg-[--rs-surface-N]'
    # Applies to both surface-1 and surface-3 variants
    
    # outer-div pattern (surface-1)
    content = content.replace(
        "'style=\" style=\"background:var(--rs-surface-1)\"border-color:var(--rs-border);\"'",
        "'border-[--rs-border] bg-[--rs-surface-1]'"
    )
    # input/textarea patterns (surface-3)
    content = content.replace(
        "'style=\" style=\"background:var(--rs-surface-3)\"border-color:var(--rs-border);\"'",
        "'border-[--rs-border] bg-[--rs-surface-3]'"
    )
    # Also fix radio label pattern if present (style= inside non-ternary)
    # 'style="border-color:var(--rs-border);" style="background:var(--rs-surface-3);" hover:...'
    content = re.sub(
        r'style="border-color:var\(--rs-border\);" style="background:var\(--rs-surface-3\);" hover:border-\[var\(--rs-red-400\)\] hover:bg-\[var\(--rs-red-400\)\]/5',
        'border-[--rs-border] bg-[--rs-surface-3] hover:border-[--rs-red-400] hover:bg-[--rs-red-400]/5',
        content
    )
    # Fix font-boldmr-1.5 (space loss artifact)
    content = content.replace('font-boldmr-1.5', 'font-bold mr-1.5')
    # Fix text-xsmb-2 (space loss artifact)
    content = content.replace('text-xsmb-2', 'text-xs mb-2')
    return content

def fix_tantangan(content):
    # Line 71 pattern: '... bg-[var(--rs-red-400)]/20border border-[var(--rs-red-400)]/40' (active)
    #                  : 'style=" style="color:var(--rs-text)"background:var(--rs-surface-2);..." (inactive)
    # Fix active side: '/20border' → '/20 border'
    content = content.replace(
        "bg-[var(--rs-red-400)]/20border border-[var(--rs-red-400)]/40",
        "bg-[--rs-red-400]/20 border border-[--rs-red-400]/40"
    )
    # Fix inactive side of ternary (line 71)
    content = content.replace(
        "'style=\" style=\"color:var(--rs-text)\"background:var(--rs-surface-2);\" style=\"color:var(--rs-text-3);\" hover:text-white'",
        "'bg-[--rs-surface-2] text-[--rs-text-3] hover:text-white'"
    )
    # Line 76: inactive side
    content = content.replace(
        "'style=\"background:var(--rs-surface-2);\" style=\"color:var(--rs-text-3);\" hover:text-white'",
        "'bg-[--rs-surface-2] text-[--rs-text-3] hover:text-white'"
    )
    # Line 150: $sudah false side
    content = content.replace(
        "'style=\"color:var(--rs-text-4);\" group-'",
        "'text-[--rs-text-4] group-hover:text-[--rs-text-2]'"
    )
    return content

def fix_admin_users(content):
    # Line 9: active side 'style="background:var(--rs-surface-2);" text-white'
    content = content.replace(
        "'style=\"background:var(--rs-surface-2);\" text-white'",
        "'bg-[--rs-surface-2] text-white'"
    )
    # Lines 10 & 16: inactive side 'style="color:var(--rs-text-2);" /50'
    content = content.replace(
        "'style=\"color:var(--rs-text-2);\" /50'",
        "'text-[--rs-text-2] opacity-50'"
    )
    return content

def fix_monitoring_show(content):
    # Line 53: false side 'style="color:var(--rs-text-3);"'
    content = content.replace(
        "'style=\"color:var(--rs-text-3);\"'",
        "'text-[--rs-text-3]'"
    )
    # Line 142: true side 'style="color:var(--rs-text-3);"'
    # Already handled by above replacement (same string)
    return content

def fix_monitoring_index(content):
    # Line 126: 'style="color:var(--rs-text-3);"' inside SVG class ternary
    content = content.replace(
        "'style=\"color:var(--rs-text-3);\"'",
        "'text-[--rs-text-3]'"
    )
    return content

def fix_admin_chat_test(content):
    # Line 42: :class with style= inside Alpine binding
    # msg.role === 'user' ? 'style="background:var(--rs-surface-2);"' : 'bg-gradient-to-br '
    content = content.replace(
        "msg.role === 'user' ? 'style=\"background:var(--rs-surface-2);\"' : 'bg-gradient-to-br '",
        "msg.role === 'user' ? 'bg-[--rs-surface-2]' : 'bg-gradient-to-br from-[--rs-surface-2] to-[--rs-surface-3]'"
    )
    # Line 51: complex :class binding
    content = content.replace(
        "msg.role === 'user' ? 'bg-[var(--rs-red-400)]/10 border border-[var(--rs-red-400)]/20 text-white rounded-tr-sm' : 'style=\"background:var(--rs-surface-2);\"/30 style=\"border:1px solid var(--rs-border);\" text-[--rs-text] rounded-tl-sm'",
        "msg.role === 'user' ? 'bg-[--rs-red-400]/10 border border-[--rs-red-400]/20 text-white rounded-tr-sm' : 'bg-[--rs-surface-2] border border-[--rs-border] text-[--rs-text] rounded-tl-sm'"
    )
    return content

def fix_admin_ai_config(content):
    # Line 69: 'class="w-4 h-4 rounded style=" style="background:var(--rs-surface-3)"border-color:var(--rs-border);..." 
    # This is NOT a ternary — it's direct malformed injection into class attr
    # Pattern: class="w-4 h-4 rounded style=" style="background:var(--rs-surface-3)"border-color:var(--rs-border);"
    content = re.sub(
        r'class="w-4 h-4 rounded style=" style="background:var\(--rs-surface-3\)"border-color:var\(--rs-border\);" style="color:var\(--rs-text\);"',
        'class="w-4 h-4 rounded bg-[--rs-surface-3] border border-[--rs-border] text-[--rs-text]"',
        content
    )
    # Line 133: x-bind:class with style= in false side
    # editing ? 'text-[--rs-text-2]' : 'style="color:var(--rs-text-2);"'
    content = content.replace(
        "editing ? 'text-[--rs-text-2]' : 'style=\"color:var(--rs-text-2);\"'",
        "editing ? 'text-[--rs-text-2]' : 'text-[--rs-text-2] opacity-70'"
    )
    return content

FIXERS = {
    "resources/views/edukasi/tantangan-detail.blade.php": fix_tantangan_detail,
    "resources/views/edukasi/tantangan.blade.php": fix_tantangan,
    "resources/views/admin/users/index.blade.php": fix_admin_users,
    "resources/views/monitoring/show.blade.php": fix_monitoring_show,
    "resources/views/monitoring/index.blade.php": fix_monitoring_index,
    "resources/views/admin/chat-test.blade.php": fix_admin_chat_test,
    "resources/views/admin/ai-config.blade.php": fix_admin_ai_config,
}

for rel_path, fixer in FIXERS.items():
    abs_path = os.path.join(BASE, rel_path)
    with open(abs_path, 'r', encoding='utf-8') as f:
        original = f.read()
    fixed = fixer(original)
    if fixed != original:
        with open(abs_path, 'w', encoding='utf-8') as f:
            f.write(fixed)
        print(f"FIXED: {rel_path}")
    else:
        print(f"NO CHANGE: {rel_path}")

print("Done.")

