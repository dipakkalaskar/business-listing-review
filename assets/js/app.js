/**
 * Business Listing & Rating System
 * app.js — jQuery + AJAX logic
 */

$(function () {

    'use strict';

    /* ============================================================
       Globals
    ============================================================ */

    var businessModal   = new bootstrap.Modal(document.getElementById('businessModal'));
    var deleteModal     = new bootstrap.Modal(document.getElementById('deleteModal'));
    var ratingModal     = new bootstrap.Modal(document.getElementById('ratingModal'));
    var toastEl         = document.getElementById('toastMsg');
    var toast           = new bootstrap.Toast(toastEl, { delay: 3500 });

    var pendingDeleteId   = null;
    var pendingDeleteName = null;
    var ratyScore         = 0;

    /* ============================================================
       Custom Half-Star Picker
       Replaces Raty for the rating modal — snaps to 0.5 increments
    ============================================================ */

    function buildStarPicker(container, onSelect) {
        var $wrap = $(container);
        $wrap.empty().addClass('star-picker');

        for (var i = 1; i <= 5; i++) {
            $wrap.append(
                '<span class="sp-star" data-val="' + i + '">' +
                    '<span class="sp-half sp-left"  data-score="' + (i - 0.5) + '"></span>' +
                    '<span class="sp-half sp-right" data-score="' + i + '"></span>' +
                    '<i class="bi bi-star-fill sp-icon"></i>' +
                '</span>'
            );
        }

        // Hover
        $wrap.on('mouseenter', '.sp-half', function () {
            var hovered = parseFloat($(this).data('score'));
            highlightStars($wrap, hovered);
        });

        $wrap.on('mouseleave', function () {
            highlightStars($wrap, ratyScore);
        });

        // Click
        $wrap.on('click', '.sp-half', function () {
            ratyScore = parseFloat($(this).data('score'));
            highlightStars($wrap, ratyScore);
            if (typeof onSelect === 'function') onSelect(ratyScore);
        });
    }
    

    function highlightStars($wrap, score) {
        $wrap.find('.sp-star').each(function () {
            var val   = parseFloat($(this).data('val'));
            var $icon = $(this).find('.sp-icon');

            $icon.removeClass('bi-star-fill bi-star-half bi-star');

            if (score >= val) {
                $icon.addClass('bi-star-fill');           // full star
            } else if (score >= val - 0.5) {
                $icon.addClass('bi-star-half');            // half star
            } else {
                $icon.addClass('bi-star');                 // empty star
            }
        });
    }

    function resetStarPicker($wrap) {
        ratyScore = 0;
        highlightStars($wrap, 0);
    }

    /* ============================================================
       Utility helpers
    ============================================================ */

    function showToast(message, type) {
        type = type || 'success';
        $(toastEl).removeClass('bg-success bg-danger bg-primary');
        if (type === 'success') $(toastEl).addClass('bg-success');
        else if (type === 'danger') $(toastEl).addClass('bg-danger');
        else $(toastEl).addClass('bg-primary');
        $('#toastBody').text(message);
        toast.show();
    }

    function setLoading(btn, loading) {
        var $btn = $(btn);
        if (loading) {
            $btn.find('.btn-text').addClass('d-none');
            $btn.find('.btn-spinner').removeClass('d-none');
            $btn.prop('disabled', true);
        } else {
            $btn.find('.btn-text').removeClass('d-none');
            $btn.find('.btn-spinner').addClass('d-none');
            $btn.prop('disabled', false);
        }
    }

    function escapeHtml(str) {
        return $('<div/>').text(str).html();
    }

    function renderStarsReadonly(rating, container) {
        rating = parseFloat(rating) || 0;
        var html = '<span class="ro-stars">';
        for (var i = 1; i <= 5; i++) {
            if (rating >= i) {
                html += '<i class="bi bi-star-fill"></i>';
            } else if (rating >= i - 0.5) {
                html += '<i class="bi bi-star-half"></i>';
            } else {
                html += '<i class="bi bi-star"></i>';
            }
        }
        html += '</span>';
        $(container).html(html);
    }

    function buildTableRow(b) {
        var avgRating = parseFloat(b.average_rating) || 0;
        var starId    = 'stars-' + b.id;
        var countHtml = b.rating_count > 0
            ? '<span class="rating-count">(' + b.rating_count + ')</span>'
            : '<span class="rating-count">(no ratings)</span>';

        return [
            '<tr data-id="' + b.id + '">',
                '<td><span class="biz-id">' + b.id + '</span></td>',
                '<td class="biz-name">' + escapeHtml(b.name) + '</td>',
                '<td class="d-none d-md-table-cell text-muted">' + escapeHtml(b.address) + '</td>',
                '<td class="d-none d-lg-table-cell">' + escapeHtml(b.phone) + '</td>',
                '<td class="d-none d-lg-table-cell text-muted">' + escapeHtml(b.email) + '</td>',
                '<td class="rating-cell" data-id="' + b.id + '" data-name="' + escapeHtml(b.name) + '" title="Click to rate">',
                    '<span id="' + starId + '" class="raty-stars-wrap d-inline-block"></span>',
                    '(' + avgRating + ')',
                '</td>',
                '<td class="text-center">',
                    '<button class="action-btn btn-edit me-1" data-id="' + b.id + '" title="Edit">',
                        '<i class="bi bi-pencil"></i>',
                    '</button>',
                    '<button class="action-btn btn-delete" data-id="' + b.id + '" data-name="' + escapeHtml(b.name) + '" title="Delete">',
                        '<i class="bi bi-trash3"></i>',
                    '</button>',
                '</td>',
            '</tr>'
        ].join('');
    }

    /* ============================================================
       Load / Render businesses
    ============================================================ */

    function loadBusinesses() {
        $('#loadingRow').show();
        $('#emptyState').addClass('d-none');
        $('#businessTable').show();

        $.ajax({
            url     : 'ajax/business.php',
            method  : 'POST',
            data    : { action: 'list' },
            dataType: 'json',
            success : function (res) {
                $('#loadingRow').hide();

                if (!res.success) {
                    showToast(res.message || 'Failed to load businesses.', 'danger');
                    return;
                }

                renderBusinessList(res.businesses);
            },
            error: function () {
                $('#loadingRow').hide();
                showToast('Server error while loading businesses.', 'danger');
            }
        });
    }

    function renderBusinessList(businesses) {
        var $tbody = $('#businessTableBody');
        $tbody.find('tr:not(#loadingRow)').remove();

        $('#totalCount').text(businesses.length);

        if (businesses.length === 0) {
            $('#businessTable').hide();
            $('#emptyState').removeClass('d-none');
            return;
        }

        $('#businessTable').show();
        $('#emptyState').addClass('d-none');

        $.each(businesses, function (i, b) {
            var $row = $(buildTableRow(b));
            $tbody.append($row);
            // Init read-only Raty stars after row is in DOM
            renderStarsReadonly(b.average_rating, '#stars-' + b.id);
        });
    }

    /* ============================================================
       Search / Filter
    ============================================================ */

    $('#searchInput').on('input', function () {
        var term = $(this).val().toLowerCase().trim();
        var visible = 0;

        $('#businessTableBody tr:not(#loadingRow)').each(function () {
            var text = $(this).text().toLowerCase();
            if (text.indexOf(term) > -1) {
                $(this).show();
                visible++;
            } else {
                $(this).hide();
            }
        });

        if (visible === 0 && term !== '') {
            $('#emptyState').removeClass('d-none');
        } else {
            $('#emptyState').addClass('d-none');
        }
    });

    /* ============================================================
       Add Business — open modal
    ============================================================ */

    function openAddModal() {
        $('#businessId').val('');
        $('#businessName, #businessAddress, #businessPhone, #businessEmail').val('');
        $('#businessFormError').addClass('d-none').text('');
        $('#businessModalLabel').html('<i class="bi bi-building me-2"></i>Add Business');
        businessModal.show();
    }

    $('#btnAddBusiness, #btnAddBusinessNav').on('click', openAddModal);

    /* ============================================================
       Edit Business — prefill and open modal
    ============================================================ */

    $(document).on('click', '.btn-edit', function () {
        var id = $(this).data('id');

        $.ajax({
            url     : 'ajax/business.php',
            method  : 'POST',
            data    : { action: 'get', id: id },
            dataType: 'json',
            success : function (res) {
                if (!res.success) {
                    showToast(res.message || 'Failed to load business.', 'danger');
                    return;
                }

                var b = res.business;
                $('#businessId').val(b.id);
                $('#businessName').val(b.name);
                $('#businessAddress').val(b.address);
                $('#businessPhone').val(b.phone);
                $('#businessEmail').val(b.email);
                $('#businessFormError').addClass('d-none').text('');
                $('#businessModalLabel').html('<i class="bi bi-pencil me-2"></i>Edit Business');
                businessModal.show();
            },
            error: function () {
                showToast('Server error.', 'danger');
            }
        });
    });

    /* ============================================================
       Save Business (Add / Update)
    ============================================================ */

    $('#saveBusinessBtn').on('click', function () {
        var id      = $('#businessId').val();
        var name    = $.trim($('#businessName').val());
        var address = $.trim($('#businessAddress').val());
        var phone   = $.trim($('#businessPhone').val());
        var email   = $.trim($('#businessEmail').val());

        // Client-side validation
        if (!name || !address || !phone || !email) {
            $('#businessFormError').removeClass('d-none').text('All fields are required.');
            return;
        }

        var action = id ? 'update' : 'add';
        var data   = { action: action, name: name, address: address, phone: phone, email: email };
        if (id) data.id = id;

        setLoading('#saveBusinessBtn', true);
        $('#businessFormError').addClass('d-none');

        $.ajax({
            url     : 'ajax/business.php',
            method  : 'POST',
            data    : data,
            dataType: 'json',
            success : function (res) {
                setLoading('#saveBusinessBtn', false);

                if (!res.success) {
                    $('#businessFormError').removeClass('d-none').text(res.message);
                    return;
                }

                businessModal.hide();
                showToast(res.message, 'success');

                if (action === 'add') {
                    prependBusinessRow(res.business);
                } else {
                    updateBusinessRow(res.business);
                }
            },
            error: function () {
                setLoading('#saveBusinessBtn', false);
                $('#businessFormError').removeClass('d-none').text('Server error. Please try again.');
            }
        });
    });

    function prependBusinessRow(b) {
        b.average_rating = 0;
        b.rating_count   = 0;

        var $row = $(buildTableRow(b)).addClass('row-new');
        $('#businessTableBody').append($row);
        renderStarsReadonly(0, '#stars-' + b.id);

        // Update count
        var current = parseInt($('#totalCount').text(), 10) || 0;
        $('#totalCount').text(current + 1);
        $('#businessTable').show();
        $('#emptyState').addClass('d-none');
    }

    function updateBusinessRow(b) {
        var $row = $('#businessTableBody tr[data-id="' + b.id + '"]');
        if (!$row.length) return;

        $row.find('td').eq(1).text(b.name);
        $row.find('td').eq(2).text(b.address);
        $row.find('td').eq(3).text(b.phone);
        $row.find('td').eq(4).text(b.email);

        // Update edit/delete button data
        $row.find('.btn-edit').data('id', b.id);
        $row.find('.btn-delete').data('id', b.id).data('name', b.name);
        $row.find('.rating-cell').data('name', b.name);

        $row.addClass('row-updated');
        setTimeout(function () { $row.removeClass('row-updated'); }, 900);
    }

    /* ============================================================
       Delete Business
    ============================================================ */

    $(document).on('click', '.btn-delete', function () {
        pendingDeleteId   = $(this).data('id');
        pendingDeleteName = $(this).data('name');
        $('#deleteBusinessName').text(pendingDeleteName);
        deleteModal.show();
    });

    $('#confirmDeleteBtn').on('click', function () {
        if (!pendingDeleteId) return;

        setLoading('#confirmDeleteBtn', true);

        $.ajax({
            url     : 'ajax/business.php',
            method  : 'POST',
            data    : { action: 'delete', id: pendingDeleteId },
            dataType: 'json',
            success : function (res) {
                setLoading('#confirmDeleteBtn', false);

                if (!res.success) {
                    showToast(res.message || 'Delete failed.', 'danger');
                    deleteModal.hide();
                    return;
                }

                // Animate out and remove row
                var $row = $('#businessTableBody tr[data-id="' + pendingDeleteId + '"]');
                $row.fadeOut(250, function () {
                    $(this).remove();

                    var remaining = $('#businessTableBody tr:not(#loadingRow):visible').length;
                    $('#totalCount').text(remaining);

                    if (remaining === 0) {
                        $('#businessTable').hide();
                        $('#emptyState').removeClass('d-none');
                    }
                });

                deleteModal.hide();
                showToast(res.message, 'success');
                pendingDeleteId   = null;
                pendingDeleteName = null;
            },
            error: function () {
                setLoading('#confirmDeleteBtn', false);
                showToast('Server error.', 'danger');
                deleteModal.hide();
            }
        });
    });

    /* ============================================================
       Rating Modal — open on rating cell click
    ============================================================ */

    $(document).on('click', '.rating-cell', function () {
        var id   = $(this).data('id');
        var name = $(this).data('name');

        ratyScore = 0;
        $('#ratingBusinessId').val(id);
        $('#ratingBusinessName').text(name);
        $('#ratingName, #ratingEmail, #ratingPhone').val('');
        $('#ratingFormError').addClass('d-none').text('');
        $('#ratingValueLabel').text('Select a rating');

        // Build custom half-star picker (snaps to 0.5 increments)
        buildStarPicker('#ratyStar', function (score) {
            $('#ratingValueLabel').text(score.toFixed(1) + ' / 5 stars');
        });
        resetStarPicker($('#ratyStar'));
        $('#ratingValueLabel').text('Select a rating');

        ratingModal.show();
    });

    /* ============================================================
       Submit Rating
    ============================================================ */

    $('#submitRatingBtn').on('click', function () {
        var businessId = $('#ratingBusinessId').val();
        var name       = $.trim($('#ratingName').val());
        var email      = $.trim($('#ratingEmail').val());
        var phone      = $.trim($('#ratingPhone').val());
        var rating     = ratyScore;

        // Client-side validation
        var errors = [];
        if (!name)   errors.push('Name is required.');
        if (!email)  errors.push('Email is required.');
        if (!phone)  errors.push('Phone is required.');
        if (!rating) errors.push('Please select a star rating.');

        if (errors.length > 0) {
            $('#ratingFormError').removeClass('d-none').text(errors.join(' '));
            return;
        }

        setLoading('#submitRatingBtn', true);
        $('#ratingFormError').addClass('d-none');

        $.ajax({
            url     : 'ajax/rating.php',
            method  : 'POST',
            data    : {
                action      : 'submit',
                business_id : businessId,
                name        : name,
                email       : email,
                phone       : phone,
                rating      : rating
            },
            dataType: 'json',
            success : function (res) {
                setLoading('#submitRatingBtn', false);

                if (!res.success) {
                    $('#ratingFormError').removeClass('d-none').text(res.message);
                    return;
                }

                ratingModal.hide();
                showToast(res.message, 'success');

                // Real-time update of average rating in table
                updateRatingCell(res.business_id, res.average_rating, res.rating_count);
            },
            error: function () {
                setLoading('#submitRatingBtn', false);
                $('#ratingFormError').removeClass('d-none').text('Server error. Please try again.');
            }
        });
    });

    function updateRatingCell(businessId, avgRating, ratingCount) {
        var $row    = $('#businessTableBody tr[data-id="' + businessId + '"]');
        var $cell   = $row.find('.rating-cell');
        var starId  = 'stars-' + businessId;
        var countHtml = ratingCount > 0
            ? '<span class="rating-count">(' + ratingCount + ')</span>'
            : '<span class="rating-count">(no ratings)</span>';

        // Rebuild stars container
        $cell.html('<span id="' + starId + '" class="raty-stars-wrap d-inline-block"></span>' + countHtml);
        renderStarsReadonly(avgRating, '#' + starId);

        // Flash the row to indicate update
        $row.addClass('row-updated');
        setTimeout(function () { $row.removeClass('row-updated'); }, 900);
    }

    /* ============================================================
       Clear modal forms on hide
    ============================================================ */

    $('#businessModal').on('hidden.bs.modal', function () {
        $('#businessId').val('');
        $('#businessName, #businessAddress, #businessPhone, #businessEmail').val('');
        $('#businessFormError').addClass('d-none');
        setLoading('#saveBusinessBtn', false);
    });

    $('#ratingModal').on('hidden.bs.modal', function () {
        ratyScore = 0;
        $('#ratingName, #ratingEmail, #ratingPhone').val('');
        $('#ratingFormError').addClass('d-none');
        $('#ratingValueLabel').text('Select a rating');
        setLoading('#submitRatingBtn', false);
        resetStarPicker($('#ratyStar'));
    });

    $('#deleteModal').on('hidden.bs.modal', function () {
        setLoading('#confirmDeleteBtn', false);
    });

    /* ============================================================
       Keyboard: submit modals on Enter
    ============================================================ */

    $('#businessModal').on('keydown', function (e) {
        if (e.key === 'Enter' && !$(e.target).is('textarea')) {
            $('#saveBusinessBtn').trigger('click');
        }
    });

    $('#ratingModal').on('keydown', function (e) {
        if (e.key === 'Enter') {
            $('#submitRatingBtn').trigger('click');
        }
    });

    /* ============================================================
       Init
    ============================================================ */

    loadBusinesses();

});
