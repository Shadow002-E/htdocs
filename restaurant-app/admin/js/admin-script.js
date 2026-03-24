document.addEventListener('DOMContentLoaded', () => {
    // Ne lancer le polling que si on est sur la page des commandes (présence du board Kanban)
    const board = document.getElementById('board-commandes');
    if (board) {
        initCommandes();
    }
});

let pollingInterval = null;

function initCommandes() {
    chargerCommandes();
    // Rafraichissement toutes les 10 secondes
    pollingInterval = setInterval(chargerCommandes, 10000);
}

function chargerCommandes() {
    fetch('api/get_commandes.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                afficherKanban(data.commandes);
            } else {
                console.error("Erreur serveur : ", data.message);
                if (data.message === 'Non autorisé') {
                    window.location.href = 'login.php';
                }
            }
        })
        .catch(error => {
            console.error("Erreur de requête GET : ", error);
        });
}

function afficherKanban(commandes) {
    // Vider les colonnes
    document.querySelector('#col-1 .kanban-list').innerHTML = '';
    document.querySelector('#col-2 .kanban-list').innerHTML = '';
    document.querySelector('#col-3 .kanban-list').innerHTML = '';
    document.querySelector('#col-4 .kanban-list').innerHTML = '';
    
    commandes.forEach(cmd => {
        const dateCmd = new Date(cmd.date_creation);
        const timeStr = `${dateCmd.getHours().toString().padStart(2, '0')}:${dateCmd.getMinutes().toString().padStart(2, '0')}`;
        
        let articlesHtml = '<ul>';
        cmd.articles.forEach(art => {
            articlesHtml += `<li><b>${art.quantite}x</b> ${art.produit_nom}</li>`;
        });
        articlesHtml += '</ul>';
        
        // Déterminer les actions possibles selon le statut
        let actionBtn = '';
        if (cmd.statut_id == 1) { // En attente -> Passer En préparation (2)
            actionBtn = `<button onclick="changerStatut(${cmd.id_commande}, 2)">Suivant ➔</button>`;
        } else if (cmd.statut_id == 2) { // En préparation -> Passer Prêt (3)
            actionBtn = `<button onclick="changerStatut(${cmd.id_commande}, 3)">Suivant ➔</button>`;
        } else if (cmd.statut_id == 3) { // Prêt -> Passer Servie (4)
            actionBtn = `<button onclick="changerStatut(${cmd.id_commande}, 4)">Terminer ✔</button>`;
        }
        
        const cardHtml = `
            <div class="cmd-card status-${cmd.statut_id}" id="cmd-${cmd.id_commande}">
                <div class="cmd-header">
                    <span class="cmd-id">#${cmd.id_commande}</span>
                    <span class="cmd-time">${timeStr}</span>
                </div>
                <div class="cmd-table">Table ${cmd.num_table}</div>
                <div class="cmd-items">
                    ${articlesHtml}
                </div>
                <div class="cmd-footer">
                    <span class="cmd-total">${parseFloat(cmd.total).toFixed(2).replace('.', ',')} €</span>
                    <div class="cmd-actions">
                        ${actionBtn}
                    </div>
                </div>
            </div>
        `;
        
        // Injecter dans la bonne colonne (limité à col 1 à 4)
        const targetCol = document.querySelector(`#col-${Math.min(cmd.statut_id, 4)} .kanban-list`);
        if (targetCol) {
            targetCol.insertAdjacentHTML('beforeend', cardHtml);
        }
    });
}

function changerStatut(idCommande, nouveauStatut) {
    // Empêcher les clics multiples le temps de la requête
    const btn = document.querySelector(`#cmd-${idCommande} button`);
    if(btn) {
        btn.disabled = true;
        btn.textContent = '...';
    }

    fetch('api/update_statut.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({
            id_commande: idCommande,
            nouveau_statut: nouveauStatut
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Recharger immédiatement le Kanban
            chargerCommandes();
        } else {
            alert("Erreur lors de la mise à jour : " + data.message);
            if(btn) btn.disabled = false;
        }
    })
    .catch(error => {
        console.error("Erreur de requête POST : ", error);
        alert("Erreur de communication avec le serveur.");
        if(btn) btn.disabled = false;
    });
}
