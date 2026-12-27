<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';
requireRole(['manager']);

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'add') {
        $name     = trim($_POST['name'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $role     = $_POST['role'] ?? 'waiter';

        if ($name !== '' && $username !== '' && strlen($password) >= 6) {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            try {
                $pdo->prepare("INSERT INTO users (name, username, password, role, is_active) VALUES (?, ?, ?, ?, 1)")
                    ->execute([$name, $username, $hash, $role]);
                $message = "Akun $username berhasil dibuat.";
            } catch (Exception $e) {
                $message = "Username sudah digunakan.";
            }
        } else {
            $message = "Password minimal 6 karakter.";
        }
    } elseif ($action === 'toggle' && isset($_POST['id'])) {
        $id = (int)$_POST['id'];
        if ($id !== (int)$_SESSION['user_id']) {
            $pdo->prepare("UPDATE users SET is_active = IF(is_active = 1, 0, 1) WHERE id = ?")->execute([$id]);
            $message = "Status akun berhasil diubah.";
        }
    }
}

$users = $pdo->query("SELECT id, name, username, role, is_active, created_at FROM users ORDER BY role ASC, name ASC")->fetchAll();

$page_title = 'Kelola Akun Staf - Smart Warung';
include '../includes/header.php';
?>

<div class="mb-6 flex justify-between items-center">
    <h1 class="text-2xl font-bold text-slate-800">Kelola Akun Staf</h1>
    <a href="index.php" class="text-sm text-slate-600 hover:underline">&larr; Kembali ke Dashboard</a>
</div>

<?php if ($message): ?>
    <div class="mb-4 p-3 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm"><?= e($message); ?></div>
<?php endif; ?>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Form Tambah Staf -->
    <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm h-fit">
        <h2 class="text-base font-bold text-slate-800 mb-4">Tambah Akun Staf</h2>
        <form method="POST" class="space-y-3 text-sm">
            <input type="hidden" name="action" value="add">
            <div>
                <label class="block font-medium mb-1">Nama Lengkap</label>
                <input type="text" name="name" required class="w-full px-3 py-2 border border-slate-300 rounded-lg">
            </div>
            <div>
                <label class="block font-medium mb-1">Username</label>
                <input type="text" name="username" required class="w-full px-3 py-2 border border-slate-300 rounded-lg">
            </div>
            <div>
                <label class="block font-medium mb-1">Password</label>
                <input type="password" name="password" minlength="6" required class="w-full px-3 py-2 border border-slate-300 rounded-lg">
            </div>
            <div>
                <label class="block font-medium mb-1">Role / Hak Akses</label>
                <select name="role" class="w-full px-3 py-2 border border-slate-300 rounded-lg">
                    <option value="cashier">Kasir</option>
                    <option value="kitchen">Dapur</option>
                    <option value="waiter">Waiter</option>
                    <option value="manager">Manajer</option>
                </select>
            </div>
            <button type="submit" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-semibold py-2 rounded-lg">
                + Buat Akun
            </button>
        </form>
    </div>

    <!-- Tabel Daftar Staf -->
    <div class="lg:col-span-2 bg-white p-5 rounded-2xl border border-slate-200 shadow-sm overflow-x-auto">
        <h2 class="text-base font-bold text-slate-800 mb-4">Daftar Akun Staf</h2>
        <table class="w-full text-sm text-left">
            <thead class="text-xs text-slate-500 uppercase border-b border-slate-200">
                <tr>
                    <th class="py-2 pr-3">Nama</th>
                    <th class="py-2 pr-3">Username</th>
                    <th class="py-2 pr-3">Role</th>
                    <th class="py-2 pr-3">Status</th>
                    <th class="py-2">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php foreach ($users as $u): ?>
                    <tr>
                        <td class="py-3 pr-3 font-medium"><?= e($u['name']); ?></td>
                        <td class="py-3 pr-3 text-slate-600"><?= e($u['username']); ?></td>
                        <td class="py-3 pr-3 uppercase text-xs font-semibold"><?= e($u['role']); ?></td>
                        <td class="py-3 pr-3">
                            <span class="px-2 py-0.5 text-xs rounded-full font-medium <?= $u['is_active'] ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-700'; ?>">
                                <?= $u['is_active'] ? 'Aktif' : 'Nonaktif'; ?>
                            </span>
                        </td>
                        <td class="py-3">
                            <?php if ($u['id'] !== $_SESSION['user_id']): ?>
                                <form method="POST">
                                    <input type="hidden" name="action" value="toggle">
                                    <input type="hidden" name="id" value="<?= $u['id']; ?>">
                                    <button type="submit" class="text-xs px-2.5 py-1 border border-slate-300 rounded hover:bg-slate-50">
                                        <?= $u['is_active'] ? 'Nonaktifkan' : 'Aktifkan'; ?>
                                    </button>
                                </form>
                            <?php else: ?>
                                <span class="text-xs text-slate-400">Akun Anda</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include '../includes/footer.php'; ?>