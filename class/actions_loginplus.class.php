<?php
/* 
 * Copyright (C) 2022 ProgiSeize <contact@progiseize.fr>
 *
 * This program and files/directory inner it is free software: you can 
 * redistribute it and/or modify it under the terms of the 
 * GNU Affero General Public License (AGPL) as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU AGPL for more details.
 *
 * You should have received a copy of the GNU AGPL
 * along with this program.  If not, see <https://www.gnu.org/licenses/agpl-3.0.html>.
 */

dol_include_once('/loginplus/class/loginmsg.class.php');

/**
 * Hooks of the module LoginPlus
 */
class ActionsLoginPlus
{
	/**
	 * Maintenance mode: users that are not administrators are logged out on their next page (context "main")
	 *
	 * @param	array<string,mixed>	$parameters		Hook parameters
	 * @param	object				$object			Object
	 * @param	string				$action			Action
	 * @param	HookManager			$hookmanager	Hook manager
	 * @return	int									0
	 */
	public function llxHeader($parameters, &$object, &$action, $hookmanager)
	{
		global $user;

		if (!getDolGlobalInt('LOGINPLUS_ISMAINTENANCE') || empty($user->id) || !empty($user->admin)) {
			return 0;
		}

		$url = DOL_URL_ROOT.'/user/logout.php?token='.urlencode(newToken()).'&urlfrom='.urlencode('/index.php?maintenance=1&noadmin=1');
		dol_syslog('LoginPlus: maintenance mode, logout of the user '.$user->login, LOG_NOTICE);

		if (!headers_sent()) {
			header('Location: '.$url);
		} else {
			print '<script>window.location.href = "'.dol_escape_js($url, 2).'";</script>';
		}
		exit;
	}

	/**
	 * Welcome messages: popup after the login and action to mark them as read
	 *
	 * @param	array<string,mixed>	$parameters		Hook parameters
	 * @param	object				$object			Object
	 * @param	string				$action			Action
	 * @param	HookManager			$hookmanager	Hook manager
	 * @return	int									0
	 */
	public function printLeftBlock($parameters, &$object, &$action, $hookmanager)
	{
		global $db, $langs, $user;

		// MARK THE MESSAGES AS READ (CSRF token required, only the messages for the user)
		if (GETPOST('action', 'aZ09') == 'setReadLoginMsg') {
			$token = GETPOST('token', 'alpha');
			if (!empty($token) && $token === currentToken()) {
				$loginmsg = new LoginMsg($db);
				$reads_id = array_filter(array_map('intval', explode(',', GETPOST('msgsids', 'alpha'))));
				foreach (array_unique($reads_id) as $readid) {
					$loginmsg->setRead($readid, $user);
				}
			}
		}

		// PAGE AFTER THE LOGIN
		if (!in_array('login', explode(':', $parameters['context']))) {
			return 0;
		}

		$loginmsg = new LoginMsg($db);
		$user_msgs = $loginmsg->getUserMsgs($user);
		$nb_msgs = count($user_msgs);
		if ($nb_msgs == 0) {
			return 0;
		}

		$langs->load('loginplus@loginplus');

		$msg_user = new User($db);
		$user_msgs_ids = array();

		$title_msgs = ($nb_msgs > 1) ? $langs->transnoentities('loginplus_YouHaveNbMessages', $nb_msgs) : $langs->transnoentities('loginplus_YouHaveOneMessage');
		$view_form = '<div id="loginplus-dialog" title="'.dol_escape_htmltag($title_msgs).'" style="display: none;">';

		foreach ($user_msgs as $msg) {
			$user_msgs_ids[] = (int) $msg->rowid;

			$author_name = '';
			if ($msg_user->fetch($msg->author) > 0) {
				$author_name = $msg_user->getFullName($langs, 0, -1);
			}
			if ($msg->author_maj > 0 && $msg->author_maj != $msg->author && $msg_user->fetch($msg->author_maj) > 0) {
				$author_name .= ' ('.$langs->transnoentities('loginplus_msgModifiedBy', $msg_user->getFullName($langs, 0, -1)).')';
			}

			$view_form .= '<div class="loginplus-dialog-msg" style="margin:8px 0">';
			$view_form .= '<div style="font-weight: 700;">'.dol_escape_htmltag($msg->label).'</div>';
			$view_form .= '<div>'.dol_nl2br(dol_escape_htmltag($msg->message)).'</div>';
			$view_form .= '<div style="font-size: 0.8em;font-style: italic;color: #666;">'.dol_escape_htmltag($author_name).'</div>';
			$view_form .= '</div>';
		}

		$view_form .= '</div>';

		echo $view_form;

		$url = $_SERVER['PHP_SELF'].'?action=setReadLoginMsg&msgsids='.implode(',', $user_msgs_ids).'&token='.urlencode(newToken());
		?>
		<script>
		jQuery(document).ready(function() {
			var buttons = {};
			buttons["<?php echo dol_escape_js($langs->transnoentities('loginplus_msgMarkAsRead'), 2); ?>"] = function() { location.href = "<?php echo dol_escape_js($url, 2); ?>"; $(this).dialog("close"); };
			buttons["<?php echo dol_escape_js($langs->transnoentities('loginplus_msgClose'), 2); ?>"] = function() { $(this).dialog("close"); };
			$("#loginplus-dialog").dialog({autoOpen: true, resizable: false, modal: true, closeOnEscape: false, height: 320, width: 500, buttons: buttons});
		});
		</script>
		<?php

		return 0;
	}
}
