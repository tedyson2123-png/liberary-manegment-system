<?php
/**
 * Admin: Site Settings
 * Admin can change the library name, contact info, fine rate, and other site-wide values.
 */
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
requireAdmin();

require_once __DIR__ . '/../models/Setting.php';

$pageTitle   = 'Site Settings';
$settingModel = new Setting();
$settings    = $settingModel->getAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<!-- Page Header -->
<div class="d-flex align-items-center justify-content-between mb-4">
    <div>
        <h4 class="fw-700 mb-1"><i class="bi bi-gear-fill me-2 text-primary"></i>Site Settings</h4>
        <p class="text-muted small mb-0">Control the library name, contact details, and system rules.</p>
    </div>
</div>

<form action="<?= BASE_URL ?>/actions/save_settings.php" method="POST">

    <div class="row g-4">

        <!-- ── Branding ── -->
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header">
                    <i class="bi bi-building me-2"></i>Library Branding
                </div>
                <div class="card-body">

                    <div class="mb-3">
                        <label class="form-label fw-600">
                            Library Name <span class="text-danger">*</span>
                        </label>
                        <input type="text" name="site_name" class="form-control" required
                               value="<?= htmlspecialchars($settings['site_name']) ?>"
                               placeholder="e.g. LibraryMS">
                        <div class="form-text">Appears in the navbar, browser tab, and homepage.</div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-600">Subtitle / Tagline</label>
                        <input type="text" name="site_subtitle" class="form-control"
                               value="<?= htmlspecialchars($settings['site_subtitle']) ?>"
                               placeholder="e.g. Online Library System">
                        <div class="form-text">Shown below the library name in the navbar and homepage.</div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-600">Footer Text</label>
                        <input type="text" name="footer_text" class="form-control"
                               value="<?= htmlspecialchars($settings['footer_text']) ?>"
                               placeholder="e.g. LibraryMS — All rights reserved.">
                        <div class="form-text">Shown at the bottom of the homepage footer.</div>
                    </div>

                </div>
            </div>
        </div>

        <!-- ── Contact Info ── -->
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header">
                    <i class="bi bi-telephone me-2"></i>Contact Information
                </div>
                <div class="card-body">

                    <div class="mb-3">
                        <label class="form-label fw-600">Email Address</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                            <input type="email" name="site_email" class="form-control"
                                   value="<?= htmlspecialchars($settings['site_email']) ?>"
                                   placeholder="library@example.com">
                        </div>
                        <div class="form-text">Shown in the homepage header and footer.</div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-600">Phone Number</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-telephone"></i></span>
                            <input type="text" name="site_phone" class="form-control"
                                   value="<?= htmlspecialchars($settings['site_phone']) ?>"
                                   placeholder="+251 000 000 000">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-600">Address / Location</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-geo-alt"></i></span>
                            <input type="text" name="site_address" class="form-control"
                                   value="<?= htmlspecialchars($settings['site_address']) ?>"
                                   placeholder="e.g. Main Campus, Building A">
                        </div>
                    </div>

                </div>
            </div>
        </div>

        <!-- ── Library Rules ── -->
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header">
                    <i class="bi bi-sliders me-2"></i>Library Rules
                </div>
                <div class="card-body">

                    <div class="mb-3">
                        <label class="form-label fw-600">
                            Fine Rate (ETB per overdue day) <span class="text-danger">*</span>
                        </label>
                        <div class="input-group">
                            <span class="input-group-text">ETB</span>
                            <input type="number" name="fine_per_day" class="form-control"
                                   min="0" step="0.5" required
                                   value="<?= htmlspecialchars($settings['fine_per_day']) ?>">
                            <span class="input-group-text">/ day</span>
                        </div>
                        <div class="form-text">Charged automatically when a book is returned late.</div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-600">
                            Maximum Borrow Period (days) <span class="text-danger">*</span>
                        </label>
                        <div class="input-group">
                            <input type="number" name="max_borrow_days" class="form-control"
                                   min="1" max="365" required
                                   value="<?= htmlspecialchars($settings['max_borrow_days']) ?>">
                            <span class="input-group-text">days</span>
                        </div>
                        <div class="form-text">Maximum number of days a member can borrow a book.</div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-600">
                            Reservation Pickup Window (days) <span class="text-danger">*</span>
                        </label>
                        <div class="input-group">
                            <input type="number" name="pickup_days" class="form-control"
                                   min="1" max="30" required
                                   value="<?= htmlspecialchars($settings['pickup_days']) ?>">
                            <span class="input-group-text">days</span>
                        </div>
                        <div class="form-text">How many days a notified member has to collect a reserved book before it expires.</div>
                    </div>

                </div>
            </div>
        </div>

        <!-- ── Preview ── -->
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header">
                    <i class="bi bi-eye me-2"></i>Live Preview
                </div>
                <div class="card-body">
                    <p class="text-muted small mb-3">This is how your library name appears in the navbar:</p>

                    <!-- Navbar preview -->
                    <div style="background:#003580;border-radius:8px;padding:14px 18px;display:flex;align-items:center;gap:10px;margin-bottom:16px;">
                        <div style="width:36px;height:36px;background:#c8960c;border-radius:4px;display:flex;align-items:center;justify-content:center;">
                            <i class="bi bi-book-half text-white"></i>
                        </div>
                        <div>
                            <div id="previewName" style="color:#fff;font-weight:700;font-size:.95rem;line-height:1.1;">
                                <?= htmlspecialchars($settings['site_name']) ?>
                            </div>
                            <div id="previewSubtitle" style="color:#c8960c;font-size:.65rem;text-transform:uppercase;letter-spacing:.06em;">
                                <?= htmlspecialchars($settings['site_subtitle']) ?>
                            </div>
                        </div>
                    </div>

                    <!-- Contact preview -->
                    <div class="border rounded p-3 bg-light small">
                        <div class="mb-1">
                            <i class="bi bi-envelope me-2 text-primary"></i>
                            <span id="previewEmail"><?= htmlspecialchars($settings['site_email']) ?></span>
                        </div>
                        <div class="mb-1">
                            <i class="bi bi-telephone me-2 text-primary"></i>
                            <span id="previewPhone"><?= htmlspecialchars($settings['site_phone']) ?></span>
                        </div>
                        <div>
                            <i class="bi bi-geo-alt me-2 text-primary"></i>
                            <span id="previewAddress"><?= htmlspecialchars($settings['site_address']) ?></span>
                        </div>
                    </div>

                    <div class="mt-3 p-2 border rounded bg-light small text-muted text-center" id="previewFooter">
                        &copy; <?= date('Y') ?> <?= htmlspecialchars($settings['footer_text']) ?>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <!-- Save Button -->
    <div class="mt-4 d-flex gap-2">
        <button type="submit" class="btn btn-primary px-5">
            <i class="bi bi-check-circle me-2"></i>Save Settings
        </button>
        <a href="<?= BASE_URL ?>/admin/dashboard.php" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i>Back to Dashboard
        </a>
    </div>

</form>

<script>
// Live preview updates as admin types
function bindPreview(inputName, previewId) {
    const input   = document.querySelector('[name="' + inputName + '"]');
    const preview = document.getElementById(previewId);
    if (!input || !preview) return;
    input.addEventListener('input', () => { preview.textContent = input.value || '—'; });
}

bindPreview('site_name',     'previewName');
bindPreview('site_subtitle', 'previewSubtitle');
bindPreview('site_email',    'previewEmail');
bindPreview('site_phone',    'previewPhone');
bindPreview('site_address',  'previewAddress');

const footerInput   = document.querySelector('[name="footer_text"]');
const footerPreview = document.getElementById('previewFooter');
if (footerInput && footerPreview) {
    footerInput.addEventListener('input', () => {
        footerPreview.innerHTML = '&copy; <?= date('Y') ?> ' + (footerInput.value || '');
    });
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
