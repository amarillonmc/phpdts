<?php
if (!defined('IN_GAME')) exit('Access Denied');

function elevator_intrusion_names() {
    return array('echo'=>'钻探层回响','watcher'=>'缝隙中的窥视者','rule'=>'电梯规则自我执行','fans'=>'阁楼粉丝入侵',
        'fragment'=>'幻境碎片入侵','overflow'=>'幻境底层溢出','passenger'=>'乘客残影');
}
function elevator_intrusion_arbiter(&$e,&$players,$at,$force='') {
    if ($e['event'] || $e['floor']===-8 || $e['state']==='ended') return false;
    if (!$force && ($e['stops']-$e['last_event_stop']<2 || $at-$e['last_event_time']<60)) return false;
    $ids=array(); $curse=false;
    foreach ($players as $id=>$p) if (elevator_active($p) && $p['clbpara']['elevator']['in']) {
        $ids[]=$id;
        foreach (array('wepsk','arbsk','arhsk','arask','arfsk','artsk','itmsk1','itmsk2','itmsk3','itmsk4','itmsk5','itmsk6') as $k) if (strpos($p[$k]??'','V')!==false) $curse=true;
    }
    $attention=$e['attention']+(int)floor(($at-($e['attention_since']??$e['start_time']))/30)+($curse?3:0)+(count($ids)>3?2:0);
    if (!$force && mt_rand(1,100)>($attention>=6?75:8+$attention*6)) return false;
    $types=$ids?array_keys(elevator_intrusion_names()):array('overflow','passenger');
    if ($e['floor']>0 && $ids) $types=array_merge($types,array('fans','fans'));
    $type=$force?:rr_pick($types);
    if (!isset(elevator_intrusion_names()[$type])) return false;
    $e['event']=array('id'=>bin2hex(random_bytes(8)),'type'=>$type,'stage'=>'announce','deadline'=>$at+elevator_config('announce'),
        'participants'=>array_fill_keys($ids,''),'actions'=>0,'npcs'=>array(),'next_action'=>array(),'result'=>null);
    $e['state']='hold'; $e['door']='closed'; $e['attention']=0; $e['attention_since']=$at;
    foreach ($players as &$p) if (!empty($p['clbpara']['elevator']['trade'])) elevator_trade_cancel($p);
    unset($p);
    elevator_notice($e,'广播：'.elevator_intrusion_names()[$type].'。车门锁定，20秒后异象将进入车厢。',$at);
    return true;
}
function elevator_intrusion_reward(&$p,$e,$kind='supply') {
    if ($kind==='relic') elevator_give($p,elevator_relic($e['floor'],$e['round']));
    else {
        $pool=array();
        if (is_array($kind)) foreach (elevator_catalog() as $id=>$spec) { if (!$spec['unique'] && in_array($spec['pool'],$kind,true)) $pool[]=elevator_item($id,$e['round']); }
        else $pool=elevator_reward_pool($e['floor'],$e);
        elevator_give($p,rr_pick($pool));
    }
}
function elevator_intrusion_finish(&$e,&$players,$at,$won=true) {
    global $db,$tablepre;
    $event=$e['event']; if (!$event) return;
    $battle=!empty($event['npcs']);
    if ($battle) {
        foreach ($event['npcs'] as $id) $db->query("DELETE FROM {$tablepre}players WHERE pid=".(int)$id." AND type=97");
        foreach ($players as &$p) if (elevator_active($p) && isset($event['participants'][$p['pid']])) {
            $p['action']=''; $p['bid']=0;
            if ($won) {
                $loot=array(); foreach (elevator_catalog() as $key=>$spec) if ($spec['pool']===8 && !$spec['unique']) $loot[]=$key;
                for ($i=0,$n=mt_rand(1,2);$i<$n;$i++) elevator_give($p,elevator_item(rr_pick($loot),$e['round']));
                $p['clbpara']['elevator']['buff_until']=$at+30;
            } else {
                $p['hp']=max(1,$p['hp']-(int)ceil($p['mhp']*.3));
                elevator_personal($p,'回响撞开了车门。你失去三成生命，但可以离开。');
            }
        }
        unset($p);
        $e['last_event_stop']=$e['stops']; $e['last_event_time']=$at;
    }
    $e['event']=null;
    elevator_notice($e,$won?'广播恢复正常。车门重新打开。':'异象散去，车门强制打开。',$at);
    elevator_open($e,$players,$at);
}
function elevator_intrusion_spawn(&$e,$at,$count) {
    for ($i=0;$i<$count;$i++) {
        $npc=rr_generate_npc(max(1,elevator_rank($e['floor'])-1),$e['floor']<0?25:0,0,10);
        $npc['type']=97; $npc['name']=($e['event']['type']==='rule'?'规则执行者':'钻探回响').'·'.($i+1);
        $npc['pls']=9000; $npc['pgroup']=250; $npc['clbpara']['elevator_npc']['event']=$e['event']['id'];
        // 战斗奖励由事件结算统一发放，尸体不留下第二份奖励。
        for ($s=1;$s<=6;$s++) elevator_set_slot($npc,$s);
        $e['event']['npcs'][]=elevator_insert_npc($npc,$at);
    }
}
function elevator_intrusion_tick(&$e,&$players,$at) {
    $v=&$e['event']; if (!$v) return;
    if ($v['stage']==='announce') {
        $v['stage']='resolve'; $v['deadline']=$at+30;
        if ($v['type']==='echo') { elevator_intrusion_spawn($e,$at,mt_rand(2,3)); $v['deadline']=$at+elevator_config('event_limit'); return; }
        if ($v['type']==='rule') {
            $paid=false;
            foreach ($v['participants'] as $id=>$choice) {
                if (!isset($players[$id]) || !elevator_active($players[$id])) continue;
                if ($choice==='volunteer') {
                    elevator_entrance($players[$id],$e['floor'],$at,false);
                    $players[$id]['clbpara']['elevator']['no_protection_until']=$at+60;
                    elevator_personal($players[$id],'你自愿留下。本层60秒内候梯保护失效。'); $paid=true; break;
                }
                if ($choice==='offer') for ($s=0;$s<=6;$s++) {
                    $item=elevator_slot($players[$id],$s); $key=$item['itmpara']['elevator_item']??0; $catalog=elevator_catalog();
                    if ($key && !empty($catalog[$key]['unique']) && !empty($item['itms'])) {
                        elevator_consume($players[$id],$s);
                        elevator_personal($players[$id],'你献出了身上的孤品「'.$item['itm'].'」。广播沉默片刻，收回了执行令。');
                        $paid=true; break 2;
                    }
                }
            }
            if ($paid) { elevator_intrusion_finish($e,$players,$at,true); return; }
            foreach ($v['participants'] as $id=>$choice) if (isset($players[$id]) && elevator_active($players[$id])) {
                elevator_personal($players[$id],'无人满足条例的索取，沉重的脚步声踏入了车厢。');
            }
            elevator_intrusion_spawn($e,$at,1); $e['event']['deadline']=$at+elevator_config('event_limit'); return;
        }
        if ($v['type']==='passenger') {
            $hint=elevator_next_hint($e);
            foreach ($v['participants'] as $id=>$choice) if (isset($players[$id])) elevator_personal($players[$id],'残影说：'.$hint);
        }
        return;
    }
    if ($v['npcs']) { elevator_intrusion_finish($e,$players,$at,false); return; }
    $success=true;
    foreach ($v['participants'] as $id=>$choice) {
        if (!isset($players[$id]) || !elevator_active($players[$id])) continue;
        $p=&$players[$id]; $s=&$p['clbpara']['elevator'];
        if ($v['type']==='watcher') {
            if ($choice==='look') {
                if (mt_rand(1,100)<=30) elevator_personal($p,'你迎着门缝后的视线望去，窥见了下一站的轮廓：'.elevator_next_hint($e));
                else elevator_personal($p,'你与缝隙后的眼睛短暂对视；对方眨了眨眼退回暗处，没有留下画面。');
            } elseif ($choice==='touch') {
                $s['blind_until']=$at+30;
                if (mt_rand(1,100)<=10) { elevator_intrusion_reward($p,$e); elevator_personal($p,'指尖触到了门缝外冰凉的轮廓——视野蒙上一层灰雾（30秒内命中下降），掌心却多了一件遗落物。'); }
                else elevator_personal($p,'门缝后的寒意刺痛了指尖，视线顿时模糊了（30秒内命中下降）。');
            } elseif ($choice==='away') {
                elevator_personal($p,'你移开视线不再与门缝对视。那道窥探的目光停留片刻，悄然隐去了。');
            } else {
                elevator_personal($p,'你屏息站在原地，直到门缝后的视线自行退去。');
            }
        } elseif ($v['type']==='fans') {
            if ($choice==='pose') {
                elevator_intrusion_reward($p,$e); $s['buff_until']=$at+30;
                elevator_personal($p,'你顺着虚空中的喝彩摆出谢幕般的姿态。欢呼声化作30秒鼓舞与一件投来的纪念物。');
            } else {
                $e['slow_buttons']=2;
                elevator_personal($p,'你婉拒了这场没有观众席的喝彩。喧哗散去时，楼层按钮蒙上了一层迟滞的余音。');
            }
        } elseif ($v['type']==='fragment') {
            if ($v['actions']>=max(3,count($v['participants'])*2)) {
                for ($i=0,$n=mt_rand(1,2);$i<$n;$i++) elevator_intrusion_reward($p,$e,array(5,6));
                elevator_personal($p,'凝结的幻境碎片应声剥落，散作几件尚带微光的夹层遗物。');
            } else {
                $s['stun_until']=$at+5; $success=false;
                elevator_personal($p,'碎片在车厢中央骤然崩裂，震耳的嗡鸣令你陷入短暂眩晕。');
            }
        } elseif ($v['type']==='overflow') {
            if ($choice==='take' || $choice==='expel') {
                elevator_intrusion_reward($p,$e,array(8));
                if ($choice==='expel' && mt_rand(1,100)<=40) {
                    elevator_intrusion_reward($p,$e,array(8));
                    elevator_personal($p,'你将溢出的银色潮水逼回车门缝隙，退潮的波纹里额外留下了一件底层器物。');
                } else {
                    elevator_personal($p,$choice==='expel'?'你将漫入车厢的银色潮水驱逐出去，拾起了潮痕里留下的残留物。':'你弯腰从漫过脚背的银色潮水里捞起一件沉甸甸的残留物。');
                }
            } else {
                $e['pollution']=6;
                elevator_personal($p,'你退向厢壁等待银色潮水自行退却。漫出的残渣渗进了导轨，下一段行程将变得迟缓。');
            }
        } elseif ($v['type']==='passenger') {
            elevator_personal($p,$choice==='listen'?'那道没有重量的乘客见你驻足倾听，轻轻颔首后随到站的灯光一同淡去。':'无名乘客的残影在门边停留片刻，无声地消散了。');
        }
        unset($p,$s);
    }
    if (!$v['participants'] && $v['type']==='overflow') $e['pollution']=6;
    elevator_intrusion_finish($e,$players,$at,$success);
}
function elevator_intrusion_choice(&$e,&$p,$choice,$id,$at) {
    $v=&$e['event']; $pid=$p['pid'];
    if (!$v || $v['id']!==$id || !isset($v['participants'][$pid]) || !$p['clbpara']['elevator']['in']) throw new RuntimeException('这场异象已经散去，或你不在车厢中。');
    $allowed=array('echo'=>array(),'watcher'=>array('look','away','touch'),'rule'=>array('volunteer','offer','refuse'),
        'fans'=>array('pose','refuse'),'fragment'=>array('hit'),'overflow'=>array('take','expel','ignore'),'passenger'=>array('listen'));
    if (!in_array($choice,$allowed[$v['type']],true)) throw new RuntimeException('请选择广播中给出的回应。');
    if ($choice==='hit') {
        if ($v['stage']!=='resolve') throw new RuntimeException('异象尚未进入车厢。');
        if (($v['next_action'][$pid]??0)>$at) throw new RuntimeException('让敲击的回声落下，再试一次。');
        $v['actions']++; $v['next_action'][$pid]=$at+1;
        $need=max(3,count($v['participants'])*2);
        elevator_personal($p,'你敲击正在凝结的碎片，清脆的裂响在车厢内回荡（'.$v['actions'].' / '.$need.'）。');
        if ($v['actions']>=$need) $v['deadline']=$at;
    } else {
        $v['participants'][$pid]=$choice;
        $notes=array(
            'watcher:look'=>'你凝神望向门缝后的眼睛。',
            'watcher:away'=>'你垂下目光，不再与门缝对视。',
            'watcher:touch'=>'你向门缝后的阴影伸出手去。',
            'rule:volunteer'=>'你站向门边，准备替同车乘客留在本层。',
            'rule:offer'=>'你摸索行囊，准备交出一件唯一物品。',
            'rule:refuse'=>'你握紧武器，准备直面规则执行者。',
            'fans:pose'=>'你迎着虚空中的喝彩声站定。',
            'fans:refuse'=>'你向四周的喧哗摆了摆手，示意这并非你的舞台。',
            'overflow:take'=>'你俯身准备从银色潮水中打捞物件。',
            'overflow:expel'=>'你试图将漫入车厢的银色潮水逼回门外。',
            'overflow:ignore'=>'你靠向厢壁，静候潮水过去。',
            'passenger:listen'=>'你放轻呼吸，侧耳倾听残影的低语。');
        $note=$notes[$v['type'].':'.$choice]??'';
        if ($note!=='') elevator_personal($p,$note);
    }
}
function elevator_next_hint($e) {
    $next=$e['floor']+($e['dir']?:1); if ($next===0) $next=$e['dir']?:1;
    if ($next===-8) return '钻探尽头之下，是没有战斗的灰色会客厅。';
    $plan=$e['plan'][$next]??array(); $maps=elevator_maps();
    if (empty($plan['tpls'])) return '更远处的门牌仍是空白。深度越大，返回电梯口越要及时。';
    $names=array(); foreach ($plan['tpls'] as $tpl) $names[]=$maps[$tpl]['name'];
    return elevator_floor_label($next).'：'.implode('、',$names).'；预计敌人强度 '.elevator_rank($next).'。';
}
