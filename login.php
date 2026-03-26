<?php
require_once 'config.php';
startSession();
// Already logged in → go to dashboard
if (!empty($_SESSION['user_id'])) {
    header('Location: ' . dashboardFor($_SESSION['role'])); exit;
}
?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>AgroLink — Sign In</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <style>body{font-family:'Inter',sans-serif;}</style>
</head>
<body class="bg-gradient-to-br from-orange-50 to-green-50 min-h-screen flex items-center justify-center p-4">

<div class="w-full max-w-md">
  <div class="text-center mb-8">
    <a href="index.php" class="inline-flex items-center gap-2 text-2xl font-extrabold text-orange-600">
      🧺 AgroLink
    </a>
  </div>
  <div class="bg-white rounded-2xl shadow-xl border border-gray-100 p-8">
    <h1 class="text-2xl font-bold text-gray-900 mb-1">Welcome back</h1>
    <p class="text-gray-500 text-sm mb-6">Enter your credentials to continue</p>

    <div id="error-msg" class="hidden bg-red-50 border border-red-200 text-red-700 text-sm rounded-lg px-4 py-3 mb-4"></div>

    <form id="login-form" class="space-y-4">
      <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
        <input name="email" type="email" required placeholder="name@example.com"
          class="w-full border border-gray-200 rounded-xl px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400">
      </div>
      <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Password</label>
        <input name="password" type="password" required placeholder="••••••••"
          class="w-full border border-gray-200 rounded-xl px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400">
      </div>
      <button type="submit" id="submit-btn"
        class="w-full bg-orange-500 hover:bg-orange-600 text-white font-semibold py-3 rounded-xl transition-colors">
        Sign In
      </button>
    </form>
    <p class="text-center text-sm text-gray-500 mt-6">
      Don't have an account? <a href="register.php" class="text-orange-600 font-semibold hover:underline">Register here</a>
    </p>
  </div>
</div>

<script>
document.getElementById('login-form').addEventListener('submit', async (e) => {
  e.preventDefault();
  const btn = document.getElementById('submit-btn');
  const err = document.getElementById('error-msg');
  const fd  = new FormData(e.target);
  btn.textContent = 'Signing in...'; btn.disabled = true; err.classList.add('hidden');

  try {
    const res  = await fetch('api/login.php', {
      method: 'POST', headers: {'Content-Type':'application/json'},
      body: JSON.stringify({ email: fd.get('email'), password: fd.get('password') })
    });
    const data = await res.json();
    if (!res.ok) { err.textContent = data.error; err.classList.remove('hidden'); return; }

    const role = data.user.role;
    const map  = {admin:'admin.php', vendor:'vendor.php', customer:'customer.php', driver:'driver.php'};
    window.location.href = map[role] || 'index.php';
  } catch (ex) {
    err.textContent = 'Network error. Please try again.'; err.classList.remove('hidden');
  } finally {
    btn.textContent = 'Sign In'; btn.disabled = false;
  }
});
</script>
</body></html>
