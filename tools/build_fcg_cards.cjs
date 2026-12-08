// Rebuild the authored card data and art job list from the approved consultation document.
// Usage:
//   node tools/build_fcg_cards.cjs <Vol.1 doc> <ref-dir> [Vol.2 doc] [Vol.3 doc] [Vol.4 doc] [Vol.5 doc]
//   node tools/build_fcg_cards.cjs --append-vol4 <Vol.4 doc> <ref-dir>
//   node tools/build_fcg_cards.cjs --append-vol5 <Vol.5 doc> <ref-dir>
const fs = require('fs');
const path = require('path');
const modeFlag = process.argv[2];
const appendVol4 = modeFlag === '--append-vol4';
const appendVol5 = modeFlag === '--append-vol5';
const appendMode = appendVol4 || appendVol5;
const refRoot = appendMode ? process.argv[4] : process.argv[3];
const sourceFiles = appendMode ? [process.argv[3]] : [process.argv[2], process.argv[4], process.argv[5], process.argv[6], process.argv[7]].filter(Boolean);
const source = sourceFiles.map(file=>fs.readFileSync(file, 'utf8')).join('\n');
const root = path.resolve(__dirname, '..');
const cardsPhpPath = path.join(root, 'gamedata/ruleset/FCG/cards.php');
const readExistingCards = () => {
  if (!fs.existsSync(cardsPhpPath)) return [];
  const raw = fs.readFileSync(cardsPhpPath, 'utf8');
  const m = raw.match(/<<<'FCG_CARDS'\r?\n([\s\S]*?)\r?\nFCG_CARDS/);
  return m ? JSON.parse(m[1]) : [];
};
const clean = s => s.replace(/<br\s*\/?\s*>/gi, '\n').replace(/[`*]/g, '').trim();
const cleanPromptBody = s => clean(s).replace(/\s*anime digital illustration,\s*no text\.?$/i, '').trim();
const variant = (s, up, mechanics = false) => {
  s = mechanics ? s.replace(/<br\s*\/?\s*>/gi, '\n').replace(/`|\*\*/g, '').trim() : clean(s);
  const m = s.match(/Base:\s*([\s\S]*?)\s*Upg:\s*([\s\S]*)/);
  return m ? m[up ? 2 : 1].trim() : s;
};
const color = {'⚪':'W','🔴':'R','🟡':'Y','🟢':'G','🔵':'B'};
const cards = [], jobs = [];
for (const line of source.split(/\r?\n/)) {
  if (!/^\| \*\*#\d+/.test(line)) continue;
  const c = line.split('|').slice(1,-1).map(x=>x.trim());
  const pair = Number(c[0].match(/#(\d+)/)[1]);
  const names = clean(c[3]).split('➔').map(x=>x.trim());
  const flavors = clean(c[6]).split(/\n?•\s*/).filter(Boolean).map(x=>x.replace(/〔[^〕]*〕/g,'').trim());
  const prompts = c[7].match(/\*\*Base\*\*:\s*([\s\S]*?)<br>\*\*Upg\*\*:\s*([\s\S]*)/);
  if (!prompts) throw new Error('No art prompt for pair '+pair);
  const ref = c[7].split('**Base**:')[0];
  const refs = [...ref.matchAll(/`([^`]+)`/g)].map(x=>path.resolve(refRoot,x[1]));
  for (const file of refs) if (!fs.existsSync(file)) throw new Error('Missing reference '+file);
  for(let up=0;up<2;up++) {
    const id = (pair-1)*2+up, costs=clean(c[4]).match(/(\d+)E/g);
    const stats=variant(c[4],up).match(/(\d+)\/(\d+)\/(\d+)/);
    const card={id,pair,name:names[up],color:color[c[1]],type:c[2].includes('Monster')?'monster':'spell',rare:c[2].includes('Rare'),upgraded:!!up,cost:Number(costs[Math.min(up,costs.length-1)].replace('E','')),atk:stats?+stats[1]:0,def:stats?+stats[2]:0,hp:stats?+stats[3]:0,ops:variant(c[5],up,true),flavor:flavors[up]||flavors[0],unlimited:pair<=12,art:'img/fcg/cards/'+String(id).padStart(3,'0')+'.png'};
    card.series=pair<=75?'vol1':pair<=115?'vol2':pair<=155?'vol3':pair<=195?'vol4':'vol5';
    card.ops=card.ops.split(/\n【|\n💘/)[0].trim();
    cards.push(card);
    const jobRefs = pair>=156 && up===0 ? [] : refs;
    const suffix = pair>=156
      ? ' anime digital illustration, cel-shaded with atmospheric lighting, clean composition, card game illustration art, NO text, NO numbers, NO letters, NO nameplates, NO card border, NO UI frame, NO watermark.'
      : ' anime digital illustration, cel-shaded with atmospheric lighting, clean composition, card game illustration art, NO text, NO numbers, NO card border, NO UI frame, NO watermark.';
    jobs.push({id,name:card.name,path:card.art,refs:jobRefs,prompt:cleanPromptBody(prompts[up+1])+suffix});
  }
}
const expected=appendMode?80:(process.argv[7]?470:process.argv[6]?390:process.argv[5]?310:process.argv[4]?230:150);
if(cards.length!==expected || new Set(cards.map(c=>c.id)).size!==expected) throw new Error('Expected all '+expected+' distinct cards, got '+cards.length);
// Keep any manually rebalanced Vol.1-3 cards (and Vol.4 when appending Vol.5) already in cards.php rather than overwriting from older design docs.
const existing = readExistingCards();
let finalCards = cards;
if (appendVol5) {
  const baseCards = existing.filter(c=>c.id<390);
  if (baseCards.length!==390) throw new Error('Expected 390 existing cards before appending Vol.5, got '+baseCards.length);
  finalCards = [...baseCards, ...cards].sort((a,b)=>a.id-b.id);
} else if (appendVol4) {
  const baseCards = existing.filter(c=>c.id<310);
  if (baseCards.length!==310) throw new Error('Expected 310 existing base cards before appending Vol.4');
  finalCards = [...baseCards, ...cards].sort((a,b)=>a.id-b.id);
} else if (process.argv[6] && existing.length>=310) {
  const baseById = new Map(existing.filter(c=>c.id<310).map(c=>[c.id,c]));
  finalCards = cards.map(c=>baseById.get(c.id)||c);
}
// The document explicitly permits cross-color adjustments to obtain 15 pairs per color.
// Preserve every name, effect and original art prompt; record these choices in the change note.
const counts=list=>Object.fromEntries(Object.keys(color).map(k=>[color[k],list.filter(c=>c.color===color[k]).length]));
console.log('Authored color counts',counts(cards));
const targets={40:'R',36:'R',54:'G',31:'R',56:'G',68:'G',70:'R',71:'G',75:'R'};
for(const c of finalCards) if(targets[c.pair]) c.color=targets[c.pair];
fs.mkdirSync(path.join(root,'gamedata/ruleset/FCG'),{recursive:true});
fs.mkdirSync(path.join(root,'img/fcg/cards'),{recursive:true});
fs.mkdirSync(path.join(root,'doc/fcg'),{recursive:true});
fs.writeFileSync(cardsPhpPath,"<?php\nif(!defined('IN_GAME')) exit('Access Denied');\nreturn json_decode(<<<'FCG_CARDS'\n"+JSON.stringify(finalCards,null,2)+"\nFCG_CARDS\n, true);\n");
for(const series of ['vol1','vol2','vol3','vol4','vol5']) {
  const list=jobs.filter(j=>series==='vol1'?j.id<150:series==='vol2'?j.id>=150&&j.id<230:series==='vol3'?j.id>=230&&j.id<310:series==='vol4'?j.id>=310&&j.id<390:j.id>=390);
  if(list.length) fs.writeFileSync(path.join(root,'doc/fcg/'+(series==='vol1'?'':series+'-')+'art-jobs.json'),JSON.stringify(list,null,2)+'\n');
}
const styleRef = path.join(root, 'img/fcg/fireseeds/01.png');
const portraits = source.split(/\r?\n/).filter(line=>/^\| \d{2} \|/.test(line)).map(line=>{
  const c=line.split('|').slice(1,-1).map(x=>x.trim()), id=Number(c[0]);
  const charRefs=[...c[3].matchAll(/`([^`]+)`/g)].map(x=>path.resolve(refRoot,x[1]));
  const refs = id>=22 ? [styleRef, ...charRefs] : charRefs;
  for (const file of refs) if (!fs.existsSync(file)) throw new Error('Missing portrait reference '+file);
  return {id,name:clean(c[1]),path:'img/fcg/fireseeds/'+String(id).padStart(2,'0')+'.png',refs,
    prompt:clean(c[4]).replace('"WARNING" paper slips','warning-symbol paper slips')+' Single full-body small chibi Fireseed portrait, square composition, dark virtual background. First reference is the small Fireseed body and art style; second reference supplies the character hair, eyes, ear/eye details and identity adapted into the new outfit, not adult proportions. No readable text, letters, numbers, border, UI or watermark.'};
});
const expectedPortraits = appendMode?4:(process.argv[7]?28:process.argv[6]?24:process.argv[5]?20:process.argv[4]?16:12);
if(portraits.length!==expectedPortraits) throw new Error('Unexpected Fireseed portrait count: '+portraits.length);
fs.mkdirSync(path.join(root,'img/fcg/fireseeds'),{recursive:true});
for(const series of ['vol1','vol2','vol3','vol4','vol5']) {
  const list=portraits.filter(j=>series==='vol1'?j.id<=12:series==='vol2'?j.id>12&&j.id<=16:series==='vol3'?j.id>=18&&j.id<=21:series==='vol4'?j.id>=22&&j.id<=25:j.id>=26);
  if(list.length) fs.writeFileSync(path.join(root,'doc/fcg/'+(series==='vol1'?'':series+'-')+'portrait-jobs.json'),JSON.stringify(list,null,2)+'\n');
}
console.log('Cards',finalCards.length,'Rare',finalCards.filter(c=>c.rare).length,'Colors',counts(finalCards));
