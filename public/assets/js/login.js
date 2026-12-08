/* Sign-in for one role: <body data-role="waiter"> etc. The server checks the password. */
(() => {
  const role = document.body.dataset.role;
  const HOME = { admin: 'admin.php', manager: 'admin.php', waiter: 'waiter.php', kitchen: 'kitchen.php', bar: 'bar.php' };
  $('#login').addEventListener('submit', async e => {
    e.preventDefault();
    const button = $('#login button');
    button.disabled = true;
    const ok = await attempt(() => Store.call('login', { role, username: $('#u').value, password: $('#p').value }));
    button.disabled = false;
    if (!ok) return;
    sessionStorage.setItem('plh_role', role);
    location.href = HOME[role];
  });
})();
