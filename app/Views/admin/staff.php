<?php
/**
 * CafeSign - Admin Staff Accounts Management View (ADM-02)
 */
?>
<div style="margin-bottom: var(--space-md);">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
        <div>
            <h1 style="font-size: 1.6rem; font-weight: 800; color: var(--color-text-main); margin-bottom: 4px;">
                👥 Staff Accounts & Permissions (ADM-02)
            </h1>
            <p style="font-size: 0.9rem; color: var(--color-text-muted);">
                Manage Cashier, Barista/Kitchen, and Admin accounts, roles, and passwords
            </p>
        </div>

        <div>
            <button type="button" class="btn btn-primary" onclick="openStaffModal()">
                + Add New Staff
            </button>
        </div>
    </div>
</div>

<!-- Staff Users Table Card -->
<div class="card" style="background: #ffffff; margin-bottom: var(--space-xl);">
    <div class="card-body" style="padding: 0;">
        <div style="overflow-x: auto;">
            <table style="width: 100%; border-collapse: collapse; text-align: start; font-size: 0.92rem;">
                <thead>
                    <tr style="background: var(--color-surface-subtle); border-bottom: 2px solid var(--color-border); color: var(--color-text-main);">
                        <th style="padding: 12px 16px;">#</th>
                        <th style="padding: 12px 16px;">Name</th>
                        <th style="padding: 12px 16px;">Email</th>
                        <th style="padding: 12px 16px;">Role</th>
                        <th style="padding: 12px 16px;">Demo Balance</th>
                        <th style="padding: 12px 16px;">Created At</th>
                        <th style="padding: 12px 16px; text-align: end;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $u): ?>
                        <tr style="border-bottom: 1px solid var(--color-border-subtle);">
                            <td style="padding: 12px 16px; font-weight: 700; color: var(--color-text-muted);"><?= (int)$u['id'] ?></td>
                            <td style="padding: 12px 16px; font-weight: 800; color: var(--color-text-main);">
                                <?= e($u['name']) ?>
                            </td>
                            <td style="padding: 12px 16px; font-family: monospace; color: var(--color-text-muted);">
                                <?= e($u['email']) ?>
                            </td>
                            <td style="padding: 12px 16px;">
                                <?php
                                $roleBadge = match($u['role']) {
                                    'admin'    => 'background: #fef3c7; color: #92400e; border: 1px solid #fde68a;',
                                    'cashier'  => 'background: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd;',
                                    'kitchen'  => 'background: #dcfce7; color: #166534; border: 1px solid #bbf7d0;',
                                    default    => 'background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1;',
                                };
                                ?>
                                <span class="badge" style="<?= $roleBadge ?> font-weight: 800;">
                                    <?= e(__('role_' . $u['role'])) ?>
                                </span>
                            </td>
                            <td style="padding: 12px 16px; font-weight: 700; color: var(--color-primary);">
                                <?= e(format_price($u['demo_balance'] ?? 0)) ?>
                            </td>
                            <td style="padding: 12px 16px; font-size: 0.82rem; color: var(--color-text-muted);">
                                <?= e($u['created_at']) ?>
                            </td>
                            <td style="padding: 12px 16px; text-align: end;">
                                <button
                                    type="button"
                                    class="btn btn-sm btn-outline"
                                    onclick='editStaff(<?= json_encode($u, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'
                                    style="padding: 4px 10px;"
                                >
                                    ✏️ Edit
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Dialog for Add / Edit Staff Account -->
<div id="staffModal" class="modal-backdrop" style="display: none; position: fixed; inset: 0; background: rgba(30,19,12,0.6); z-index: 9999; align-items: center; justify-content: center; padding: var(--space-md);">
    <div class="card" style="width: 100%; max-width: 500px; background: #ffffff; box-shadow: var(--shadow-lg);">
        <div class="card-body" style="padding: var(--space-lg);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: var(--space-md); border-bottom: 1px solid var(--color-border); padding-bottom: 8px;">
                <h2 id="staffModalTitle" style="font-size: 1.25rem; font-weight: 800; color: var(--color-text-main); margin: 0;">
                    + Add New Staff
                </h2>
                <button type="button" onclick="closeStaffModal()" style="background: transparent; border: none; font-size: 1.5rem; cursor: pointer; color: var(--color-text-muted);">✕</button>
            </div>

            <form action="<?= e(url('/admin/staff/save')) ?>" method="POST">
                <?= csrf_field() ?>
                <input type="hidden" id="staffId" name="id" value="0">

                <div class="form-group" style="margin-bottom: var(--space-sm);">
                    <label for="staffName" class="form-label" style="font-weight: 700;">Full Name</label>
                    <input type="text" id="staffName" name="name" class="form-control" required placeholder="John Doe">
                </div>

                <div class="form-group" style="margin-bottom: var(--space-sm);">
                    <label for="staffEmail" class="form-label" style="font-weight: 700;">Email Address</label>
                    <input type="email" id="staffEmail" name="email" class="form-control" required placeholder="staff@cafesign.local">
                </div>

                <div class="form-group" style="margin-bottom: var(--space-sm);">
                    <label for="staffRole" class="form-label" style="font-weight: 700;">Role / Permission</label>
                    <select id="staffRole" name="role" class="form-control" required>
                        <option value="cashier">Cashier</option>
                        <option value="kitchen">Barista / Kitchen</option>
                        <option value="admin">Administrator</option>
                        <option value="customer">Customer</option>
                    </select>
                </div>

                <div class="form-group" style="margin-bottom: var(--space-lg);">
                    <label for="staffPassword" class="form-label" style="font-weight: 700;">Password</label>
                    <input type="password" id="staffPassword" name="password" class="form-control" placeholder="Leave blank to keep existing password">
                    <small style="color: var(--color-text-muted); font-size: 0.78rem;">Required only when adding a new user or changing password</small>
                </div>

                <div style="display: flex; gap: var(--space-sm);">
                    <button type="button" class="btn btn-outline" onclick="closeStaffModal()" style="flex: 1;">
                        Cancel
                    </button>
                    <button type="submit" class="btn btn-primary" style="flex: 2;">
                        Save Account
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openStaffModal() {
    document.getElementById('staffModalTitle').textContent = '+ Add New Staff';
    document.getElementById('staffId').value = '0';
    document.getElementById('staffName').value = '';
    document.getElementById('staffEmail').value = '';
    document.getElementById('staffRole').value = 'cashier';
    document.getElementById('staffPassword').value = '';
    document.getElementById('staffPassword').required = true;
    document.getElementById('staffModal').style.display = 'flex';
}

function closeStaffModal() {
    document.getElementById('staffModal').style.display = 'none';
}

function editStaff(user) {
    document.getElementById('staffModalTitle').textContent = '✏️ Edit Account: ' + user.name;
    document.getElementById('staffId').value = user.id;
    document.getElementById('staffName').value = user.name;
    document.getElementById('staffEmail').value = user.email;
    document.getElementById('staffRole').value = user.role;
    document.getElementById('staffPassword').value = '';
    document.getElementById('staffPassword').required = false;
    document.getElementById('staffModal').style.display = 'flex';
}
</script>
