(function () {
	'use strict';

	function setSelected(controlClass, selectedClass, input) {
		var group = input.closest('.hero__quiz-options, .hero__quiz-messengers');

		if (!group) {
			return;
		}

		group.querySelectorAll(controlClass).forEach(function (item) {
			item.classList.remove(selectedClass);
		});

		input.closest(controlClass).classList.add(selectedClass);
	}

	function initQuiz(hero) {
		var steps = Array.prototype.slice.call(hero.querySelectorAll('.hero__quiz-step'));
		var finalForm = hero.querySelector('.hero__quiz-form');

		if (!steps.length) {
			return;
		}

		var current = steps.findIndex(function (step) {
			return step.classList.contains('hero__quiz-step--active');
		});

		if (current < 0) {
			current = 0;
			steps[0].classList.add('hero__quiz-step--active');
		}

		function showStep(index) {
			current = Math.max(0, Math.min(index, steps.length - 1));

			steps.forEach(function (step, stepIndex) {
				step.classList.toggle('hero__quiz-step--active', stepIndex === current);
			});

			hero.classList.toggle('hero--quiz-first-step', current === 0);
		}

		function syncQuizAnswers() {
			if (!finalForm) {
				return;
			}

			finalForm.querySelectorAll('[data-quiz-answer]').forEach(function (field) {
				field.remove();
			});

			steps.forEach(function (step, index) {
				var selected = step.querySelector('.hero__quiz-option-input:checked');

				if (!selected) {
					return;
				}

				var question = step.querySelector('.hero__quiz-question');
				var option = selected.closest('.hero__quiz-option');
				var label = option ? option.querySelector('.hero__quiz-option-label') : null;
				var answer = label ? label.textContent.trim() : selected.value;
				var questionText = question ? question.textContent.trim() : '';
				var field = document.createElement('input');

				field.type = 'hidden';
				field.name = 'quiz_answer_' + (index + 1);
				field.value = questionText ? questionText + ' — ' + answer : answer;
				field.setAttribute('data-quiz-answer', '');
				finalForm.appendChild(field);
			});
		}

		showStep(current);

		hero.addEventListener('change', function (event) {
			if (event.target.matches('.hero__quiz-option-input')) {
				setSelected('.hero__quiz-option', 'hero__quiz-option--selected', event.target);
				syncQuizAnswers();
			}

			if (event.target.matches('.hero__quiz-messenger-input')) {
				setSelected('.hero__quiz-messenger', 'hero__quiz-messenger--selected', event.target);
			}
		});

		hero.addEventListener('submit', function (event) {
			if (event.target.matches('.hero__quiz-form')) {
				syncQuizAnswers();
			}
		}, true);

		syncQuizAnswers();

		hero.addEventListener('click', function (event) {
			var infoClose = event.target.closest('.hero__quiz-info-close');
			if (infoClose) {
				var infoPanel = infoClose.closest('.hero__quiz-info');

				if (infoPanel) {
					infoPanel.classList.remove('is-open');
					infoPanel.classList.add('is-closed');
				}
				return;
			}

			var infoTrigger = event.target.closest('.hero__quiz-info-trigger');
			if (infoTrigger) {
				var info = infoTrigger.closest('.hero__quiz-info');

				if (info) {
					info.classList.remove('is-closed');
					info.classList.toggle('is-open');
				}
				return;
			}

			if (event.target.closest('[data-hero-quiz-back]')) {
				if (current > 0) {
					showStep(current - 1);
				}
				return;
			}

			if (event.target.closest('[data-hero-quiz-next], .hero__quiz-button')) {
				if (current < steps.length - 1) {
					showStep(current + 1);
				}
				return;
			}

			if (event.target.closest('.hero__quiz-submit')) {
				var privacy = steps[current].querySelector('input[name="privacy"][required]');

				if (privacy && !privacy.checked) {
					privacy.reportValidity();
					return;
				}

				showStep(current + 1);
			}
		});
	}

	document.addEventListener('DOMContentLoaded', function () {
		document.querySelectorAll('.hero--quiz').forEach(initQuiz);
	});
})();
