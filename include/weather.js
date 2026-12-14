// 天气在地点背景之上、游戏面板之下。两套界面共用同一组天气编号。
(function () {
	'use strict';
	var canvas = document.getElementById('weather-effects');
	if (!canvas || !canvas.getContext || !window.requestAnimationFrame) return;
	var ctx = canvas.getContext('2d');
	if (!ctx) return;
	var thumb = document.getElementById('weather-thumbnail');
	var map = thumb && thumb.getContext('2d');
	var select = document.getElementById('weather-effects-level');
	var motion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)');
	var level = 'standard';
	try {
		var saved = localStorage.getItem('dts_weather_effects');
		if (saved === 'off' || saved === 'light') level = saved;
	} catch (e) {} // 禁用本地存储时仍可调整本页。

	var weather = Number(canvas.getAttribute('data-weather')), previous = 0;
	if (window.shwData && window.shwData.weatherId != null) weather = window.shwData.weatherId;
	var width, height, time = 0, changed = -1, last = 0, frame;
	var particles = [], lights = ['#ffe3a2', '#90e0ff', '#ffbfeb', '#b5ffc7'];
	for (var i = 0; i < 360; i++) {
		particles.push({x: Math.random(), y: Math.random(), depth: Math.random(), phase: Math.random() * Math.PI * 2});
	}

	function wrap(value, size) {
		return (value % size + size) % size;
	}

	function glow(x, y, rx, ry, color, alpha) {
		ctx.save();
		ctx.translate(x, y);
		ctx.scale(rx, ry);
		var gradient = ctx.createRadialGradient(0, 0, 0, 0, 0, 1);
		gradient.addColorStop(0, color);
		gradient.addColorStop(1, 'transparent');
		ctx.globalAlpha = alpha;
		ctx.fillStyle = gradient;
		ctx.fillRect(-1, -1, 2, 2);
		ctx.restore();
	}

	function line(x, y, dx, dy, color, weight) {
		ctx.strokeStyle = color;
		ctx.lineWidth = weight;
		ctx.beginPath();
		ctx.moveTo(x, y);
		ctx.lineTo(x + dx, y + dy);
		ctx.stroke();
	}

	// 云影、雾和瘴气只改变背景明暗，不模糊页面。
	function mist(id, alpha) {
		var cloud = id === 2, gas = id === 10;
		var color = cloud ? '#020916' : gas ? '#c1d557' : '#d6e8ed';
		var density = id === 9 ? 0.27 : id === 8 ? 0.12 : 0.2;
		for (var i = 0; i < 10; i++) {
			var p = particles[i];
			var x = wrap(p.x * width * 2 + time * (8 + p.depth * 8), width * 2) - width / 2;
			var y = gas ? height * 1.3 - wrap(p.y * height * 1.6 + time * 20, height * 1.6)
				: height * ((i + 0.5) / 10 + Math.sin(time * 0.2 + p.phase) * 0.08);
			glow(x, y, width * 0.52, height * (cloud ? 0.46 : 0.32), color, alpha * density);
		}
	}

	function aurora(alpha) {
		var length = height * 0.32;
		ctx.save();
		for (var j = 0; j < 2; j++) {
			var g = ctx.createLinearGradient(0, 0, 0, length);
			g.addColorStop(0, 'transparent');
			g.addColorStop(0.78, j ? '#8685ff' : '#49edc1');
			g.addColorStop(0.87, j ? '#dd9eff' : '#abffda');
			g.addColorStop(1, 'transparent');
			ctx.fillStyle = g;
			for (var x = 0; x < width; x += 4) {
				var phase = x / width * 8 + time * 0.31 + j * 2.7;
				var y = height * (0.25 + 0.1 * Math.sin(phase) + 0.036 * Math.cos(2.4 * phase - time * 0.4));
				ctx.globalAlpha = alpha * (j ? 0.27 : 0.42) * (0.75 + 0.21 * Math.sin(2 * phase) + 0.04 * Math.sin(x + time));
				ctx.setTransform(1, 0, 0, 1, x, y - length);
				ctx.fillRect(0, 0, 4, length);
			}
		}
		ctx.restore();
	}

	// 离子暴的电弧沿天幕游走，分段缓慢明灭。
	function arcs(alpha) {
		for (var i = 0; i < 4; i++) {
			var x = width * (i + 0.5) / 4, y = height * (0.1 + 0.06 * Math.sin(time + i));
			var power = alpha * Math.pow((1 + Math.cos(time * 1.6 + i * 1.7)) / 2, 3);
			glow(x, y, width * 0.23, height * 0.28, '#7869ff', power * 0.4);
			ctx.beginPath();
			for (var j = -12; j <= 12; j++) {
				var offset = Math.sin(j * 0.4 + time) * 13 + Math.cos(j * 4.7 - time * 2) * 6;
				ctx.lineTo(x + j * width / 100, y + offset);
			}
			ctx.strokeStyle = '#bcdfff';
			ctx.lineWidth = 1.3;
			ctx.globalAlpha = power * 0.6;
			ctx.stroke();
		}
	}

	// 各种天气沿用同一批粒子。风改变轨迹，远近决定大小和速度。
	function draw(id, alpha) {
		if (!id || alpha <= 0) return;
		var rain = id >= 3 && id <= 6, snow = id === 7 || id === 12;
		var gust = Math.sin(time * 1.2);
		var count = 80;
		if (id === 1) { // 大晴
			glow(width * 0.18, 0, width * 0.7, height * 0.86, '#ffdc8a', alpha * (0.2 + 0.03 * Math.sin(time * 0.5)));
			count = 45;
		} else if (id === 2 || id === 8 || id === 9 || id === 10) {
			mist(id, alpha);
			return;
		} else if (rain) {
			count = id === 3 ? 120 : 320;
			if (id === 6) { // 雷光只照亮一小片天空
				var lightning = Math.pow(Math.max(0, Math.cos(time * 0.86)), 14);
				glow(width * (0.5 + 0.36 * Math.sin(time * 0.25)), 0, width * 0.36, height * 0.48, '#bccfff', alpha * lightning * 0.35);
			}
		} else if (snow) {
			count = id === 7 ? 165 : 350;
		} else if (id === 11) { // 龙卷风
			count = 235;
		} else if (id === 13) { // 冰雹
			count = 128;
		} else if (id === 14) {
			arcs(alpha);
		} else if (id === 16) { // 臭氧洞
			var violet = alpha * (0.3 + 0.06 * Math.sin(time * 0.6));
			glow(width * 0.55, 0, width * 0.78, height * 0.52, '#9856ff', violet);
			glow(width * (0.5 + 0.3 * Math.cos(time * 0.17)), 0, width * 0.32, height * 0.2, '#ec9dff', violet);
			return;
		} else if (id === 17) {
			aurora(alpha);
		}

		count = Math.round(count * Math.min(1, width * height / 850000 + 0.22) * (level === 'light' ? 0.65 : 1));
		for (var i = 0; i < count; i++) {
			var p = particles[i], z = p.depth, speed = 0.55 + z * 0.8;
			var x = p.x * width, y = p.y * height;
			var radius = 0.7 + z * z * 1.6;
			var opacity = alpha * (0.28 + z * 0.5);
			ctx.globalAlpha = opacity;
			if (rain || id === 13) {
				var fall = time * speed * (id === 3 ? 330 : id === 13 ? 760 : 610);
				var tilt = id === 3 ? 0.09 : id === 5 ? 1.65 + 0.32 * gust : 0.38;
				var wind = id === 5 ? speed * (time * 1000 - 160 * Math.cos(time * 1.2)) : fall * tilt;
				x = wrap(p.x * (width + 120) - wind, width + 120) - 60;
				y = wrap(p.y * (height + 80) + fall, height + 80) - 40;
				if (id === 5 && i % 14 === 0) {
					line(x, y, 9 * speed, 6 * Math.sin(time * 7 + p.phase), '#b7aa76', 3 * speed);
				} else if (id === 13) {
					line(x, y, 1.8 * speed, -4 * speed, '#c6e6ff', 3.2 * speed);
				} else {
					var length = (id === 3 ? 14 : 26) * speed;
					ctx.globalAlpha *= id === 3 ? 0.46 : 0.65;
					line(x, y, length * tilt, -length, '#c6e5ff', 0.6 + z * 0.7);
				}
				continue;
			}
			ctx.fillStyle = '#f1faff';
			if (id === 11) {
				var depth = wrap(p.y - time * speed * 0.085, 1);
				var angle = p.phase + time * (1.7 + z);
				var spread = width * (0.04 + 0.58 * (1 - depth)) * (0.7 + z * 0.4);
				x = width * (0.5 + 0.3 * Math.sin(time * 0.2)) + spread * Math.cos(angle);
				y = height * (depth + 0.08 * Math.sin(angle));
				line(x, y, -16 * Math.sin(angle), 3 * Math.cos(angle) - 2, '#d3bda5', speed * 1.6);
				continue;
			} else if (snow || id === 18) { // 飘雪、暴风雪、光玉雨
				var drift = id === 12 ? -540 * time + 80 * gust : time * 8 + Math.sin(time * 0.8 + p.phase) * 19;
				x = wrap(x + drift * speed, width);
				y = wrap(p.y * (height + 40) + time * speed * (id === 12 ? 184 : id === 7 ? 39 : 19), height + 40) - 20;
				if (id === 18) {
					radius *= 1.65;
					opacity *= 0.82 + 0.18 * Math.sin(time * 1.36 + p.phase);
					glow(x, y, radius * 7, radius * 7, lights[i % 4], opacity * 0.9);
					ctx.globalAlpha = opacity;
					ctx.fillStyle = '#fffce1';
				} else if (id === 12) {
					line(x, y, 8 * speed, -3 * speed, '#daefff', radius);
					continue;
				}
			} else { // 日光浮尘、离子、辐射尘、星点
				ctx.fillStyle = id === 15 ? '#98ff70' : id === 14 ? '#bcbaff' : '#ffe5a7';
				ctx.globalAlpha *= 0.7 + 0.3 * Math.sin(time + p.phase);
				if (id === 17) {
					y *= 0.4;
					radius *= 0.7;
				} else {
					x = wrap(x + 18 * Math.cos(p.phase + time * 0.55), width);
					y = wrap(y + time * speed * (id === 15 ? 16 : -13), height);
					if (id === 15) glow(x, y, 9, 9, '#95ff52', opacity * 0.4);
				}
			}
			ctx.beginPath();
			ctx.arc(x, y, radius, 0, Math.PI * 2);
			ctx.fill();
		}
	}

	function paint() {
		var mix = Math.min(1, time - changed);
		var strength = level === 'light' ? 0.48 : 1;
		ctx.clearRect(0, 0, width, height);
		if (mix < 1) draw(previous, strength * (1 - mix));
		draw(weather, strength * mix);
		if (map) {
			// 缩略图复用上方天空，雨雪只截取一小块，以免细线缩成噪点。
			var close = (weather >= 3 && weather <= 7) || weather === 12 || weather === 13 || weather === 18;
			var crop = close ? 0.24 : 0.55;
			map.clearRect(0, 0, thumb.width, thumb.height);
			map.drawImage(canvas, width * (1 - crop) / 2, 0, width * crop, height * crop, 0, 0, thumb.width, thumb.height);
		}
		if (!weather && mix === 1) {
			canvas.hidden = true;
			if (map) thumb.hidden = true;
		}
	}

	function animate(now) {
		if (document.hidden || (motion && motion.matches)) return;
		if (!last || now - last >= 32) {
			if (last) time += Math.min(0.1, (now - last) / 1000);
			last = now;
			paint();
		}
		if (!canvas.hidden) frame = requestAnimationFrame(animate);
	}

	function refresh() {
		cancelAnimationFrame(frame);
		last = 0;
		if (document.hidden) return;
		var still = motion && motion.matches;
		if (still || level === 'off') changed = -1;
		canvas.hidden = level === 'off' || (!weather && time - changed >= 1);
		if (map) thumb.hidden = canvas.hidden;
		if (canvas.hidden) return;
		// 只为背景绘制，限制大屏的像素开销。
		var scale = Math.min(1, 1440 / window.innerWidth, 900 / window.innerHeight);
		width = Math.max(1, Math.round(window.innerWidth * scale));
		height = Math.max(1, Math.round(window.innerHeight * scale));
		if (canvas.width !== width) canvas.width = width;
		if (canvas.height !== height) canvas.height = height;
		paint();
		if (!still) frame = requestAnimationFrame(animate);
	}

	window.updateWeatherEffects = function (next) {
		if (weather === next) return;
		previous = weather;
		weather = next;
		canvas.setAttribute('data-weather', weather);
		changed = time;
		refresh();
	};
	if (select) {
		select.value = level;
		select.addEventListener('change', function () {
			level = select.value;
			try { localStorage.setItem('dts_weather_effects', level); } catch (e) {}
			refresh();
		});
	}
	window.addEventListener('resize', refresh);
	document.addEventListener('visibilitychange', refresh);
	if (motion && motion.addEventListener) motion.addEventListener('change', refresh);
	else if (motion && motion.addListener) motion.addListener(refresh);
	refresh();
})();
