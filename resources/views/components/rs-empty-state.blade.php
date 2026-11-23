@props(['icon' => null, 'title' => 'Belum ada data', 'description' => '', 'actionLabel' => null, 'actionUrl' => null])
<div style="display:flex;flex-direction:column;align-items:center;justify-content:center;padding:48px 24px;text-align:center;gap:12px;">
    @if($icon)
    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="var(--rs-text-3)" stroke-width="1.5">{{ $icon }}</svg>
    @endif
    <p style="font-size:14px;font-weight:500;color:var(--rs-text);">{{ $title }}</p>
    @if($description)
    <p style="font-size:13px;color:var(--rs-text-2);max-width:360px;">{{ $description }}</p>
    @endif
    @if($actionLabel && $actionUrl)
    <a href="{{ $actionUrl }}" style="display:inline-flex;align-items:center;gap:6px;padding:8px 16px;border-radius:var(--rs-r-sm);background:var(--rs-red-500);color:var(--rs-text);font-size:13px;font-weight:500;text-decoration:none;margin-top:4px;">{{ $actionLabel }}</a>
    @endif
    {{ $slot }}
</div>
