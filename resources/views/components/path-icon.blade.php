@if($type === 'placement')
<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5h16v11H4zM8 20h8M12 16v4"/></svg>
@elseif($type === 'match')
<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="8" cy="8" r="3"/><circle cx="17" cy="9" r="2.5"/><path d="M3 19c.6-3.2 2.3-5 5-5s4.4 1.8 5 5M14 15c2.7-.7 5.5.5 6.5 3"/></svg>
@elseif($type === 'custom')
<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m4 18 9-9 2 2-9 9H4zM14 6l2-2 4 4-2 2M14 17h6M17 14v6"/></svg>
@else
<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5h16v14H4zM8 3v4M16 3v4M4 10h16M8 14h3M13 14h3"/></svg>
@endif

