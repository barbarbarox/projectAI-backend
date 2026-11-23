#!/usr/bin/env python3
"""
RedSim Redesign — Bulk Replace Pass 2
Maps all known old-theme hex colors → CSS token vars
Scope: post-login views only (skips landing, auth, errors, pdf, emails, legal)
"""
import os
import re

BASE = "/home/abarox/Desktop/projectAI/backend/resources/views"

# Files to skip (out-of-scope or PDF export)
SKIP_SUBSTRINGS = [
    "landing.blade.php",
    "welcome.blade.php",
    "auth/",
    "errors/",
    "pdf.blade.php",
    "emails/",
    "legal/",
    "chat-ai.blade.php",
    "chat-widget.blade.php",
]

# Hex → token mappings (order matters: longer/more specific first)
HEX_MAP = [
    # Exact old blues/navies → tokens
    ("#080c18", "var(--rs-canvas)"),
    ("#0a0e1a", "var(--rs-canvas)"),
    ("#0d1526", "var(--rs-canvas)"),
    ("#0f1629", "var(--rs-canvas)"),
    ("#0f172a", "var(--rs-canvas)"),
    ("#0f1a2b", "var(--rs-canvas)"),
    ("#111827", "var(--rs-surface-1)"),
    ("#111218", "var(--rs-surface-1)"),
    ("#161616", "var(--rs-surface-1)"),
    ("#1a1a1a", "var(--rs-surface-1)"),
    ("#1b1212", "var(--rs-red-tint)"),
    ("#1c1c1c", "var(--rs-surface-1)"),
    ("#1d2235", "var(--rs-surface-2)"),
    ("#1e2d4a", "var(--rs-border)"),
    ("#1e293b", "var(--rs-surface-2)"),
    ("#1f2937", "var(--rs-surface-2)"),
    ("#222222", "var(--rs-surface-2)"),
    ("#232323", "var(--rs-surface-2)"),
    ("#242424", "var(--rs-border-subtle)"),
    ("#252525", "var(--rs-border-subtle)"),
    ("#262626", "var(--rs-border-subtle)"),
    ("#2a2a2a", "var(--rs-border-subtle)"),
    ("#2a3a5c", "var(--rs-surface-3)"),
    ("#2d3748", "var(--rs-surface-3)"),
    ("#2e2e2e", "var(--rs-border-subtle)"),
    ("#303030", "var(--rs-border-subtle)"),
    ("#334155", "var(--rs-border-strong)"),
    ("#373f56", "var(--rs-surface-3)"),
    ("#374151", "var(--rs-surface-3)"),
    ("#3a3a3a", "var(--rs-border)"),
    ("#3a1f1f", "var(--rs-red-tint)"),
    ("#404040", "var(--rs-border)"),
    ("#475569", "var(--rs-text-4)"),
    ("#4b5563", "var(--rs-text-4)"),
    # Text colors
    ("#555", "var(--rs-text-4)"),
    ("#555555", "var(--rs-text-4)"),
    ("#5c6478", "var(--rs-text-4)"),
    ("#64748b", "var(--rs-text-4)"),
    ("#666", "var(--rs-text-3)"),
    ("#666666", "var(--rs-text-3)"),
    ("#6b7280", "var(--rs-text-3)"),
    ("#718096", "var(--rs-text-3)"),
    ("#777", "var(--rs-text-3)"),
    ("#888", "var(--rs-text-3)"),
    ("#888888", "var(--rs-text-3)"),
    ("#94a3b8", "var(--rs-text-2)"),
    ("#94a3b9", "var(--rs-text-2)"),
    ("#9ca3af", "var(--rs-text-2)"),
    ("#a0aec0", "var(--rs-text-2)"),
    ("#aaa", "var(--rs-text-2)"),
    ("#b8c2d4", "var(--rs-text-2)"),
    ("#c0cce0", "var(--rs-text-2)"),
    ("#c8d0dc", "var(--rs-text-2)"),
    ("#cbd5e1", "var(--rs-text-2)"),
    ("#d1d5db", "var(--rs-text)"),
    ("#e0e0e0", "var(--rs-text)"),
    ("#e2e8f0", "var(--rs-text)"),
    ("#e5e5e5", "var(--rs-text)"),
    ("#e5e7eb", "var(--rs-text)"),
    ("#f1f5f9", "var(--rs-text)"),
    ("#f3f4f6", "var(--rs-text)"),
    ("#f8fafc", "var(--rs-text)"),
    ("#fff", "var(--rs-text)"),
    ("#ffffff", "var(--rs-text)"),
    # Old cyan/accent
    ("#00d4ff", "var(--rs-red-400)"),
    ("#06b6d4", "var(--rs-red-400)"),
    ("#22d3ee", "var(--rs-red-400)"),
    ("#38bdf8", "var(--rs-red-400)"),
    ("#7dd3fc", "var(--rs-text-2)"),
    ("#0ea5e9", "var(--rs-red-400)"),
    ("#3b82f6", "var(--rs-red-400)"),
    ("#60a5fa", "var(--rs-text-2)"),
    ("#93c5fd", "var(--rs-text-2)"),
    # Old purple
    ("#7c3aed", "var(--rs-red-500)"),
    ("#8b5cf6", "var(--rs-red-500)"),
    ("#a78bfa", "var(--rs-red-400)"),
    # Red brand (keep but normalize)
    ("#ef4444", "var(--rs-red-500)"),
    ("#dc2626", "var(--rs-red-500)"),
    ("#b91c1c", "var(--rs-red-500)"),
    ("#991b1b", "var(--rs-red-500)"),
    # Severity (keep severity colors as-is; don't map them)
    # Success/warning
    ("#10b981", "var(--rs-success)"),
    ("#22c55e", "var(--rs-success)"),
    ("#16a34a", "var(--rs-success)"),
    ("#4ade80", "var(--rs-success)"),
    ("#f59e0b", "var(--rs-warning)"),
    ("#d97706", "var(--rs-warning)"),
    ("#fbbf24", "var(--rs-warning)"),
    ("#f97316", "var(--rs-sev-high)"),
    # misc blacks
    ("#000", "var(--rs-canvas)"),
    ("#000000", "var(--rs-canvas)"),
    ("#0d0d0d", "var(--rs-canvas)"),
    ("#0a0a0a", "var(--rs-canvas)"),
    ("#131313", "var(--rs-canvas)"),
    ("#131d36", "var(--rs-surface-1)"),
    ("#1a1f2e", "var(--rs-surface-1)"),
    ("#1b2335", "var(--rs-surface-2)"),
    ("#141414", "var(--rs-canvas)"),
    ("#150c0c", "var(--rs-red-tint)"),
    ("#180000", "var(--rs-red-tint)"),
    ("#1a0a0a", "var(--rs-red-tint)"),
    ("#200000", "var(--rs-red-tint)"),
    ("#200a0a", "var(--rs-red-tint)"),
]

# Tailwind arbitrary-value class patterns to replace
TAILWIND_PATTERNS = [
    # bg colors
    (r'bg-\[#080c18\]', 'bg-[--rs-canvas]'),
    (r'bg-\[#0a0e1a\]', 'bg-[--rs-canvas]'),
    (r'bg-\[#0d1526\]', 'bg-[--rs-canvas]'),
    (r'bg-\[#0f1629\]', 'bg-[--rs-canvas]'),
    (r'bg-\[#0f172a\]', 'bg-[--rs-canvas]'),
    (r'bg-\[#131d36\]', 'bg-[--rs-surface-1]'),
    (r'bg-\[#1a1f2e\]', 'bg-[--rs-surface-1]'),
    (r'bg-\[#1e293b\]', 'bg-[--rs-surface-2]'),
    (r'bg-\[#1b2335\]', 'bg-[--rs-surface-2]'),
    (r'bg-\[#1f2937\]', 'bg-[--rs-surface-2]'),
    (r'bg-\[#334155\]', 'bg-[--rs-border-strong]'),
    (r'bg-\[#1b1212\]', 'bg-[--rs-red-tint]'),
    (r'bg-\[#150c0c\]', 'bg-[--rs-red-tint]'),
    # text colors
    (r'text-\[#64748b\]', 'text-[--rs-text-4]'),
    (r'text-\[#475569\]', 'text-[--rs-text-4]'),
    (r'text-\[#94a3b8\]', 'text-[--rs-text-2]'),
    (r'text-\[#cbd5e1\]', 'text-[--rs-text]'),
    (r'text-\[#e2e8f0\]', 'text-[--rs-text]'),
    (r'text-\[#e5e5e5\]', 'text-[--rs-text]'),
    (r'text-\[#e0e0e0\]', 'text-[--rs-text]'),
    # border colors
    (r'border-\[#1e2d4a\]', 'border-[--rs-border]'),
    (r'border-\[#1e293b\]', 'border-[--rs-surface-2]'),
    (r'border-\[#334155\]', 'border-[--rs-border-strong]'),
    (r'border-\[#242424\]', 'border-[--rs-border-subtle]'),
    (r'border-\[#2a2a2a\]', 'border-[--rs-border-subtle]'),
    (r'border-\[#2e2e2e\]', 'border-[--rs-border-subtle]'),
    (r'border-\[#3a1f1f\]', 'border-[--rs-red-tint]'),
    (r'border-\[#252525\]', 'border-[--rs-border-subtle]'),
    # Gradient removal: replace gradient backgrounds with surface
    (r'from-\[#080c18\]', 'from-[--rs-canvas]'),
    (r'via-\[#0d1526\]', 'via-[--rs-surface-1]'),
    (r'to-\[#080c18\]', 'to-[--rs-canvas]'),
    (r'from-\[#0f1629\]', 'from-[--rs-canvas]'),
    (r'via-\[#1a1f2e\]', 'via-[--rs-surface-1]'),
    (r'to-\[#0f1629\]', 'to-[--rs-canvas]'),
    # placeholder colors
    (r'placeholder-\[#475569\]', 'placeholder-[--rs-text-4]'),
    (r'placeholder-\[#64748b\]', 'placeholder-[--rs-text-4]'),
    # hover bg
    (r'hover:bg-\[#0f1629\]', 'hover:bg-[--rs-surface-1]'),
    (r'hover:bg-\[#131d36\]', 'hover:bg-[--rs-surface-1]'),
    (r'hover:bg-\[#1f2937\]', 'hover:bg-[--rs-surface-2]'),
    (r'hover:bg-\[#334155\]', 'hover:bg-[--rs-border-strong]'),
]

# Gradient backgrounds to replace with flat surface
GRADIENT_PATTERNS = [
    # blue gradient wash -> canvas
    (
        r'bg-gradient-to-br\s+from-\[--rs-canvas\]\s+via-\[--rs-surface-1\]\s+to-\[--rs-canvas\]',
        'bg-[--rs-surface-1]'
    ),
    (
        r"style=['\"]background:\s*linear-gradient\([^'\"]*#[0-9a-fA-F]{3,6}[^'\"]*\)['\"]",
        None  # will handle specially
    ),
]

def should_skip(filepath):
    for s in SKIP_SUBSTRINGS:
        if s in filepath:
            return True
    return False

def is_in_acceptable_context(line, hex_val):
    """Skip replacements in JS string event handlers and animation keyframes."""
    # onmouseover/onmouseout JS strings
    if re.search(r"onmouse(over|out)=['\"].*" + re.escape(hex_val), line):
        return True
    # CSS animation keyframes (stop-color, etc.)
    if 'stop-color' in line.lower():
        return True
    # SVG animation with --primary etc
    if 'keyframes' in line.lower() and ('@keyframes' in line or 'animation' in line):
        return True
    return False

def process_file(filepath):
    with open(filepath, 'r', encoding='utf-8', errors='replace') as f:
        content = f.read()
    
    original = content
    changes = 0
    
    # 1. Apply Tailwind arbitrary-value class patterns
    for pattern, replacement in TAILWIND_PATTERNS:
        new_content = re.sub(pattern, replacement, content, flags=re.IGNORECASE)
        if new_content != content:
            changes += content.count(pattern.replace(r'\[', '[').replace(r'\]', ']'))
            content = new_content
    
    # 2. Apply hex → token replacements in style="" attributes
    # Process line by line to allow context checking
    lines = content.split('\n')
    new_lines = []
    in_animation_block = False
    animation_depth = 0
    
    for line in lines:
        # Track CSS @keyframes blocks
        if '@keyframes' in line or 'animation' in line.lower() and '{' in line:
            if 'stop-color' in line or 'clip-path' in line:
                in_animation_block = True
        if in_animation_block:
            animation_depth += line.count('{') - line.count('}')
            if animation_depth <= 0:
                in_animation_block = False
                animation_depth = 0
        
        if not in_animation_block:
            for hex_val, token in HEX_MAP:
                # Skip if in JS event handler
                if re.search(r"onmouse(over|out)=['\"].*" + re.escape(hex_val), line, re.IGNORECASE):
                    continue
                # Only replace in style="" and class="" attributes, not JS code blocks
                # Case-insensitive hex match
                pattern = re.escape(hex_val)
                if re.search(pattern, line, re.IGNORECASE):
                    new_line = re.sub(pattern, token, line, flags=re.IGNORECASE)
                    if new_line != line:
                        changes += 1
                        line = new_line
        
        new_lines.append(line)
    
    content = '\n'.join(new_lines)
    
    if content != original:
        with open(filepath, 'w', encoding='utf-8') as f:
            f.write(content)
        return changes
    return 0

def main():
    total_files = 0
    total_changes = 0
    
    for root, dirs, files in os.walk(BASE):
        # Skip hidden dirs
        dirs[:] = [d for d in dirs if not d.startswith('.')]
        
        for filename in files:
            if not filename.endswith('.blade.php'):
                continue
            
            filepath = os.path.join(root, filename)
            rel = os.path.relpath(filepath, BASE)
            
            if should_skip(rel):
                continue
            
            changes = process_file(filepath)
            if changes > 0:
                print(f"  [{changes:3d}] {rel}")
                total_files += 1
                total_changes += changes
    
    print(f"\nDone: {total_files} files, ~{total_changes} replacements")

if __name__ == '__main__':
    main()

