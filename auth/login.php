<?php
require_once '../config/config.php';
require_once '../config/database.php';

// Jika sudah login, langsung arahkan ke dashboard masing-masing
if (isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } else {
        $stmt = $pdo->prepare("SELECT id, name, username, password, role, is_active FROM users WHERE username = ? LIMIT 1");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && $user['is_active'] == 1 && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id']  = $user['id'];
            $_SESSION['name']     = $user['name'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role']     = $user['role'];

            header('Location: ../index.php');
            exit;
        } else {
            $error = 'Username atau password salah, atau akun tidak aktif.';
        }
    }
}

$page_title = 'Login Staf - Smart Warung';
include '../includes/header.php';
?>

<div class="min-h-[80vh] flex items-center justify-center px-4">
    <div class="w-full max-w-md bg-white p-8 rounded-2xl shadow-lg shadow-slate-200/60 border border-slate-200">
        
        <div class="text-center mb-7">
            <div class="inline-flex items-center justify-center w-12 h-12 rounded-xl bg-blue-600 text-white font-bold text-xl mb-3 shadow-sm">
                SW
            </div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Smart Warung</h1>
            <p class="text-sm text-slate-500 mt-1">Silakan masuk menggunakan akun staf</p>
        </div>

        <?php if ($error): ?>
            <div class="mb-5 p-3.5 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm font-medium">
                <?= htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="" class="space-y-4">
            <div>
                <label for="username" class="block text-sm font-semibold text-slate-700 mb-1.5">Username</label>
                <input type="text" id="username" name="username" required autofocus placeholder="Masukkan username"
                       class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-slate-900 placeholder-slate-400 focus:bg-white focus:outline-none focus:ring-4 focus:ring-blue-500/20 focus:border-blue-600 transition">
            </div>

            <div>
                <label for="password" class="block text-sm font-semibold text-slate-700 mb-1.5">Password</label>
                <input type="password" id="password" name="password" required placeholder="Masukkan password"
                       class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-slate-900 placeholder-slate-400 focus:bg-white focus:outline-none focus:ring-4 focus:ring-blue-500/20 focus:border-blue-600 transition">
            </div>

            <button type="submit"
                    class="w-full mt-2 bg-blue-600 hover:bg-blue-700 active:scale-[0.99] text-white font-bold py-3 rounded-xl shadow-sm transition">
                Masuk
            </button>
        </form>

        <div class="mt-6 p-3.5 rounded-xl bg-slate-50 border border-slate-100 text-center text-xs text-slate-500 space-y-0.5">
            <p>Akun default: <strong class="text-slate-700">manajer / kasir / dapur / waiter</strong></p>
            <p>Password: <strong class="text-slate-700">password</strong></p>
        </div>

    </div>
</div>

<?php include '../includes/footer.php'; ?>  