<?php
require_once __DIR__ . '/config/config.php';
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
?><!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>KostyumLumina | Costume Rental</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>
<div id="loginView" class="login-wrap d-none">
  <div class="login-card">
    <div class="brand-mark">KL</div><h2 class="text-center mb-1">KostyumLumina</h2>
    <p class="text-center text-secondary mb-4">Costume Rental Management</p>
    <div id="loginAlert"></div>
    <form id="loginForm">
      <label class="form-label">Username or email</label>
      <input class="form-control mb-3" name="login" required autocomplete="username">
      <label class="form-label">Password</label>
      <input class="form-control mb-3" type="password" name="password" required autocomplete="current-password">
      <button class="btn btn-primary w-100">Sign in</button>
    </form>
  </div>
</div>

<div id="appView" class="d-none">
  <aside class="sidebar">
    <div class="sidebar-brand"><span class="brand-mark small-mark">KL</span><span>KostyumLumina</span></div>
    <div class="small text-white-50 px-3 mt-4 mb-2">MENU</div>
    <nav id="sideNav" class="nav flex-column">
      <button class="nav-link active" data-page="dashboard">▦ <span>Dashboard</span></button>
      <button class="nav-link" data-page="costumes">♧ <span>Costumes</span></button>
      <button class="nav-link staff-only" data-page="rentals">▤ <span>Rentals</span></button>
      <button class="nav-link customer-only" data-page="myrentals">▤ <span>My Rentals</span></button>
      <button class="nav-link staff-only" data-page="returns">↩ <span>Returns</span></button>
      <button class="nav-link staff-only" data-page="users">♙ <span>Customers</span></button>
    </nav>
    <div class="sidebar-bottom"><div id="sideUser" class="small text-white-50 mb-2"></div><button id="logoutBtn" class="btn btn-outline-light btn-sm w-100">Log out</button></div>
  </aside>
  <main class="main-content">
    <header class="topbar"><div><div class="text-secondary small">COSTUME RENTAL SYSTEM</div><h4 id="pageTitle" class="mb-0">Dashboard</h4></div><div class="user-pill"><span class="avatar">KL</span><span id="topUser"></span></div></header>
    <div class="container-fluid p-4"><div id="pageContent"></div></div>
  </main>
</div>

<!-- Costume modal -->
<div class="modal fade" id="costumeModal" tabindex="-1"><div class="modal-dialog modal-lg"><div class="modal-content">
  <form id="costumeForm"><div class="modal-header"><h5 class="modal-title">Costume details</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body"><input type="hidden" name="id">
    <div class="row g-3">
      <div class="col-md-6"><label class="form-label">Costume name</label><input class="form-control" name="costume_name" required></div>
      <div class="col-md-6"><label class="form-label">Size</label><select class="form-select" name="size"><option>XS</option><option>S</option><option selected>M</option><option>L</option><option>XL</option></select></div>
      <div class="col-md-6"><label class="form-label">Daily rate (₱)</label><input class="form-control" name="daily_rate" type="number" min=".01" step=".01" required></div>
      <div class="col-md-6"><label class="form-label">Deposit (₱)</label><input class="form-control" name="deposit" type="number" min="0" step=".01" required></div>
      <div class="col-md-6"><label class="form-label">Availability</label><select class="form-select" name="availability_status"><option>available</option><option>reserved</option><option>rented</option><option>maintenance</option></select></div>
      <div class="col-12"><label class="form-label">Description</label><textarea class="form-control" name="description" rows="3"></textarea></div>
    </div>
  </div><div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Save costume</button></div></form>
</div></div></div>

<!-- Rental modal -->
<div class="modal fade" id="rentalModal" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
  <form id="rentalForm"><div class="modal-header"><h5 class="modal-title">Create reservation</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body">
    <div class="mb-3 staff-only"><label class="form-label">Customer</label><select class="form-select" name="customer_id" id="rentalCustomer"></select></div>
    <div class="mb-3"><label class="form-label">Costume</label><select class="form-select" name="costume_id" id="rentalCostume" required></select></div>
    <div class="mb-3"><label class="form-label">Rental date</label><input class="form-control" type="date" name="rental_date" required></div>
    <div class="mb-3"><label class="form-label">Due date</label><input class="form-control" type="date" name="due_date" required></div>
    <div class="small text-secondary">Rental cost = number of days × daily rate. Deposit is recorded separately.</div>
  </div><div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Submit reservation</button></div></form>
</div></div></div>

<!-- Return modal -->
<div class="modal fade" id="returnModal" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
  <form id="returnForm"><div class="modal-header"><h5 class="modal-title">Process return</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body">
    <div class="mb-3"><label class="form-label">Active rental</label><select class="form-select" name="rental_id" id="returnRental" required></select></div>
    <div class="mb-3"><label class="form-label">Return date</label><input class="form-control" type="date" name="return_date" required></div>
    <div class="mb-3"><label class="form-label">Item condition</label><select class="form-select" name="item_condition"><option value="good">Good</option><option value="damaged">Damaged</option><option value="lost">Lost</option></select></div>
    <div class="mb-3"><label class="form-label">Damage charge (₱)</label><input class="form-control" type="number" min="0" step=".01" name="damage_charge" value="0"></div>
    <div class="small text-secondary">Late fee is calculated at ₱50 per day after the due date. Lost items are charged at least the deposit amount.</div>
  </div><div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Process return</button></div></form>
</div></div></div>

<!-- Customer modal -->
<div class="modal fade" id="customerModal" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
  <form id="customerForm"><div class="modal-header"><h5 class="modal-title">Add customer</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body">
    <div class="mb-3"><label class="form-label">Username / student ID</label><input class="form-control" name="username" required maxlength="30"></div>
    <div class="mb-3"><label class="form-label">Full name</label><input class="form-control" name="name" required></div>
    <div class="mb-3"><label class="form-label">Email</label><input class="form-control" type="email" name="email" required></div>
    <div class="mb-3"><label class="form-label">Temporary password</label><input class="form-control" type="password" name="password" minlength="8" required></div>
  </div><div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Create account</button></div></form>
</div></div></div>

<div class="toast-container position-fixed bottom-0 end-0 p-3"><div id="appToast" class="toast"><div class="toast-body" id="toastText"></div></div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/app.js"></script>
</body></html>
