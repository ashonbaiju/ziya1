// wishlist.js - Client-side wishlist management using localStorage

const Wishlist = {
    get() {
        const items = localStorage.getItem('ziya_wishlist');
        return items ? JSON.parse(items) : [];
    },
    
    add(product) {
        let items = this.get();
        if (!items.find(item => Number(item.id) === Number(product.id))) {
            items.push(product);
            localStorage.setItem('ziya_wishlist', JSON.stringify(items));
            return true;
        }
        return false;
    },
    
    remove(productId) {
        let items = this.get();
        items = items.filter(item => Number(item.id) !== Number(productId));
        localStorage.setItem('ziya_wishlist', JSON.stringify(items));
    },
    
    toggle(product) {
        let items = this.get();
        const index = items.findIndex(item => Number(item.id) === Number(product.id));
        if (index > -1) {
            items.splice(index, 1);
            localStorage.setItem('ziya_wishlist', JSON.stringify(items));
            return false; // Removed
        } else {
            items.push(product);
            localStorage.setItem('ziya_wishlist', JSON.stringify(items));
            return true; // Added
        }
    },
    
    isInWishlist(productId) {
        const items = this.get();
        return items.some(item => Number(item.id) === Number(productId));
    },

    syncUI() {
        // Sync all heart icons on the page
        document.querySelectorAll('.wishlist-btn-grid').forEach(btn => {
            const id = btn.getAttribute('data-id');
            const icon = btn.querySelector('i');
            if (this.isInWishlist(id)) {
                icon.classList.remove('far');
                icon.classList.add('fas');
                btn.classList.add('active');
            } else {
                icon.classList.remove('fas');
                icon.classList.add('far');
                btn.classList.remove('active');
            }
        });

        // Sync header icons (mobile and desktop)
        document.querySelectorAll('.header-wishlist-icon i').forEach(icon => {
            const itemCount = this.get().length;
            if (itemCount > 0) {
                icon.classList.remove('far');
                icon.classList.add('fas');
                icon.style.color = '#e74c3c';
            } else {
                icon.classList.remove('fas');
                icon.classList.add('far');
                icon.style.color = '';
            }
        });

        // Sync product page button if it exists
        const addBtn = document.getElementById('addToWishlistBtn');
        if (addBtn && typeof currentProduct !== 'undefined') {
            if (this.isInWishlist(currentProduct.id)) {
                addBtn.innerHTML = '<i class="fas fa-heart"></i> Remove from Wishlist';
                addBtn.style.color = '#e74c3c';
            } else {
                addBtn.innerHTML = '<i class="far fa-heart"></i> Add to Wishlist';
                addBtn.style.color = '#111';
            }
        }
    }
};

// Global initialization for wishlist icons
document.addEventListener('DOMContentLoaded', () => {
    // Initial UI check
    Wishlist.syncUI();
    
    // Global listener for grid wishlist buttons
    document.addEventListener('click', (e) => {
        const btn = e.target.closest('.wishlist-btn-grid');
        if (btn) {
            e.preventDefault();
            e.stopPropagation();
            
            const product = {
                id: btn.getAttribute('data-id'),
                title: btn.getAttribute('data-title'),
                main_image: btn.getAttribute('data-image'),
                price_text: btn.getAttribute('data-price') || 'Custom Stitched'
            };
            
            Wishlist.toggle(product);
            Wishlist.syncUI();
        }
    });
});

