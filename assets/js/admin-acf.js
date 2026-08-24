(function ($) {
	'use strict';

	const translitMap = {
		а: 'a',
		б: 'b',
		в: 'v',
		г: 'g',
		д: 'd',
		е: 'e',
		ё: 'e',
		ж: 'zh',
		з: 'z',
		и: 'i',
		й: 'y',
		к: 'k',
		л: 'l',
		м: 'm',
		н: 'n',
		о: 'o',
		п: 'p',
		р: 'r',
		с: 's',
		т: 't',
		у: 'u',
		ф: 'f',
		х: 'h',
		ц: 'c',
		ч: 'ch',
		ш: 'sh',
		щ: 'sch',
		ъ: '',
		ы: 'y',
		ь: '',
		э: 'e',
		ю: 'yu',
		я: 'ya',
	};

	function toSectionSlug(value) {
		return String(value || '')
			.trim()
			.toLowerCase()
			.replace(/[а-яё]/g, (letter) => translitMap[letter] || '')
			.replace(/[^a-z0-9_-]+/g, '-')
			.replace(/-+/g, '-')
			.replace(/^-|-$/g, '');
	}

	function normalizeSectionId(input) {
		const value = input.val();
		const slug = toSectionSlug(value);

		if (value && slug && value !== slug) {
			input.val(slug).trigger('change');
		}
	}

	$(document).on('blur', '.acf-field[data-name="section_id"] input[type="text"]', function () {
		normalizeSectionId($(this));
	});
})(jQuery);
