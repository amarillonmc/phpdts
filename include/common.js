
//getElementById
function $(id) {
	return document.getElementById(id);
}

//dialog
function showDialog(id){
	id.show();
}
function showModalDialog(id){
	id.showModal();
}
function closeDialog(id){
	id.close();
}

// 同一页只检测一次动态 WebP。预览和战斗都先选择格式，再发图片请求。
var dtsAnimatedWebpTest;
function dtsSupportsAnimatedWebp() {
	if(!dtsAnimatedWebpTest) {
		dtsAnimatedWebpTest = new Promise(function(resolve) {
			var probe = new Image();
			probe.onload = function() { resolve(probe.width > 0 && probe.height > 0); };
			probe.onerror = function() { resolve(false); };
			probe.src = 'data:image/webp;base64,UklGRlIAAABXRUJQVlA4WAoAAAASAAAAAAAAAAAAQU5JTQYAAAD/////AABBTk1GJgAAAAAAAAAAAAAAAAAAAGQAAABWUDhMDQAAAC8AAAAQBxAREYiI/gcA';
		});
	}
	return dtsAnimatedWebpTest;
}
function dtsLoadLargePortrait(img) {
	if(!img) return;
	var still = img.getAttribute('data-portrait-static');
	var animation = img.getAttribute('data-portrait-animation');
	function selectSource(animated) {
		var reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
		var src = animated && !reduced && !img.dtsPortraitFailed ? animation : still;
		if(img.getAttribute('src') !== src) img.setAttribute('src', src);
		img.hidden = false;
	}
	if(!animation || img.dtsPortraitFailed || !window.Promise || (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches)) {
		selectSource(false);
		return;
	}
	dtsSupportsAnimatedWebp().then(selectSource);
}

function dtsPreviewLargePortrait(event) {
	if(event.type === 'click') {
		if(event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
		event.preventDefault();
		this.focus();
	}
	dtsLoadLargePortrait(this.querySelector('[data-portrait-preview]'));
}

function dtsRefreshLargePortraits(root) {
	if(!root || !root.querySelectorAll) return;
	var images = root.querySelectorAll('img[data-portrait-static]:not([data-portrait-preview]), .portrait-preview:hover img[data-portrait-preview], .portrait-preview:focus img[data-portrait-preview]');
	for(var i = 0; i < images.length; i++) dtsLoadLargePortrait(images[i]);
	var links = root.querySelectorAll('a.portrait-preview');
	for(var j = 0; j < links.length; j++) {
		links[j].addEventListener('mouseenter', dtsPreviewLargePortrait);
		links[j].addEventListener('focus', dtsPreviewLargePortrait);
		links[j].addEventListener('click', dtsPreviewLargePortrait);
	}
}

if(document.addEventListener) {
	document.addEventListener('DOMContentLoaded', function() {
		dtsRefreshLargePortraits(document);
	});
	// 先于主题的通用占位图处理，让损坏的成片回到该角色自己的静态图。
	document.addEventListener('error', function(event) {
		var img = event.target;
		if(!img.getAttribute || !img.hasAttribute('data-portrait-animation') ||
			img.getAttribute('src') !== img.getAttribute('data-portrait-animation')) return;
		event.stopImmediatePropagation();
		img.dtsPortraitFailed = true;
		dtsLoadLargePortrait(img);
	}, true);
	if(window.matchMedia) {
		var dtsPortraitMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
		var dtsPortraitMotionChanged = function() { dtsRefreshLargePortraits(document); };
		if(dtsPortraitMotion.addEventListener) dtsPortraitMotion.addEventListener('change', dtsPortraitMotionChanged);
		else if(dtsPortraitMotion.addListener) dtsPortraitMotion.addListener(dtsPortraitMotionChanged);
	}
}

//时间检查
function checkTime(i)
{
if (i<10) 
  {i="0" + i;}
  return i;
}

//ajax
var zXml={useActiveX:(typeof ActiveXObject!="undefined"),useXmlHttp:(typeof XMLHttpRequest!="undefined")};
zXml.ARR_XMLHTTP_VERS=["MSXML2.XmlHttp.5.0","MSXML2.XmlHttp.4.0","MSXML2.XmlHttp.3.0","MSXML2.XmlHttp","Microsoft.XmlHttp"];
function zXmlHttp(){}
zXmlHttp.createRequest=function(){
	if(zXml.useXmlHttp){return new XMLHttpRequest();}
	else if(zXml.useActiveX){
		if(!zXml.XMLHTTP_VER){
			for(var i=0;i<zXml.ARR_XMLHTTP_VERS.length;i++){
				try{new ActiveXObject(zXml.ARR_XMLHTTP_VERS[i]);
				zXml.XMLHTTP_VER=zXml.ARR_XMLHTTP_VERS[i];break;}catch(oError){;}
				}
			}
		if(zXml.XMLHTTP_VER){return new ActiveXObject(zXml.XMLHTTP_VER);}
		else{throw new Error("Could not create XML HTTP Request.");}
	}else{throw new Error("Your browser doesn't support an XML HTTP Request.");}
};
zXmlHttp.isSupported=function(){return zXml.useXmlHttp||zXml.useActiveX;};

//form转字符串；可选覆盖指定字段，避免临时页面中同名控件覆盖强制指令。
// Serialize a form; optional overrides replace all controls with the same name for mandatory commands.
function getRequestBody(oForm, overrides) {
	var aParams = new Array();
	var n = oForm.elements.length;
	var hasOverrides = overrides && typeof overrides == 'object';
    for (var i=0 ; i < n ; i++) {
		var formElement = oForm.elements[i];
		if((formElement.type == 'radio')&&(!formElement.checked)){continue;}
		if(hasOverrides && Object.prototype.hasOwnProperty.call(overrides, formElement.name)){continue;}
		var sParam = encodeURIComponent(formElement.name);
		sParam += "=" + encodeURIComponent(formElement.value);
		aParams.push(sParam);
    }
	if(hasOverrides) {
		for(var overrideName in overrides) {
			if(!Object.prototype.hasOwnProperty.call(overrides, overrideName)){continue;}
			aParams.push(encodeURIComponent(overrideName) + "=" + encodeURIComponent(overrides[overrideName]));
		}
	}
    return aParams.join("&"); 
}

//cookie类
function Cookie(){}
Cookie.setCookie=function(name,value,option){
	var str=name+"="+escape(value);
	if(option){
		if(option.expireHours){
			var date=new Date();
			var ms=option.expireHours*3600*1000;
			date.setTime(date.getTime()+ms);
			str+=";expires="+date.toGMTString();
		}
		if(option.path)str += ";path="+option.path;
		if(option.domain)str+=";domain="+option.domain;
		if(option.secure)str+=";true";
	}
	document.cookie=str;
}
Cookie.getCookie=function(name){
	var cookie_start = document.cookie.indexOf(name);
	var cookie_end = document.cookie.indexOf(";", cookie_start);
	return cookie_start == -1 ? '' : unescape(document.cookie.substring(cookie_start + name.length + 1, (cookie_end > cookie_start ? cookie_end : document.cookie.length)));
}
Cookie.deleteCookie=function(name){
	this.setCookie(name,'',{expireHours:-1,path:'/'});
}

function dtsSwitchUiMode(mode) {
	if(mode !== 'mobile' && mode !== 'desktop') mode = 'auto';
	if(mode === 'auto') {
		Cookie.deleteCookie('dts_ui_mode');
	} else {
		Cookie.setCookie('dts_ui_mode', mode, {expireHours: 24 * 365, path: '/'});
	}
	var url = window.location.pathname || 'index.php';
	var search = window.location.search || '';
	if(search) {
		search = search.replace(/([?&])ui_mode=[^&]*(&|$)/g, function(_, p1, p2) {
			return p1 === '?' && p2 === '&' ? '?' : (p2 === '&' ? '&' : '');
		}).replace(/[?&]$/, '');
	}
	window.location.href = url + search + (window.location.hash || '');
	return false;
}

