// common.js - Gestion globale (authentification, menu utilisateur, alertes)
const API_PATH = './';
const TAUX_FCFA = 656;

// Variables globales
// common.js
let currentUser = {
    id: null,
    nom: '',
    email: '',
    date_inscription: ''
};
window.currentUser = currentUser; // Rendre accessible globalement

// Tableau des callbacks à exécuter après authentification
let authCallbacks = [];

async function checkAuthGlobal() {
    try {
        const res = await fetch(API_PATH + 'check-auth.php');
        const result = await res.json();
        if (!result.success) {
            window.location.href = 'connexion.html';
            return false;
        } else {
            currentUser.id = result.data.id;
            currentUser.nom = result.data.nom;
            currentUser.email = result.data.email;
            await loadUserDetails();
            updateUserDisplay();
            await loadAlertes();
            setInterval(loadAlertes, 60000);
            // Exécuter les callbacks enregistrés
            authCallbacks.forEach(cb => cb());
            return true;
        }
    } catch (error) {
        console.error('Erreur auth globale:', error);
        window.location.href = 'connexion.html';
        return false;
    }
}

// Fonction pour enregistrer un callback exécuté après authentification
function onAuthReady(callback) {
    if (currentUser.id) {
        callback();
    } else {
        authCallbacks.push(callback);
    }
}

// Le reste du code (loadUserDetails, updateUserDisplay, etc.) reste identique

async function loadUserDetails() {
    try {
        const res = await fetch(API_PATH + 'get_user_details.php');
        const data = await res.json();
        if (data.success) {
            currentUser.date_inscription = data.user.date_inscription;
        }
    } catch (e) {
        console.error('Erreur chargement détails utilisateur', e);
    }
}

function updateUserDisplay() {
    // Mettre à jour les éléments dans le header
    const userNameSpan = document.getElementById('userNameDisplay');
    if (userNameSpan) userNameSpan.innerText = currentUser.nom;
    const userNameMenu = document.getElementById('userNameDisplayMenu');
    if (userNameMenu) userNameMenu.innerText = currentUser.nom;
    const userEmailSpan = document.getElementById('userEmailDisplay');
    if (userEmailSpan) userEmailSpan.innerText = currentUser.email;
    const userSinceSpan = document.getElementById('userSinceDisplay');
    if (userSinceSpan && currentUser.date_inscription) {
        const date = new Date(currentUser.date_inscription).toLocaleDateString('fr-FR');
        userSinceSpan.innerText = `Membre depuis : ${date}`;
    }
}

// ========== ALERTES ==========
async function loadAlertes() {
    try {
        const res = await fetch(API_PATH + 'get_alertes.php');
        const data = await res.json();
        if (data.success && data.data) {
            alertesNonLues = data.data.filter(a => !a.est_lue);
            updateAlertBadge();
            renderAlertDropdown();
        } else {
            alertesNonLues = [];
            updateAlertBadge();
            renderAlertDropdown();
        }
    } catch (e) {
        console.error('Erreur chargement alertes', e);
    }
}

function updateAlertBadge() {
    const badge = document.getElementById('alertBadge');
    if (badge) {
        const count = alertesNonLues.length;
        badge.innerText = count > 0 ? count : '';
        badge.style.display = count > 0 ? 'flex' : 'none';
    }
}

function renderAlertDropdown() {
    const container = document.getElementById('alertDropdownList');
    if (!container) return;
    if (alertesNonLues.length === 0) {
        container.innerHTML = '<div class="alert-item">Aucune nouvelle alerte</div>';
        return;
    }
    container.innerHTML = '';
    alertesNonLues.forEach(alerte => {
        const div = document.createElement('div');
        div.className = `alert-item ${alerte.niveau === 'critical' ? 'critical' : 'info'}`;
        div.innerHTML = `
            <div class="alert-content">
                <div class="alert-title">${escapeHtml(alerte.titre)}</div>
                <div class="alert-desc">${escapeHtml(alerte.message)}</div>
                <small>${new Date(alerte.date_creation).toLocaleString()}</small>
            </div>
            <button class="mark-read-btn" data-id="${alerte.id}">✓</button>
        `;
        container.appendChild(div);
    });
    // Attacher événements de marquage comme lue
    document.querySelectorAll('.mark-read-btn').forEach(btn => {
        btn.addEventListener('click', async (e) => {
            e.stopPropagation();
            const id = btn.getAttribute('data-id');
            await fetch(API_PATH + 'mark_alert_read.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id: parseInt(id) })
            });
            await loadAlertes(); // recharger
        });
    });
}

// ========== MENUS DÉROULANTS ==========
function toggleUserMenu() {
    const menu = document.getElementById('userDropdownMenu');
    if (menu) menu.classList.toggle('show');
}

function toggleAlertMenu() {
    const menu = document.getElementById('alertDropdown');
    if (menu) menu.classList.toggle('show');
}

// Fermer les menus si on clique ailleurs
window.addEventListener('click', function(event) {
    const userIcon = document.querySelector('.user-icon');
    const alertIcon = document.querySelector('.alert-icon');
    const userMenu = document.getElementById('userDropdownMenu');
    const alertMenu = document.getElementById('alertDropdown');
    if (userMenu && !userIcon?.contains(event.target) && !userMenu.contains(event.target)) {
        userMenu.classList.remove('show');
    }
    if (alertMenu && !alertIcon?.contains(event.target) && !alertMenu.contains(event.target)) {
        alertMenu.classList.remove('show');
    }
});

// ========== DÉCONNEXION ==========
async function handleLogout() {
    await fetch(API_PATH + 'logout.php');
    window.location.href = 'connexion.html';
}

// ========== UTILITAIRES ==========
function escapeHtml(str) {
    if (!str) return '';
    return str.replace(/[&<>]/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;' }[m]));
}

// Initialisation automatique au chargement du DOM
document.addEventListener('DOMContentLoaded', () => {
    // Vérifier si on est sur une page protégée (présence de l'élément #userNameDisplay)
    if (document.getElementById('userNameDisplay')) {
        checkAuthGlobal();
    }
});