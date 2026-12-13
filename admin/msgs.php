<?php
/*
 * Copyright (C) 2022-2026 ProgiSeize <contact@progiseize.fr>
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

// Welcome messages: list on the left, the selected message (content and reads) on the right.

$res = 0;
if (!$res && file_exists("../main.inc.php")): $res = @include '../main.inc.php'; endif;
if (!$res && file_exists("../../main.inc.php")): $res = @include '../../main.inc.php'; endif;
if (!$res && file_exists("../../../main.inc.php")): $res = @include '../../../main.inc.php'; endif;

require_once DOL_DOCUMENT_ROOT.'/core/lib/admin.lib.php';
require_once DOL_DOCUMENT_ROOT.'/core/class/html.form.class.php';
require_once DOL_DOCUMENT_ROOT.'/categories/class/categorie.class.php';

dol_include_once('/loginplus/class/loginmsg.class.php');
dol_include_once('/loginplus/lib/loginplus.lib.php');

// Protection if external user
if ($user->socid > 0): accessforbidden(); endif;
if (!$user->hasRight('loginplus', 'gerer_messages')): accessforbidden(); endif;

$langs->loadLangs(array('admin', 'loginplus@loginplus'));

$action = GETPOST('action', 'aZ09');
$msgid = GETPOSTINT('msgid');
$filter = GETPOST('filter', 'aZ09');
if (!in_array($filter, array('current', 'ended', 'all'), true)): $filter = 'current'; endif;

$loginmsg = new LoginMsg($db);
$form = new Form($db);

$array_typeto = array(
	'all' => $langs->trans('lpaMsgToAll'),
	'groups' => $langs->trans('lpaMsgToGroups'),
	'tags' => $langs->trans('lpaMsgToTags'),
	'users' => $langs->trans('lpaMsgToUsers'),
);
$destfields = array('groups' => 'destlist_groups', 'tags' => 'destlist_tags', 'users' => 'destlist_listusers');

/**
 * Can the user change or delete a message (administrator or author)
 *
 * @param	object	$msg	Message
 * @param	User	$user	User
 * @return	bool
 */
function loginplusCanEditMsg($msg, $user)
{
	return !empty($user->admin) || (int) $msg->author === (int) $user->id;
}

/*******************************************************************
* ACTIONS
********************************************************************/

$error = 0;
$current = null;
if ($msgid > 0) {
	$current = new LoginMsg($db);
	if ($current->fetch($msgid) <= 0) {
		setEventMessages($langs->trans('loginplus_msgerror_unknownId'), null, 'errors');
		header('Location: '.$_SERVER['PHP_SELF'].'?filter='.$filter);
		exit;
	}
}

if ($action == 'save_msg') {
	if ($current && !loginplusCanEditMsg($current, $user)) {
		setEventMessages($langs->trans('lpaMsgOnlyAuthor'), null, 'errors');
		header('Location: '.$_SERVER['PHP_SELF'].'?msgid='.$msgid);
		exit;
	}

	$type_destinataire = GETPOST('lpmsg_typeto', 'aZ09');
	if (!array_key_exists($type_destinataire, $array_typeto)): $type_destinataire = 'all'; endif;
	$destparams = array();
	if ($type_destinataire != 'all') {
		$destparams = array_values(array_map('strval', array_filter(array_map('intval', GETPOST($destfields[$type_destinataire], 'array')))));
		if (empty($destparams)) {
			$error++;
			setEventMessages($langs->trans('lpaMsgErrorNoRecipient'), null, 'errors');
		}
	}
	$label = trim(GETPOST('lpmsg_label', 'alphanohtml'));
	$message = trim(GETPOST('lpmsg_message', 'alphanohtml'));
	$forceview = GETPOSTINT('lpmsg_forceview') ? 1 : 0;
	$dateexp = $forceview ? GETPOSTDATE('lpmsg_datexp', '00:00:00') : '';
	if ($label === '') { $error++; setEventMessages($langs->trans('loginplus_msgerror_emptyTitle'), null, 'errors'); }
	if ($message === '') { $error++; setEventMessages($langs->trans('loginplus_msgerror_emptyMsg'), null, 'errors'); }
	if ($forceview && empty($dateexp)) { $error++; setEventMessages($langs->trans('loginplus_msgerror_emptyDate'), null, 'errors'); }

	if (!$error) {
		$msg = $current ? $current : new LoginMsg($db);
		$msg->label = $label;
		$msg->message = $message;
		$dest = array('mode' => $type_destinataire);
		if ($type_destinataire != 'all') {
			$dest['params'] = $destparams;
		}
		$msg->destinataire = json_encode($dest);
		$msg->force_view = $forceview;
		$msg->date_expiration = $forceview ? dol_print_date($dateexp, 'standard') : '';

		if ($current) {
			$result = $msg->updateMsg($user);
		} else {
			$result = $msg->addNewMsg($user);
		}
		if ($result) {
			setEventMessages($langs->trans($current ? 'loginplus_msg_isUpdated' : 'loginplus_msg_isAdded'), null, 'mesgs');
			header('Location: '.$_SERVER['PHP_SELF'].'?msgid='.((int) $msg->rowid).'&filter='.(loginplusMsgIsEnded($msg) ? 'ended' : 'current'));
			exit;
		}
		$error++;
		setEventMessages($langs->trans($current ? 'loginplus_msgerror_update' : 'loginplus_msgerror_add'), null, 'errors');
	}
	// Errors: the form is shown again with the values sent
	$action = $current ? '' : 'create';
}

if ($action == 'confirm_delete_msg' && GETPOST('confirm', 'alpha') == 'yes' && $current) {
	$check_delete = loginplusCanEditMsg($current, $user) ? $loginmsg->deleteMsg($msgid, $user) : -1;
	switch ($check_delete) {
		case 1: setEventMessages($langs->trans('loginplus_msg_isDelete'), null, 'mesgs'); break;
		case -1: setEventMessages($langs->trans('loginplus_optionp_norights'), null, 'errors'); break;
		case -3: setEventMessages($langs->trans('loginplus_optionp_nodeladmin'), null, 'errors'); break;
		default: setEventMessages($langs->trans('loginplus_optionp_error'), null, 'errors');
	}
	header('Location: '.$_SERVER['PHP_SELF'].'?filter='.$filter.($check_delete == 1 ? '' : '&msgid='.$msgid));
	exit;
}

/***************************************************
* DATA
****************************************************/

$list = $loginmsg->list_messages();
$counts = array('current' => 0, 'ended' => 0, 'all' => count($list));
$rows = array();
$usercache = array();
$username = function ($id) use ($db, $langs, &$usercache) {
	$id = (int) $id;
	if (!isset($usercache[$id])) {
		$tmpuser = new User($db);
		$usercache[$id] = ($id > 0 && $tmpuser->fetch($id) > 0) ? $tmpuser->getFullName($langs) : '';
	}
	return $usercache[$id];
};

$groups = $loginmsg->get_usersGroups();
$tags = (isModEnabled('category') || isModEnabled('categorie')) ? $form->select_all_categories('user', '', 'parent', 64, 0, 1) : array();
if (!is_array($tags)): $tags = array(); endif;
$listusers = $form->select_dolusers(0, '', 0, '', 0, '', 1, $conf->entity, 0, 0, '', 0, '', '', 1, 1);
if (!is_array($listusers)): $listusers = array(); endif;

// Label of the recipients of a message
$recipientsLabel = function ($destinataire) use ($langs, $groups, $tags, $listusers) {
	$dest = json_decode((string) $destinataire, true);
	$mode = (is_array($dest) && !empty($dest['mode'])) ? $dest['mode'] : 'all';
	$params = (!empty($dest['params']) && is_array($dest['params'])) ? $dest['params'] : array();
	if ($mode == 'all') {
		return $langs->trans('lpaMsgToAllShort');
	}
	$source = ($mode == 'groups') ? $groups : (($mode == 'tags') ? $tags : $listusers);
	$names = array();
	foreach ($params as $id) {
		if (isset($source[$id])) {
			$names[] = is_array($source[$id]) ? (isset($source[$id]['label']) ? $source[$id]['label'] : '') : $source[$id];
		}
	}
	$names = array_map('dol_string_nohtmltag', array_filter($names));
	if (count($names) > 2) {
		return $names[0].', '.$names[1].' '.$langs->trans('lpaMsgAndMore', count($names) - 2);
	}
	return implode(', ', $names);
};

foreach ($list as $id => $msg) {
	$ended = loginplusMsgIsEnded($msg);
	$counts[$ended ? 'ended' : 'current']++;
	if ($filter != 'all' && ($filter == 'ended') != $ended) {
		continue;
	}
	$reads = LoginMsg::getReads($msg->is_read);
	$rows[] = array(
		'msg' => $msg,
		'ended' => $ended,
		'nbreads' => count($reads),
		'nbrecipients' => count($loginmsg->getRecipientIds($msg->destinataire)),
		'recipients' => $recipientsLabel($msg->destinataire),
	);
}

// Message shown in the panel (values sent again after an error)
$showpanel = ($current || $action == 'create');
$canedit = $current ? loginplusCanEditMsg($current, $user) : true;
$posted = ($action == 'create' && GETPOSTISSET('lpmsg_label')) || ($current && GETPOSTISSET('lpmsg_label'));
$destcurrent = $current ? json_decode((string) $current->destinataire, true) : array();
$values = array(
	'label' => $posted ? GETPOST('lpmsg_label', 'alphanohtml') : ($current ? $current->label : ''),
	'message' => $posted ? GETPOST('lpmsg_message', 'alphanohtml') : ($current ? $current->message : ''),
	'typeto' => $posted ? GETPOST('lpmsg_typeto', 'aZ09') : (!empty($destcurrent['mode']) ? $destcurrent['mode'] : 'all'),
	'forceview' => $posted ? GETPOSTINT('lpmsg_forceview') : ($current ? (int) $current->force_view : 0),
	'datexp' => $posted ? GETPOSTDATE('lpmsg_datexp', '00:00:00') : (($current && $current->date_expiration) ? dol_stringtotime($current->date_expiration) : dol_time_plus_duree(dol_now(), 1, 'm')),
);
if (!array_key_exists($values['typeto'], $array_typeto)): $values['typeto'] = 'all'; endif;
$selected = array('groups' => array(), 'tags' => array(), 'users' => array());
foreach ($destfields as $mode => $fieldname) {
	if ($posted) {
		$selected[$mode] = GETPOST($fieldname, 'array');
	} elseif ($values['typeto'] == $mode && !empty($destcurrent['params'])) {
		$selected[$mode] = $destcurrent['params'];
	}
}

/***************************************************
* VIEW
****************************************************/

llxHeader('', $langs->transnoentities('lpaTabMessages').' - '.$langs->transnoentities('Module300316Name'), '', '', 0, 0, array(), array(loginplusAsset('/loginplus/css/admin.css')), '', 'mod-loginplus lpa-page page-admin-messages');

if ($action == 'delete_msg' && $current) {
	print $form->formconfirm($_SERVER['PHP_SELF'].'?msgid='.$msgid.'&filter='.$filter, $langs->trans('Delete'), $langs->trans('loginplus_msg_confirmDelete'), 'confirm_delete_msg', '', 'yes', 1, 0, 500);
}

$baseurl = $_SERVER['PHP_SELF'].'?filter='.$filter;
?>
<div class="lpa" id="lpa-messages">
	<?php echo loginplusAdminHeader('messages'); ?>

	<div class="lpa-frame">
		<div class="lpa-msgs-bar">
			<nav class="lpa-seg" aria-label="<?php echo dol_escape_htmltag($langs->trans('lpaMsgFilter')); ?>">
				<?php foreach (array('current' => 'lpaMsgFilterCurrent', 'ended' => 'lpaMsgFilterEnded', 'all' => 'lpaMsgFilterAll') as $filterkey => $filterlabel): ?>
					<a href="<?php echo $_SERVER['PHP_SELF'].'?filter='.$filterkey; ?>" class="<?php echo $filter == $filterkey ? 'on' : ''; ?>"<?php echo $filter == $filterkey ? ' aria-current="page"' : ''; ?>><?php echo $langs->trans($filterlabel); ?> <span class="lpa-pill"><?php echo $counts[$filterkey]; ?></span></a>
				<?php endforeach; ?>
			</nav>
			<span class="lpa-grow"></span>
			<input type="search" class="lpa-input" id="lpa-msg-search" placeholder="<?php echo dol_escape_htmltag($langs->trans('lpaMsgSearch')); ?>" aria-label="<?php echo dol_escape_htmltag($langs->trans('lpaMsgSearch')); ?>">
			<a class="lpa-btn primary" href="<?php echo $baseurl.'&action=create'; ?>"><?php echo loginplusIcon('plus'); ?> <?php echo $langs->trans('lpaMsgNew'); ?></a>
		</div>

		<div class="lpa-msgs-main">
			<div class="lpa-msg-list">
				<?php if (!empty($rows)): ?>
					<div class="lpa-msg-head"><span><?php echo $langs->trans('loginplus_msgContent'); ?></span><span class="per"><?php echo $langs->trans('lpaMsgDisplay'); ?></span><span><?php echo $langs->trans('lpaMsgReads'); ?></span></div>
					<?php foreach ($rows as $row):
						$msg = $row['msg'];
						$percent = $row['nbrecipients'] > 0 ? min(100, round($row['nbreads'] * 100 / $row['nbrecipients'])) : 0; ?>
						<a class="lpa-msg-item<?php echo ($current && (int) $current->rowid == (int) $msg->rowid) ? ' sel' : ''; ?>" href="<?php echo $baseurl.'&msgid='.((int) $msg->rowid); ?>" data-search="<?php echo dol_escape_htmltag(dol_strtolower($msg->label.' '.$msg->message.' '.$row['recipients'])); ?>" title="<?php echo dol_escape_htmltag($langs->transnoentities('loginplus_msgCreatedDateAndAuthor', dol_print_date($db->jdate($msg->date_creation), 'day'), $username($msg->author))); ?>">
							<div>
								<div class="t"><?php echo dol_escape_htmltag($msg->label); ?></div>
								<div class="x"><?php echo dol_escape_htmltag(dol_trunc(str_replace(array("\r", "\n"), ' ', $msg->message), 120)); ?></div>
								<div class="s">
									<span class="lpa-tag"><?php echo dol_escape_htmltag($row['recipients']); ?></span>
									<?php if ($row['ended']): ?><span class="lpa-tag ended"><?php echo $langs->trans('lpaMsgEnded'); ?></span>
									<?php elseif (!empty($msg->force_view)): ?><span class="lpa-tag force"><?php echo $langs->trans('lpaMsgEachLogin'); ?></span><?php endif; ?>
								</div>
							</div>
							<div class="per"><?php echo !empty($msg->force_view) && $msg->date_expiration ? $langs->trans('lpaMsgUntil', dol_print_date(dol_stringtotime($msg->date_expiration), 'day')) : $langs->trans('lpaMsgUntilRead'); ?></div>
							<div class="lpa-reads">
								<?php echo $row['nbrecipients'] > 0 ? $langs->trans('lpaMsgReadsOf', $row['nbreads'], $row['nbrecipients']) : $langs->trans('lpaMsgReadsCount', $row['nbreads']); ?>
								<div class="bar"><i style="width: <?php echo $percent; ?>%"></i></div>
							</div>
						</a>
					<?php endforeach; ?>
					<div class="lpa-empty" id="lpa-msg-nomatch" hidden><b><?php echo $langs->trans('lpaMsgNoMatch'); ?></b></div>
				<?php else: ?>
					<div class="lpa-empty">
						<b><?php echo $filter == 'ended' ? $langs->trans('lpaMsgNoneEnded') : $langs->trans('lpaMsgNone'); ?></b>
						<?php echo $langs->trans('lpaMsgNoneDesc'); ?>
					</div>
				<?php endif; ?>
			</div>

			<div class="lpa-msg-panel">
				<?php if (!$showpanel): ?>
					<div class="lpa-empty">
						<b><?php echo $langs->trans('lpaMsgSelect'); ?></b>
						<p><?php echo $langs->trans('lpaMsgSelectDesc'); ?></p>
						<a class="lpa-btn" href="<?php echo $baseurl.'&action=create'; ?>"><?php echo loginplusIcon('plus'); ?> <?php echo $langs->trans('lpaMsgNew'); ?></a>
					</div>
				<?php else: ?>
					<form method="post" action="<?php echo $_SERVER['PHP_SELF'].'?filter='.$filter; ?>" id="lpa-msg-form" style="display:flex;flex-direction:column;flex:1">
						<input type="hidden" name="token" value="<?php echo newToken(); ?>">
						<input type="hidden" name="action" value="save_msg">
						<input type="hidden" name="msgid" value="<?php echo $current ? (int) $current->rowid : 0; ?>">

						<header>
							<h2><?php echo $current ? dol_escape_htmltag($current->label) : $langs->trans('lpaMsgNew'); ?></h2>
							<?php if ($current): ?>
								<p class="lpa-hint"><?php echo dol_escape_htmltag($langs->transnoentities('loginplus_msgCreatedDateAndAuthor', dol_print_date($db->jdate($current->date_creation), 'day'), $username($current->author))); ?></p>
								<div class="lpa-tabs" role="tablist">
									<button type="button" class="lpa-tab on" role="tab" aria-selected="true" data-panel="content"><?php echo $langs->trans('lpaMsgTabContent'); ?></button>
									<button type="button" class="lpa-tab" role="tab" aria-selected="false" data-panel="reads"><?php echo $langs->trans('lpaMsgReads'); ?></button>
								</div>
							<?php endif; ?>
						</header>

						<div class="lpa-msg-body" data-panel-body="content">
							<?php if (!$canedit): ?>
								<p class="lpa-hint"><?php echo $langs->trans('lpaMsgOnlyAuthor'); ?></p>
							<?php endif; ?>
							<fieldset class="lpa-fieldset"<?php echo $canedit ? '' : ' disabled'; ?>>
								<label class="lpa-field"><span><?php echo $langs->trans('loginplus_msgTitle'); ?></span><input type="text" class="lpa-input" name="lpmsg_label" id="lpa-msg-label" maxlength="255" required value="<?php echo dol_escape_htmltag($values['label']); ?>"></label>
								<label class="lpa-field"><span><?php echo $langs->trans('loginplus_msgContent'); ?></span><textarea class="lpa-input" name="lpmsg_message" id="lpa-msg-text" rows="5" required><?php echo dol_escape_htmltag($values['message']); ?></textarea></label>

								<div class="lpa-field"><span><?php echo $langs->trans('loginplus_msgTo'); ?></span>
									<div class="lpa-seg" role="radiogroup" aria-label="<?php echo dol_escape_htmltag($langs->trans('loginplus_msgTo')); ?>">
										<?php foreach ($array_typeto as $typekey => $typelabel): ?>
											<label><input type="radio" name="lpmsg_typeto" value="<?php echo $typekey; ?>"<?php echo $values['typeto'] == $typekey ? ' checked' : ''; ?>><?php echo $typelabel; ?></label>
										<?php endforeach; ?>
									</div>
									<?php
									$sources = array('groups' => $groups, 'tags' => $tags, 'users' => $listusers);
									foreach ($destfields as $mode => $fieldname): ?>
										<div data-typeto="<?php echo $mode; ?>"<?php echo $values['typeto'] == $mode ? '' : ' hidden'; ?>>
											<?php if (!empty($sources[$mode])):
												echo $form->multiselectarray($fieldname, $sources[$mode], $selected[$mode], 0, 0, 'minwidth300', 0, '100%');
											else: ?>
												<?php
												// Nothing to choose: why, for each kind of recipients
												$emptykey = array('groups' => 'lpaMsgToNoGroup', 'tags' => ((isModEnabled('category') || isModEnabled('categorie')) ? 'lpaMsgToNoTag' : 'lpaMsgToNoTagModule'), 'users' => 'lpaMsgToNoUser');
												?>
												<p class="lpa-hint"><?php echo $langs->trans($emptykey[$mode]); ?></p>
											<?php endif; ?>
										</div>
									<?php endforeach; ?>
								</div>

								<div class="lpa-field"><span><?php echo $langs->trans('lpaMsgDisplay'); ?></span>
									<div class="lpa-radio-cards">
										<label class="lpa-rc"><input type="radio" name="lpmsg_forceview" value="0"<?php echo $values['forceview'] ? '' : ' checked'; ?>><div><b><?php echo $langs->trans('lpaMsgUntilReadTitle'); ?></b><span><?php echo $langs->trans('lpaMsgUntilReadDesc'); ?></span></div></label>
										<label class="lpa-rc"><input type="radio" name="lpmsg_forceview" value="1"<?php echo $values['forceview'] ? ' checked' : ''; ?>><div><b><?php echo $langs->trans('lpaMsgEachLoginTitle'); ?></b><span><?php echo $langs->trans('lpaMsgEachLoginDesc'); ?></span>
											<div class="lpa-date" data-forceview-date<?php echo $values['forceview'] ? '' : ' hidden'; ?>><?php echo $form->selectDate($values['datexp'], 'lpmsg_datexp', 0, 0, 0, '', 1, 0); ?></div>
										</div></label>
									</div>
								</div>
							</fieldset>

							<div class="lpa-field"><span><?php echo $langs->trans('lpaMsgPopupPreview'); ?></span>
								<div class="lpa-popup-pv" aria-hidden="true">
									<div class="dlg">
										<header><?php echo $langs->trans('loginplus_YouHaveOneMessage'); ?></header>
										<div class="c">
											<div class="tt" id="lpa-pv-title"></div>
											<div class="tx" id="lpa-pv-text"></div>
											<div class="by"><?php echo dol_escape_htmltag($current ? $username($current->author) : $user->getFullName($langs)); ?></div>
										</div>
										<footer><span><?php echo $langs->trans('loginplus_msgMarkAsRead'); ?></span><span><?php echo $langs->trans('loginplus_msgClose'); ?></span></footer>
									</div>
								</div>
							</div>
						</div>

						<?php if ($current):
							$reads = LoginMsg::getReads($current->is_read);
							$recipients = $loginmsg->getRecipientIds($current->destinataire);
							$notread = array_values(array_diff($recipients, array_keys($reads)));
							arsort($reads); ?>
							<div class="lpa-msg-body" data-panel-body="reads" hidden>
								<div class="lpa-kpis">
									<div class="lpa-kpi"><b><?php echo count($reads); ?></b><span><?php echo $langs->trans('lpaMsgKpiRead'); ?></span></div>
									<div class="lpa-kpi"><b><?php echo count($notread); ?></b><span><?php echo $langs->trans('lpaMsgKpiNotRead'); ?></span></div>
									<div class="lpa-kpi"><b><?php echo (int) $current->nb_view; ?></b><span><?php echo $langs->trans('lpaMsgKpiViews'); ?></span></div>
								</div>
								<?php if (!empty($reads) || !empty($notread)): ?>
									<table class="lpa-readers">
										<thead><tr><th><?php echo $langs->trans('User'); ?></th><th><?php echo $langs->trans('lpaMsgReadOn'); ?></th></tr></thead>
										<tbody>
											<?php foreach ($reads as $readerid => $readdate): ?>
												<tr><td><?php echo dol_escape_htmltag($username($readerid) ?: '#'.$readerid); ?></td><td><?php echo $readdate ? dol_print_date(dol_stringtotime($readdate), 'dayhour') : ''; ?></td></tr>
											<?php endforeach; ?>
											<?php foreach (array_slice($notread, 0, 100) as $readerid): ?>
												<tr><td><?php echo dol_escape_htmltag($username($readerid)); ?></td><td class="no"><?php echo $langs->trans('lpaMsgNotReadYet'); ?></td></tr>
											<?php endforeach; ?>
										</tbody>
									</table>
									<?php if (count($notread) > 100): ?><p class="lpa-hint"><?php echo $langs->trans('lpaMsgMoreNotRead', count($notread) - 100); ?></p><?php endif; ?>
								<?php else: ?>
									<p class="lpa-hint"><?php echo $langs->trans('lpaMsgNoRecipient'); ?></p>
								<?php endif; ?>
								<p class="lpa-hint"><?php echo $langs->trans('lpaMsgReadsHint'); ?></p>
							</div>
						<?php endif; ?>

						<div class="lpa-msg-foot">
							<?php if ($current && $canedit): ?>
								<a class="lpa-btn danger" href="<?php echo $_SERVER['PHP_SELF'].'?msgid='.((int) $current->rowid).'&filter='.$filter.'&action=delete_msg&token='.newToken(); ?>"><?php echo $langs->trans('Delete'); ?></a>
							<?php endif; ?>
							<span class="lpa-grow"></span>
							<a class="lpa-btn ghost" href="<?php echo $baseurl; ?>"><?php echo $langs->trans('Cancel'); ?></a>
							<?php if ($canedit): ?>
								<button type="submit" class="lpa-btn primary"><?php echo $current ? $langs->trans('Save') : $langs->trans('lpaMsgCreate'); ?></button>
							<?php endif; ?>
						</div>
					</form>
				<?php endif; ?>
			</div>
		</div>
	</div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
	// Search in the list
	var search = document.getElementById('lpa-msg-search');
	if (search) {
		search.addEventListener('input', function () {
			var q = search.value.trim().toLowerCase();
			var shown = 0;
			document.querySelectorAll('.lpa-msg-item').forEach(function (item) {
				var ok = !q || item.getAttribute('data-search').indexOf(q) !== -1;
				item.hidden = !ok;
				shown += ok ? 1 : 0;
			});
			var none = document.getElementById('lpa-msg-nomatch');
			if (none) {
				none.hidden = shown > 0;
			}
		});
	}

	var form = document.getElementById('lpa-msg-form');
	if (!form) {
		return;
	}

	// Tabs of the panel
	form.querySelectorAll('[data-panel]').forEach(function (tab) {
		tab.addEventListener('click', function () {
			form.querySelectorAll('[data-panel]').forEach(function (t) {
				var on = t === tab;
				t.classList.toggle('on', on);
				t.setAttribute('aria-selected', on ? 'true' : 'false');
			});
			form.querySelectorAll('[data-panel-body]').forEach(function (body) {
				body.hidden = body.getAttribute('data-panel-body') !== tab.getAttribute('data-panel');
			});
		});
	});

	// Recipients and display mode
	function refresh() {
		var typeto = form.querySelector('input[name="lpmsg_typeto"]:checked');
		form.querySelectorAll('[data-typeto]').forEach(function (el) {
			el.hidden = !typeto || el.getAttribute('data-typeto') !== typeto.value;
		});
		var force = form.querySelector('input[name="lpmsg_forceview"]:checked');
		var date = form.querySelector('[data-forceview-date]');
		if (date) {
			date.hidden = !force || force.value !== '1';
		}
		document.getElementById('lpa-pv-title').textContent = document.getElementById('lpa-msg-label').value;
		document.getElementById('lpa-pv-text').textContent = document.getElementById('lpa-msg-text').value;
	}
	form.addEventListener('input', refresh);
	form.addEventListener('change', refresh);
	refresh();

	// Date field: the whole field opens the calendar of Dolibarr (the small calendar icon is hidden)
	var dateInput = document.getElementById('lpmsg_datexp');
	if (dateInput && window.jQuery && jQuery.fn.datepicker) {
		dateInput.addEventListener('click', function () {
			jQuery(dateInput).datepicker('show');
		});
		dateInput.addEventListener('keydown', function (e) {
			if (e.key === 'ArrowDown' && !jQuery('#ui-datepicker-div').is(':visible')) {
				e.preventDefault();
				jQuery(dateInput).datepicker('show');
			}
		});
	}
});
</script>
<?php
llxFooter();
$db->close();
