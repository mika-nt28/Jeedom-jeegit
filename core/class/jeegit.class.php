<?php
require_once dirname(__FILE__) . '/../../../../core/php/core.inc.php';

class jeegit extends eqLogic {

	/* Actualisation automatique toutes les heures */
	public static function cronHourly() {
		foreach (self::byType('jeegit', true) as $eqLogic) {
			$eqLogic->refreshAll();
		}
	}
	public function toHtml($_version = 'dashboard') {
		$replace = $this->preToHtml($_version);
		if (!is_array($replace)) {
			return $replace;
		}
		$version = jeedom::versionAlias($_version);

		$replace['#repo_url#'] = $this->getConfiguration('repo_url', '#');
		$replace['#branch#'] = $this->getConfiguration('branch_dev', 'main');

		foreach ($this->getCmd('info') as $cmd) {
			$logicalId = $cmd->getLogicalId();
			$replace['#' . $logicalId . '#'] = $cmd->execCmd();
			$replace['#' . $logicalId . '_id#'] = $cmd->getId();
			$replace['#' . $logicalId . '_collect#'] = $cmd->getCollectDate();
		}

		foreach ($this->getCmd('action') as $cmd) {
			$logicalId = $cmd->getLogicalId();
			$replace['#' . $logicalId . '_id#'] = $cmd->getId();
		}

		return $this->postToHtml($_version, template_replace($replace, getTemplate('core', $version, 'jeegit.dashboard', 'jeegit')));
	}
	public function postSave() {
		$this->createCmdIfNotExists('pull', __('Faire un Pull', __FILE__), 'action', 'other');
		$this->createCmdIfNotExists('status', __('Statut Pull', __FILE__), 'info', 'string');
		$this->createCmdIfNotExists('refresh_issues', __('Rafraîchir Tout', __FILE__), 'action', 'other');
		// Commande Action (Message) : Créer une Pull Request
		$createPrCmd = $this->createCmdIfNotExists('create_pr', __('Créer une Pull Request', __FILE__), 'action', 'message');
		$createPrCmd->setDisplay('title_placeholder', __('Titre de la PR', __FILE__));
		$createPrCmd->setDisplay('message_placeholder', __('Description des modifications...', __FILE__));
		$createPrCmd->save();
		
		// Commande Action (Message) : Envoyer les modifications sur GitHub (Push)
		$pushCmd = $this->createCmdIfNotExists('push', __('Faire un Push', __FILE__), 'action', 'message');
		$pushCmd->setDisplay('title_placeholder', __('Branche cible (optionnel)', __FILE__));
		$pushCmd->setDisplay('message_placeholder', __('Message de commit (ex: fix debug)...', __FILE__));
		$pushCmd->save();

		// Tickets (Issues)
		$this->createCmdIfNotExists('open_issues', __('Tickets ouverts', __FILE__), 'info', 'numeric');
		$this->createCmdIfNotExists('last_issue', __('Dernier ticket', __FILE__), 'info', 'string');

		$createIssueCmd = $this->createCmdIfNotExists('create_issue', __('Créer un ticket', __FILE__), 'action', 'message');
		$createIssueCmd->setDisplay('title_placeholder', __('Titre du ticket', __FILE__));
		$createIssueCmd->setDisplay('message_placeholder', __('Description du problème...', __FILE__));
		$createIssueCmd->save();

		// Pull Requests
		$this->createCmdIfNotExists('open_prs', __('Pull Requests ouvertes', __FILE__), 'info', 'numeric');
		$this->createCmdIfNotExists('last_pr', __('Dernière Pull Request', __FILE__), 'info', 'string');

		// Sécurité Dependabot
		$this->createCmdIfNotExists('dependabot_alerts', __('Alertes Dependabot', __FILE__), 'info', 'numeric');
	}
  	private function createCmdIfNotExists($logicalId, $name, $type, $subType) {
		$cmd = $this->getCmd(null, $logicalId);
		if (!is_object($cmd)) {
			$cmd = new jeegitCmd();
			$cmd->setName($name);
			$cmd->setEqLogic_id($this->getId());
			$cmd->setLogicalId($logicalId);
			$cmd->setType($type);
			$cmd->setSubType($subType);
			$cmd->save();
		}
		return $cmd;
	}
  	private function getRepoOwnerAndName() {
		$repoUrl = trim($this->getConfiguration('repo_url'));
		if (preg_match('#github\.com[:/]([^/]+)/([^/\.]+)#i', $repoUrl, $matches)) {
			return ['owner' => $matches[1], 'repo' => $matches[2]];
		}
		return false;
	}
  	public function callGithubApi($endpoint, $method = 'GET', $payload = null) {
		$token = trim(config::byKey('github_token', 'jeegit'));
		$url = "https://api.github.com" . $endpoint;

		$headers = [
			'Accept: application/vnd.github+json',
			'User-Agent: Jeedom-JeeGit-Plugin',
			'X-GitHub-Api-Version: 2022-11-28'
		];
		if (!empty($token)) {
			$headers[] = 'Authorization: Bearer ' . $token;
		}

		$ch = curl_init($url);
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
		curl_setopt($ch, CURLOPT_TIMEOUT, 15);

		if (in_array($method, ['POST', 'PATCH', 'PUT'])) {
			curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
			if ($payload !== null) {
				curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
			}
		}

		$response = curl_exec($ch);
		$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
		$curlError = curl_error($ch);
		curl_close($ch);

		if ($curlError) {
			log::add('jeegit', 'error', "Erreur cURL API GitHub : {$curlError}");
			return false;
		}

		return ['code' => $httpCode, 'data' => json_decode($response, true)];
	}
  	public function refreshAll() {
		$this->refreshIssues();
		$this->refreshPullRequests();
		$this->refreshDependabot();
	}
	public function refreshIssues() {
		$repoInfo = $this->getRepoOwnerAndName();
		if (!$repoInfo) {
			return false;
		}

		$endpoint = "/repos/{$repoInfo['owner']}/{$repoInfo['repo']}/issues?state=open&per_page=100";
		$res = $this->callGithubApi($endpoint, 'GET');

		if ($res && $res['code'] === 200 && is_array($res['data'])) {
			$issuesOnly = array_values(array_filter($res['data'], function ($item) {
				return !isset($item['pull_request']);
			}));

			$count = count($issuesOnly);
			$this->checkAndUpdateCmd('open_issues', $count);

			if ($count > 0) {
				$latest = $issuesOnly[0];
				$summary = "#{$latest['number']} - {$latest['title']} ({$latest['user']['login']})";
				$this->checkAndUpdateCmd('last_issue', $summary);
			} else {
				$this->checkAndUpdateCmd('last_issue', __('Aucun ticket ouvert', __FILE__));
			}
		}
	}
	public function refreshPullRequests() {
		$repoInfo = $this->getRepoOwnerAndName();
		if (!$repoInfo) {
			return false;
		}

		$endpoint = "/repos/{$repoInfo['owner']}/{$repoInfo['repo']}/pulls?state=open&per_page=100";
		$res = $this->callGithubApi($endpoint, 'GET');

		if ($res && $res['code'] === 200 && is_array($res['data'])) {
			$count = count($res['data']);
			$this->checkAndUpdateCmd('open_prs', $count);

			if ($count > 0) {
				$latest = $res['data'][0];
				$summary = "#{$latest['number']} - {$latest['title']} ({$latest['user']['login']})";
				$this->checkAndUpdateCmd('last_pr', $summary);
			} else {
				$this->checkAndUpdateCmd('last_pr', __('Aucune PR ouverte', __FILE__));
			}
		}
	}
  /* Alertes de sécurité Dependabot */
	public function refreshDependabot() {
		$repoInfo = $this->getRepoOwnerAndName();
		if (!$repoInfo) {
			return false;
		}

		$endpoint = "/repos/{$repoInfo['owner']}/{$repoInfo['repo']}/dependabot/alerts?state=open&per_page=100";
		$res = $this->callGithubApi($endpoint, 'GET');

		if ($res && $res['code'] === 200 && is_array($res['data'])) {
			$this->checkAndUpdateCmd('dependabot_alerts', count($res['data']));
		}
	}
	public function createIssue($title, $body = '') {
		if (empty($title)) {
			return false;
		}
		$repoInfo = $this->getRepoOwnerAndName();
		if (!$repoInfo) {
			return false;
		}

		$endpoint = "/repos/{$repoInfo['owner']}/{$repoInfo['repo']}/issues";
		$res = $this->callGithubApi($endpoint, 'POST', ['title' => $title, 'body' => $body]);

		if ($res && $res['code'] === 201) {
			$this->refreshIssues();
			return true;
		}
		return false;
	}
  	public function executePull() {
		$localPath = rtrim($this->getConfiguration('local_path'), '/');
		$repoUrl = trim($this->getConfiguration('repo_url'));
		$branch = $this->getConfiguration('branch_dev', 'main');

		$user = trim(config::byKey('github_user', 'jeegit'));
		$token = trim(config::byKey('github_token', 'jeegit'));

		if (empty($localPath) || !is_dir($localPath)) {
			$this->checkAndUpdateCmd('status', 'Erreur : dossier introuvable');
			return false;
		}

		$cleanRepo = preg_replace('#^https?://#', '', $repoUrl);
		if (!empty($user) && !empty($token)) {
			$authUrl = "https://" . urlencode($user) . ":" . urlencode($token) . "@{$cleanRepo}";
		} else {
			$authUrl = "https://{$cleanRepo}";
		}

		$escapedPath = escapeshellarg($localPath);
		$escapedBranch = escapeshellarg($branch);
		$escapedUrl = escapeshellarg($authUrl);

		if (!is_dir($localPath . '/.git')) {
			$cmd = "cd {$escapedPath} && git init && git remote add origin {$escapedUrl} && git fetch origin {$escapedBranch} && git reset --hard origin/{$escapedBranch} 2>&1";
		} else {
			$cmd = "git -c safe.directory={$escapedPath} -C {$escapedPath} pull {$escapedUrl} {$escapedBranch} 2>&1";
		}

		exec($cmd, $output, $returnVar);
		$resultText = implode("\n", $output);
		$safeLog = !empty($token) ? str_replace($token, '***TOKEN***', $resultText) : $resultText;

		if ($returnVar === 0) {
			log::add('jeegit', 'info', "Synchronisation réussie pour {$this->getName()} : " . $safeLog);
			$this->checkAndUpdateCmd('status', 'OK (' . date('d/m H:i') . ')');
		} else {
			log::add('jeegit', 'error', "Échec de synchronisation pour {$this->getName()} : " . $safeLog);
			$this->checkAndUpdateCmd('status', 'Erreur (' . date('d/m H:i') . ')');
		}
	}
		/* Envoi des modifications locales vers GitHub (add + commit + push) */
	public function executePush($commitMessage = '', $targetBranch = '') {
		$localPath = rtrim($this->getConfiguration('local_path'), '/');
		$repoUrl = trim($this->getConfiguration('repo_url'));
		$branch = !empty(trim($targetBranch)) ? trim($targetBranch) : $this->getConfiguration('branch_dev', 'main');

		$user = trim(config::byKey('github_user', 'jeegit'));
		$token = trim(config::byKey('github_token', 'jeegit'));

		if (empty($localPath) || !is_dir($localPath)) {
			$this->checkAndUpdateCmd('status', 'Erreur Push : dossier introuvable');
			return false;
		}
		if (empty($user) || empty($token)) {
			$this->checkAndUpdateCmd('status', 'Erreur Push : identifiants manquants');
			return false;
		}

		$cleanRepo = preg_replace('#^https?://#', '', $repoUrl);
		$authUrl = "https://" . urlencode($user) . ":" . urlencode($token) . "@{$cleanRepo}";

		$msg = !empty(trim($commitMessage)) ? trim($commitMessage) : 'Update depuis Jeedom (' . date('Y-m-d H:i') . ')';

		$escapedPath = escapeshellarg($localPath);
		$escapedBranch = escapeshellarg($branch);
		$escapedUrl = escapeshellarg($authUrl);
		$escapedMsg = escapeshellarg($msg);
		$escapedUser = escapeshellarg($user);
		$escapedEmail = escapeshellarg($user . '@https://github.com');

		$gitPrefix = "git -c safe.directory={$escapedPath} -c user.name={$escapedUser} -c user.email={$escapedEmail} -C {$escapedPath}";

		// 1. Initialisation ou mise à jour de la remote 'origin' avec les identifiants
		if (!is_dir($localPath . '/.git')) {
			$initCmd = "{$gitPrefix} init -b {$escapedBranch} && {$gitPrefix} remote add origin {$escapedUrl} 2>&1";
			exec($initCmd);
		} else {
			// S'assure que 'origin' pointe bien vers l'URL authentifiée à jour
			exec("{$gitPrefix} remote set-url origin {$escapedUrl} 2>/dev/null || {$gitPrefix} remote add origin {$escapedUrl} 2>/dev/null");
		}

		// 2. Harmonise la branche locale (évite le décalage master vs main) et synchronise les refs origin
		$cmd = "{$gitPrefix} branch -M {$escapedBranch} 2>/dev/null; "
			 . "{$gitPrefix} fetch origin {$escapedBranch} 2>/dev/null; "
			 . "{$gitPrefix} add -A && "
			 . "({$gitPrefix} diff-index --quiet HEAD 2>/dev/null || {$gitPrefix} commit -m {$escapedMsg}) && "
			 . "{$gitPrefix} push --force-with-lease -u origin {$escapedBranch} 2>&1";


		exec($cmd, $output, $returnVar);
		$resultText = implode("\n", $output);
		$safeLog = str_replace($token, '***TOKEN***', $resultText);

		if ($returnVar === 0) {
			log::add('jeegit', 'info', "Push réussi pour {$this->getName()} ({$branch}) : " . $safeLog);
			$this->checkAndUpdateCmd('status', 'Push OK (' . date('d/m H:i') . ')');
			return true;
		} else {
			log::add('jeegit', 'error', "Échec du Push pour {$this->getName()} : " . $safeLog);
			$this->checkAndUpdateCmd('status', 'Erreur Push (' . date('d/m H:i') . ')');
			return false;
		}
	}
  	/* Création d'une nouvelle Pull Request (head -> base) */
	public function createPullRequest($title, $body = '', $headBranch = '', $baseBranch = '') {
		$repoInfo = $this->getRepoOwnerAndName();
		if (!$repoInfo) {
			log::add('jeegit', 'error', "URL GitHub invalide pour {$this->getName()}");
			return false;
		}

		// Source (head) = branche de développement (ex: main)
		// Cible (base) = branche stable (ex: beta/stable)
		$head = !empty(trim($headBranch)) ? trim($headBranch) : $this->getConfiguration('branch_dev', 'main');
		$base = !empty(trim($baseBranch)) ? trim($baseBranch) : $this->getConfiguration('branch_beta', 'beta');

		if ($base === $head) {
			log::add('jeegit', 'warning', "Création PR annulée : la branche source ({$head}) et cible ({$base}) sont identiques.");
			return false;
		}

		// 1. Vérification préalable des différences entre base et head
		$compareEndpoint = "/repos/{$repoInfo['owner']}/{$repoInfo['repo']}/compare/{$base}...{$head}";
		$compareRes = $this->callGithubApi($compareEndpoint, 'GET');

		if ($compareRes && $compareRes['code'] === 200) {
			$aheadBy = $compareRes['data']['ahead_by'] ?? 0;
			if ($aheadBy === 0) {
				log::add('jeegit', 'info', "Aucune Pull Request nécessaire sur {$this->getName()} : '{$head}' n'a aucun nouveau commit par rapport à '{$base}'.");
				$this->checkAndUpdateCmd('status', 'À jour (aucune PR requise)');
				return true;
			}
		}

		// 2. Création de la Pull Request
		$prTitle = !empty(trim($title)) ? trim($title) : "Mise en production : {$head} -> {$base}";
		$endpoint = "/repos/{$repoInfo['owner']}/{$repoInfo['repo']}/pulls";
		$payload = [
			'title' => $prTitle,
			'body' => $body,
			'head' => $head,
			'base' => $base
		];

		$res = $this->callGithubApi($endpoint, 'POST', $payload);

		if ($res && $res['code'] === 201) {
			$prNum = $res['data']['number'];
			log::add('jeegit', 'info', "Pull Request #{$prNum} créée sur {$this->getName()} ({$head} -> {$base})");
			$this->checkAndUpdateCmd('status', "PR #{$prNum} créée");
			$this->refreshPullRequests();
			return true;
		} else {
			$msg = $res['data']['message'] ?? 'Erreur inconnue';
			$detail = $res['data']['errors'][0]['message'] ?? '';

			// Gestion propre si une PR existe déjà entre ces deux branches
			if (strpos($detail, 'A pull request already exists') !== false) {
				log::add('jeegit', 'info', "Une Pull Request est déjà ouverte sur {$this->getName()} ({$head} -> {$base}).");
				$this->refreshPullRequests();
				return true;
			}

			log::add('jeegit', 'error', "Échec création PR sur {$this->getName()} : {$msg} {$detail}");
			return false;
		}
	}

	public function getIssuesList() {
		$repoInfo = $this->getRepoOwnerAndName();
		if (!$repoInfo) {
			return [];
		}
		$res = $this->callGithubApi("/repos/{$repoInfo['owner']}/{$repoInfo['repo']}/issues?state=open&per_page=100", 'GET');
		if ($res && $res['code'] === 200 && is_array($res['data'])) {
			return array_values(array_filter($res['data'], function ($item) {
				return !isset($item['pull_request']);
			}));
		}
		return [];
	}
	public function getPullRequestsList() {
		$repoInfo = $this->getRepoOwnerAndName();
		if (!$repoInfo) {
			return [];
		}
		$res = $this->callGithubApi("/repos/{$repoInfo['owner']}/{$repoInfo['repo']}/pulls?state=open&per_page=100", 'GET');
		if ($res && $res['code'] === 200 && is_array($res['data'])) {
			return $res['data'];
		}
		return [];
	}
	public function closeIssue($issueNumber) {
		$repoInfo = $this->getRepoOwnerAndName();
		if (!$repoInfo || empty($issueNumber)) {
			return false;
		}
		$res = $this->callGithubApi("/repos/{$repoInfo['owner']}/{$repoInfo['repo']}/issues/" . intval($issueNumber), 'PATCH', ['state' => 'closed']);
		if ($res && $res['code'] === 200) {
			$this->refreshAll();
			return true;
		}
		return false;
	}
	public function mergePullRequest($prNumber, $mergeMethod = 'merge') {
		$repoInfo = $this->getRepoOwnerAndName();
		if (!$repoInfo || empty($prNumber)) {
			return false;
		}
		$res = $this->callGithubApi("/repos/{$repoInfo['owner']}/{$repoInfo['repo']}/pulls/" . intval($prNumber) . "/merge", 'PUT', ['merge_method' => $mergeMethod]);
		if ($res && $res['code'] === 200) {
			$this->refreshPullRequests();
			return true;
		}
		return false;
	}
  	public static function syncRepos() {
		$token = trim(config::byKey('github_token', 'jeegit'));
		if (empty($token)) {
			throw new Exception(__('Veuillez renseigner votre Token GitHub dans la configuration du plugin.', __FILE__));
		}

		$temp = new self();
		$res = $temp->callGithubApi('/user/repos?per_page=100&affiliation=owner,collaborator', 'GET');

		if (!$res || $res['code'] !== 200 || !is_array($res['data'])) {
			throw new Exception(__('Impossible de récupérer vos dépôts GitHub (Code HTTP : ' . ($res['code'] ?? 'N/A') . ')', __FILE__));
		}

		$created = 0;
		foreach ($res['data'] as $repo) {
			$htmlUrl = $repo['html_url'];
			$existing = null;
			foreach (self::byType('jeegit') as $eq) {
				if (rtrim($eq->getConfiguration('repo_url'), '/') === rtrim($htmlUrl, '/')) {
					$existing = $eq;
					break;
				}
			}

			if (!is_object($existing)) {
				$eq = new self();
				$eq->setName($repo['name']);
				$eq->setEqType_name('jeegit');
				$eq->setIsEnable(1);
				$eq->setIsVisible(1);
				$eq->setConfiguration('repo_url', $htmlUrl);
				$eq->setConfiguration('branch', $repo['default_branch'],'main');
				$eq->save();
				$created++;
			}
		}
		return $created;
	}
}
class jeegitCmd extends cmd {
	public function execute($_options = array()) {
		$eqLogic = $this->getEqLogic();
		switch ($this->getLogicalId()) {
			case 'pull':
				$eqLogic->executePull();
				break;
			case 'refresh_issues':
				$eqLogic->refreshAll();
				break;
			case 'create_issue':
				$eqLogic->createIssue($_options['title'] ?? '', $_options['message'] ?? '');
				break;
			case 'create_pr':
				$eqLogic->createPullRequest($_options['title'] ?? '', $_options['message'] ?? '');
				break;
			case 'push':
				$eqLogic->executePush($_options['message'] ?? '', $_options['title'] ?? '');
				break;

		}
	}
}