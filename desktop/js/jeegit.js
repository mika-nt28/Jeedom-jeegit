$('#bt_syncRepos').on('click', function () {
    $.ajax({
        type: "POST",
        url: "plugins/jeegit/core/ajax/jeegit.ajax.php",
        data: { action: "syncRepos" },
        dataType: 'json',
        error: function (request, status, error) {
            handleAjaxError(request, status, error);
        },
        success: function (data) {
            if (data.state != 'ok') {
                $('#div_alert').showAlert({ message: data.result, level: 'danger' });
                return;
            }
            $('#div_alert').showAlert({ message: data.result.created + ' {{nouveau(x) dépôt(s) synchronisé(s).}}', level: 'success' });
            setTimeout(function () { window.location.reload(); }, 1500);
        }
    });
});

$('#tab_project').on('click', function () {
    loadProjectDetails();
});

function loadProjectDetails() {
    var eqId = $('.eqLogicAttr[data-l1key=id]').value();
    if (!eqId) return;

    $.ajax({
        type: "POST",
        url: "plugins/jeegit/core/ajax/jeegit.ajax.php",
        data: { action: "getProjectDetails", id: eqId },
        dataType: 'json',
        success: function (data) {
            if (data.state != 'ok') return;

            var issuesHtml = '';
            data.result.issues.forEach(function (issue) {
                issuesHtml += '<tr><td>#' + issue.number + '</td><td><a href="' + issue.html_url + '" target="_blank">' + issue.title + '</a></td><td>' + issue.user.login + '</td>';
                issuesHtml += '<td><a class="btn btn-xs btn-danger bt_closeIssue" data-number="' + issue.number + '"><i class="fas fa-times"></i> {{Fermer}}</a></td></tr>';
            });
            $('#table_issues tbody').html(issuesHtml || '<tr><td colspan="4">{{Aucun ticket ouvert}}</td></tr>');

            var prsHtml = '';
            data.result.prs.forEach(function (pr) {
                prsHtml += '<tr><td>#' + pr.number + '</td><td><a href="' + pr.html_url + '" target="_blank">' + pr.title + '</a></td><td>' + pr.user.login + '</td>';
                prsHtml += '<td><a class="btn btn-xs btn-success bt_mergePR" data-number="' + pr.number + '"><i class="fas fa-code-branch"></i> {{Fusionner}}</a> ';
                prsHtml += '<a class="btn btn-xs btn-danger bt_closeIssue" data-number="' + pr.number + '"><i class="fas fa-times"></i> {{Fermer}}</a></td></tr>';
            });
            $('#table_prs tbody').html(prsHtml || '<tr><td colspan="4">{{Aucune Pull Request ouverte}}</td></tr>');
        }
    });
}

$('body').on('click', '.bt_closeIssue', function () {
    var eqId = $('.eqLogicAttr[data-l1key=id]').value();
    var num = $(this).attr('data-number');
    $.post("plugins/jeegit/core/ajax/jeegit.ajax.php", { action: "closeIssue", id: eqId, number: num }, function () {
        loadProjectDetails();
    }, 'json');
});

$('body').on('click', '.bt_mergePR', function () {
    var eqId = $('.eqLogicAttr[data-l1key=id]').value();
    var num = $(this).attr('data-number');
    $.post("plugins/jeegit/core/ajax/jeegit.ajax.php", { action: "mergePR", id: eqId, number: num }, function () {
        loadProjectDetails();
    }, 'json');
});

function addCmdToTable(_cmd) {
    if (!isset(_cmd)) {
        var _cmd = { configuration: {} };
    }
    var tr = '<tr class="cmd" data-cmd_id="' + init(_cmd.id) + '">';
    tr += '<td><input class="cmdAttr form-control input-sm" data-l1key="id" style="display : none;">';
    tr += '<input class="cmdAttr form-control input-sm" data-l1key="name"></td>';
    tr += '<td><span class="type" type="' + init(_cmd.type) + '">' + jeedom.cmd.availableType() + '</span>';
    tr += '<span class="subType" subType="' + init(_cmd.subType) + '"></span></td>';
    tr += '<td><label class="checkbox-inline"><input type="checkbox" class="cmdAttr" data-l1key="isVisible" checked/>{{Afficher}}</label> ';
    tr += '<label class="checkbox-inline"><input type="checkbox" class="cmdAttr" data-l1key="isHistorized" checked/>{{Historiser}}</label></td>';
    tr += '<td><a class="btn btn-default btn-xs cmdAction" data-action="test"><i class="fa fa-rss"></i> {{Tester}}</a></td>';
    tr += '</tr>';
    $('#table_cmd tbody').append(tr);
    $('#table_cmd tbody tr:last').setValues(_cmd, '.cmdAttr');
    jeedom.cmd.changeType($('#table_cmd tbody tr:last'), init(_cmd.subType));
}