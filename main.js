/*=============== SHOW MENU ===============*/
const navMenu = document.getElementById('nav-menu'),
    navToggle = document.getElementById('nav-toggle'),
    navClose = document.getElementById('nav-close')

/*========== Menu show ==========*/
if(navToggle){
    navToggle.addEventListener('click', () =>{
        navMenu.classList.add('show-menu')
    })
}

/*========== Menu hidden ==========*/
if(navClose){
    navClose.addEventListener('click', () =>{
        navMenu.classList.remove('show-menu')
    })
}

/*=============== REMOVE MENU MOBILE ===============*/
const navLink = document.querySelectorAll('.nav__link')

const LinkAction = () =>{
    const navMenu = document.getElementById('nav-menu')
    navMenu.classList.remove('show-menu')
}
navLink.forEach(n => n.addEventListener('click', LinkAction))

/*=============== ADD SHADOW HEADER ===============*/
const scrollHeader = () =>{
    const header = document.getElementById('header')
    // Add a class if the botton offset is greader than 50 of the
    this.scrollY >= 50 ? header.classList.add('shadow-header')
                        : header.classList.remove('shadow-header')
}
window.addEventListener('scroll', scrollHeader)

/*=============== SHOW SCROLL UP ===============*/
const handleScrollUpVisibility = () => {
    const scrollUpBtn = document.getElementById('scroll-up');
    if (!scrollUpBtn) return;
    const y = window.scrollY || window.pageYOffset;
    if (y >= 350) {
        scrollUpBtn.classList.add('show-scroll');
    } else {
        scrollUpBtn.classList.remove('show-scroll');
    }
}
window.addEventListener('scroll', handleScrollUpVisibility);

// Click handler -> smooth scroll to top
const scrollUpBtnImmediate = document.getElementById('scroll-up');
if (scrollUpBtnImmediate) {
    scrollUpBtnImmediate.addEventListener('click', function(e) {
        e.preventDefault();
        window.scrollTo({ top: 0, behavior: 'smooth' });
    });
}

/*=============== SYSTÈME D'AUTHENTIFICATION ===============*/
// À ajouter à la fin de votre fichier main.js

// État de l'utilisateur
let currentUser = null;

// Toggle Login Form
function toggleLoginForm() {
    const modal = document.getElementById('authModal');
    if (modal) {
        modal.classList.toggle('active');
    }
}

// Fermer le modal d'authentification
function closeAuthModal() {
    const modal = document.getElementById('authModal');
    if (modal) {
        modal.classList.remove('active');
    }
}

// Afficher le formulaire d'inscription
function showRegisterForm() {
    document.getElementById('loginForm').classList.remove('active');
    document.getElementById('registerForm').classList.add('active');
    document.getElementById('authModalTitle').textContent = 'Inscription';
}

// Afficher le formulaire de connexion
function showLoginForm() {
    document.getElementById('registerForm').classList.remove('active');
    document.getElementById('loginForm').classList.add('active');
    document.getElementById('authModalTitle').textContent = 'Connexion';
}

// Gérer l'inscription
async function handleRegister(event) {
    event.preventDefault();
    
    const nom = document.getElementById('register-name').value;
    const email = document.getElementById('register-email').value;
    const telephone = document.getElementById('register-phone').value;
    const password = document.getElementById('register-password').value;
    const confirmPassword = document.getElementById('register-confirm-password').value;
    
    // Validation
    if (password !== confirmPassword) {
        showSuccessMessage('Les mots de passe ne correspondent pas', true);
        return;
    }
    
    if (password.length < 6) {
        showSuccessMessage('Le mot de passe doit contenir au moins 6 caractères', true);
        return;
    }
    
    try {
        const response = await fetch('api/auth.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                action: 'register',
                nom: nom,
                email: email,
                telephone: telephone,
                password: password
            })
        });
        
        const result = await response.json();
        
        if (result.success) {
            currentUser = result.user;
            updateUserInterface();
            closeAuthModal();
            showSuccessMessage('Inscription réussie! Bienvenue ' + result.user.nom);
            document.getElementById('registerForm').reset();
        } else {
            showSuccessMessage(result.message, true);
        }
    } catch (error) {
        console.error('Erreur inscription:', error);
        showSuccessMessage('Erreur lors de l\'inscription', true);
    }
}

// Gérer la connexion
async function handleLogin(event) {
    event.preventDefault();
    
    const email = document.getElementById('login-email').value;
    const password = document.getElementById('login-password').value;
    
    try {
        const response = await fetch('api/auth.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                action: 'login',
                email: email,
                password: password
            })
        });
        
        const result = await response.json();
        
        if (result.success) {
            currentUser = result.user;
            updateUserInterface();
            closeAuthModal();
            showSuccessMessage('Connexion réussie! Bonjour ' + result.user.nom);
            document.getElementById('loginForm').reset();
        } else {
            showSuccessMessage(result.message, true);
        }
    } catch (error) {
        console.error('Erreur connexion:', error);
        showSuccessMessage('Erreur lors de la connexion', true);
    }
}

// Gérer la déconnexion
async function handleLogout() {
    try {
        const response = await fetch('api/auth.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                action: 'logout'
            })
        });
        
        const result = await response.json();
        
        if (result.success) {
            currentUser = null;
            updateUserInterface();
            closeAuthModal();
            showSuccessMessage('Déconnexion réussie');
        }
    } catch (error) {
        console.error('Erreur déconnexion:', error);
        showSuccessMessage('Erreur lors de la déconnexion', true);
    }
}



// Mettre à jour l'interface utilisateur
function updateUserInterface() {
    const userIcon = document.querySelector('.user-icon-container i');
    
    if (currentUser) {
        // Utilisateur connecté
        if (userIcon) {
            userIcon.className = 'fa-solid fa-user-check';
            userIcon.style.color = '#d4a373';
        }
        
        // Afficher le profil dans le modal
        document.getElementById('loginForm').style.display = 'none';
        document.getElementById('registerForm').style.display = 'none';
        
        const userProfile = document.getElementById('userProfile');
        if (userProfile) {
            userProfile.style.display = 'block';
            document.getElementById('userWelcome').textContent = 'Bonjour, ' + currentUser.nom;
            document.getElementById('userEmail').textContent = currentUser.email;
        }
        
        // Pré-remplir les formulaires de commande
        const checkoutName = document.getElementById('checkout-name');
        const checkoutEmail = document.getElementById('checkout-email');
        if (checkoutName && !checkoutName.value) checkoutName.value = currentUser.nom;
        if (checkoutEmail && !checkoutEmail.value) checkoutEmail.value = currentUser.email;
        
    } else {
        // Utilisateur non connecté
        if (userIcon) {
            userIcon.className = 'fa-solid fa-user';
            userIcon.style.color = '';
        }
        
        // Afficher les formulaires de connexion
        document.getElementById('loginForm').style.display = 'block';
        document.getElementById('loginForm').classList.add('active');
        document.getElementById('registerForm').style.display = 'block';
        document.getElementById('registerForm').classList.remove('active');
        
        const userProfile = document.getElementById('userProfile');
        if (userProfile) {
            userProfile.style.display = 'none';
        }
    }
}

// Vérifier la session au chargement
async function checkUserSession() {
    try {
        const response = await fetch('api/auth.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                action: 'check_session'
            })
        });
        
        const result = await response.json();
        
        if (result.logged_in && result.user) {
            currentUser = result.user;
            updateUserInterface();
        }
    } catch (error) {
        console.error('Erreur vérification session:', error);
    }
}

// Fermer les modals en cliquant à l'extérieur
document.addEventListener('click', function(event) {
    const authModal = document.getElementById('authModal');
    if (authModal && event.target === authModal) {
        closeAuthModal();
    }
});

// Initialiser l'authentification au chargement de la page
document.addEventListener('DOMContentLoaded', function() {
    // Vérifier si l'utilisateur est déjà connecté
    checkUserSession();
    
    // Initialiser le panier depuis le Local Storage
    updateCart();
});

/*=============== Etat du panier avec stockage local ===============*/
let cart = JSON.parse(localStorage.getItem('decoreo_cart')) || [];

// Sauvegarder le panier dans le Local Storage
function saveCartToStorage() {
    localStorage.setItem('decoreo_cart', JSON.stringify(cart));
}

// Toggle Cart
function toggleCart() {
    const cartSidebar = document.getElementById('cartSidebar');
    cartSidebar.classList.toggle('active');
}

// Add to Cart
function addToCart(name, price, icon, productId = null) {
    const id = productId || name;
    
    const existingItem = cart.find(item => item.id === id);
    
    if (existingItem) {
        existingItem.quantity++;
    } else {
        cart.push({
            id: id,
            name: name,
            price: price,
            icon: icon,
            quantity: 1
        });
    }
    
    updateCart();
    saveCartToStorage();
    showSuccessMessage(`${name} ajouté au panier!`);
}

// Mettre à jour le panier
function updateCart() {
    const cartItems = document.getElementById('cartItems');
    const cartCount = document.querySelector('.cart-count');
    const cartFooter = document.getElementById('cartFooter');
    const cartTotal = document.getElementById('cartTotal');
    
    if (!cartItems) return;
    
    // Update count
    const totalItems = cart.reduce((sum, item) => sum + item.quantity, 0);
    if (cartCount) {
        cartCount.textContent = totalItems;
    }
    
    if (cart.length === 0) {
        cartItems.innerHTML = `
            <div class="empty-cart">
                <i class="fas fa-shopping-cart"></i>
                <p>Votre panier est vide</p>
            </div>
        `;
        if (cartFooter) {
            cartFooter.style.display = 'none';
        }
        return;
    }
                   
    // Afficher les objets du panier
    cartItems.innerHTML = cart.map((item, index) => `
        <div class="cart-item">
            <div class="cart-item-image">
                <i class="fas ${item.icon}"></i>
            </div>
            <div class="cart-item-details">
                <h4>${item.name}</h4>
                <div class="cart-item-price">${item.price}FCFA</div>
                <div class="cart-item-quantity">
                    <button class="qty-btn" onclick="updateQuantity(${index}, -1)">-</button>
                    <span>${item.quantity}</span>
                    <button class="qty-btn" onclick="updateQuantity(${index}, 1)">+</button>
                </div>
                <div class="remove-item" onclick="removeItem(${index})">
                    <i class="fas fa-trash"></i> Supprimer
                </div>
            </div>
        </div>
    `).join('');
    
    // Calculate total
    const total = cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
    if (cartTotal) {
        cartTotal.textContent = `${total.toFixed(2)}FCFA`;
    }
    if (cartFooter) {
        cartFooter.style.display = 'block';
    }
}

// Update Quantity
function updateQuantity(index, change) {
    if (cart[index]) {
        cart[index].quantity += change;
        if (cart[index].quantity <= 0) {
            cart.splice(index, 1);
        }
        updateCart();
        saveCartToStorage();
    }
}

// Retirer les objets du panier
function removeItem(index) {
    if (cart[index]) {
        const itemName = cart[index].name;
        cart.splice(index, 1);
        updateCart();
        saveCartToStorage();
        showSuccessMessage(`${itemName} retiré du panier`);
    }
}

// Open Checkout
function openCheckout() {
    const modal = document.getElementById('checkoutModal');
    const total = cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
    
    const checkoutSubtotal = document.getElementById('checkoutSubtotal');
    const checkoutTotal = document.getElementById('checkoutTotal');
    
    if (checkoutSubtotal) checkoutSubtotal.textContent = `${total.toFixed(2)}FCFA`;
    if (checkoutTotal) checkoutTotal.textContent = `${total.toFixed(2)}FCFA`;
    
    modal.classList.add('active');
}

// Close Checkout
function closeCheckout() {
    const modal = document.getElementById('checkoutModal');
    modal.classList.remove('active');
}

// Submit Order
async function submitOrder(event) {
    event.preventDefault();
    
    // Récupérer les données du formulaire
    const formData = {
        customer: {
            name: document.getElementById('checkout-name').value,
            email: document.getElementById('checkout-email').value,
            phone: document.getElementById('checkout-phone').value,
            address: document.getElementById('checkout-address').value,
            city: document.getElementById('checkout-city').value
        },
        payment: document.querySelector('input[name="payment"]:checked').value,
        notes: document.getElementById('checkout-notes').value,
        items: cart,
        total: cart.reduce((sum, item) => sum + (item.price * item.quantity), 0)
    };
    
    console.log('Données envoyées:', formData); // Debug
    
    try {
        const response = await fetch('api/commander.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(formData)
        });
        
        const result = await response.json();
        console.log('Réponse API:', result); // Debug
        
        if (result.success) {
            // Clear cart and close modals
            cart = [];
            updateCart();
            saveCartToStorage();
            closeCheckout();
            toggleCart();
            
            showSuccessMessage('Commande confirmée! Nous vous contacterons bientôt.');
            document.getElementById('checkoutForm').reset();
        } else {
            throw new Error(result.message || 'Erreur inconnue');
        }
    } catch (error) {
        console.error('Erreur complète:', error);
        showSuccessMessage('Erreur lors de la commande: ' + error.message, true);
    }
}

// Mettre à jour submitContactForm
async function submitContactForm(event) {
    event.preventDefault();
    
    const formData = {
        name: document.getElementById('name').value,
        email: document.getElementById('email').value,
        phone: document.getElementById('phone').value,
        subject: document.getElementById('subject').value,
        message: document.getElementById('message').value
    };
    
    // Validation
    if (!formData.name || !formData.email || !formData.subject || !formData.message) {
        showSuccessMessage('Veuillez remplir tous les champs obligatoires.', true);
        return;
    }
    
    console.log('Données contact envoyées:', formData); // Debug
    
    try {
        const response = await fetch('api/contact.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(formData)
        });
        
        const result = await response.json();
        console.log('Réponse contact API:', result); // Debug
        
        if (result.success) {
            showSuccessMessage('Message envoyé avec succès! Nous vous répondrons sous 24h.');
            document.getElementById('contactForm').reset();
        } else {
            throw new Error(result.message || 'Erreur lors de l\'envoi');
        }
    } catch (error) {
        console.error('Erreur contact:', error);
        showSuccessMessage('Erreur lors de l\'envoi du message: ' + error.message, true);
    }
}

// Modifier showSuccessMessage pour gérer les erreurs
function showSuccessMessage(message, isError = false) {
    const successMsg = document.getElementById('successMessage');
    if (!successMsg) return;
    
    successMsg.textContent = message;
    successMsg.className = 'success-message' + (isError ? ' error' : '');
    successMsg.classList.add('show');
    
    setTimeout(() => {
        successMsg.classList.remove('show');
    }, 5000);
}

// Smooth Scrolling
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function (e) {
        e.preventDefault();
        const target = document.querySelector(this.getAttribute('href'));
        if (target) {
            target.scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });
        }
    });
});

// Close cart when clicking outside
document.addEventListener('click', function(event) {
    const cartSidebar = document.getElementById('cartSidebar');
    const cartIcon = document.querySelector('.cart-icon');
    
    if (cartSidebar && cartIcon && 
        !cartSidebar.contains(event.target) && 
        !cartIcon.contains(event.target)) {
        cartSidebar.classList.remove('active');
    }
});

// Close modal when clicking outside
document.addEventListener('click', function(event) {
    const modal = document.getElementById('checkoutModal');
    if (modal && event.target === modal) {
        closeCheckout();
    }
});

// Charger les produits au démarrage
document.addEventListener('DOMContentLoaded', function() {
    // Initialiser le panier depuis le Local Storage
    updateCart();
});

/* ============== FONCTIONNALITÉS POUR VOIR LES PRODUITS ============== */

// Données des produits pour la page d'accueil
const produitsAccueil = [
    { id: 1, nom: "Canapé Moderne", description: "Confort et élégance scandinave. Ce canapé moderne allie design contemporain et confort exceptionnel. Parfait pour votre salon.", prix: 15990, image: "images/fauteilrose.jpg", categorie: "meubles", icon: "fa-couch" },
    { id: 2, nom: "Lampe Design", description: "Éclairage d'ambiance unique. Cette lampe design crée une atmosphère chaleureuse et élégante dans votre intérieur.", prix: 10000, image: "images/lampe1.jpg", categorie: "éclairage", icon: "fa-lightbulb" },
    { id: 3, nom: "Tableau Abstrait", description: "Art contemporain pour vos murs. Une œuvre unique qui apportera une touche d'élégance et de modernité à votre décoration.", prix: 24000, image: "images/tableau1.jpg", categorie: "décoration", icon: "fa-image" },
    { id: 4, nom: "Fauteuil Vintage", description: "Style rétro et confortable. Ce fauteuil vintage allie le charme de l'ancien avec le confort moderne.", prix: 31500, image: "images/fauteuil-vert.jpg", categorie: "meubles", icon: "fa-chair" },
    { id: 5, nom: "Miroir Décoratif", description: "Agrandit et illumine l'espace. Ce miroir décoratif reflète la lumière naturelle et donne une impression d'espace.", prix: 8700, image: "images/miroir.jpg", categorie: "décoration", icon: "fa-mirror" },
    { id: 6, nom: "Petit bar", description: "Petit espace pour ranger. Idéal pour organiser vos boissons et verres dans un design élégant et fonctionnel.", prix: 19000, image: "images/bar.jpg", categorie: "meubles", icon: "fa-glass-martini-alt" },
    { id: 7, nom: "Vase Céramique", description: "Artisanat de qualité premium. Ce vase en céramique artisanale apporte une touche naturelle et élégante à votre intérieur.", prix: 18000, image: "images/vase1.jpg", categorie: "décoration", icon: "fa-leaf" },
    { id: 8, nom: "Guéridon stylé", description: "Soutient ton style avec élégance. Table d'appoint pratique et stylée pour compléter votre ameublement.", prix: 15000, image: "images/guéridon.jpg", categorie: "meubles", icon: "fa-table" }
];

// Fonction pour afficher les détails d'un produit
function voirProduit(productId) {
    const produit = produitsAccueil.find(p => p.id === productId);
    if (!produit) {
        console.error('Produit non trouvé:', productId);
        return;
    }

    // Créer le modal de détails
    const modalHtml = `
        <div class="modal product-modal active" id="productModal">
            <div class="modal-content product-modal-content">
                <div class="modal-header">
                    <h2>Détails du produit</h2>
                    <span class="close-modal" onclick="fermerModalProduit()">&times;</span>
                </div>
                <div class="product-details">
                    <div class="product-details-image">
                        <img src="${produit.image}" alt="${produit.nom}" 
                             onerror="this.src='images/placeholder.jpg'">
                    </div>
                    <div class="product-details-info">
                        <h3>${produit.nom}</h3>
                        <p class="product-description">${produit.description}</p>
                        <div class="product-price-large">${produit.prix.toLocaleString()} FCFA</div>
                        <div class="product-meta">
                            <div class="product-category">
                                <strong>Catégorie:</strong> ${getCategorieName(produit.categorie)}
                            </div>
                            <div class="product-id">
                                <strong>Référence:</strong> #${produit.id.toString().padStart(3, '0')}
                            </div>
                        </div>
                        <div class="product-actions-large">
                            <button class="add-to-cart-large" 
                                    onclick="addToCart('${produit.nom.replace(/'/g, "\\'")}', ${produit.prix}, '${produit.icon}', ${produit.id}); fermerModalProduit()">
                                <i class="fas fa-shopping-cart"></i> Ajouter au panier
                            </button>
                            <button class="btn-close-details" onclick="fermerModalProduit()">
                                <i class="fas fa-times"></i> Fermer
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    `;

    // Ajouter le modal au body
    document.body.insertAdjacentHTML('beforeend', modalHtml);
    
    // Empêcher le défilement du body
    document.body.style.overflow = 'hidden';
}

// Fonction pour fermer le modal produit
function fermerModalProduit() {
    const modal = document.getElementById('productModal');
    if (modal) {
        modal.remove();
    }
    document.body.style.overflow = 'auto';
}

// Fonction pour obtenir le nom complet de la catégorie
function getCategorieName(categorie) {
    const categories = {
        'meubles': 'Meubles',
        'éclairage': 'Éclairage',
        'décoration': 'Décoration'
    };
    return categories[categorie] || categorie;
}

// Fermer le modal en cliquant à l'extérieur
document.addEventListener('click', function(event) {
    const modal = document.getElementById('productModal');
    if (modal && event.target === modal) {
        fermerModalProduit();
    }
});

// Fermer le modal avec la touche Échap
document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') {
        fermerModalProduit();
    }
});