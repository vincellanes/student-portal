// Show/hide password: progressive enhancement for inputs marked data-toggle-visibility.
// Without JavaScript the field simply stays a normal password input.
document.querySelectorAll('input[type=password][data-toggle-visibility]').forEach((input) => {
  if (input.parentElement?.classList.contains('pw-wrap')) return;
  const wrap = document.createElement('div');
  wrap.className = 'pw-wrap';
  input.before(wrap);
  wrap.append(input);

  const btn = document.createElement('button');
  btn.type = 'button';
  btn.className = 'pw-toggle';
  btn.textContent = 'Show';
  btn.setAttribute('aria-pressed', 'false');
  btn.setAttribute('aria-label', 'Show password');
  if (input.id) btn.setAttribute('aria-controls', input.id);
  btn.addEventListener('click', () => {
    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    btn.textContent = show ? 'Hide' : 'Show';
    btn.setAttribute('aria-pressed', String(show));
    btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
  });
  wrap.append(btn);
});
