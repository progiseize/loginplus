<?php
/*
 * Copyright (C) 2026 ProgiSeize <contact@progiseize.fr>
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

// Preview of the login pages, shown in a frame of the setup pages.
// Same markup and same stylesheet as core/tpl/login.tpl.php and passwordforgotten.tpl.php, with the saved setup.
// Every part is always printed (hidden when not used) so the setup page can show the unsaved changes.

// The frame must not renew the CSRF token of the setup page that contains it
if (!defined('NOTOKENRENEWAL')) {
	define('NOTOKENRENEWAL', 1);
}
if (!defined('NOREQUIREMENU')) {
	define('NOREQUIREMENU', 1);
}

$res = 0;
if (!$res && file_exists("../main.inc.php")): $res = @include '../main.inc.php'; endif;
if (!$res && file_exists("../../main.inc.php")): $res = @include '../../main.inc.php'; endif;
if (!$res && file_exists("../../../main.inc.php")): $res = @include '../../../main.inc.php'; endif;

dol_include_once('/loginplus/class/loginplus.class.php');

if ($user->socid > 0): accessforbidden(); endif;
if (!$user->hasRight('loginplus', 'configurer') && !$user->hasRight('loginplus', 'maintenancemode')): accessforbidden(); endif;

$langs->loadLangs(array('loginplus@loginplus', 'users', 'errors', 'other'));

$screen = GETPOST('screen', 'aZ09');
if (!in_array($screen, array('login', 'forgot', 'totp', 'error', 'maintenance'), true)): $screen = 'login'; endif;

$loginplus_static = new LoginPlus($db);
$showlabels = getDolGlobalInt('LOGINPLUS_SHOW_FORMLABELS');
$hideform = getDolGlobalInt('LOGINPLUS_HIDE_ALLFORM') && $screen != 'totp';

// Translation with a fallback when the key does not exist in this version of Dolibarr
$transfallback = function ($key, $fallback) use ($langs) {
	$label = $langs->trans($key);
	return ($label == $key) ? $fallback : $label;
};

// Images
$urlbgimage = getDolGlobalString('LOGINPLUS_BG_IMAGEKEY') ? DOL_URL_ROOT.'/viewimage.php?modulepart=medias&file='.urlencode('loginplus/'.getDolGlobalString('LOGINPLUS_BG_IMAGEKEY')) : '';
$urlsideimage = getDolGlobalString('LOGINPLUS_SIDEBG_IMAGEKEY') ? DOL_URL_ROOT.'/viewimage.php?modulepart=medias&file='.urlencode('loginplus/'.getDolGlobalString('LOGINPLUS_SIDEBG_IMAGEKEY')) : '';
$urllogo = LoginPlus::getLogoUrl($mysoc);

// Shape
$shapekey = getDolGlobalString('LOGINPLUS_SHAPE_PATH');
$shape = $loginplus_static->getShapes($shapekey);
$shapeclass = 'loginplus-shape';
$shapecontent = '';
if (!empty($shape)):
	$shapeclass .= ' shape-'.$shape['type'].' '.$shapekey.(getDolGlobalInt('LOGINPLUS_SHAPE_ALT') ? ' alternate' : '');
	if ($shape['type'] == 'svg' && is_readable(dol_buildpath('/loginplus/svg/'.$shapekey.'.svg'))):
		$shapecontent = file_get_contents(dol_buildpath('/loginplus/svg/'.$shapekey.'.svg'));
	endif;
endif;

// External logins configured (OpenID Connect, Google, passkey)
$main_authentication = isset($conf->file->main_authentication) ? $conf->file->main_authentication : '';
$hasexternal = ((getDolGlobalInt('MAIN_AUTHENTICATION_OIDC_ON') > 0 && preg_match('/openid/', $main_authentication)) || preg_match('/google/', $main_authentication));

top_htmlhead('', $langs->trans('Login'), 0, 0, array(), array('/loginplus/css/newloginplus.css?v='.((int) @filemtime(dol_buildpath('/loginplus/css/newloginplus.css', 0)))), 0, 1);

print LoginPlus::getCssVariables();

$bodyclass = LoginPlus::getBodyClass().($showlabels ? '' : ' lpp-nolabels');
$label = function ($text) {
	return '<span class="lpp-labeltxt"> '.$text.'</span>';
};
?>
<style>
	body#loginplus.lpp-nolabels .lpp-labeltxt {display: none;}
	body#loginplus .lpp-hover {outline: 2px dashed #6c6aa8 !important;outline-offset: 3px;cursor: pointer;}
	body#loginplus .lpp-hidden {display: none !important;}
	body#loginplus {overflow: hidden;}
</style>
<body id="loginplus" class="<?php echo dol_escape_htmltag($bodyclass); ?>" data-lpp-sec="fond">

<div class="loginplus-doliversion<?php echo getDolGlobalInt('LOGINPLUS_SHOW_DOLILINK') ? '' : ' lpp-hidden'; ?>" id="lpp-version"><?php echo dol_escape_htmltag(constant('DOL_APPLICATION_TITLE').' '.DOL_VERSION); ?></div>

<div class="loginplus-background<?php echo $urlbgimage ? '' : ' lpp-hidden'; ?>" id="lpp-bg"<?php echo $urlbgimage ? ' style="background-image: url(\''.dol_escape_htmltag($urlbgimage).'\');"' : ''; ?>></div>
<div class="<?php echo dol_escape_htmltag($shapeclass).(empty($shape) ? ' lpp-hidden' : ''); ?>" id="lpp-shape"><?php echo $shapecontent; ?></div>

<?php if ($screen == 'maintenance'): ?>
	<div class="loginplus-maintenance-msg" id="lpp-maintenance"><?php echo getDolGlobalString('LOGINPLUS_MAINTENANCETEXT') ? LoginPlus::printHtml(getDolGlobalString('LOGINPLUS_MAINTENANCETEXT')) : $langs->trans('loginplus_option_maintenance_activated'); ?></div>
<?php endif; ?>

<div class="loginplus-global-wrapper box-<?php echo dol_escape_htmltag(getDolGlobalString('LOGINPLUS_BOX_ALIGN', 'right')); ?>" id="lpp-global">
	<div class="loginplus-wrapper <?php echo getDolGlobalInt('LOGINPLUS_BOX_WIDTH') ? 'w2' : ''; ?>" id="lpp-wrapper">

		<div class="loginplus-box loginplus-boxside<?php echo getDolGlobalInt('LOGINPLUS_SHOW_SECONDARYBOX') ? '' : ' lpp-hidden'; ?>" id="lpp-side" data-lpp-sec="encart">
			<div class="loginplus-boximage<?php echo $urlsideimage ? '' : ' lpp-hidden'; ?>" id="lpp-sideimg"<?php echo $urlsideimage ? ' style="background-image: url(\''.dol_escape_htmltag($urlsideimage).'\');"' : ''; ?>></div>
			<div class="loginplus-boxtxt">
				<div class="loginplus-title" id="lpp-title"><?php echo LoginPlus::printHtml(getDolGlobalString('LOGINPLUS_TXT_TITLE')); ?></div>
				<div class="loginplus-content" id="lpp-content"><?php echo LoginPlus::richTextValue(getDolGlobalString('LOGINPLUS_TXT_CONTENT')); ?></div>
			</div>
		</div>

		<div class="loginplus-box loginplus-boxlogin <?php echo getDolGlobalInt('LOGINPLUS_SECONDARYBOX_SHADOW') ? 'with-shadow' : ''; ?>" id="lpp-box" data-lpp-sec="formulaire">

			<div class="loginplus-boxlogin-logo<?php echo $urllogo ? '' : ' lpp-hidden'; ?>" id="lpp-logo" data-lpp-sec="logo"><img alt="" src="<?php echo dol_escape_htmltag($urllogo); ?>" id="img_logo"></div>

			<form id="login" name="login" method="post" action="#" onsubmit="return false;">
				<div id="lpp-formpart" class="<?php echo $hideform ? 'lpp-hidden' : ''; ?>">
					<div id="login_line1" class="loginplus-fields <?php echo $showlabels ? 'loginplus-viewlabel' : ''; ?>">
						<div id="login_right">
							<?php if ($screen == 'totp'): ?>
								<div class="loginplus-fieldrow row-totp tagtable">
									<label for="totpcode"><i class="fa fa-key"></i><?php echo $label($transfallback('TOTPEnterCode', $langs->trans('Code'))); ?></label>
									<input type="text" id="totpcode" maxlength="8" placeholder="<?php echo dol_escape_htmltag($transfallback('TOTPEnterCode', $langs->trans('Code'))); ?>" value="" autocomplete="off" />
								</div>
							<?php else: ?>
								<div class="loginplus-fieldrow tagtable">
									<label for="username"><i class="fa fa-user"></i><?php echo $label($langs->trans('Login')); ?></label>
									<input type="text" id="username" maxlength="255" placeholder="<?php echo dol_escape_htmltag($langs->trans('Login')); ?>" value="" autocomplete="off" />
								</div>
								<?php if ($screen != 'forgot'): ?>
									<div class="loginplus-fieldrow row-password tagtable">
										<label for="password"><i class="fa fa-key"></i><?php echo $label($langs->trans('Password')); ?></label>
										<input type="password" id="password" maxlength="128" placeholder="<?php echo dol_escape_htmltag($langs->trans('Password')); ?>" value="" autocomplete="new-password" />
										<?php if (function_exists('showEyeForField')): echo showEyeForField('togglepassword', 'password'); endif; ?>
									</div>
								<?php endif; ?>
							<?php endif; ?>
						</div>
					</div>

					<div id="login_line2" class="loginplus-submit">
						<div class="field-row align-center">
							<input type="submit" id="login-submit" value="<?php echo dol_escape_htmltag($screen == 'forgot' ? $langs->trans('SendNewPassword') : $langs->trans('Connection')); ?>">
						</div>
					</div>
				</div>

				<?php if ($screen != 'totp' && $screen != 'forgot'): ?>
					<div class="loginplus-externals<?php echo ($hasexternal || $hideform) ? '' : ' lpp-hidden'; ?>" id="lpp-externals">
						<div class="loginbuttonexternal"><a class="loginplus-external-button" href="#"><?php echo $langs->trans('LoginUsingOpenID'); ?></a></div>
					</div>
				<?php endif; ?>
			</form>

			<?php // Messages
			if ($screen == 'error'):
				echo LoginPlus::getMessageHtml($langs->trans('ErrorBadLoginPassword'));
			elseif ($screen == 'maintenance'):
				echo '<div class="loginplus-error-msg" role="alert">'.$langs->trans('loginplus_option_maintenance_activated_nologin').'</div>';
			elseif ($screen == 'forgot'):
				echo '<div class="loginplus-info-msg">'.$langs->trans('SendNewPasswordDesc').'</div>';
			endif; ?>

			<?php // Links
			$links = array();
			if ($screen == 'totp'):
				$links[] = '<a class="alogin" href="#">'.$langs->trans('Cancel').'</a>';
			elseif ($screen == 'forgot'):
				$links[] = '<a class="alogin" href="#">'.$langs->trans('BackToLoginPage').'</a>';
			else:
				$links[] = '<a class="alogin" href="#">'.$langs->trans('PasswordForgotten').'</a>';
				if (getDolGlobalString('MAIN_HELPCENTER_LINKTOUSE')): $links[] = '<a class="alogin" href="#">'.$langs->trans('NeedHelpCenter').'</a>'; endif;
			endif; ?>
			<div class="loginplus-helplinks<?php echo ($hideform && $screen != 'forgot' && $screen != 'totp') ? ' lpp-hidden' : ''; ?>" id="lpp-links"><?php echo implode(' - ', $links); ?></div>

			<?php if (getDolGlobalString('MAIN_HOME') && $screen != 'forgot'): ?>
				<div class="loginplus-home"><?php echo LoginPlus::printHtml(getDolGlobalString('MAIN_HOME')); ?></div>
			<?php endif; ?>
		</div>
	</div>
</div>

</body>
</html>
<?php
$db->close();
