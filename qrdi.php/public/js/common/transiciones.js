document.addEventListener('DOMContentLoaded', () => {
	document.querySelectorAll('.address-input').forEach((input) => {
		const updateState = () => {
			input.classList.toggle('address-filled', input.value.trim().length > 0);
		};

		input.addEventListener('input', updateState);
		input.addEventListener('blur', updateState);
		updateState();
	});
});
