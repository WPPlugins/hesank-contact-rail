(function () {
	var radios = Array.prototype.slice.call(document.querySelectorAll('input[name="collapse_icon"]'));
	var whens = Array.prototype.slice.call(document.querySelectorAll('.hecora-when'));

	function sync() {
		var on = document.querySelector('input[name="collapse_icon"]:checked');
		var value = on ? on.value : 'chevron';
		whens.forEach(function (el) {
			el.style.display = el.getAttribute('data-when') === value ? '' : 'none';
		});
	}

	radios.forEach(function (r) { r.addEventListener('change', sync); });
	sync();

	var btn = document.getElementById('hecora-pick-image');
	var input = document.querySelector('input[name="collapse_image"]');
	var preview = document.querySelector('.hecora-fab-preview');
	var frame = null;

	if (btn && input && window.wp && window.wp.media) {
		btn.addEventListener('click', function (e) {
			e.preventDefault();
			if (!frame) {
				frame = wp.media({
					title: '选择收起钮图片',
					library: { type: 'image' },
					button: { text: '使用这张图片' },
					multiple: false
				});
				frame.on('select', function () {
					var att = frame.state().get('selection').first().toJSON();
					input.value = att.url;
					if (preview) {
						preview.innerHTML = '<img src="' + att.url + '" alt="">';
					}
				});
			}
			frame.open();
		});
	}
})();
