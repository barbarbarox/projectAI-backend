#!/usr/bin/env python3
"""
RedSim Redesign — Bulk Replace Pass 3
Specifically targets <style> block hex colors and remaining inline patterns
Handles: profile/ai-config, red-team-lab, insiden, simulasi/show
"""
import os, re, glob

BASE = "/home/abarox/Desktop/projectAI/backend/resources/views"

SKIP_SUBSTRINGS = [
    "landing.blade.php", "welcome.blade.php",
    "auth/", "errors/", "pdf.blade.php", "emails/",
    "legal/", "chat-ai.blade.php", "chat-widget.blade.php",
]

# Extended hex map focusing on custom palettes found in ai-config and other files
HEX_MAP_EXT = [
    # ai-config custom palette (warm dark reds)
    ("#191316", "var(--rs-surface-1)"),
    ("#151316", "var(--rs-surface-1)"),
    ("#100e11", "var(--rs-canvas)"),
    ("#201b1f", "var(--rs-surface-2)"),
    ("#221b20", "var(--rs-surface-2)"),
    ("#261d23", "var(--rs-surface-2)"),
    ("#2b1a20", "var(--rs-surface-2)"),
    ("#2d2229", "var(--rs-surface-2)"),
    ("#332027", "var(--rs-red-tint)"),
    ("#342029", "var(--rs-red-tint)"),
    ("#3a2530", "var(--rs-red-tint)"),
    ("#3d2933", "var(--rs-border)"),
    ("#412b35", "var(--rs-border)"),
    ("#44353e", "var(--rs-border)"),
    ("#47252d", "var(--rs-border)"),
    ("#513440", "var(--rs-border)"),
    ("#59313f", "var(--rs-border-strong)"),
    ("#30292e", "var(--rs-border-subtle)"),
    ("#3a2f37", "var(--rs-border)"),
    ("#3a1f1f", "var(--rs-red-tint)"),
    # text colors in ai-config
    ("#f5f3f4", "var(--rs-text)"),
    ("#f0b8c4", "var(--rs-red-300)"),
    ("#ffabb2", "var(--rs-red-300)"),
    ("#dab5c4", "var(--rs-text-2)"),
    ("#d0b5c0", "var(--rs-text-2)"),
    ("#c3a1ae", "var(--rs-text-3)"),
    ("#91868d", "var(--rs-text-3)"),
    # red brand in ai-config (keep but normalize)
    ("#f04452", "var(--rs-red-500)"),
    ("#e33445", "var(--rs-red-500)"),
    ("#c0202f", "var(--rs-red-500)"),
    ("#a24758", "var(--rs-red-400)"),
    ("#f3a4b3", "var(--rs-red-300)"),
    # simulasi/show - terminal colors (keep intentional terminal greens/blues)
    ("#161b22", "var(--rs-surface-1)"),
    ("#1c2333", "var(--rs-surface-2)"),
    ("#0d1117", "var(--rs-canvas)"),
    ("#10131a", "var(--rs-surface-1)"),
    ("#3b3b3b", "var(--rs-surface-3)"),
    # neutral greys in simulasi
    ("#353535", "var(--rs-surface-3)"),
    ("#515151", "var(--rs-border-strong)"),
    ("#1e1e1e", "var(--rs-surface-1)"),
    ("#252526", "var(--rs-surface-2)"),
    ("#2d2d2d", "var(--rs-surface-2)"),
    ("#3c3c3c", "var(--rs-border)"),
    ("#333", "var(--rs-border)"),
    ("#333333", "var(--rs-border)"),
    ("#999", "var(--rs-text-3)"),
    ("#ccc", "var(--rs-text-2)"),
    ("#858585", "var(--rs-text-3)"),
    # insiden/index
    ("#0a0a0f", "var(--rs-canvas)"),
    ("#0d0f1a", "var(--rs-canvas)"),
    ("#1a1f35", "var(--rs-surface-1)"),
    ("#2a2f4a", "var(--rs-surface-2)"),
    ("#3a4060", "var(--rs-surface-3)"),
    ("#121828", "var(--rs-canvas)"),
    ("#1d2641", "var(--rs-surface-1)"),
    ("#243049", "var(--rs-surface-2)"),
    ("#0d1020", "var(--rs-canvas)"),
    ("#111526", "var(--rs-surface-1)"),
    # red-team-lab
    ("#111111", "var(--rs-canvas)"),
    ("#1a1a1a", "var(--rs-surface-1)"),
    ("#0d0d0d", "var(--rs-canvas)"),
    ("#1a1218", "var(--rs-surface-1)"),
    ("#2a1a2a", "var(--rs-border)"),
    ("#1e1e1e", "var(--rs-surface-1)"),
    # feature-help-modal remaining
    ("#161616", "var(--rs-surface-1)"),
    ("#2a2a2a", "var(--rs-border-subtle)"),
    ("#242424", "var(--rs-border-subtle)"),
    ("#1c1c1c", "var(--rs-surface-1)"),
    ("#2e2e2e", "var(--rs-border-subtle)"),
    ("#3a3a3a", "var(--rs-border)"),
    # profile/edit misc
    ("#1b1f2e", "var(--rs-surface-1)"),
    ("#232a3f", "var(--rs-surface-2)"),
    ("#2d3655", "var(--rs-surface-3)"),
    ("#374169", "var(--rs-surface-3)"),
    ("#4a5880", "var(--rs-border-strong)"),
    # leaderboard
    ("#ffd700", "var(--rs-warning)"),
    ("#c0c0c0", "var(--rs-text-2)"),
    ("#cd7f32", "var(--rs-sev-medium)"),
    # admin/wa-settings
    ("#25d366", "var(--rs-success)"),
    # misc
    ("#4a4a4a", "var(--rs-border)"),
    ("#5a5a5a", "var(--rs-border-strong)"),
    ("#6a6a6a", "var(--rs-text-4)"),
    ("#7a7a7a", "var(--rs-text-3)"),
    ("#8a8a8a", "var(--rs-text-3)"),
    ("#9a9a9a", "var(--rs-text-2)"),
    ("#aaaaaa", "var(--rs-text-2)"),
    ("#aaa", "var(--rs-text-2)"),
    ("#bbb", "var(--rs-text)"),
    ("#dddddd", "var(--rs-text)"),
    ("#ddd", "var(--rs-text)"),
    ("#eeeeee", "var(--rs-text)"),
    ("#eee", "var(--rs-text)"),
    ("#f0f0f0", "var(--rs-text)"),
    ("#fcfcfc", "var(--rs-text)"),
]

# Gradient cleanup patterns
GRADIENT_CLEANUPS = [
    # Remove gradient wash - replace with surface token
    (r"bg-gradient-to-(?:br|r|b|l|tr|tl|bl|rb)\s+from-\[--rs-canvas\]\s+via-\[--rs-surface-1\]\s+to-\[--rs-canvas\]",
     "bg-[--rs-surface-1]"),
    # Clean up gradient style attrs with old hex 
    (r"linear-gradient\(to right,\s*var\(--rs-text\)\s+1px", "linear-gradient(to right, var(--rs-border-subtle) 1px"),
    (r"linear-gradient\(to bottom,\s*var\(--rs-text\)\s+1px", "linear-gradient(to bottom, var(--rs-border-subtle) 1px"),
]

def should_skip(filepath):
    for s in SKIP_SUBSTRINGS:
        if s in filepath:
            return True
    return False

def is_terminal_simulation_line(line):
    """Skip terminal simulator intentional colors."""
    terminal_classes = ['.term-command', '.term-error', '.term-warning', '.tab.active',
                       '.sim-terminal', '.yellow', '.blue', '.green', '.purple', '.red',
                       '.vscode-card', '.window-title', '.editor', '.scannerThing',
                       '.scannerOrigin', '.eyeChamber', '.eye']
    for cls in terminal_classes:
        if cls in line:
            return True
    return False

def process_file(filepath):
    with open(filepath, 'r', encoding='utf-8', errors='replace') as f:
        content = f.read()
    original = content
    
    # Apply gradient cleanups first
    for pattern, replacement in GRADIENT_CLEANUPS:
        content = re.sub(pattern, replacement, content, flags=re.IGNORECASE)
    
    # Process line by line
    lines = content.split('\n')
    new_lines = []
    
    for line in lines:
        # Skip terminal simulation intentional color lines
        if is_terminal_simulation_line(line):
            new_lines.append(line)
            continue
        
        # Skip onmouseover/onmouseout JS event strings (can't use CSS vars)
        # But still try to replace colors NOT in JS event strings
        
        for hex_val, token in HEX_MAP_EXT:
            # Don't replace if inside onmouseover/onmouseout quoted string
            if re.search(r"onmouse(over|out)=['\"][^'\"]*" + re.escape(hex_val), line, re.IGNORECASE):
                continue
            if re.search(re.escape(hex_val), line, re.IGNORECASE):
                line = re.sub(re.escape(hex_val), token, line, flags=re.IGNORECASE)
        
        new_lines.append(line)
    
    content = '\n'.join(new_lines)
    
    if content != original:
        with open(filepath, 'w', encoding='utf-8') as f:
            f.write(content)
        # Count changes
        orig_count = len(re.findall('#[0-9a-fA-F]{3,6}', original))
        new_count = len(re.findall('#[0-9a-fA-F]{3,6}', content))
        return orig_count - new_count
    return 0

def main():
    total_files = 0
    total_changes = 0
    
    for root, dirs, files in os.walk(BASE):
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

