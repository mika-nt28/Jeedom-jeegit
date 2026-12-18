<?php
require_once dirname(__FILE__) . '/../../../core/php/core.inc.php';
include_file('core', 'authentification', 'php');
if (!isConnect('admin')) {
    throw new Exception('{{401 - Accès non autorisé}}');
}
?>
<form class="form-horizontal">
    <fieldset>
        <div class="form-group">
            <label class="col-lg-3 control-label">{{Utilisateur GitHub}}</label>
            <div class="col-lg-4">
                <input class="configKey form-control" data-l1key="github_user" placeholder="ex: VotrePseudo" />
            </div>
        </div>
        <div class="form-group">
            <label class="col-lg-3 control-label">{{Personal Access Token (PAT)}}</label>
            <div class="col-lg-4">
                <input type="password" class="configKey form-control" data-l1key="github_token" placeholder="ghp_..." />
                <span class="help-block">{{Requis pour les dépôts privés, Dependabot, la création/fermeture de tickets et la fusion de PR.}}</span>
            </div>
        </div>
    </fieldset>
</form>