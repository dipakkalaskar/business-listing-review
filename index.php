<?php require_once 'includes/db.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Business Listing &amp; Rating System</title>

    <!-- Bootstrap 5 -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" />
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" />

    <link rel="stylesheet" href="assets/css/style.css" />
</head>
<body>

<!-- ===================== NAV ===================== -->
<nav class="navbar navbar-dark navbar-expand-lg sticky-top" id="mainNav">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2" href="#">
            <i class="bi bi-building-check fs-4"></i>
            <span>BizRate</span>
        </a>
        <button class="btn btn-add-nav ms-auto" id="btnAddBusinessNav">
            <i class="bi bi-plus-lg me-1"></i> Add Business
        </button>
    </div>
</nav>

<!-- ===================== HERO ===================== -->
<section class="hero-section">
    <div class="container">
        <h1 class="hero-title">Business Directory</h1>
        <p class="hero-sub">Discover, rate, and manage local businesses in one place.</p>
    </div>
</section>

<!-- ===================== MAIN ===================== -->
<main class="container py-4">

    <!-- Top Bar -->
    <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
        <div class="d-flex align-items-center gap-2">
            <span class="section-label">All Businesses</span>
            <span class="badge bg-primary rounded-pill" id="totalCount">0</span>
        </div>
        <div class="d-flex gap-2">
            <div class="input-group search-box">
                <span class="input-group-text bg-transparent border-end-0">
                    <i class="bi bi-search text-muted"></i>
                </span>
                <input type="text" class="form-control border-start-0" id="searchInput" placeholder="Search businesses…" />
            </div>
            <button class="btn btn-primary d-none d-md-inline-flex align-items-center gap-1" id="btnAddBusiness">
                <i class="bi bi-plus-lg"></i> Add Business
            </button>
        </div>
    </div>

    <!-- Toast -->
    <div class="toast-container position-fixed bottom-0 end-0 p-3" style="z-index:9999">
        <div id="toastMsg" class="toast align-items-center text-white border-0" role="alert" aria-live="assertive" aria-atomic="true">
            <div class="d-flex">
                <div class="toast-body" id="toastBody">Saved!</div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
            </div>
        </div>
    </div>

    <!-- Table Card -->
    <div class="card table-card">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" id="businessTable">
                    <thead>
                        <tr>
                            <th width="50">#</th>
                            <th>Business Name</th>
                            <th class="d-none d-md-table-cell">Address</th>
                            <th class="d-none d-lg-table-cell">Phone</th>
                            <th class="d-none d-lg-table-cell">Email</th>
                            <th width="160">Rating</th>
                            <th width="130" class="text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="businessTableBody">
                        <tr id="loadingRow">
                            <td colspan="7" class="text-center py-5 text-muted">
                                <div class="spinner-border spinner-border-sm me-2" role="status"></div>
                                Loading businesses…
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Empty state (hidden by default) -->
    <div id="emptyState" class="empty-state d-none text-center py-5">
        <i class="bi bi-building-slash fs-1 text-muted mb-3 d-block"></i>
        <h5 class="text-muted">No businesses found</h5>
        <p class="text-muted small">Try a different search or add a new business.</p>
    </div>
</main>

<!-- ====================================================
     MODAL — Add / Edit Business
===================================================== -->
<div class="modal fade" id="businessModal" tabindex="-1" aria-labelledby="businessModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="businessModalLabel">
                    <i class="bi bi-building me-2"></i>Add Business
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-danger d-none" id="businessFormError" role="alert"></div>
                <input type="hidden" id="businessId" />

                <div class="mb-3">
                    <label for="businessName" class="form-label">Business Name <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="businessName" placeholder="e.g. The Tech Hub" maxlength="150" required />
                </div>
                <div class="mb-3">
                    <label for="businessAddress" class="form-label">Address <span class="text-danger">*</span></label>
                    <textarea class="form-control" id="businessAddress" rows="2" placeholder="Street, City, State, ZIP"></textarea>
                </div>
                <div class="row g-3">
                    <div class="col-sm-6">
                        <label for="businessPhone" class="form-label">Phone <span class="text-danger">*</span></label>
                        <input type="tel" class="form-control" id="businessPhone" placeholder="9876543210" maxlength="20" />
                    </div>
                    <div class="col-sm-6">
                        <label for="businessEmail" class="form-label">Email <span class="text-danger">*</span></label>
                        <input type="email" class="form-control" id="businessEmail" placeholder="info@example.com" maxlength="100" />
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="saveBusinessBtn">
                    <span class="btn-text"><i class="bi bi-floppy me-1"></i>Save</span>
                    <span class="btn-spinner d-none spinner-border spinner-border-sm" role="status"></span>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ====================================================
     MODAL — Delete Confirmation
===================================================== -->
<div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <div class="modal-header border-0">
                <h5 class="modal-title text-danger" id="deleteModalLabel">
                    <i class="bi bi-trash3 me-2"></i>Delete Business
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="mb-0">Are you sure you want to delete <strong id="deleteBusinessName"></strong>? This will also remove all its ratings.</p>
            </div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger btn-sm" id="confirmDeleteBtn">
                    <span class="btn-text"><i class="bi bi-trash3 me-1"></i>Delete</span>
                    <span class="btn-spinner d-none spinner-border spinner-border-sm" role="status"></span>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ====================================================
     MODAL — Rating
===================================================== -->
<div class="modal fade" id="ratingModal" tabindex="-1" aria-labelledby="ratingModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title" id="ratingModalLabel">
                        <i class="bi bi-star-half me-2"></i>Rate this Business
                    </h5>
                    <small class="text-muted" id="ratingBusinessName"></small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-danger d-none" id="ratingFormError" role="alert"></div>
                <input type="hidden" id="ratingBusinessId" />

                <!-- Stars -->
                <div class="mb-4 text-center">
                    <label class="form-label d-block mb-2">Your Rating <span class="text-danger">*</span></label>
                    <div id="ratyStar" class="d-inline-block"></div>
                    <div class="small text-muted mt-1" id="ratingValueLabel">Select a rating</div>
                </div>

                <div class="mb-3">
                    <label for="ratingName" class="form-label">Your Name <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="ratingName" placeholder="John Doe" maxlength="100" />
                </div>
                <div class="row g-3">
                    <div class="col-sm-6">
                        <label for="ratingEmail" class="form-label">Email <span class="text-danger">*</span></label>
                        <input type="email" class="form-control" id="ratingEmail" placeholder="you@example.com" maxlength="100" />
                    </div>
                    <div class="col-sm-6">
                        <label for="ratingPhone" class="form-label">Phone <span class="text-danger">*</span></label>
                        <input type="tel" class="form-control" id="ratingPhone" placeholder="9876543210" maxlength="20" />
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-warning" id="submitRatingBtn">
                    <span class="btn-text"><i class="bi bi-star-fill me-1"></i>Submit Rating</span>
                    <span class="btn-spinner d-none spinner-border spinner-border-sm" role="status"></span>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ===================== SCRIPTS ===================== -->
<script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/app.js"></script>
</body>
</html>
