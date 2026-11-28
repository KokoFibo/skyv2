{{-- Chrome footer template: inline styles only, no percent sign (breaks on Windows command lines). --}}
<div style="box-sizing:border-box; width:210mm; height:20mm; padding:0 14mm; background:#d8eaf1; border-top:3px solid #3f8aa8; -webkit-print-color-adjust:exact; print-color-adjust:exact; font-family:Arial, Helvetica, sans-serif; font-size:9px; color:#0f2f40; display:flex; align-items:center; justify-content:space-between;">
    <span style="display:flex; align-items:center;">
        <span style="display:inline-flex; align-items:center; justify-content:center; width:20px; height:20px; border-radius:10px; background:#3f8aa8; margin-right:7px;"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2a15 15 0 0 1 0 20a15 15 0 0 1 0-20"/></svg></span>
        <span style="font-weight:bold;">{{ $company['website'] }}</span>
    </span>
    <span style="display:flex; align-items:center;">
        <span style="display:inline-flex; align-items:center; justify-content:center; width:20px; height:20px; border-radius:10px; background:#25a05a; margin-right:7px;"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a8.4 8.4 0 0 1-12.4 7.4L3 21l2-5.4A8.4 8.4 0 1 1 21 11.5z"/><path d="M9 8.5c0 3.5 3 6.5 6.5 6.5l1-1.5-2-1-1 .8a4 4 0 0 1-2-2l.8-1-1-2z"/></svg></span>
        <span style="font-weight:bold;">{{ $company['phone'] }}</span>
    </span>
    <span style="display:flex; align-items:center;">
        <span style="display:inline-flex; align-items:center; justify-content:center; width:20px; height:20px; border-radius:10px; background:#1b5470; margin-right:7px;"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/></svg></span>
        <span style="font-weight:bold;">{{ $company['email'] }}</span>
    </span>
    <span style="background:#ffffff; color:#1b5470; border-radius:9px; padding:3px 9px; font-weight:bold;"><span class="pageNumber"></span> / <span class="totalPages"></span></span>
</div>
