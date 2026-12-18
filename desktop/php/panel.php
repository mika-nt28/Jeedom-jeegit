<?php
if (!isConnect()) {
    throw new Exception('{{401 - Accès non autorisé}}');
}
$eqLogics = eqLogic::byType('jeegit', true);
?>

<div class="row row-overflow" id="div_jeegitPanel">
    <!-- Colonne gauche : Liste des dépôts avec compteurs de Tickets et PR -->
    <div class="col-lg-2 col-md-3 col-sm-4">
        <div class="bs-sidebar">
            <ul class="nav nav-list bs-sidenav">
                <li class="nav-header"><i class="fab fa-github"></i> {{Mes Dépôts}}</li>
                <?php
                foreach ($eqLogics as $index => $eqLogic) {
                    $active = ($index === 0) ? 'active' : '';
                    $currentBranch = $eqLogic->getConfiguration('branch', 'dev');
                    $baseBranch = $eqLogic->getConfiguration('pr_base_branch', 'main');

                    echo '<li class="cursor li_jeegitRepo ' . $active . '" data-eqLogic_id="' . $eqLogic->getId() . '" data-branch="' . htmlspecialchars($currentBranch) . '" data-base="' . htmlspecialchars($baseBranch) . '">';
                    echo '<a style="display: flex; justify-content: space-between; align-items: center;">';
                    echo '<span style="overflow: hidden; text-overflow: ellipsis; white-space: nowrap;"><i class="fas fa-book"></i> ' . htmlspecialchars($eqLogic->getName()) . '</span>';
                    echo '<span class="repo-badges" style="display: inline-flex; gap: 3px; margin-left: 5px; flex-shrink: 0;"></span>';
                    echo '</a>';
                    echo '</li>';
                }
                ?>
            </ul>
        </div>
    </div>

    <!-- Colonne droite : Gestion des Tickets & PR du dépôt sélectionné -->
    <div class="col-lg-10 col-md-9 col-sm-8">
        <?php if (count($eqLogics) === 0) : ?>
            <div class="alert alert-warning" style="margin-top: 10px;">{{Aucun dépôt actif trouvé. Veuillez en ajouter ou synchroniser vos dépôts dans la configuration du plugin.}}</div>
        <?php else : ?>
            <div class="panel panel-default" style="margin-top: 10px;">
                <div class="panel-heading" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
                    <h3 class="panel-title"><i class="fab fa-github"></i> <span id="panel_repoTitle"></span></h3>
                    
                    <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                        <!-- Boîte de sélection de branche (dev par défaut) -->
                        <div class="input-group input-group-sm" style="width: 210px;">
                            <span class="input-group-addon" title="{{Branche active}}"><i class="fas fa-code-branch"></i></span>
                            <select class="form-control" id="sel_panelBranch">
                                <option value="dev" selected>{{Développement}}</option>
                                <option value="beta">{{Beta (Test / Pré-prod)}}</option>
                                <option value="stable">{{Stable}}</option>
                            </select>
                        </div>

                        <a class="btn btn-sm btn-success" id="bt_panelPush" title="{{Pousser les modifications sur la branche sélectionnée}}"><i class="fas fa-cloud-upload-alt"></i> {{Push}}</a>
                        <a class="btn btn-sm btn-primary" id="bt_panelNewIssue"><i class="fas fa-plus"></i> {{Nouveau Ticket}}</a>
                        <a class="btn btn-sm btn-info" id="bt_panelNewPR"><i class="fas fa-code-branch"></i> {{Nouvelle PR}}</a>
                        <a class="btn btn-sm btn-default" id="bt_panelRefresh"><i class="fas fa-sync"></i> {{Actualiser}}</a>
                    </div>
                </div>

                <div class="panel-body">
                    <!-- Section Tickets -->
                    <legend><i class="fas fa-exclamation-circle text-success"></i> {{Tickets ouverts (Issues)}}</legend>
                    <div class="table-responsive">
                        <table id="table_panelIssues" class="table table-bordered table-condensed table-hover">
                            <thead>
                                <tr>
                                    <th style="width: 70px;">#</th>
                                    <th>{{Titre}}</th>
                                    <th style="width: 150px;">{{Auteur}}</th>
                                    <th style="width: 150px;">{{Date}}</th>
                                    <th style="width: 120px;">{{Action}}</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>

                    <br/>

                    <!-- Section Pull Requests -->
                    <legend><i class="fas fa-code-branch text-purple"></i> {{Pull Requests ouvertes}}</legend>
                    <div class="table-responsive">
                        <table id="table_panelPRs" class="table table-bordered table-condensed table-hover">
                            <thead>
                                <tr>
                                    <th style="width: 70px;">#</th>
                                    <th>{{Titre}}</th>
                                    <th style="width: 180px;">{{Branches}}</th>
                                    <th style="width: 150px;">{{Auteur}}</th>
                                    <th style="width: 180px;">{{Actions}}</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modale Création de Ticket -->
<div class="modal fade" id="md_newIssue" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                <h4 class="modal-title"><i class="fas fa-exclamation-circle"></i> {{Créer un nouveau ticket}}</h4>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label>{{Titre du ticket}}</label>
                    <input type="text" class="form-control" id="in_issueTitle" placeholder="{{Ex: Bug lors de l'actualisation}}">
                </div>
                <div class="form-group">
                    <label>{{Description}}</label>
                    <textarea class="form-control" id="in_issueBody" rows="4" placeholder="{{Détails du problème ou de l'amélioration...}}"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <a class="btn btn-default" data-dismiss="modal">{{Annuler}}</a>
                <a class="btn btn-success" id="bt_confirmNewIssue"><i class="fas fa-check"></i> {{Créer le ticket}}</a>
            </div>
        </div>
    </div>
</div>

<!-- Modale Création de Pull Request -->
<div class="modal fade" id="md_newPR" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                <h4 class="modal-title"><i class="fas fa-code-branch"></i> {{Créer une Pull Request}}</h4>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-sm-6">
                        <div class="form-group">
                            <label>{{Branche source (Head)}}</label>
                            <select class="form-control" id="in_prHead">
                                <option value="dev" selected>{{Développement}}</option>
                                <option value="beta">{{Beta (Test / Pré-prod)}}</option>
                                <option value="stable">{{Stable}}</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="form-group">
                            <label>{{Branche cible (Base)}}</label>
                            <select class="form-control" id="in_prBase">
                                <option value="dev" >{{Développement}}</option>
                                <option value="beta" selected>{{Beta (Test / Pré-prod)}}</option>
                                <option value="stable">{{Stable}}</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="form-group">
                    <label>{{Titre de la Pull Request}}</label>
                    <input type="text" class="form-control" id="in_prTitle" placeholder="{{Ex: Passage dev vers beta}}">
                </div>
                <div class="form-group">
                    <label>{{Description}}</label>
                    <textarea class="form-control" id="in_prBody" rows="4" placeholder="{{Liste des changements apportés...}}"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <a class="btn btn-default" data-dismiss="modal">{{Annuler}}</a>
                <a class="btn btn-success" id="bt_confirmNewPR"><i class="fas fa-check"></i> {{Ouvrir la PR}}</a>
            </div>
        </div>
    </div>
</div>

<?php include_file('desktop', 'panel', 'js', 'jeegit'); ?>