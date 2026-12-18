var currentRepoId = null;

$(document).ready(function () {
    // 1. Charge les compteurs (badges) pour tous les dépôts de la sidebar dès l'ouverture
    $('.li_jeegitRepo').each(function () {
        var repoId = $(this).attr('data-eqLogic_id');
        if (repoId) {
            updateSidebarBadges(repoId);
        }
    });

    // 2. Sélectionne le premier dépôt actif
    var firstRepo = $('.li_jeegitRepo.active');
    if (firstRepo.length > 0) {
        selectRepo(firstRepo);
    }
});

$('.li_jeegitRepo').on('click', function () {
    $('.li_jeegitRepo').removeClass('active');
    $(this).addClass('active');
    selectRepo($(this));
});

$('#bt_panelRefresh').on('click', function () {
    if (currentRepoId) {
        loadPanelData(currentRepoId);
    }
});

// Changement de la branche active dans la liste déroulante
$('#sel_panelBranch').on('change', function () {
    var selectedBranch = $(this).val();
    $('.li_jeegitRepo[data-eqLogic_id="' + currentRepoId + '"]').attr('data-branch', selectedBranch);
    $('#in_prHead').val(selectedBranch);
});

// Bouton Push rapide sur la branche sélectionnée
$('#bt_panelPush').on('click', function () {
    if (!currentRepoId) return;
    var branch = $('#sel_panelBranch').val() || 'dev';
    bootbox.prompt({
        title: '{{Message de commit pour le Push vers}} <strong>' + branch + '</strong> :',
        value: 'Update depuis Jeedom',
        callback: function (message) {
            if (message !== null) {
                $.post("plugins/jeegit/core/ajax/jeegit.ajax.php", {
                    action: "pushRepo",
                    id: currentRepoId,
                    branch: branch,
                    message: message
                }, function (data) {
                    if (data.state == 'ok') {
                        $('#div_alert').showAlert({ message: '{{Push réussi sur }}' + branch, level: 'success' });
                    } else {
                        $('#div_alert').showAlert({ message: data.result, level: 'danger' });
                    }
                }, 'json');
            }
        }
    });
});

function selectRepo($el) {
    currentRepoId = $el.attr('data-eqLogic_id');
    // Récupère uniquement le nom du dépôt sans le texte des badges
    var repoName = $el.find('.repo-name').text().trim() || $el.clone().children().find('.repo-badges').remove().end().text().trim();
    $('#panel_repoTitle').text(repoName);

    var activeBranch = $el.attr('data-branch') || 'dev';
    var baseBranch = $el.attr('data-base') || 'main';

    $('#sel_panelBranch').val(activeBranch);
    $('#in_prHead').val(activeBranch);
    $('#in_prBase').val(baseBranch);

    loadPanelData(currentRepoId);
}

// Met à jour uniquement les badges d'un dépôt dans la sidebar
function updateSidebarBadges(eqId) {
    $.ajax({
        type: "POST",
        url: "plugins/jeegit/core/ajax/jeegit.ajax.php",
        data: { action: "getProjectDetails", id: eqId },
        dataType: 'json',
        global: false,
        success: function (data) {
            if (data.state == 'ok' && data.result) {
                renderSidebarBadges(eqId, data.result.issues, data.result.prs);
            }
        }
    });
}

// Génère le HTML des badges dans la sidebar
function renderSidebarBadges(eqId, issues, prs) {
    var issuesCount = Array.isArray(issues) ? issues.length : 0;
    var prsCount = Array.isArray(prs) ? prs.length : 0;
    var badgeHtml = '';

    if (issuesCount > 0) {
        badgeHtml += '<span class="label label-success" title="{{Tickets ouverts}}"><i class="fas fa-exclamation-circle"></i> ' + issuesCount + '</span>';
    }
    if (prsCount > 0) {
        badgeHtml += '<span class="label label-info" title="{{Pull Requests ouvertes}}"><i class="fas fa-code-branch"></i> ' + prsCount + '</span>';
    }

    var $li = $('.li_jeegitRepo[data-eqLogic_id="' + eqId + '"]');
    if ($li.find('.repo-badges').length === 0) {
        $li.find('a').append('<span class="repo-badges" style="display: inline-flex; gap: 3px; margin-left: 5px; flex-shrink: 0;"></span>');
    }
    $li.find('.repo-badges').html(badgeHtml);
}

function loadPanelData(eqId) {
    $('#table_panelIssues tbody').html('<tr><td colspan="5" class="text-center"><i class="fas fa-spinner fa-spin"></i> {{Chargement...}}</td></tr>');
    $('#table_panelPRs tbody').html('<tr><td colspan="5" class="text-center"><i class="fas fa-spinner fa-spin"></i> {{Chargement...}}</td></tr>');

    $.ajax({
        type: "POST",
        url: "plugins/jeegit/core/ajax/jeegit.ajax.php",
        data: { action: "getProjectDetails", id: eqId },
        dataType: 'json',
        success: function (data) {
            if (data.state != 'ok') {
                $('#div_alert').showAlert({ message: data.result, level: 'danger' });
                return;
            }

            // Met à jour les compteurs dans la sidebar en même temps
            renderSidebarBadges(eqId, data.result.issues, data.result.prs);

            // Affichage des Tickets
            var issuesHtml = '';
            data.result.issues.forEach(function (issue) {
                var dateStr = new Date(issue.created_at).toLocaleDateString('fr-FR');
                issuesHtml += '<tr>';
                issuesHtml += '<td><strong>#' + issue.number + '</strong></td>';
                issuesHtml += '<td><a href="' + issue.html_url + '" target="_blank">' + issue.title + ' <i class="fas fa-external-link-alt fa-xs"></i></a></td>';
                issuesHtml += '<td>' + issue.user.login + '</td>';
                issuesHtml += '<td>' + dateStr + '</td>';
                issuesHtml += '<td><a class="btn btn-xs btn-danger bt_panelCloseIssue" data-number="' + issue.number + '"><i class="fas fa-times"></i> {{Fermer}}</a></td>';
                issuesHtml += '</tr>';
            });
            $('#table_panelIssues tbody').html(issuesHtml || '<tr><td colspan="5" class="text-center text-muted">{{Aucun ticket ouvert sur ce dépôt}}</td></tr>');

            // Affichage des Pull Requests
            var prsHtml = '';
            data.result.prs.forEach(function (pr) {
                prsHtml += '<tr>';
                prsHtml += '<td><strong>#' + pr.number + '</strong></td>';
                prsHtml += '<td><a href="' + pr.html_url + '" target="_blank">' + pr.title + ' <i class="fas fa-external-link-alt fa-xs"></i></a></td>';
                prsHtml += '<td><span class="label label-info">' + pr.head.ref + '</span> <i class="fas fa-arrow-right"></i> <span class="label label-primary">' + pr.base.ref + '</span></td>';
                prsHtml += '<td>' + pr.user.login + '</td>';
                prsHtml += '<td>';
                prsHtml += '<a class="btn btn-xs btn-success bt_panelMergePR" data-number="' + pr.number + '"><i class="fas fa-code-branch"></i> {{Fusionner}}</a> ';
                prsHtml += '<a class="btn btn-xs btn-danger bt_panelCloseIssue" data-number="' + pr.number + '"><i class="fas fa-times"></i> {{Fermer}}</a>';
                prsHtml += '</td></tr>';
            });
            $('#table_panelPRs tbody').html(prsHtml || '<tr><td colspan="5" class="text-center text-muted">{{Aucune Pull Request ouverte sur ce dépôt}}</td></tr>');
        }
    });
}

// Ouverture Modale Nouveau Ticket
$('#bt_panelNewIssue').on('click', function () {
    $('#in_issueTitle').val('');
    $('#in_issueBody').val('');
    $('#md_newIssue').modal('show');
});

$('#bt_confirmNewIssue').on('click', function () {
    var title = $('#in_issueTitle').val().trim();
    var body = $('#in_issueBody').val().trim();
    if (!title) {
        $('#div_alert').showAlert({ message: '{{Veuillez saisir un titre pour le ticket.}}', level: 'warning' });
        return;
    }
    $.post("plugins/jeegit/core/ajax/jeegit.ajax.php", {
        action: "createIssue",
        id: currentRepoId,
        title: title,
        body: body
    }, function (data) {
        if (data.state == 'ok') {
            $('#md_newIssue').modal('hide');
            $('#div_alert').showAlert({ message: '{{Ticket créé avec succès.}}', level: 'success' });
            loadPanelData(currentRepoId);
        } else {
            $('#div_alert').showAlert({ message: data.result, level: 'danger' });
        }
    }, 'json');
});

// Ouverture Modale Nouvelle PR
$('#bt_panelNewPR').on('click', function () {
    $('#in_prTitle').val('');
    $('#in_prBody').val('');
    $('#md_newPR').modal('show');
});

$('#bt_confirmNewPR').on('click', function () {
    var title = $('#in_prTitle').val().trim();
    var body = $('#in_prBody').val().trim();
    var head = $('#in_prHead').val().trim();
    var base = $('#in_prBase').val().trim();

    $.post("plugins/jeegit/core/ajax/jeegit.ajax.php", {
        action: "createPR",
        id: currentRepoId,
        title: title,
        body: body,
        head: head,
        base: base
    }, function (data) {
        if (data.state == 'ok') {
            $('#md_newPR').modal('hide');
            $('#div_alert').showAlert({ message: '{{Pull Request créée avec succès.}}', level: 'success' });
            loadPanelData(currentRepoId);
        } else {
            $('#div_alert').showAlert({ message: data.result, level: 'danger' });
        }
    }, 'json');
});

// Fermer un ticket ou une PR
$('body').on('click', '.bt_panelCloseIssue', function () {
    var num = $(this).attr('data-number');
    bootbox.confirm('{{Voulez-vous vraiment fermer l\'élément #}}' + num + ' ?', function (result) {
        if (result) {
            $.post("plugins/jeegit/core/ajax/jeegit.ajax.php", { action: "closeIssue", id: currentRepoId, number: num }, function (data) {
                if (data.state == 'ok') {
                    $('#div_alert').showAlert({ message: '{{Élément fermé.}}', level: 'success' });
                    loadPanelData(currentRepoId);
                }
            }, 'json');
        }
    });
});

// Fusionner une PR
$('body').on('click', '.bt_panelMergePR', function () {
  var num = $(this).attr('data-number');
  bootbox.confirm('{{Confirmer la fusion (Merge) de la Pull Request #}}' + num + ' ?', function (result) {
    if (result) {
      $.post("plugins/jeegit/core/ajax/jeegit.ajax.php", { action: "mergePR", id: currentRepoId, number: num }, function (data) {
      if (data.state == 'ok') {
      $('#div_alert').showAlert({ message: '{{Pull Request fusionnée avec succès.}}', level: 'success' });
      loadPanelData(currentRepoId);
      } else {
      $('#div_alert').showAlert({ message: data.result, level: 'danger' });
      }
      }, 'json');
      }
    });
});