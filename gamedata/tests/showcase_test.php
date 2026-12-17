<?php
if(!defined('IN_GAME')) exit('Access Denied');
if(!defined('GAME_ROOT')) define('GAME_ROOT',dirname(__DIR__,2).DIRECTORY_SEPARATOR);
require_once GAME_ROOT.'include/game/showcase.func.php';

function showcase_check($ok,$label) {
	if(!$ok) throw new RuntimeException($label);
	echo "PASS: $label\n";
}
class ShowcaseDb {
	public $user, $affected = 0, $on_write = null, $column = false;
	function query($sql,$type='') {
		$this->affected = 0;
		if(strpos($sql,'SHOW COLUMNS FROM test_users') === 0) return $this->column ? array('showcase') : new ArrayObject();
		if(strpos($sql,'ALTER TABLE test_users ADD showcase') === 0) {
			$this->column = true;
			return false; // 另一个请求刚建好列
		}
		if(preg_match("/^SELECT uid,showcase FROM test_users WHERE username=X'([a-f0-9]+)'/",$sql,$m))
			return hex2bin($m[1]) === $this->user['username'] ? $this->user : false;
		if(preg_match("/^UPDATE test_users SET showcase=X'([a-f0-9]+)'(?:, credits2=credits2-(\\d+))? WHERE uid=(\\d+) AND BINARY COALESCE\\(showcase,''\\)=X'([a-f0-9]*)'(?: AND credits2>=(\\d+))?$/",$sql,$m)) {
			if($this->on_write) {
				$change = $this->on_write;
				$this->on_write = null;
				$change($this->user);
			}
			$u = &$this->user;
			if((int)$m[3] === $u['uid'] && hex2bin($m[4]) === (string)$u['showcase'] && $u['credits2'] >= (int)($m[5] ?? 0)) {
				$u['showcase'] = hex2bin($m[1]);
				$u['credits2'] -= (int)$m[2];
				$this->affected = 1;
			}
			return true;
		}
		throw new RuntimeException($sql);
	}
	function num_rows($rows) { return count($rows); }
	function fetch_array($row) { return $row; }
	function affected_rows() { return $this->affected; }
	function state() { return showcase_state($this->user['showcase']); }
	function view($owner) { return showcase_inventory($this->user,$this->state(),$owner); }
	function edit($slots,$buy=false,$user=null,$token=null) {
		$user = $user ?? $this->user;
		$state = showcase_state($user['showcase']);
		return showcase_edit($user,$state,showcase_inventory($user,$state,true),array(
			'action'=>$buy ? 'showcase_buy' : 'showcase_save','layout'=>json_encode($slots),'token'=>$token ?? showcase_token($user)));
	}
}

$db = new ShowcaseDb;
$gtablepre = 'test_'; $gwin = array(2=>'最后幸存',3=>'锁定解除');
$price = SHOWCASE_SLOT_PRICE;
$db->user = array('uid'=>11,'username'=>'甲','password'=>'fixture','credits2'=>2*$price,'showcase'=>null);
showcase_check(!$db->view(false)['items'] && !$db->column && !showcase_state('broken'),'空柜访客不写库，损坏存档不重置');
showcase_check(showcase_collect('甲',array('dragon','dragon','unknown','a506'),1,2,1000) && $db->column,'旧站并发补列后首次入藏');
$first = $db->user;
showcase_collect('甲',array('dragon'),1,3,2000);
showcase_check($first === $db->user && array_keys($db->state()['items']) === array('dragon'),'同局重复结算不累计，忽略未知物和伪造成就');
foreach(array(2=>1,3=>2,6=>2,7=>3,8=>3) as $gid=>$tier) {
	for($i=$db->state()['items']['dragon']['last']+1;$i<=$gid;$i++) showcase_collect('甲',array('dragon'),$i,3,2000);
	$entry = $db->state()['items']['dragon'];
	showcase_check($entry['count'] === $gid && $entry['time'] === 1000 && $entry['mode'] === 2 && $entry['first'] === 1
		&& $db->view(true)['items']['dragon']['tier'] === $tier,"第 $gid 次保留首次记录，展品等级 $tier");
}
$before = $db->user;
showcase_check($db->edit(array(),true,null,'bad') !== '' && $db->user === $before,'无效令牌不能扣款');
showcase_check($db->edit(array(),true) === '' && $db->user['credits2'] === $price && $db->state()['slots'] === array(''),'开槽只扣一次切糕，重读保留空位');
showcase_check($db->edit(array(),true,$before) !== '' && $db->user['credits2'] === $price,'两个并发开槽请求只有一个生效');
$db->on_write = function(&$user) { $user['credits2'] = 0; };
showcase_check($db->edit(array('dragon'),true) !== '' && $db->state()['slots'] === array(''),'保存时余额被其他用途扣除，不开槽也不改原陈列');
showcase_check($db->edit(array(''),true) !== '' && $db->user['credits2'] === 0,'余额不足拒绝开槽');
$db->user['credits2'] = $price;
showcase_check($db->edit(array('dragon'),true) === '' && $db->state()['slots'] === array('dragon',''),'增开时可同时保存现有陈列');
$before = $db->user;
foreach(array(array('dragon'),array('dragon','dragon'),array('dragon','rook'),array('dragon',array()),array('dragon','','')) as $bad)
	if($db->edit($bad) === '') throw new RuntimeException('接受了无效陈列');
showcase_check($before === $db->user,'未获得、重复、非法格式及越界布置一律不落库');
$db->on_write = function(&$user) {
	$s = showcase_state($user['showcase']);
	$s['slots'] = array('','dragon');
	$user['showcase'] = json_encode($s);
};
showcase_collect('甲',array('rook'),9,3,3000);
showcase_check(isset($db->view(true)['items']['rook']) && $db->state()['slots'] === array('','dragon')
	&& array_keys($db->view(false)['items']) === array('dragon'),'入藏遇并发布置会重读，访客只见已公开物品');

$seed = array('name'=>'篝火','serial'=>'#001','rarity'=>'SR','gen'=>2,'sf1'=>'sample/1','memo'=>'隐藏备注');
$city = array('secretary_fid'=>2,'fireseeds'=>array(1=>$seed,2=>array('sf1'=>'sample/2')+$seed));
$db->user['citydata'] = json_encode($city);
showcase_check($db->edit(array('seed1','seed2')) !== '' && $db->edit(array('seed1','dragon')) === '','同名种火按个体选，只能摆一位');
$view = $db->view(false);
showcase_check($view['slots'] === array('seed1','dragon') && !isset($view['items']['seed2'])
	&& strpos(json_encode($view,JSON_UNESCAPED_UNICODE),'隐藏备注') === false,'访客只见选定种火，不暴露其他个体与私人备注');
$db->user['achrev'] = array(663=>array('l'=>1),664=>array('l'=>1));
$view = $db->view(false);
showcase_check(isset($view['items']['seed1']['flame'],$view['items']['seed1']['city'])
	&& count($view['items']) === 2,'湾城成就只给已上架种火加底座与街景');
unset($city['fireseeds'][1]);
$db->user['citydata'] = json_encode($city);
showcase_check($db->view(false)['slots'] === array('dragon') && $db->view(true)['slots'] === array('','dragon')
	&& $db->edit(array('seed1','dragon')) !== '' && $db->edit(array('seed2','dragon')) === '','失效种火不再展示，保留付费空位供替换');

foreach(showcase_catalog() as $id=>$item) {
	$path = GAME_ROOT.'img/showcase/'.$id;
	$glb = file_get_contents($path.'.glb');
	$header = unpack('a4magic/Vversion/Vsize/Vjson',$glb);
	$doc = json_decode(substr($glb,20,$header['json']),true);
	$motion = array_column(array_column($doc['meshes'][0]['primitives'],'extras'),'motion');
	if($header['magic'] !== 'glTF' || $header['version'] !== 2 || $header['size'] !== strlen($glb) || !$motion
		|| getimagesize($path.'-sm.webp')[0] !== 144 || getimagesize($path.'.webp')[0] !== 512)
		throw new RuntimeException('模型或展示图片缺失：'.$id);
	if(in_array($id,array('rook','bishop','knight','pawn','king','queen','cannon','guard'),true)) {
		$badge = $doc['bufferViews'][$doc['images'][0]['bufferView'] ?? -1] ?? array();
		$uv = array_column(array_column($doc['meshes'][0]['primitives'],'attributes'),'TEXCOORD_0');
		if(!$badge || !$uv || substr($glb,28+$header['json']+$badge['byteOffset'],$badge['byteLength'])
			!== file_get_contents(GAME_ROOT.'tools/showcase/insignia/'.$id.'.png'))
			throw new RuntimeException('教头令牌缺少对应的个人徽标或贴图坐标：'.$id);
	}
}
echo "Showcase assets: OK\n";
