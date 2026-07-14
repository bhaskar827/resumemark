// ---- tab switching ----
const tabLogin = document.getElementById('tabLogin');
const tabRegister = document.getElementById('tabRegister');
const viewLogin = document.getElementById('viewLogin');
const viewRegister = document.getElementById('viewRegister');

function showTab(which){
  const isLogin = which === 'login';
  tabLogin.classList.toggle('active', isLogin);
  tabRegister.classList.toggle('active', !isLogin);
  viewLogin.classList.toggle('active', isLogin);
  viewRegister.classList.toggle('active', !isLogin);
}
tabLogin.addEventListener('click', () => showTab('login'));
tabRegister.addEventListener('click', () => showTab('register'));

function setMsg(el, text, type){
  el.textContent = text;
  el.className = 'form-msg ' + (type || '');
}

// ---- login ----
document.getElementById('loginForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  const msg = document.getElementById('loginMsg');
  const btn = e.target.querySelector('button');
  const payload = {
    username: document.getElementById('loginUsername').value.trim(),
    password: document.getElementById('loginPassword').value
  };
  if(!payload.username || !payload.password){
    setMsg(msg, 'Enter your username and password.', 'error');
    return;
  }
  btn.disabled = true; btn.textContent = 'Signing in…';
  try{
    const res = await fetch('php/login.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload)
    });
    const data = await res.json();
    if(data.success){
      setMsg(msg, 'Signed in — redirecting…', 'success');
      window.location.href = 'dashboard.php';
    } else {
      setMsg(msg, data.error || 'Invalid username or password.', 'error');
    }
  } catch(err){
    setMsg(msg, 'Could not reach the server. Is the PHP backend running?', 'error');
  } finally {
    btn.disabled = false; btn.textContent = 'Sign in';
  }
});

// ---- register ----
document.getElementById('registerForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  const msg = document.getElementById('registerMsg');
  const btn = e.target.querySelector('button');
  const payload = {
    username: document.getElementById('regUsername').value.trim(),
    email: document.getElementById('regEmail').value.trim(),
    password: document.getElementById('regPassword').value
  };
  if(payload.username.length < 3 || !/^[a-zA-Z0-9_]+$/.test(payload.username)){
    setMsg(msg, 'Username must be 3+ characters (letters, numbers, underscore).', 'error');
    return;
  }
  if(payload.password.length < 8){
    setMsg(msg, 'Password must be at least 8 characters.', 'error');
    return;
  }
  btn.disabled = true; btn.textContent = 'Creating account…';
  try{
    const res = await fetch('php/register.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload)
    });
    const data = await res.json();
    if(data.success){
      setMsg(msg, 'Account created — redirecting…', 'success');
      window.location.href = 'dashboard.php';
    } else {
      setMsg(msg, data.error || 'Could not create account.', 'error');
    }
  } catch(err){
    setMsg(msg, 'Could not reach the server. Is the PHP backend running?', 'error');
  } finally {
    btn.disabled = false; btn.textContent = 'Create account';
  }
});
