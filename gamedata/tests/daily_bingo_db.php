<?php
if(!defined('IN_GAME')) exit('Access Denied');

// 复用 club24_test.php 的游戏桩。条件写入必须匹配读到的盘和进度才算成功。
class DailyBingoDb extends C24Db
{
	public $affected = 0, $beforeWrite;

	function board($name,$ids,$start=1)
	{
		$this->users[$name] = array('username'=>$name,'daily'=>$ids ? json_encode(array('st'=>$start,'ach'=>$ids)) : '',
			'achrev'=>'','nicks'=>'','nicksrev'=>'','credits'=>0,'credits2'=>0);
	}

	function query($sql)
	{
		if(preg_match("/^SELECT daily,achrev,nicksrev FROM test_users WHERE username=X'([a-f0-9]+)'/",$sql,$m)) {
			$name = hex2bin($m[1]);
			return new C24Result(isset($this->users[$name]) ? array($this->users[$name]) : array());
		}
		if(!preg_match("/^UPDATE test_users SET (.+) WHERE username=X'([a-f0-9]+)' (.+)$/",$sql,$m)) return parent::query($sql);
		$name = hex2bin($m[2]);
		if($this->beforeWrite) {
			$callback = $this->beforeWrite;
			$this->beforeWrite = null;
			$callback($this);
		}
		$this->affected = 0;
		$user = &$this->users[$name];
		preg_match_all("/BINARY COALESCE\((daily|achrev|nicksrev),''\)=X'([a-f0-9]*)'/",$m[3],$checks,PREG_SET_ORDER);
		foreach($checks as $check) if(($user[$check[1]] ?? '') !== hex2bin($check[2])) return true;
		foreach(explode(',',$m[1]) as $field) {
			if(preg_match("/^(daily|achrev|nicksrev)=X'([a-f0-9]*)'$/",$field,$v)) $user[$v[1]]=hex2bin($v[2]);
			elseif(preg_match('/^(credits2?)=\1\+(\d+)$/',$field,$v)) $user[$v[1]]+=(int)$v[2];
			else throw new Exception('Unknown daily field '.$field);
		}
		$this->affected = 1;
		return true;
	}

	function affected_rows() { return $this->affected; }
}
