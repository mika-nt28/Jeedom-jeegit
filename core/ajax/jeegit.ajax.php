<?php
try {
    require_once dirname(__FILE__) . '/../../../../core/php/core.inc.php';
    include_file('core', 'authentification', 'php');

    if (!isConnect('admin')) {
        throw new Exception(__('401 - Accès non autorisé', __FILE__));
    }

    ajax::init();

    if (init('action') == 'syncRepos') {
        $count = jeegit::syncRepos();
        ajax::success(['created' => $count]);
    }

    $eqLogic = jeegit::byId(init('id'));
    if (!is_object($eqLogic)) {
        throw new Exception(__('Équipement jeegit introuvable : ', __FILE__) . init('id'));
    }

    if (init('action') == 'getProjectDetails') {
        ajax::success([
            'issues' => $eqLogic->getIssuesList(),
            'prs' => $eqLogic->getPullRequestsList()
        ]);
    }

    if (init('action') == 'closeIssue') {
        if ($eqLogic->closeIssue(init('number'))) {
            ajax::success();
        }
        throw new Exception(__('Impossible de fermer le ticket/PR.', __FILE__));
    }

    if (init('action') == 'mergePR') {
        if ($eqLogic->mergePullRequest(init('number'))) {
            ajax::success();
        }
        throw new Exception(__('Impossible de fusionner la Pull Request.', __FILE__));
    }
    if (init('action') == 'createIssue') {
        if ($eqLogic->createIssue(init('title'), init('body'))) {
            ajax::success();
        }
        throw new Exception(__('Impossible de créer le ticket.', __FILE__));
    }

    if (init('action') == 'createPR') {
        if ($eqLogic->createPullRequest(init('title'), init('body'), $eqLogic->getConfiguration('branch_'.init('head'), 'main'), $eqLogic->getConfiguration('branch_'.init('base'), 'beta'))) {
            ajax::success();
        }
        throw new Exception(__('Impossible de créer la Pull Request.', __FILE__));
    }

    if (init('action') == 'pushRepo') {
        if ($eqLogic->executePush(init('message'), $eqLogic->getConfiguration('branch_'.init('branch'), 'main'))) {
            ajax::success();
        }
        throw new Exception(__('Impossible de créer la Pull Request.', __FILE__));
    }

    throw new Exception(__('Aucune méthode correspondante à : ', __FILE__) . init('action'));
} catch (Exception $e) {
    ajax::error(displayException($e), $e->getCode());
}