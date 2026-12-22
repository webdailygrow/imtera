// Shared by the Telegram form and the CRM editor.
const skillLevels=['Начальный','Начальный +','Средний −','Средний','Средний +','Продвинутый','Продвинутый +']
function parseLevels(value){
 return String(value||'').split(',').map(x=>x.trim().replace(/^Средний\s*[-–−]$/,'Средний −')).filter(x=>x&&x.toLowerCase()!=='любой')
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

// Both editors store the CRM trainer name, including its original spelling.
const kidsTitle='Тренировка для детей 8-14 лет'
function trainingDefaults(title,cap,levels,coach,start,end,initialKids){
 let previous=null,wasKids=initialKids
 return (kids,training)=>{
  const defaults=['Пляжный волейбол','Тренировка',kidsTitle]
  if(!title.value.trim()||defaults.includes(title.value.trim()))title.value=defaults[kids?2:training?1:0]
  if(kids===wasKids)return
  wasKids=kids
  if(kids){
   previous={cap:cap.value,levels:levels.dataset.value,coach:coach.value,start:start.value,end:end.value}
   start.value='17:30'
   end.value='19:00'
   cap.value=Math.max(+cap.min||1,8)
   mountLevels(levels,'Начальный, Начальный +')
   const match=[...coach.options].find(o=>/^Just Grigor[iy]$/i.test(o.value.trim()))
   if(match)coach.value=match.value
  }else if(previous){
   start.value=previous.start
   end.value=previous.end
   cap.value=previous.cap
   mountLevels(levels,previous.levels)
   coach.value=previous.coach
  }
 }
}
