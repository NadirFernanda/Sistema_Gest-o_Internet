import './bootstrap';
import 'bootstrap-icons/font/bootstrap-icons.css';

// Import Choices.js and its styles (bundled via Vite)
import Choices from 'choices.js';
import 'choices.js/public/assets/styles/choices.min.css';

document.addEventListener('DOMContentLoaded', function () {
	try {
			document.querySelectorAll('.select').forEach(function(el){
				if (!el) return;
				// skip selects explicitly opting out (e.g., pages using Select2)
				if (el.hasAttribute('data-no-choices')) return;
				if (!el.id) el.id = 'select-' + Math.random().toString(36).slice(2,9);
				if (el && !el.classList.contains('choices-initialized')){
					window._choicesMap = window._choicesMap || {};
					// determine placeholder text (data-placeholder -> placeholder attr -> default)
					let ph = el.getAttribute('data-placeholder') || el.getAttribute('placeholder') || 'Pesquisar...';
					window._choicesMap[el.id] = new Choices(el, {
						searchEnabled: true,
						searchFloor: 1,
						itemSelectText: '',
						shouldSort: false,
						allowHTML: false,
						placeholder: true,
						placeholderValue: ph,
					});
					el.classList.add('choices-initialized');
				}
			});
	} catch (e) { console.error('Choices init error', e); }
});

// Page-specific scripts
import './planos';
