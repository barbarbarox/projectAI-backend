{{--
    severity-badge.blade.php
    Thin wrapper that delegates to the canonical rs-severity-chip component.
    Usage: <x-severity-badge tingkat="kritis" />
--}}
@props(['tingkat' => 'info'])
<x-rs-severity-chip :severity="$tingkat" />
