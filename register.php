<?php
require_once 'config.php';
startSession();
if (!empty($_SESSION['user_id'])) {
    header('Location: ' . dashboardFor($_SESSION['role'])); exit;
}
?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>AgroLink — Register</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <style>body{font-family:'Inter',sans-serif;}</style>
</head>
<body class="bg-gradient-to-br from-orange-50 to-green-50 min-h-screen flex items-center justify-center p-4">
<div class="w-full max-w-md">
  <div class="text-center mb-8">
    <a href="index.php" class="inline-flex items-center gap-2 text-2xl font-extrabold text-orange-600">🧺 AgroLink</a>
  </div>
  <div class="bg-white rounded-2xl shadow-xl border border-gray-100 p-8">
    <h1 class="text-2xl font-bold text-gray-900 mb-1">Create Account</h1>
    <p class="text-gray-500 text-sm mb-6">Join the AgroLink marketplace</p>

    <div id="error-msg" class="hidden bg-red-50 border border-red-200 text-red-700 text-sm rounded-lg px-4 py-3 mb-4"></div>
    <div id="info-msg" class="hidden bg-yellow-50 border border-yellow-200 text-yellow-800 text-sm rounded-lg px-4 py-3 mb-4"></div>

    <form id="reg-form" class="space-y-4">
      <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Full Name</label>
        <input name="name" type="text" required placeholder="Your name"
          class="w-full border border-gray-200 rounded-xl px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400">
      </div>
      <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
        <input name="email" type="email" required placeholder="name@example.com"
          class="w-full border border-gray-200 rounded-xl px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400">
      </div>
      <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Phone (optional)</label>
        <input name="phone" type="tel" placeholder="+237..."
          class="w-full border border-gray-200 rounded-xl px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400">
      </div>
      <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Password</label>
        <input name="password" type="password" required placeholder="Min 6 characters"
          class="w-full border border-gray-200 rounded-xl px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400">
      </div>
      <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">I am a</label>
        <select name="role"
          class="w-full border border-gray-200 rounded-xl px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400">
          <option value="customer">Customer</option>
          <option value="vendor">Vendor (Seller)</option>
          <option value="driver">Delivery Driver</option>
        </select>
      </div>
      <button type="submit" id="submit-btn"
        class="w-full bg-orange-500 hover:bg-orange-600 text-white font-semibold py-3 rounded-xl transition-colors">
        Create Account
      </button>
    </form>
    <p class="text-center text-sm text-gray-500 mt-6">
      Already have an account? <a href="login.php" class="text-orange-600 font-semibold hover:underline">Sign in</a>
    </p>
  </div>
</div>
<script>
document.getElementById('reg-form').addEventListener('submit', async (e) => {
  e.preventDefault();
  const btn  = document.getElementById('submit-btn');
  const err  = document.getElementById('error-msg');
  const info = document.getElementById('info-msg');
  const fd   = new FormData(e.target);
  btn.textContent = 'Creating account...'; btn.disabled = true;
  err.classList.add('hidden'); info.classList.add('hidden');

  try {
    const res  = await fetch('api/register.php', {
      method: 'POST', headers: {'Content-Type':'application/json'},
      body: JSON.stringify({
        name: fd.get('name'), email: fd.get('email'), phone: fd.get('phone'),
        password: fd.get('password'), role: fd.get('role')
      })
    });
    const data = await res.json();
    if (!res.ok) { err.textContent = data.error; err.classList.remove('hidden'); return; }

    const role = data.user.role;
    if (role === 'vendor' || role === 'driver') {
      info.textContent = 'Account created! Your account needs admin approval before you can access the dashboard.';
      info.classList.remove('hidden');
      setTimeout(() => { window.location.href = (role === 'vendor' ? 'vendor.php' : 'driver.php'); }, 2000);
    } else {
      window.location.href = 'customer.php';
    }
  } catch (ex) {
    err.textContent = 'Network error. Please try again.'; err.classList.remove('hidden');
  } finally {
    btn.textContent = 'Create Account'; btn.disabled = false;
  }
});
</script>
</body></html>
