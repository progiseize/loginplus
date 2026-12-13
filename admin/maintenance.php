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

// Maintenance mode: only the administrators can log in, the other users are logged out at their next page.

$res = 0;
if (!$res && file_exists("../main.inc.php")): $res = @include '../main.inc.php'; endif;
if (!$res && file_exists("../../main.inc.php")): $res = @include '../../main.inc.php'; endif;
if (!$res && file_exists("../../../main.inc.php")): $res = @include '../../../main.inc.php'; endif;

require_once DOL_DOCUMENT_ROOT.'/core/lib/admin.lib.php';
require_once DOL_DOCUMENT_ROOT.'/core/class/html.form.class.php';

dol_include_once('/loginplus/class/loginplus.class.php');
dol_include_once('/loginplus/lib/loginplus.lib.php');

// Protection if external user
if ($user->socid > 0): accessforbidden(); endif;
if (!$user->hasRight('loginplus', 'maintenancemode')): accessforbidden(); endif;

$langs->loadLangs(array('admin', 'loginplus@loginplus'));

$action = GETPOST('action', 'aZ09');
$form = new Form($db);

/*******************************************************************
* ACTIONS
********************************************************************/

if ($action == 'confirm_maintenance_on' && GETPOST('confirm', 'alpha') == 'yes') {
	if (dolibarr_set_const($db, 'LOGINPLUS_ISMAINTENANCE', 1, 'chaine', 0, '', $conf->entity) > 0) {
		setEventMessages($langs->trans('lpaMaintenanceStarted'), null, 'mesgs');
	} else {
		setEventMessages($langs->trans('loginplus_optionp_error'), null, 'errors');
	}
	header('Location: '.$_SERVER['PHP_SELF']);
	exit;
}

if ($action == 'maintenance_off') {
	if (dolibarr_set_const($db, 'LOGINPLUS_ISMAINTENANCE', 0, 'chaine', 0, '', $conf->entity) > 0) {
		setEventMessages($langs->trans('lpaMaintenanceEnded'), null, 'mesgs');
	} else {
		setEventMessages($langs->trans('loginplus_optionp_error'), null, 'errors');
	}
	header('Location: '.$_SERVER['PHP_SELF']);
	exit;
}

if ($action == 'set_text') {
	if (dolibarr_set_const($db, 'LOGINPLUS_MAINTENANCETEXT', trim(GETPOST('LOGINPLUS_MAINTENANCETEXT', 'alphanohtml')), 'chaine', 0, '', $conf->entity) > 0) {
		setEventMessages($langs->trans('lpaSaved'), null, 'mesgs');
	} else {
		setEventMessages($langs->trans('loginplus_optionp_error'), null, 'errors');
	}
	header('Location: '.$_SERVER['PHP_SELF']);
	exit;
}

/***************************************************
* VIEW
****************************************************/

$ismaintenance = getDolGlobalInt('LOGINPLUS_ISMAINTENANCE');
// Text without HTML entities: escaped where it is printed
$defaulttext = $langs->transnoentities('loginplus_option_maintenance_activated');

llxHeader('', $langs->transnoentities('lpaTabMaintenance').' - '.$langs->transnoentities('Module300316Name'), '', '', 0, 0, array(), array(loginplusAsset('/loginplus/css/admin.css')), '', 'mod-loginplus lpa-page page-admin-maintenance');

if ($action == 'maintenance_on') {
	print $form->formconfirm($_SERVER['PHP_SELF'], $langs->trans('lpaMaintenanceConfirmTitle'), $langs->trans('lpaMaintenanceConfirmText'), 'confirm_maintenance_on', '', 'yes', 1, 0, 520);
}
?>
<div class="lpa" id="lpa-maintenance">
	<?php echo loginplusAdminHeader('maintenance'); ?>

	<div class="lpa-frame">
		<div class="lpa-maint">
			<div class="lpa-maint-col">

				<div class="lpa-status<?php echo $ismaintenance ? ' on' : ''; ?>">
					<div class="dot"><?php echo loginplusIcon($ismaintenance ? 'tool' : 'check', ''); ?></div>
					<div>
						<h2><?php echo $ismaintenance ? $langs->trans('lpaMaintenanceOnTitle') : $langs->trans('lpaMaintenanceOffTitle'); ?></h2>
						<p><?php echo $ismaintenance ? $langs->trans('lpaMaintenanceOnDesc') : $langs->trans('lpaMaintenanceOffDesc'); ?></p>
					</div>
					<div>
						<?php if ($ismaintenance): ?>
							<form method="post" action="<?php echo $_SERVER['PHP_SELF']; ?>">
								<input type="hidden" name="token" value="<?php echo newToken(); ?>">
								<input type="hidden" name="action" value="maintenance_off">
								<button type="submit" class="lpa-btn primary"><?php echo $langs->trans('lpaMaintenanceStop'); ?></button>
							</form>
						<?php else: ?>
							<a class="lpa-btn warn" href="<?php echo $_SERVER['PHP_SELF'].'?action=maintenance_on&token='.newToken(); ?>"><?php echo $langs->trans('lpaMaintenanceStart'); ?></a>
						<?php endif; ?>
					</div>
				</div>

				<form class="lpa-block" method="post" action="<?php echo $_SERVER['PHP_SELF']; ?>">
					<input type="hidden" name="token" value="<?php echo newToken(); ?>">
					<input type="hidden" name="action" value="set_text">
					<header><h2><?php echo $langs->trans('lpaMaintenanceMessage'); ?></h2></header>
					<div class="body">
						<label class="lpa-field">
							<span><?php echo $langs->trans('lpaMaintenanceMessageLabel'); ?></span>
							<textarea class="lpa-input" name="LOGINPLUS_MAINTENANCETEXT" id="lpa-mainttext" rows="3" maxlength="500" placeholder="<?php echo dol_escape_htmltag($defaulttext); ?>"><?php echo dol_escape_htmltag(getDolGlobalString('LOGINPLUS_MAINTENANCETEXT')); ?></textarea>
						</label>
						<p class="lpa-hint"><?php echo dol_escape_htmltag($langs->transnoentities('lpaMaintenanceMessageHint', $defaulttext)); ?></p>
					</div>
					<div class="foot"><button type="submit" class="lpa-btn primary"><?php echo $langs->trans('Save'); ?></button></div>
				</form>

				<div class="lpa-block">
					<header><h2><?php echo $langs->trans('lpaMaintenanceWho'); ?></h2></header>
					<div class="body">
						<div class="lpa-who"><?php echo loginplusIcon('shield', ''); ?><div><?php echo $langs->trans('lpaMaintenanceWhoAdmins'); ?></div></div>
						<div class="lpa-who"><?php echo loginplusIcon('userlock', ''); ?><div><?php echo $langs->trans('lpaMaintenanceWhoOthers'); ?></div></div>
					</div>
				</div>

			</div>

			<aside class="lpa-maint-aside">
				<div class="lpa-block">
					<header><h2><?php echo $langs->trans('lpaMaintenanceWhatUsersSee'); ?></h2></header>
					<div class="body">
						<?php if (getDolGlobalInt('LOGINPLUS_ACTIVELOGINTPL')): ?>
							<div class="lpa-mini-preview" id="lpa-mini">
								<iframe id="lpa-mini-frame" title="<?php echo dol_escape_htmltag($langs->trans('lpaPreviewTitle')); ?>" src="<?php echo dol_buildpath('/loginplus/admin/preview.php', 1).'?screen=maintenance'; ?>" width="1280" height="800" tabindex="-1"></iframe>
							</div>
							<p class="lpa-hint"><?php echo $langs->trans('lpaMaintenancePreviewHint'); ?></p>
						<?php else: ?>
							<p class="lpa-hint"><?php echo $langs->trans('lpaMaintenanceDesignOff'); ?></p>
						<?php endif; ?>
					</div>
				</div>
			</aside>
		</div>
	</div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
	var box = document.getElementById('lpa-mini');
	var frame = document.getElementById('lpa-mini-frame');
	var text = document.getElementById('lpa-mainttext');
	if (!box || !frame) {
		return;
	}
	var defaultText = <?php echo json_encode($defaulttext); ?>;
	function scale() {
		var s = box.clientWidth / 1280;
		frame.style.transform = 'scale(' + s + ')';
		box.style.height = Math.round(800 * s) + 'px';
	}
	function showText() {
		try {
			var msg = frame.contentDocument.getElementById('lpp-maintenance');
			if (msg) {
				msg.textContent = text.value.trim() || defaultText;
			}
		} catch (e) {}
	}
	frame.addEventListener('load', showText);
	text.addEventListener('input', showText);
	window.addEventListener('resize', scale);
	scale();
});
</script>
<?php
llxFooter();
$db->close();
