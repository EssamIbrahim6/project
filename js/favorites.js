/**
 * js/favorites.js - Interactive Favorites Handler
 * Manages optimistic UI updates, AJAX toggle, error handling, duplicate click protection,
 * and clear logged-out feedback with login link.
 */
(function() {
    'use strict';

    // Global namespace setup
    window.Relocate = window.Relocate || {};

    // Helper: Show Bootstrap toast
    function showToast(messageHtml, autoHideDelay = 4500) {
        let toastEl = document.getElementById('relocateToast');
        let msgEl = document.getElementById('toastMessage');

        if (!toastEl) {
            // Create toast container if not already in DOM
            const container = document.createElement('div');
            container.className = 'toast-container position-fixed bottom-0 end-0 p-3';
            container.style.zIndex = '1090';
            container.innerHTML = `
                <div id="relocateToast" class="toast align-items-center border-0 shadow-lg text-white bg-dark" role="alert" aria-live="polite" aria-atomic="true">
                    <div class="d-flex align-items-center">
                        <div id="toastMessage" class="toast-body py-3 px-4"></div>
                        <button type="button" class="btn-close btn-close-white me-3 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
                    </div>
                </div>
            `;
            document.body.appendChild(container);
            toastEl = document.getElementById('relocateToast');
            msgEl = document.getElementById('toastMessage');
        }

        if (msgEl) {
            msgEl.innerHTML = messageHtml;
        }

        if (window.bootstrap && window.bootstrap.Toast) {
            const toast = window.bootstrap.Toast.getOrCreateInstance(toastEl, { delay: autoHideDelay });
            toast.show();
        }
    }
    window.Relocate.showToast = showToast;

    // Helper: Update UI for a favorite button
    function updateFavoriteButtonUI(btn, isFavorited) {
        btn.dataset.favorited = isFavorited ? '1' : '0';
        btn.setAttribute('aria-label', isFavorited ? 'Remove from favorites' : 'Add to favorites');
        btn.setAttribute('title', isFavorited ? 'Remove from favorites' : 'Add to favorites');

        if (isFavorited) {
            btn.classList.add('is-favorited');
        } else {
            btn.classList.remove('is-favorited');
        }

        // Icon inside button
        const icon = btn.querySelector('i');
        if (icon) {
            if (isFavorited) {
                icon.className = 'fa-solid fa-heart text-danger' + (btn.classList.contains('btn-favorite-detail') ? ' me-2' : '');
            } else {
                icon.className = 'fa-regular fa-heart' + (btn.classList.contains('btn-favorite-detail') ? ' me-2' : '');
            }
        }

        // Label inside details button
        const label = btn.querySelector('.fav-label');
        if (label) {
            label.textContent = isFavorited ? 'Saved to Favorites' : 'Save to Favorites';
        }

        // Trigger subtle animation
        btn.classList.add('heart-beat');
        setTimeout(() => btn.classList.remove('heart-beat'), 500);
    }

    // Helper: Update counters in navbar or profile
    function updateBadgeCounters(count) {
        document.querySelectorAll('#navFavoritesCount, #profileFavoritesCount').forEach(badge => {
            badge.textContent = count;
        });
    }

    // Helper: Check if favorites list is empty and show empty state
    function checkFavoritesEmptyState() {
        const container = document.getElementById('favoritesContainer');
        if (container) {
            const remainingCards = container.querySelectorAll('.property-card-col');
            if (remainingCards.length === 0) {
                const emptyState = document.getElementById('favoritesEmptyState');
                if (!emptyState) {
                    const emptyCol = document.createElement('div');
                    emptyCol.className = 'col-12';
                    emptyCol.id = 'favoritesEmptyState';
                    emptyCol.innerHTML = `
                        <div class="text-center py-5 px-3 bg-white rounded-4 border shadow-sm">
                            <div class="avatar-icon bg-light text-muted rounded-circle mx-auto mb-3 d-flex align-items-center justify-content-center" style="width: 80px; height: 80px; font-size: 2rem;">
                                <i class="fa-regular fa-heart"></i>
                            </div>
                            <h4 class="fw-bold mb-2 text-dark">No favorites saved yet</h4>
                            <p class="text-muted mx-auto mb-4" style="max-width: 480px;">
                                Click the heart icon on any property card or details page to bookmark your preferred listings here.
                            </p>
                            <a href="search.php" class="btn btn-primary rounded-pill px-5 py-3 fw-semibold">
                                <i class="fa-solid fa-magnifying-glass me-2"></i>Explore Properties
                            </a>
                        </div>
                    `;
                    container.appendChild(emptyCol);
                }
            }
        }
    }

    // Attach click listeners to all favorite buttons (supports dynamically created ones via event delegation)
    document.addEventListener('click', function(e) {
        const btn = e.target.closest('.favorite-btn, .btn-favorite, .btn-favorite-detail');
        if (!btn) return;

        // Prevent accidental card navigation or link opening
        e.preventDefault();
        e.stopPropagation();

        // 1. Logged-out handling: Show clear notification with login link
        if (!window.Relocate.isLoggedIn) {
            showToast(`
                <div class="d-flex align-items-center gap-2">
                    <i class="fa-solid fa-circle-info text-warning fs-5"></i>
                    <span>Please <a href="login.php" class="text-info fw-bold text-decoration-underline">log in</a> to save properties to your favorites.</span>
                </div>
            `, 5000);
            return;
        }

        // 2. Prevent duplicate clicks while request is in-flight
        if (btn.dataset.loading === '1') {
            return;
        }

        const propertyId = btn.dataset.propertyId || btn.dataset.property;
        if (!propertyId) return;

        const currentlyFav = btn.dataset.favorited === '1';
        const targetFav = !currentlyFav;
        const action = targetFav ? 'add' : 'remove';

        // 3. Optimistic UI update
        updateFavoriteButtonUI(btn, targetFav);
        btn.dataset.loading = '1';

        // Also sync any other buttons for the exact same property on the page
        document.querySelectorAll(`[data-property-id="${propertyId}"], [data-property="${propertyId}"]`).forEach(otherBtn => {
            if (otherBtn !== btn) {
                updateFavoriteButtonUI(otherBtn, targetFav);
            }
        });

        // Get CSRF token
        const csrfToken = window.Relocate.csrfToken ||
            document.querySelector('meta[name="csrf-token"]')?.content ||
            document.querySelector('input[name="csrf_token"]')?.value || '';

        // 4. Perform AJAX POST to favorites.php
        fetch('favorites.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            body: new URLSearchParams({
                'csrf_token': csrfToken,
                'property_id': propertyId,
                'action': action,
                'ajax': '1'
            }).toString()
        })
        .then(async response => {
            if (response.status === 401) {
                const data = await response.json().catch(() => ({}));
                showToast(`
                    <div class="d-flex align-items-center gap-2">
                        <i class="fa-solid fa-circle-info text-warning fs-5"></i>
                        <span>${data.message || 'Please log in to save favorites.'} <a href="login.php" class="text-info fw-bold text-decoration-underline">Log in</a></span>
                    </div>
                `, 5000);
                throw new Error('Not logged in');
            }
            if (!response.ok) {
                const errorData = await response.json().catch(() => ({}));
                throw new Error(errorData.message || 'Server returned error ' + response.status);
            }
            return response.json();
        })
        .then(data => {
            if (data.success) {
                const isFinalFav = !!data.favorited;
                // Confirm server state on all buttons for this property
                document.querySelectorAll(`[data-property-id="${propertyId}"], [data-property="${propertyId}"]`).forEach(b => {
                    updateFavoriteButtonUI(b, isFinalFav);
                });

                // Show success toast feedback
                const feedbackIcon = isFinalFav ? '<i class="fa-solid fa-heart text-danger me-2"></i>' : '<i class="fa-regular fa-heart text-muted me-2"></i>';
                showToast(`${feedbackIcon}<span>${data.message || (isFinalFav ? 'Saved to favorites.' : 'Removed from favorites.')}</span>`, 3000);

                // Update live counters
                if (typeof data.total_favorites !== 'undefined') {
                    updateBadgeCounters(data.total_favorites);
                }

                // If on favorites page or profile favorites tab, and item was removed, animate and remove card
                if (!isFinalFav) {
                    const cardCol = btn.closest('.property-card-col, #fav-card-' + propertyId) || (btn.closest('#saved') ? btn.closest('.col-md-6, .col-lg-4') : null);
                    if (cardCol && (window.location.pathname.endsWith('favorites.php') || btn.closest('#saved'))) {
                        cardCol.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
                        cardCol.style.opacity = '0';
                        cardCol.style.transform = 'scale(0.92)';
                        setTimeout(() => {
                            cardCol.remove();
                            checkFavoritesEmptyState();
                        }, 300);
                    }
                }
            } else {
                // Revert optimistic update
                document.querySelectorAll(`[data-property-id="${propertyId}"], [data-property="${propertyId}"]`).forEach(b => {
                    updateFavoriteButtonUI(b, currentlyFav);
                });
                showToast(`<i class="fa-solid fa-circle-exclamation text-danger me-2"></i><span>${data.message || 'Could not update favorites.'}</span>`, 4000);
            }
        })
        .catch(err => {
            if (err.message !== 'Not logged in') {
                // Revert on error
                document.querySelectorAll(`[data-property-id="${propertyId}"], [data-property="${propertyId}"]`).forEach(b => {
                    updateFavoriteButtonUI(b, currentlyFav);
                });
                showToast(`<i class="fa-solid fa-circle-exclamation text-danger me-2"></i><span>${err.message || 'Network error. Please try again.'}</span>`, 4000);
            }
        })
        .finally(() => {
            btn.dataset.loading = '0';
        });
    });

})();

