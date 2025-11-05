document.addEventListener('DOMContentLoaded',()=>{
  const q=document.getElementById('q'); const rows=[...document.querySelectorAll('#books tbody tr')];
  if(!q) return; q.addEventListener('input',()=>{
    const v=q.value.toLowerCase();
    rows.forEach(tr=>{ const t=tr.innerText.toLowerCase(); tr.style.display=t.includes(v)?'':'none'; });
  });
});
