<?php
/* Copyright (C) 2009-2015 Regis Houssin <regis.houssin@inodbox.com>
 * Copyright (C) 2011-2013 Laurent Destailleur <eldy@users.sourceforge.net>
 * Copyright (C) 2024-2026 Progiseize <contact@progiseize.fr>
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 */

// Login page of LoginPlus. Variables are defined by dol_loginfunction() (core/lib/security2.lib.php):
// $title, $titletruedolibarrversion, $login, $password, $captcha, $morelogincontent, $moreloginextracontent,
// $forgetpasslink, $main_home, $focus_element, $dol_hide_topmenu, $dol_hide_leftmenu, ...
// The functional parts (two-factor authentication, passkey, captcha, OpenID Connect, Google) follow core/tpl/login.tpl.php.

if (!defined('NOBROWSERNOTIF')) {
	define('NOBROWSERNOTIF', 1);
}

// Protection to avoid direct call of template
if (empty($conf) || !is_object($conf)) {
	print "Error, template page can't be called as URL";
	exit;
}

// The page of Dolibarr is used when the design is disabled, or when OpenID Connect is the only authentication (the page only redirects)
$loginplus_oidconly = (getDolGlobalInt('MAIN_AUTHENTICATION_OIDC_ON') > 0 && isset($conf->file->main_authentication) && $conf->file->main_authentication === 'openid_connect');
if (!getDolGlobalInt('LOGINPLUS_ACTIVELOGINTPL') || $loginplus_oidconly):
	include DOL_DOCUMENT_ROOT.'/core/tpl/login.tpl.php';
	return;
endif;

require_once DOL_DOCUMENT_ROOT.'/core/lib/functions2.lib.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/security2.lib.php';
dol_include_once('/loginplus/class/loginplus.class.php');

$langs->loadLangs(array('loginplus@loginplus', 'users'));
$loginplus_static = new LoginPlus($db);

header('Cache-Control: Public, must-revalidate');

foreach (array('dol_hide_topmenu', 'dol_hide_leftmenu', 'dol_optimize_smallscreen', 'dol_no_mouse_hover', 'dol_use_jmobile') as $tmpparam):
	if (GETPOST($tmpparam)): $conf->$tmpparam = 1; endif;
endforeach;

// If we force to use jmobile, then we reenable javascript
if (!empty($conf->dol_use_jmobile)): $conf->use_javascript_ajax = 1; endif;

$php_self = empty($php_self) ? dol_escape_htmltag($_SERVER['PHP_SELF']) : $php_self;
if (!empty($_SERVER["QUERY_STRING"]) && dol_escape_htmltag($_SERVER["QUERY_STRING"])):
	$php_self .= '?'.dol_escape_htmltag($_SERVER["QUERY_STRING"]);
endif;
if (!preg_match('/mainmenu=/', $php_self)):
	$php_self .= (preg_match('/\?/', $php_self) ? '&' : '?').'mainmenu=home';
endif;
if (preg_match('/'.preg_quote('core/modules/oauth', '/').'/', $php_self)):
	$php_self = DOL_URL_ROOT.'/index.php?mainmenu=home';
endif;
$php_self = preg_replace('/(\?|&amp;|&)action=[^&]+/', '\1', $php_self);
$php_self = preg_replace('/(\?|&amp;|&)actionlogin=[^&]+/', '\1', $php_self);
$php_self = preg_replace('/(\?|&amp;|&)afteroauthloginreturn=[^&]+/', '\1', $php_self);
$php_self = preg_replace('/(\?|&amp;|&)username=[^&]*/', '\1', $php_self);
$php_self = preg_replace('/(\?|&amp;|&)entity=\d+/', '\1', $php_self);
$php_self = preg_replace('/(\?|&amp;|&)massaction=[^&]+/', '\1', $php_self);
$php_self = preg_replace('/(\?|&amp;|&)token=[^&]+/', '\1', $php_self);
$php_self = preg_replace('/(\?|&amp;|&)maintenance=[^&]+/', '\1', $php_self);
$php_self = preg_replace('/(\?|&amp;|&)noadmin=[^&]+/', '\1', $php_self);
$php_self = preg_replace('/(&amp;)+/', '&amp;', $php_self);

$main_authentication = isset($conf->file->main_authentication) ? $conf->file->main_authentication : '';
$loginplus_googleonly = ($main_authentication == 'googleoauth');

// Javascript code on logon page only to detect user tz, dst_observed, dst_first, dst_second
// The jstz library was removed from Dolibarr 20.0 (dst.js no longer needs it): load it only where it still exists
$arrayofjs = array();
if (is_file(DOL_DOCUMENT_ROOT.'/includes/jstz/jstz.min.js')):
	$arrayofjs[] = LoginPlus::getJsUrl('/includes/jstz/jstz.min.js');
endif;
$arrayofjs[] = LoginPlus::getJsUrl('/core/js/dst.js');

// Second step of the two-factor authentication of Dolibarr (TOTP, Dolibarr 25+): only the code is asked for
$totppending = !empty($_SESSION['dol_totp_pending']);

// Login with a passkey (Dolibarr 25+). Not while a two-factor authentication code is asked.
$passkeyenabled = false;
if (is_readable(DOL_DOCUMENT_ROOT.'/core/lib/passkey.lib.php')):
	require_once DOL_DOCUMENT_ROOT.'/core/lib/passkey.lib.php';
	$passkeyenabled = (function_exists('passkeyIsEnabled') && passkeyIsEnabled() && !empty($conf->use_javascript_ajax) && !$totppending && passkeyCheckSetup() === '');
	if ($passkeyenabled): $arrayofjs[] = LoginPlus::getJsUrl('/core/js/passkey.js'); endif;
endif;

// Title of the HTML page: must keep the ' @ version' pattern, some tools use it to detect the login page
$application = constant('DOL_APPLICATION_TITLE');
$applicationcustom = getDolGlobalString('MAIN_APPLICATION_TITLE');
if ($applicationcustom):
	$application = (preg_match('/^\+/', $applicationcustom) ? $application : '').$applicationcustom;
	$titleofloginpage = $langs->trans('Login').' '.$application;
else:
	$titleofloginpage = $langs->trans('Login');
endif;
$titleofloginpage .= ' @ '.$titletruedolibarrversion;

$disablenofollow = 1;
if (!preg_match('/'.constant('DOL_APPLICATION_TITLE').'/', $title)): $disablenofollow = 0; endif;
if (getDolGlobalString('MAIN_OPTIMIZEFORTEXTBROWSER')): $disablenofollow = 0; endif;

// OpenID Connect with another authentication mode
if (getDolGlobalInt('MAIN_AUTHENTICATION_OIDC_ON') > 0 && preg_match('/openid_connect/', $main_authentication)):
	// Cookie to come back to the page after the login. A background (ajax) call is not a page to come back to.
	$prefix = dol_getprefix('');
	$isajaxcall = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest');
	if (empty($_COOKIE["DOL_rollback_url_$prefix"]) && !$isajaxcall):
		if (function_exists('dolSetCookie')):
			dolSetCookie('DOL_rollback_url_'.$prefix, $_SERVER['REQUEST_URI'], time() + 3600);
		else:
			setcookie('DOL_rollback_url_'.$prefix, $_SERVER['REQUEST_URI'], time() + 3600, '/');
		endif;
	endif;

	// The authorization code was refused as already used or expired: restart the login once
	if (GETPOST('openid_mode', 'aZ09') && !empty($_SESSION['dol_openid_connect_invalid_grant'])):
		dol_include_once('/core/lib/openid_connect.lib.php');
		if (function_exists('openid_connect_get_url')):
			unset($_SESSION['dol_openid_connect_invalid_grant']);
			unset($_SESSION['dol_loginmesg']);
			$_SESSION['dol_openid_connect_restarted'] = 1;
			header("Location: ".openid_connect_get_url(), true, 302);
			exit();
		endif;
	endif;
endif;

$arrayofcss = (empty($arrayofcss) || !is_array($arrayofcss)) ? array() : $arrayofcss;
$arrayofcss[] = '/loginplus/css/newloginplus.css?v='.((int) @filemtime(dol_buildpath('/loginplus/css/newloginplus.css', 0)));

top_htmlhead('', $titleofloginpage, 0, 0, $arrayofjs, $arrayofcss, 0, $disablenofollow);

$helpcenterlink = getDolGlobalString('MAIN_HELPCENTER_LINKTOUSE');
$showlabels = getDolGlobalInt('LOGINPLUS_SHOW_FORMLABELS');

// Logo
$urllogo = LoginPlus::getLogoUrl($mysoc);

print LoginPlus::getCssVariables();
?>
<!-- BEGIN PHP CUSTOM TEMPLATE LOGINPLUS LOGIN.TPL.PHP -->
<body id="loginplus" class="<?php echo LoginPlus::getBodyClass(); ?>">

<?php if (isModEnabled('ai')): ?>
<script>
/* Login page reached (logout, session expired...): clear the AI chat conversations kept in sessionStorage */
try {
	for (var i = sessionStorage.length - 1; i >= 0; i--) {
		var key = sessionStorage.key(i);
		if (key && key.indexOf('aiChatHistory_') === 0) { sessionStorage.removeItem(key); }
	}
} catch (e) { /* storage not available */ }
</script>
<?php endif; ?>

<?php if (getDolGlobalInt('LOGINPLUS_SHOW_DOLILINK')): ?>
	<div class="loginplus-doliversion"><?php echo dol_escape_htmltag($title); ?></div>
<?php endif; ?>

<?php echo $loginplus_static->getBackgroundHtml(); ?>

<?php // MAINTENANCE MODE
if (getDolGlobalInt('LOGINPLUS_ISMAINTENANCE')): ?>
	<div class="loginplus-maintenance-msg">
		<?php echo getDolGlobalString('LOGINPLUS_MAINTENANCETEXT') ? LoginPlus::printHtml(getDolGlobalString('LOGINPLUS_MAINTENANCETEXT')) : $langs->trans('loginplus_option_maintenance_activated'); ?>
	</div>
<?php endif; ?>

<div class="loginplus-global-wrapper <?php echo 'box-'.dol_escape_htmltag(getDolGlobalString('LOGINPLUS_BOX_ALIGN', 'right')); ?>">
	<div class="loginplus-wrapper <?php echo getDolGlobalInt('LOGINPLUS_BOX_WIDTH') ? 'w2' : ''; ?>">

		<?php echo LoginPlus::getSecondaryBoxHtml(); ?>

		<div class="loginplus-box loginplus-boxlogin <?php echo getDolGlobalInt('LOGINPLUS_SECONDARYBOX_SHADOW') ? 'with-shadow' : ''; ?>">

			<?php if (!empty($urllogo)): ?>
				<div class="loginplus-boxlogin-logo"><img alt="" src="<?php echo dol_escape_htmltag($urllogo); ?>" id="img_logo"></div>
			<?php endif; ?>

			<form id="login" name="login" method="post" action="<?php echo $php_self; ?>">
				<input type="hidden" name="token" value="<?php echo newToken(); ?>" />
				<input type="hidden" name="actionlogin" id="actionlogin" value="login">
				<input type="hidden" name="loginfunction" id="loginfunction" value="loginfunction" />
				<input type="hidden" name="backtopage" value="<?php echo dol_escape_htmltag(GETPOST('backtopage', 'alphanohtml')); ?>" />
				<!-- Fields filled by core/js/dst.js -->
				<input type="hidden" name="tz" id="tz" value="" />
				<input type="hidden" name="tz_string" id="tz_string" value="" />
				<input type="hidden" name="dst_observed" id="dst_observed" value="" />
				<input type="hidden" name="dst_first" id="dst_first" value="" />
				<input type="hidden" name="dst_second" id="dst_second" value="" />
				<input type="hidden" name="screenwidth" id="screenwidth" value="" />
				<input type="hidden" name="screenheight" id="screenheight" value="" />
				<input type="hidden" name="dol_hide_topmenu" id="dol_hide_topmenu" value="<?php echo (int) $dol_hide_topmenu; ?>" />
				<input type="hidden" name="dol_hide_leftmenu" id="dol_hide_leftmenu" value="<?php echo (int) $dol_hide_leftmenu; ?>" />
				<input type="hidden" name="dol_optimize_smallscreen" id="dol_optimize_smallscreen" value="<?php echo (int) $dol_optimize_smallscreen; ?>" />
				<input type="hidden" name="dol_no_mouse_hover" id="dol_no_mouse_hover" value="<?php echo (int) $dol_no_mouse_hover; ?>" />
				<input type="hidden" name="dol_use_jmobile" id="dol_use_jmobile" value="<?php echo (int) $dol_use_jmobile; ?>" />

				<?php if (!getDolGlobalInt('LOGINPLUS_HIDE_ALLFORM') || $totppending): ?>
					<div id="login_line1" class="loginplus-fields <?php echo getDolGlobalInt('LOGINPLUS_TWOFACTOR_DARKTHEME') ? 'dark-theme ' : ''; echo $showlabels ? 'loginplus-viewlabel' : ''; ?>">
						<div id="login_right">

							<?php if ($totppending): // Second step of the two-factor authentication: main.inc.php reads the login from the session ?>
								<div class="loginplus-fieldrow row-totp tagtable">
									<label for="totpcode">
										<i class="fa fa-key"></i>
										<?php echo $showlabels ? ' '.$langs->trans("TOTPEnterCode") : ''; ?>
									</label>
									<input type="text" id="totpcode" name="totpcode" maxlength="8" placeholder="<?php echo dol_escape_htmltag($langs->trans("TOTPEnterCode")); ?>" value="" tabindex="1" autofocus="autofocus" autocomplete="one-time-code" inputmode="numeric" spellcheck="false" />
									<input type="hidden" name="username" value="<?php echo dol_escape_htmltag($_SESSION['dol_totp_pending']['login']); ?>">
								</div>
							<?php elseif (!$loginplus_googleonly): ?>
								<div class="loginplus-fieldrow tagtable">
									<label for="username">
										<i class="fa fa-user"></i>
										<?php echo $showlabels ? ' '.$langs->trans("Login") : ''; ?>
									</label>
									<input type="text" id="username" name="username" maxlength="255" placeholder="<?php echo dol_escape_htmltag($langs->trans("Login")); ?>" value="<?php echo dol_escape_htmltag($login); ?>" tabindex="1" autofocus="autofocus" autocapitalize="off" autocomplete="<?php echo $passkeyenabled ? 'username webauthn' : 'username'; ?>" spellcheck="false" />
								</div>
								<div class="loginplus-fieldrow row-password tagtable">
									<label for="password">
										<i class="fa fa-key"></i>
										<?php echo $showlabels ? ' '.$langs->trans("Password") : ''; ?>
									</label>
									<input type="password" id="password" name="password" maxlength="128" placeholder="<?php echo dol_escape_htmltag($langs->trans("Password")); ?>" value="<?php echo dol_escape_htmltag($password); ?>" tabindex="2" autocomplete="<?php echo getDolGlobalString('MAIN_LOGIN_ENABLE_PASSWORD_AUTOCOMPLETE') ? 'current-password' : 'off'; ?>" />
									<?php if (function_exists('showEyeForField')): echo showEyeForField('togglepassword', 'password'); endif; ?>
								</div>
							<?php endif; ?>

							<?php // CAPTCHA
							if (!empty($captcha)):
								// Add a variable param to force not using cache. Remove all previous 'time' params first.
								$php_self = preg_replace('/(\?|&amp;|&)time=\d+/', '$1', $php_self);
								$php_self = preg_replace('/(&amp;|&)+/', '&amp;', $php_self);
								$php_self = preg_replace('/(\?|&amp;|&)+$/', '', $php_self);
								$php_self = preg_replace('/\?(&amp;|&)/', '?', $php_self);
								$php_self .= (preg_match('/\?/', $php_self) ? '&' : '?').'time='.dol_print_date(dol_now(), 'dayhourlog');

								echo '<div class="loginplus-fieldrow row-captcha tagtable">';
								echo LoginPlus::getCaptchaHtml($captcha, $php_self);
								echo '</div>';
							endif; ?>

							<?php // OPTIONS ADDED BY HOOKS (getLoginPageOptions)
							if (!empty($morelogincontent)):
								if (is_array($morelogincontent)):
									foreach ($morelogincontent as $format => $option):
										if ($format == 'table'): echo '<!-- Option by hook -->'; echo $option; endif;
									endforeach;
								else:
									echo '<!-- Option by hook -->';
									echo $morelogincontent;
								endif;
							endif; ?>
						</div>
					</div>

					<?php if (!$loginplus_googleonly): ?>
						<div id="login_line2" class="loginplus-submit">
							<div class="field-row align-center">
								<input type="submit" id="login-submit" value="<?php echo dol_escape_htmltag($langs->trans('Connection')); ?>" tabindex="5">
							</div>
						</div>
					<?php endif; ?>
				<?php endif; ?>

				<?php // EXTERNAL AUTHENTICATIONS
				$externalbuttons = '';

				// OpenID Connect
				if (!$totppending && getDolGlobalInt('MAIN_AUTHENTICATION_OIDC_ON') > 0 && preg_match('/openid/', $main_authentication)):
					dol_include_once('/core/lib/openid_connect.lib.php');
					$url = '';
					if (!getDolGlobalString('MAIN_AUTHENTICATION_OPENID_URL')):
						$url = function_exists('openid_connect_get_url') ? openid_connect_get_url() : '';
					elseif (function_exists('openid_connect_get_state')):
						$url = getDolGlobalString('MAIN_AUTHENTICATION_OPENID_URL').'&state='.openid_connect_get_state();
					endif;
					if (!empty($url)):
						$externalbuttons .= '<div class="loginbuttonexternal"><a class="loginplus-external-button" href="'.dol_escape_htmltag($url).'">';
						if (getDolGlobalString('MAIN_AUTHENTICATION_OPENID_URL_IMG')):
							$externalbuttons .= '<img src="'.dol_escape_htmltag(getDolGlobalString('MAIN_AUTHENTICATION_OPENID_URL_IMG')).'" height="50px" alt="'.dol_escape_htmltag($langs->trans("LoginUsingOpenID")).'">';
						else:
							$externalbuttons .= $langs->trans("LoginUsingOpenID");
						endif;
						$externalbuttons .= '</a></div>';
					else:
						$langs->load("errors");
						$externalbuttons .= '<div class="loginplus-warning-msg">'.$langs->trans("ErrorOpenIDSetupNotComplete", 'MAIN_AUTHENTICATION_OPENID_URL').'</div>';
					endif;
				endif;

				// Google
				if (!$totppending && preg_match('/google/', $main_authentication) && strpos((string) $conf->browser->ua, 'DoliDroid') === false):
					$externalbuttons .= '<div class="loginbuttonexternal">';
					$externalbuttons .= '<input type="hidden" name="beforeoauthloginredirect" id="beforeoauthloginredirect" value="">';
					$externalbuttons .= '<a class="loginplus-external-button" href="#" onclick="jQuery(\'#beforeoauthloginredirect\').val(\'google\'); $(this).closest(\'form\').submit(); return false;">';
					$externalbuttons .= img_picto('', 'google', 'class="pictofixedwidth"').' '.$langs->trans("LoginWith", "Google");
					$externalbuttons .= '</a></div>';
				endif;

				// Passkey: the button is managed by core/js/passkey.js, it is hidden if the browser does not support passkeys
				if ($passkeyenabled):
					$externalbuttons .= '<div class="loginbuttonexternal">';
					$externalbuttons .= '<a class="loginplus-external-button" href="#" id="passkeylogin" data-url="'.dol_escape_htmltag(DOL_URL_ROOT.'/core/ajax/passkeylogin.php').'" data-msg-error="'.dol_escape_htmltag($langs->transnoentitiesnoconv("PasskeyLoginFailed")).'">';
					$externalbuttons .= img_picto('', 'fa-fingerprint', 'class="pictofixedwidth"').' '.$langs->trans("LoginWithPasskey");
					$externalbuttons .= '</a></div>';
				endif;

				if ($externalbuttons): echo '<div class="loginplus-externals">'.$externalbuttons.'</div>'; endif; ?>
			</form>

			<?php // MESSAGES
			if (GETPOST('maintenance', 'int') && GETPOST('noadmin', 'int')): ?>
				<div class="loginplus-error-msg" role="alert"><?php echo $langs->trans('loginplus_option_maintenance_activated_nologin'); ?></div>
			<?php endif; ?>

			<?php if (!empty($_SESSION['dol_loginmesg'])): echo LoginPlus::getMessageHtml($_SESSION['dol_loginmesg']); endif; ?>

			<?php // LINKS
			if ($loginplus_googleonly || $totppending): $forgetpasslink = 0; endif;
			if (getDolGlobalInt('LOGINPLUS_HIDE_ALLFORM') && !$totppending): $forgetpasslink = 0; endif;
			if ($forgetpasslink || $helpcenterlink || $totppending):
				$links = array();
				if ($totppending):
					// Back to the login and password form, main.inc.php removes the pending second step
					$links[] = '<a class="alogin alogincanceltotp" href="'.$php_self.(preg_match('/\?/', $php_self) ? '&amp;' : '?').'actionlogin=canceltotp&amp;token='.newToken().'">'.$langs->trans('Cancel').'</a>';
				endif;
				if ($forgetpasslink):
					$url = getDolGlobalString('MAIN_PASSWORD_FORGOTLINK', DOL_URL_ROOT.'/user/passwordforgotten.php'.LoginPlus::getMoreParam());
					$links[] = '<a class="alogin aloginpasswordforgotten" href="'.dol_escape_htmltag($url).'">'.$langs->trans('PasswordForgotten').'</a>';
				endif;
				if ($helpcenterlink):
					$links[] = '<a class="alogin aloginhelp" href="'.dol_escape_htmltag($helpcenterlink).'" target="_blank" rel="noopener noreferrer">'.$langs->trans('NeedHelpCenter').'</a>';
				endif;
				echo '<div class="loginplus-helplinks">'.implode(' - ', $links).'</div>';
			endif; ?>

			<?php // TEXT OF THE LOGIN PAGE (Setup - Display - Login page)
			if (!empty($main_home)): ?>
				<div class="loginplus-home"><?php echo LoginPlus::printHtml($main_home); ?></div>
			<?php endif; ?>

		</div>
	</div>
</div>

<?php // JAVASCRIPT ADDED BY HOOKS
if (!empty($morelogincontent) && is_array($morelogincontent)):
	foreach ($morelogincontent as $format => $option):
		if ($format == 'js'): echo "\n".'<!-- Javascript by hook -->'; echo $option."\n"; endif;
	endforeach;
elseif (!empty($moreloginextracontent)):
	echo '<!-- Javascript by hook -->';
	echo $moreloginextracontent;
endif;

// Extra content added by hooks
if (is_object($hookmanager)):
	$parameters = array();
	$dummyobject = new stdClass();
	$hookmanager->executeHooks('getLoginPageExtraContent', $parameters, $dummyobject, $action);
	print $hookmanager->resPrint;
endif;
?>

<script>
	/* Focus and automatic submit of the two-factor authentication code (TOTP of Dolibarr or external module) */
	$(document).ready(function () {
		<?php if (!empty($focus_element) && !$totppending): ?>
		$('#<?php echo dol_escape_js($focus_element); ?>').focus();
		<?php endif; ?>
		$('#login-submit').on('click', function () {
			setTimeout(function () { $('#totp').focus(); }, 300);
		});
		$(document).on('input', '#totp, #totpcode', function () {
			var code = $(this).val();
			if (/^[0-9]{6}$/.test(code)) {
				var field = $(this);
				setTimeout(function () {
					if (field.attr('id') == 'totpcode') { field.closest('form').trigger('submit'); } else { $('#totp-submit-button').click(); }
				}, 300);
			}
		});
	});
</script>
</body>
</html>
<!-- END PHP TEMPLATE -->
