// Shared by the Telegram form and the CRM editor.
const skillLevels=['Начальный','Начальный +','Средний','Средний +','Продвинутый','Продвинутый +']
function parseLevels(value){
 return String(value||'').split(',').map(x=>x.trim()).filter(x=>x&&x.toLowerCase()!=='любой')
}
function mountLevels(root,value){
 const chosen=new Set(parseLevels(value))
 const details=document.createElement('details'),summary=document.createElement('summary')
 const caption=document.createElement('div')
 caption.textContent='Уровни игроков'
 root.replaceChildren(caption,details)
 details.append(summary)
 const boxes=[]
 function update(){
  root.dataset.value=[...chosen].join(', ')||'Любой'
  summary.textContent=root.dataset.value
  for(const box of boxes)box.checked=box.value?chosen.has(box.value):!chosen.size
 }
 for(const item of new Set(['',...skillLevels,...chosen])){
  const label=document.createElement('label'),box=document.createElement('input')
  box.type='checkbox';box.value=item
  box.onchange=()=>{
   if(!item)chosen.clear()
   else if(box.checked)chosen.add(item)
   else chosen.delete(item)
   update()
  }
  label.append(box,item||'Любой')
  boxes.push(box)
  details.append(label)
 }
 update()
}
