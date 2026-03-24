/* --- MODULE PANIER (Étape 5) --- */
const Panier = {
    // Clé pour le localStorage
    STORAGE_KEY: 'restaurant_panier',
    
    // Récupérer le panier depuis le localStorage
    getPanier: function() {
        try {
            const panierAvalaible = localStorage.getItem(this.STORAGE_KEY);
            return panierAvalaible ? JSON.parse(panierAvalaible) : [];
        } catch (e) {
            console.error("Erreur de lecture du localStorage", e);
            return [];
        }
    },
    
    // Sauvegarder le panier dans le localStorage
    sauvegarder: function(panier) {
        try {
            localStorage.setItem(this.STORAGE_KEY, JSON.stringify(panier));
            this.mettreAJourCompteur();
        } catch (e) {
            console.error("Erreur d'écriture dans localStorage", e);
            this.afficherNotification("Erreur lors de la sauvegarde du panier", "error");
        }
    },
    
    // Ajouter un produit au panier
    ajouter: function(produit, quantite, options, prixOptions) {
        const panier = this.getPanier();
        const prixBase = parseFloat(produit.prix);
        const totalUnitaire = prixBase + prixOptions;
        
        // Créer un objet option lisible pour l'enregistrement
        const selectedOptionsInfos = [];
        options.forEach(optInput => {
            selectedOptionsInfos.push({
                id: optInput.value,
                nom: optInput.dataset.nom,
                prix: parseFloat(optInput.dataset.prix || 0)
            });
        });

        // Chercher si un article identique exact (même ID, mêmes options) existe déjà
        // Pour simplifier, on va créer une signature unique pour l'article
        const signatureOptions = selectedOptionsInfos.map(o => o.id).sort().join('_');
        const indexExistant = panier.findIndex(item => 
            item.produit.id_produit === produit.id_produit && 
            item.signature === signatureOptions
        );
        
        if (indexExistant > -1) {
            // S'il existe on incrémente juste la quantité
            panier[indexExistant].quantite += quantite;
        } else {
            // Sinon on ajoute un nouvel item
            panier.push({
                produit: {
                    id_produit: produit.id_produit,
                    nom: produit.nom,
                    prix: prixBase,
                    image: produit.image
                },
                options: selectedOptionsInfos,
                signature: signatureOptions,
                quantite: quantite,
                prixUnitaireTotal: totalUnitaire
            });
        }
        
        this.sauvegarder(panier);
        this.afficherNotification(`${quantite}x ${produit.nom} ajouté(s) au panier`);
    },
    
    // Modifier la quantité d'un article
    modifierQuantite: function(index, nouvelleQuantite) {
        const panier = this.getPanier();
        if (index >= 0 && index < panier.length) {
            if (nouvelleQuantite <= 0) {
                this.supprimer(index);
            } else {
                panier[index].quantite = nouvelleQuantite;
                this.sauvegarder(panier);
                // Rafraîchir l'affichage du panier
                afficherPanierUI();
            }
        }
    },
    
    // Supprimer un article du panier
    supprimer: function(index) {
        const panier = this.getPanier();
        if (index >= 0 && index < panier.length) {
            panier.splice(index, 1);
            this.sauvegarder(panier);
            // Rafraîchir l'affichage du panier
            afficherPanierUI();
            this.afficherNotification("Article supprimé du panier");
        }
    },
    
    // Calculer le total du panier
    calculerTotal: function() {
        const panier = this.getPanier();
        return panier.reduce((total, item) => total + (item.prixUnitaireTotal * item.quantite), 0);
    },
    
    // Mettre à jour l'affichage du compteur (remplace l'ancienne fonction globale)
    mettreAJourCompteur: function() {
        const panier = this.getPanier();
        const totalItems = panier.reduce((total, item) => total + item.quantite, 0);
        
        const compteur = document.getElementById('compteur-panier');
        if(compteur) {
            compteur.textContent = totalItems;
            if (totalItems > 0) {
                compteur.style.background = '#e74c3c';
            } else {
                compteur.style.background = '#7f8c8d';
            }
        }
    },
    
    // Afficher une notification temporaire (Toast)
    afficherNotification: function(message, type = 'success') {
        let container = document.getElementById('toast-container');
        if(!container) return; // Si non trouvé, on ignore (sera affiché via alert s'il le faut, mais le conteneur a été rajouté)
        
        const toast = document.createElement('div');
        toast.className = `toast ${type}`;
        toast.innerHTML = message;
        
        container.appendChild(toast);
        
        // Affichage (animation CSS)
        setTimeout(() => toast.classList.add('show'), 10);
        
        // Disparition après 3s
        setTimeout(() => {
            toast.classList.remove('show');
            setTimeout(() => toast.remove(), 300); // 300ms = temps de la transition CSS
        }, 3000);
    }
};

/**
 * Fonctions d'interface pour le Panier
 */

// Affiche la section Panier et charge ses données
function afficherPanierUI() {
    // Gestion des sections
    document.getElementById('categories-section').style.display = 'none';
    document.getElementById('produits-section').style.display = 'none';
    document.getElementById('details-section').style.display = 'none';
    document.getElementById('panier-section').style.display = 'block';
    
    // Mettre à jour la navigation active
    document.querySelectorAll('.nav-item').forEach(el => el.classList.remove('active'));
    document.getElementById('nav-panier').classList.add('active');
    
    const container = document.getElementById('panier-container');
    const msgVide = document.getElementById('panier-vide-msg');
    const resume = document.getElementById('panier-resume');
    
    const panier = Panier.getPanier();
    
    if (panier.length === 0) {
        container.innerHTML = '';
        msgVide.style.display = 'flex';
        msgVide.style.flexDirection = 'column';
        msgVide.style.alignItems = 'center';
        resume.style.display = 'none';
    } else {
        msgVide.style.display = 'none';
        resume.style.display = 'block';
        
        let html = '';
        
        panier.forEach((item, index) => {
            const imageSrc = item.produit.image ? `images/${item.produit.image}` : 'https://placehold.co/100x100/png?text=Plat';
            const totalLigne = item.prixUnitaireTotal * item.quantite;
            
            // Format des options
            let optionsHtml = '';
            if (item.options && item.options.length > 0) {
                const optionsNoms = item.options.map(o => o.nom).join(', ');
                optionsHtml = `<p class="panier-item-options">${optionsNoms}</p>`;
            }
            
            html += `
                <div class="panier-item">
                    <img src="${imageSrc}" alt="${item.produit.nom}" class="panier-item-img" onerror="this.src='https://placehold.co/100x100/png?text=Plat'">
                    <div class="panier-item-body">
                        <div class="panier-item-header">
                            <h4 class="panier-item-nom">${item.produit.nom}</h4>
                            <button class="btn-supprimer-item" data-index="${index}">🗑️</button>
                        </div>
                        ${optionsHtml}
                        <div class="panier-item-footer">
                            <div class="panier-item-prix">${item.prixUnitaireTotal.toFixed(2).replace('.', ',')} €</div>
                            <div class="panier-item-controle-qte">
                                <button class="btn-qte-small btn-moins" data-index="${index}">-</button>
                                <span class="qte-affiche">${item.quantite}</span>
                                <button class="btn-qte-small btn-plus" data-index="${index}">+</button>
                            </div>
                        </div>
                    </div>
                </div>
            `;
        });
        
        container.innerHTML = html;
        
        // Mettre à jour les totaux
        const totalGeneral = Panier.calculerTotal();
        document.getElementById('panier-sous-total').textContent = `${totalGeneral.toFixed(2).replace('.', ',')} €`;
        document.getElementById('panier-total').textContent = `${totalGeneral.toFixed(2).replace('.', ',')} €`;
        
        // Ajouter les écouteurs sur les boutons dynamiques
        document.querySelectorAll('.btn-supprimer-item').forEach(btn => {
            btn.addEventListener('click', (e) => {
                const index = parseInt(e.currentTarget.dataset.index);
                Panier.supprimer(index);
            });
        });
        
        document.querySelectorAll('.btn-moins').forEach(btn => {
            btn.addEventListener('click', (e) => {
                const index = parseInt(e.currentTarget.dataset.index);
                Panier.modifierQuantite(index, panier[index].quantite - 1);
            });
        });
        
        document.querySelectorAll('.btn-plus').forEach(btn => {
            btn.addEventListener('click', (e) => {
                const index = parseInt(e.currentTarget.dataset.index);
                if(panier[index].quantite < 20) {
                    Panier.modifierQuantite(index, panier[index].quantite + 1);
                }
            });
        });
        
        // Validation Commande (Étape 6)
        const btnValider = document.getElementById('btn-valider-commande');
        if (btnValider) {
            // Empêcher les doubles clics/enregistrements multiples
            const newBtnValider = btnValider.cloneNode(true);
            btnValider.parentNode.replaceChild(newBtnValider, btnValider);
            
            newBtnValider.addEventListener('click', validerCommande);
        }
    }
}

/**
 * --- ETAPE 7: SUIVI DE COMMANDE ---
 */

let pollingInterval = null;

// Gère l'affichage de la section de suivi
function afficherSuiviCommande(id_commande = null) {
    if (!id_commande) {
        id_commande = sessionStorage.getItem('derniere_commande_id');
    }
    
    document.getElementById('categories-section').style.display = 'none';
    document.getElementById('produits-section').style.display = 'none';
    document.getElementById('details-section').style.display = 'none';
    document.getElementById('panier-section').style.display = 'none';
    document.getElementById('suivi-section').style.display = 'block';
    
    document.querySelectorAll('.nav-item').forEach(el => el.classList.remove('active'));
    document.getElementById('nav-suivi').classList.add('active');
    
    arreterPolling();
    
    const container = document.getElementById('suivi-container');
    const notFound = document.getElementById('suivi-not-found');
    
    if (!id_commande) {
        container.style.display = 'none';
        notFound.style.display = 'flex';
        notFound.style.flexDirection = 'column';
        notFound.style.alignItems = 'center';
        return;
    }
    
    container.style.display = 'block';
    notFound.style.display = 'none';
    
    chargerStatutCommande(id_commande);
    
    pollingInterval = setInterval(() => {
        if (document.getElementById('suivi-section').style.display === 'block') {
            chargerStatutCommande(id_commande, true);
        } else {
            arreterPolling();
        }
    }, 10000); // 10 secondes
}

function arreterPolling() {
    if (pollingInterval !== null) {
        clearInterval(pollingInterval);
        pollingInterval = null;
    }
}

function chargerStatutCommande(id_commande, isSilent = false) {
    const container = document.getElementById('suivi-container');
    
    if (!isSilent) {
        container.innerHTML = '<div class="loading-container"><p>Chargement des informations...</p></div>';
    }
    
    fetch(`php/get_order_status.php?id_commande=${id_commande}`)
        .then(response => {
            if (!response.ok) throw new Error("Commande introuvable ou erreur serveur");
            return response.json();
        })
        .then(data => {
            if (data.success) {
                genererHTMLSuivi(data.commande, data.historique, data.articles);
            } else {
                throw new Error(data.message);
            }
        })
        .catch(error => {
            console.error(error);
            if (!isSilent) {
                container.innerHTML = `<div class="error-message">Impossible de charger la commande: ${error.message}</div>`;
                sessionStorage.removeItem('derniere_commande_id');
            }
        });
}

function genererHTMLSuivi(commande, historique, articles) {
    const container = document.getElementById('suivi-container');
    
    const dateCmd = new Date(commande.date_creation);
    const timeString = `${dateCmd.getHours().toString().padStart(2, '0')}:${dateCmd.getMinutes().toString().padStart(2, '0')}`;
    
    const isTerminee = (commande.statut_id >= 4);
    if (isTerminee) {
        arreterPolling(); 
    }
    
    let html = `
        <div class="suivi-header" style="border-top: 4px solid ${commande.statut_couleur};">
            <h3>Commande #${commande.id}</h3>
            <p class="suivi-table">Table ${commande.table}</p>
            <p class="suivi-heure">Créée à ${timeString}</p>
        </div>
        
        <div class="suivi-etat-actuel">
            <span class="badge" style="background-color: ${commande.statut_couleur}; padding: 8px 15px; font-size: 1.1em;">
                ${commande.statut_nom}
            </span>
        </div>
        
        <div class="timeline-container">
            <h4>Évolution</h4>
            <div class="timeline">
    `;
    
    const etapesStandard = [
        { id: 1, nom: "En attente" },
        { id: 2, nom: "En préparation" },
        { id: 3, nom: "Prêt" },
        { id: 4, nom: "Servie / Payé" }
    ];
    
    if (commande.statut_id == 5) {
        html += `
            <div class="timeline-step active cancelled">
                <div class="timeline-icon">❌</div>
                <div class="timeline-content">
                    <p class="step-name">${commande.statut_nom}</p>
                </div>
            </div>`;
    } else {
        let etatMaxAtteint = commande.statut_id;
        
        etapesStandard.forEach(etape => {
            const isCompleted = etape.id < etatMaxAtteint;
            const isCurrent = etape.id == etatMaxAtteint;
            const classList = [];
            
            if (isCompleted) classList.push('completed');
            if (isCurrent) classList.push('current');
            
            const recHisto = historique.find(h => h.id_statut == etape.id);
            const heureEtape = recHisto ? new Date(recHisto.date_changement).toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'}) : '';
            
            html += `
                <div class="timeline-step ${classList.join(' ')}">
                    <div class="timeline-marker"></div>
                    <div class="timeline-content">
                        <p class="step-name">${etape.nom}</p>
                        ${heureEtape ? `<span class="step-time">${heureEtape}</span>` : ''}
                    </div>
                </div>
            `;
        });
    }
    
    html += `
            </div>
        </div>
        
        <div class="suivi-resume-items">
            <h4>Résumé de la commande</h4>
            <ul class="suivi-list-items">
    `;
    
    articles.forEach(art => {
        html += `<li><strong>${art.quantite}x</strong> ${art.produit_nom}</li>`;
    });
    
    html += `
            </ul>
            <div class="suivi-total">Total : ${parseFloat(commande.total).toFixed(2).replace('.', ',')} €</div>
        </div>
    `;
    
    container.innerHTML = html;
}

/**
 * --- ETAPE 6: VALIDATION COMMANDE ---
 */
function validerCommande() {
    const inputTable = document.getElementById('num-table');
    const numTableText = inputTable.value.trim();
    
    if (!numTableText) {
        Panier.afficherNotification("Veuillez saisir votre numéro de table", "error");
        inputTable.focus();
        return;
    }
    
    const numTable = parseInt(numTableText);
    if (isNaN(numTable) || numTable < 1 || numTable > 50) {
        Panier.afficherNotification("Numéro de table invalide (1-50)", "error");
        inputTable.focus();
        return;
    }
    
    const panier = Panier.getPanier();
    if (panier.length === 0) {
        Panier.afficherNotification("Votre panier est vide", "error");
        return;
    }
    
    const btnValider = document.getElementById('btn-valider-commande');
    const originalText = btnValider.textContent;
    btnValider.textContent = "Traitement en cours...";
    btnValider.disabled = true;
    
    const payload = {
        num_table: numTable,
        panier: panier,
        total: Panier.calculerTotal(),
        notes: ""
    };
    
    fetch('php/place_order.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify(payload)
    })
    .then(response => {
        if (!response.ok) throw new Error("Erreur serveur");
        return response.json();
    })
    .then(data => {
        if (data.success) {
            sessionStorage.setItem('derniere_commande_id', data.id_commande);
            Panier.afficherNotification("Commande validée !");
            Panier.sauvegarder([]); // Vider le panier
            
            // Étape 7 : Rediriger vers le suivi de commande
            setTimeout(() => {
                afficherSuiviCommande(data.id_commande);
            }, 800);
            
        } else {
            throw new Error(data.message || "Erreur lors de la validation");
        }
    })
    .catch(error => {
        console.error("Erreur commande:", error);
        Panier.afficherNotification(error.message || "Impossible de valider la commande", "error");
    })
    .finally(() => {
        if(btnValider) {
            btnValider.textContent = originalText;
            btnValider.disabled = false;
        }
    });
}

// Lier la navigation globale
function setupNavigation() {
    document.getElementById('nav-accueil').addEventListener('click', (e) => {
        e.preventDefault();
        arreterPolling();
        document.querySelectorAll('.nav-item').forEach(el => el.classList.remove('active'));
        e.currentTarget.classList.add('active');
        
        document.getElementById('suivi-section').style.display = 'none';
        document.getElementById('panier-section').style.display = 'none';
        document.getElementById('details-section').style.display = 'none';
        document.getElementById('produits-section').style.display = 'none';
        document.getElementById('categories-section').style.display = 'block';
    });
    
    document.getElementById('nav-panier').addEventListener('click', (e) => {
        e.preventDefault();
        arreterPolling();
        afficherPanierUI();
    });
    
    // Suivi Nav
    document.getElementById('nav-suivi').addEventListener('click', (e) => {
        e.preventDefault();
        afficherSuiviCommande();
    });
    
    const btnPanierIcon = document.getElementById('btn-panier');
    if (btnPanierIcon) {
        btnPanierIcon.addEventListener('click', (e) => {
            e.preventDefault();
            arreterPolling();
            afficherPanierUI();
        });
    }
    
    const btnContinuer = document.getElementById('btn-continuer-achats');
    if(btnContinuer) {
        btnContinuer.addEventListener('click', () => {
             document.getElementById('nav-accueil').click();
        });
    }
    
    const btnNouvelle = document.getElementById('btn-nouvelle-commande');
    if(btnNouvelle) {
        btnNouvelle.addEventListener('click', () => {
             document.getElementById('nav-accueil').click();
        });
    }
}

function initApp() {
    console.log("Application initialisée");
    Panier.mettreAJourCompteur();
    setupNavigation();
    chargerCategories();
    
    // Si on a un id de commande récent et qu'on rafraichit la page, on peut rediriger direct:
    /* if (sessionStorage.getItem('derniere_commande_id')) {
        afficherSuiviCommande();
    } */
}

/**
 * Met à jour l'affichage du compteur du panier
 * Déprécié: redirigé vers Panier.mettreAJourCompteur()
 */
function mettreAJourCompteurPanier() {
    Panier.mettreAJourCompteur();
}

/* Modifs suite Étape 4 -> Ajout réel au Panier par l'utilisateur */
// (Dans afficherDetailsProduit, remplacer l'alerte temporaire)
//
// Rechercher "Ajout au panier (Simulation Étape 4" et mettre ceci:
// document.getElementById('btn-ajouter-panier').addEventListener('click', () => {
//     const optionsSelect = container.querySelectorAll('.option-input:checked');
//     const suppliments = calculerPrixOptions();
//     Panier.ajouter(produitActuel.produit, quantite, optionsSelect, suppliments);
//     document.getElementById('btn-retour-produits').click();
// });

/**
 * Récupère les catégories depuis l'API PHP
 */
function chargerCategories() {
    const container = document.getElementById('categories-container');
    
    fetch('php/get_categories.php')
        .then(response => {
            if (!response.ok) {
                throw new Error('Erreur réseau lors de la récupération des catégories');
            }
            return response.json();
        })
        .then(data => {
            if (data.success) {
                afficherCategories(data.data);
            } else {
                container.innerHTML = `<p class="error-message">Erreur: ${data.message}</p>`;
            }
        })
        .catch(error => {
            console.error('Erreur:', error);
            container.innerHTML = '<p class="error-message">Impossible de charger les catégories pour le moment. Veuillez réessayer plus tard.</p>';
        });
}

/**
 * Génère le code HTML pour chaque catégorie et l'injecte dans le DOM
 * @param {Array} categories Liste des catégories
 */
function afficherCategories(categories) {
    const container = document.getElementById('categories-container');
    container.innerHTML = ''; // Vider le conteneur (enlève le texte de chargement)
    
    if (categories.length === 0) {
        container.innerHTML = '<p class="empty-message">Aucune catégorie disponible pour le moment.</p>';
        return;
    }
    
    // Génère les cartes pour chaque catégorie
    categories.forEach(categorie => {
        const card = document.createElement('div');
        card.className = 'categorie-card';
        card.dataset.id = categorie.id_categorie; // Stocke l'ID pour utilisation ultérieure
        
        // Structure de la carte
        card.innerHTML = `
            <div class="categorie-content">
                <h3>${categorie.nom}</h3>
                ${categorie.description ? `<p>${categorie.description}</p>` : ''}
            </div>
            <div class="categorie-icon">
                🍽️
            </div>
        `;
        
        // Ajout de l'événement de clic pour charger les produits (Étape 3)
        card.addEventListener('click', () => {
            console.log(`Clic sur la catégorie ${categorie.id_categorie}: ${categorie.nom}`);
            chargerProduits(categorie.id_categorie);
        });
        
        container.appendChild(card);
    });
}

/**
 * --- ETAPE 3: PRODUITS ---
 * Récupère les produits d'une catégorie
 * @param {number} idCategorie ID de la catégorie
 */
function chargerProduits(idCategorie) {
    const container = document.getElementById('produits-container');
    const titre = document.getElementById('titre-categorie');
    
    // Afficher section produits, cacher section catégories
    document.getElementById('categories-section').style.display = 'none';
    document.getElementById('produits-section').style.display = 'block';
    
    // Mettre l'état de chargement
    titre.textContent = "Chargement...";
    container.innerHTML = '<p class="loading-text">Recherche des produits en cours...</p>';
    
    fetch(`php/get_products.php?id_categorie=${idCategorie}`)
        .then(response => {
            if (!response.ok) {
                throw new Error('Erreur réseau lors de la récupération des produits');
            }
            return response.json();
        })
        .then(data => {
            if (data.success) {
                // Mettre à jour le titre avec le nom de la catégorie (retourné par l'API)
                titre.textContent = data.categorie_nom || "Nos Produits";
                afficherProduits(data.data);
            } else {
                container.innerHTML = `<p class="error-message">Erreur: ${data.message}</p>`;
            }
        })
        .catch(error => {
            console.error('Erreur:', error);
            container.innerHTML = '<p class="error-message">Impossible de charger les produits pour le moment. Veuillez réessayer plus tard.</p>';
        });
        
    // Configurer le bouton retour
    const btnRetour = document.getElementById('btn-retour-categories');
    btnRetour.onclick = () => {
        document.getElementById('produits-section').style.display = 'none';
        document.getElementById('categories-section').style.display = 'block';
    };
}

/**
 * Génère le code HTML pour chaque produit et l'injecte dans le DOM
 * @param {Array} produits Liste des produits
 */
function afficherProduits(produits) {
    const container = document.getElementById('produits-container');
    container.innerHTML = ''; // Vider le conteneur
    
    if (produits.length === 0) {
        container.innerHTML = '<p class="empty-message">Désolé, aucun produit disponible dans cette catégorie pour le moment.</p>';
        return;
    }
    
    // Génère les cartes pour chaque produit
    produits.forEach(produit => {
        const card = document.createElement('div');
        card.className = 'produit-card';
        card.dataset.id = produit.id_produit;
        
        // Image par défaut si non fournie. Utiliser un placeholder.
        const imageSrc = produit.image ? `images/${produit.image}` : 'https://placehold.co/150x150/png?text=Plat';
        
        card.innerHTML = `
            <img src="${imageSrc}" alt="${produit.nom}" class="produit-image" onerror="this.src='https://placehold.co/150x150/png?text=Plat'">
            <div class="produit-details">
                <h3 class="produit-nom">${produit.nom}</h3>
                ${produit.description ? `<p class="produit-desc">${produit.description.substring(0, 60)}${produit.description.length > 60 ? '...' : ''}</p>` : ''}
                <div class="produit-footer">
                    <span class="produit-prix">${parseFloat(produit.prix).toFixed(2).replace('.', ',')} €</span>
                    <button class="btn-ajouter-mini" data-id="${produit.id_produit}">+</button>
                </div>
            </div>
        `;
        
        // Événement sur la carte entière pour voir les détails (Étape 4)
        card.addEventListener('click', (e) => {
            // Éviter de déclencher si on clique spécifiquement sur le bouton +
            if(e.target.tagName !== 'BUTTON') {
                console.log(`Voir détails produit ${produit.id_produit}`);
                chargerDetailsProduit(produit.id_produit);
            }
        });
        
        // Écouteur pour le mini bouton d'ajout rapide (Étape 5: Implémentation réelle)
        const btnAjouter = card.querySelector('.btn-ajouter-mini');
        btnAjouter.addEventListener('click', (e) => {
            e.stopPropagation(); // Évite de déclencher le clic de la carte entière
            // On ajoute 1 quantité, 0 options
            Panier.ajouter(produit, 1, [], 0);
        });
        
        container.appendChild(card);
    });
}

/**
 * --- ETAPE 4: DETAILS PRODUIT ET OPTIONS ---
 */

// Variable globale pour stocker le produit actuellement consulté
let produitActuel = null;

function chargerDetailsProduit(produitId) {
    const container = document.getElementById('details-container');
    
    // Affichage des sections
    document.getElementById('produits-section').style.display = 'none';
    document.getElementById('details-section').style.display = 'block';
    
    container.innerHTML = '<p class="loading-text">Chargement des détails...</p>';
    
    fetch(`php/get_product_details.php?id_produit=${produitId}`)
        .then(response => {
            if (!response.ok) throw new Error('Erreur réseau');
            return response.json();
        })
        .then(data => {
            if (data.success) {
                produitActuel = data;
                afficherDetailsProduit(data.produit, data.options);
            } else {
                container.innerHTML = `<p class="error-message">Erreur: ${data.message}</p>`;
            }
        })
        .catch(error => {
            console.error('Erreur:', error);
            container.innerHTML = '<p class="error-message">Impossible de charger les détails.</p>';
        });
        
    // Configurer le bouton retour
    const btnRetour = document.getElementById('btn-retour-produits');
    btnRetour.onclick = () => {
        document.getElementById('details-section').style.display = 'none';
        produitActuel = null; // Réinitialiser
        document.getElementById('produits-section').style.display = 'block';
    };
}

function afficherDetailsProduit(produit, optionsGroupes) {
    const container = document.getElementById('details-container');
    const imageSrc = produit.image ? `images/${produit.image}` : 'https://placehold.co/400x300/png?text=Plat';
    
    let html = `
        <div class="produit-detail-card">
            <img src="${imageSrc}" alt="${produit.nom}" class="detail-image" onerror="this.src='https://placehold.co/400x300/png?text=Plat'">
            <div class="detail-info">
                <h3 class="detail-nom">${produit.nom}</h3>
                ${produit.description ? `<p class="detail-desc">${produit.description}</p>` : ''}
                <div class="detail-prix-base" data-prix="${produit.prix}">${parseFloat(produit.prix).toFixed(2).replace('.', ',')} €</div>
            </div>
            
            <div class="options-container" id="options-form">
    `;
    
    // Générer les options si présentes
    if (Object.keys(optionsGroupes).length > 0) {
        for (const [type, options] of Object.entries(optionsGroupes)) {
            // Un peu de formatage pour le type d'option
            const typeLabel = type.charAt(0).toUpperCase() + type.slice(1);
            
            // Pour 'cuisson' on va mettre des boutons radio (choix unique)
            // Pour 'supplement' on va mettre des cases à cocher (choix multiple)
            const inputType = (type.toLowerCase() === 'cuisson' || type.toLowerCase() === 'taille') ? 'radio' : 'checkbox';
            const nameAttr = `option_${type}`;
            
            html += `
                <div class="option-group">
                    <h4>${typeLabel} ${inputType === 'radio' ? '<small>(1 choix max)</small>' : ''}</h4>
                    <div class="options-list">
            `;
            
            options.forEach((opt, index) => {
                const prixSuppl = parseFloat(opt.prix_supplement);
                const isChecked = (inputType === 'radio' && index === 0) ? 'checked' : ''; // Cocher le premier radio par défaut
                
                html += `
                    <label class="option-item ${isChecked ? 'selected' : ''}">
                        <input type="${inputType}" name="${nameAttr}" value="${opt.id_option}" 
                               data-prix="${prixSuppl}" data-nom="${opt.nom}" ${isChecked}
                               class="option-input">
                        <span class="option-nom">${opt.nom}</span>
                        ${prixSuppl > 0 ? `<span class="option-prix">+${prixSuppl.toFixed(2).replace('.', ',')}€</span>` : ''}
                    </label>
                `;
            });
            
            html += `
                    </div>
                </div>
            `;
        }
    } else {
        html += `<p class="empty-message-small">Aucune option de personnalisation pour ce produit.</p>`;
    }
    
    html += `
            </div>
            
            <div class="actions-container">
                <div class="quantite-selector">
                    <button id="btn-qte-moins" class="btn-qte">-</button>
                    <span id="qte-valeur">1</span>
                    <button id="btn-qte-plus" class="btn-qte">+</button>
                </div>
                
                <button id="btn-ajouter-panier" class="btn-primaire">
                    Ajouter - <span id="prix-total-bouton">${parseFloat(produit.prix).toFixed(2).replace('.', ',')} €</span>
                </button>
            </div>
        </div>
    `;
    
    container.innerHTML = html;
    
    // ----------------------------------------------------
    // Écouteurs d'événements pour la page détails
    // ----------------------------------------------------
    
    // Changement sur les options
    const optionInputs = container.querySelectorAll('.option-input');
    optionInputs.forEach(input => {
        input.addEventListener('change', (e) => {
            // Gestion du style 'selected' pour les labels
            if (e.target.type === 'radio') {
                const groupName = e.target.name;
                const radios = container.querySelectorAll(`input[name="${groupName}"]`);
                radios.forEach(r => r.closest('.option-item').classList.remove('selected'));
                e.target.closest('.option-item').classList.add('selected');
            } else {
                e.target.closest('.option-item').classList.toggle('selected', e.target.checked);
            }
            
            mettreAJourPrixTotal();
        });
    });
    
    // Quantité
    let quantite = 1;
    const qteValeur = document.getElementById('qte-valeur');
    
    document.getElementById('btn-qte-moins').addEventListener('click', () => {
        if (quantite > 1) {
            quantite--;
            qteValeur.textContent = quantite;
            mettreAJourPrixTotal();
        }
    });
    
    document.getElementById('btn-qte-plus').addEventListener('click', () => {
        if (quantite < 20) { // Limite arbitraire
            quantite++;
            qteValeur.textContent = quantite;
            mettreAJourPrixTotal();
        }
    });
    
    // Ajout au panier : Intégration réelle du module Panier
    document.getElementById('btn-ajouter-panier').addEventListener('click', () => {
        const optionsSelect = container.querySelectorAll('.option-input:checked');
        const suppliments = calculerPrixOptions();
        
        Panier.ajouter(produitActuel.produit, quantite, optionsSelect, suppliments);
        
        // Retour à la liste des produits
        document.getElementById('btn-retour-produits').click();
    });
    
    // Calculer le prix initial
    mettreAJourPrixTotal();
}

/**
 * Calcule le supplément total dû aux options sélectionnées
 * @returns {number} Montant des suppléments
 */
function calculerPrixOptions() {
    const container = document.getElementById('details-container');
    if (!container) return 0;
    
    let totalSupplements = 0;
    const inputsChecked = container.querySelectorAll('.option-input:checked');
    
    inputsChecked.forEach(input => {
        totalSupplements += parseFloat(input.dataset.prix || 0);
    });
    
    return totalSupplements;
}

/**
 * Met à jour l'affichage du prix total (prix base + options) * quantité
 */
function mettreAJourPrixTotal() {
    const prixBaseEl = document.querySelector('.detail-prix-base');
    const qteEl = document.getElementById('qte-valeur');
    const totalBtnEl = document.getElementById('prix-total-bouton');
    
    if (!prixBaseEl || !qteEl || !totalBtnEl) return;
    
    const prixBase = parseFloat(prixBaseEl.dataset.prix);
    const suppliments = calculerPrixOptions();
    const quantite = parseInt(qteEl.textContent);
    
    const prixTotal = (prixBase + suppliments) * quantite;
    
    totalBtnEl.textContent = `${prixTotal.toFixed(2).replace('.', ',')} €`;
}
