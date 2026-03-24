/**
 * IPNETP - Scripts JavaScript principaux
 */

// ============================================================
// SIDEBAR TOGGLE (mobile)
// ============================================================
/**
 * Gestion des onglets
 */
window.switchTab = function(name, btn) {
    const container = btn.closest('.tabs')?.parentElement || document.body;
    container.querySelectorAll('.tab-content').forEach(t => t.classList.remove('active'));
    container.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    
    const target = document.getElementById('tab-' + name);
    if (target) target.classList.add('active');
    btn.classList.add('active');

    // Mettre à jour l'URL sans recharger
    const url = new URL(window.location);
    url.searchParams.set('tab', name);
    window.history.pushState({}, '', url);
};

// Auto-activation des onglets via URL au chargement
document.addEventListener('DOMContentLoaded', () => {
    const urlTab = new URLSearchParams(window.location.search).get('tab');
    if (urlTab) {
        const btn = document.querySelector(`.tab-btn[onclick*="'${urlTab}'"]`);
        if (btn) switchTab(urlTab, btn);
    }
});
document.addEventListener("DOMContentLoaded", function () {
  const sidebar = document.getElementById("sidebar");
  const toggle = document.getElementById("sidebarToggle");
  const overlay = document.getElementById("sidebarOverlay");

  if (toggle && sidebar) {
    toggle.addEventListener("click", function () {
      sidebar.classList.toggle("open");
      overlay.classList.toggle("active");
    });
  }

  if (overlay) {
    overlay.addEventListener("click", function () {
      sidebar.classList.remove("open");
      overlay.classList.remove("active");
    });
  }

  // Auto-dismiss flash messages after 5s
  const flash = document.getElementById("flashMessage");
  if (flash) {
    setTimeout(() => {
      flash.style.transition = "opacity 0.5s";
      flash.style.opacity = "0";
      setTimeout(() => flash.remove(), 500);
    }, 5000);
  }

  // Tabs (global)
  document.querySelectorAll(".tab-btn").forEach((btn) => {
    btn.addEventListener("click", function () {
      const target = this.getAttribute("data-tab");
      if (!target) return;
      document
        .querySelectorAll(".tab-content")
        .forEach((t) => t.classList.remove("active"));
      document
        .querySelectorAll(".tab-btn")
        .forEach((b) => b.classList.remove("active"));
      document.getElementById("tab-" + target)?.classList.add("active");
      this.classList.add("active");
    });
  });
});

// ============================================================
// TOAST NOTIFICATIONS
// ============================================================
function showToast(message, type = "success") {
  const toast = document.createElement("div");
  toast.className = `alert alert-${type}`;
  toast.style.cssText =
    "position:fixed;bottom:20px;right:20px;z-index:9999;min-width:280px;box-shadow:var(--shadow-lg);";
  toast.innerHTML = `<span>${message}</span><button onclick="this.parentElement.remove()" class="alert-close">&times;</button>`;
  document.body.appendChild(toast);
  setTimeout(() => {
    toast.style.transition = "opacity 0.5s";
    toast.style.opacity = "0";
    setTimeout(() => toast.remove(), 500);
  }, 4000);
}

// ============================================================
// CONFIRM DIALOGS (custom)
// ============================================================
function confirmAction(message, callback) {
  if (confirm(message)) callback();
}
// ============================================================
// THEME MANAGEMENT (Dark Mode)
// ============================================================
window.toggleTheme = function() {
    const currentTheme = document.documentElement.getAttribute('data-theme');
    const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
    
    document.documentElement.setAttribute('data-theme', newTheme);
    localStorage.setItem('theme', newTheme);
    updateThemeIcon(newTheme);
    
    // Notifier les composants (ex: graphiques) du changement de thème
    window.dispatchEvent(new CustomEvent('themeChanged', { detail: { theme: newTheme } }));
};

function updateThemeIcon(theme) {
    const sunIcon = `<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/></svg>`;
    const moonIcon = `<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>`;
    
    document.querySelectorAll('.theme-toggle-btn').forEach(btn => {
        btn.innerHTML = theme === 'dark' ? sunIcon : moonIcon;
    });
}

// Initialiser l'icône au chargement (le script inline dans le header s'occupe de l'attribut data-theme)
document.addEventListener('DOMContentLoaded', () => {
    const savedTheme = localStorage.getItem('theme') || 'light';
    updateThemeIcon(savedTheme);
});

// ============================================================
// FORM VALIDATION & FEEDBACK
// ============================================================
document.addEventListener('submit', function(e) {
    const form = e.target;
    // On n'intervient que si le formulaire a l'attribut data-validate
    if (form.tagName === 'FORM' && form.hasAttribute('data-validate')) {
        let isValid = true;
        const requiredFields = form.querySelectorAll('[required]');
        
        requiredFields.forEach(field => {
            if (!field.value.trim()) {
                isValid = false;
                field.classList.add('is-invalid');
                // Retirer la classe d'erreur dès que l'utilisateur commence à corriger
                field.addEventListener('input', () => field.classList.remove('is-invalid'), { once: true });
            }
        });

        if (!isValid) {
            e.preventDefault();
            form.classList.add('shake');
            setTimeout(() => form.classList.remove('shake'), 500);
            if (typeof showToast === 'function') {
                showToast("Veuillez remplir tous les champs obligatoires.", "error");
            } else {
                alert("Veuillez remplir tous les champs obligatoires.");
            }
        }
    }
});
