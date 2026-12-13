<?php
/* Copyright (C) 2009-2010 Regis Houssin <regis.houssin@inodbox.com>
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

// "Password forgotten" page of LoginPlus. Variables are defined by user/passwordforgotten.php:
// $title, $username, $captcha, $message, $mode, $disabled, $action, $dol_url_root, $focus_element, $morelogincontent, ...
// Since Dolibarr 21, this template of the module is used directly (no more copy into the theme).

if (!defined('NOBROWSERNOTIF')) {
	define('NOBROWSERNOTIF', 1);
}

// Protection to avoid direct call of template
if (empty($conf) || !is_object($conf)) {
	print "Error, template page can't be called as URL";
	exit;
}

// The page of Dolibarr is used when the design is disabled
if (!getDolGlobalInt('LOGINPLUS_ACTIVELOGINTPL')):
	include DOL_DOCUMENT_ROOT.'/core/tpl/passwordforgotten.tpl.php';
	return;
endif;

require_once DOL_DOCUMENT_ROOT.'/core/lib/functions2.lib.php';
dol_include_once('/loginplus/class/loginplus.class.php');

$langs->loadLangs(array('loginplus@loginplus', 'users'));
$loginplus_static = new LoginPlus($db);

header('Cache-Control: Public, must-revalidate');

foreach (array('dol_hide_topmenu', 'dol_hide_leftmenu', 'dol_optimize_smallscreen', 'dol_no_mouse_hover', 'dol_use_jmobile') as $tmpparam):
	if (GETPOST($tmpparam)): $conf->$tmpparam = 1; endif;
endforeach;

// If we force to use jmobile, then we reenable javascript
if (!empty($conf->dol_use_jmobile)): $conf->use_javascript_ajax = 1; endif;

$php_self = dol_escape_htmltag($_SERVER['PHP_SELF']);
$php_self .= dol_escape_htmltag($_SERVER["QUERY_STRING"]) ? '?'.dol_escape_htmltag($_SERVER["QUERY_STRING"]) : '';
$php_self = str_replace('action=validatenewpassword', '', $php_self);

$titleofpage = $langs->trans('SendNewPassword');

$disablenofollow = 1;
if (!preg_match('/'.constant('DOL_APPLICATION_TITLE').'/', $title)): $disablenofollow = 0; endif;
if (getDolGlobalString('MAIN_OPTIMIZEFORTEXTBROWSER')): $disablenofollow = 0; endif;

$arrayofjs = array();
$arrayofcss = array('/loginplus/css/newloginplus.css?v='.((int) @filemtime(dol_buildpath('/loginplus/css/newloginplus.css', 0))));

top_htmlhead('', $titleofpage, 0, 0, $arrayofjs, $arrayofcss, 1, $disablenofollow);

$showlabels = getDolGlobalInt('LOGINPLUS_SHOW_FORMLABELS');
$username = isset($username) ? $username : '';

// Logo
$urllogo = LoginPlus::getLogoUrl($mysoc);

print LoginPlus::getCssVariables();
?>
<!-- BEGIN PHP CUSTOM TEMPLATE LOGINPLUS PASSWORDFORGOTTEN.TPL.PHP -->
<body id="loginplus" class="<?php echo LoginPlus::getBodyClass(); ?>">

<?php if (getDolGlobalInt('LOGINPLUS_SHOW_DOLILINK')): ?>
	<div class="loginplus-doliversion"><?php echo dol_escape_htmltag($title); ?></div>
<?php endif; ?>

<?php echo $loginplus_static->getBackgroundHtml(); ?>

<div class="loginplus-global-wrapper <?php echo 'box-'.dol_escape_htmltag(getDolGlobalString('LOGINPLUS_BOX_ALIGN', 'right')); ?>">
	<div class="loginplus-wrapper <?php echo getDolGlobalInt('LOGINPLUS_BOX_WIDTH') ? 'w2' : ''; ?>">

		<?php echo LoginPlus::getSecondaryBoxHtml(); ?>

		<div class="loginplus-box loginplus-boxlogin <?php echo getDolGlobalInt('LOGINPLUS_SECONDARYBOX_SHADOW') ? 'with-shadow' : ''; ?>">

			<?php if (!empty($urllogo)): ?>
				<div class="loginplus-boxlogin-logo"><img alt="" src="<?php echo dol_escape_htmltag($urllogo); ?>" id="img_logo"></div>
			<?php endif; ?>

			<form id="login" name="login" method="post" action="<?php echo $php_self; ?>">
				<input type="hidden" name="token" value="<?php echo newToken(); ?>">
				<input type="hidden" name="action" value="buildnewpassword">

				<div id="login_line1" class="loginplus-fields <?php echo $disabled ? 'compact-mode ' : ''; echo $showlabels ? 'loginplus-viewlabel' : ''; ?>">
					<div id="login_right">
						<div class="loginplus-fieldrow tagtable">
							<label for="username">
								<i class="fa fa-user"></i>
								<?php echo $showlabels ? ' '.$langs->trans("Login") : ''; ?>
							</label>
							<input type="text" id="username" name="username" maxlength="255" placeholder="<?php echo dol_escape_htmltag($langs->trans("Login")); ?>" value="<?php echo dol_escape_htmltag($username); ?>" tabindex="1" autofocus="autofocus" autocapitalize="off" autocomplete="username" spellcheck="false" <?php echo $disabled ? 'disabled' : ''; ?> />
						</div>

						<?php // CAPTCHA
						if (!empty($captcha)):
							$php_self = preg_replace('/[&\?]time=(\d+)/', '', $php_self); // Remove param time
							$php_self .= (preg_match('/\?/', $php_self) ? '&' : '?').'time='.dol_print_date(dol_now(), 'dayhourlog');

							echo '<div class="loginplus-fieldrow row-captcha tagtable">';
							echo LoginPlus::getCaptchaHtml($captcha, $php_self);
							echo '</div>';
						endif; ?>

						<?php // OPTIONS ADDED BY HOOKS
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

				<div id="login_line2" class="loginplus-submit">
					<div class="field-row align-center">
						<input type="submit" id="button_password" name="button_password" value="<?php echo dol_escape_htmltag($langs->trans('SendNewPassword')); ?>" tabindex="4" <?php echo $disabled ? 'disabled' : ''; ?> />
					</div>
				</div>
			</form>

			<?php if ($mode == 'dolibarr' || !$disabled): ?>
				<?php if ($action != 'validatenewpassword' && empty($message)): ?>
					<div class="loginplus-info-msg"><?php echo $langs->trans('SendNewPasswordDesc'); ?></div>
				<?php endif; ?>
			<?php else: ?>
				<div class="loginplus-warning-msg"><?php echo $langs->trans('AuthenticationDoesNotAllowSendNewPassword', $mode); ?></div>
			<?php endif; ?>

			<?php echo LoginPlus::getMessageHtml($message); ?>

			<div class="loginplus-helplinks">
				<a class="alogin" href="<?php echo dol_escape_htmltag($dol_url_root.'/index.php'.LoginPlus::getMoreParam()); ?>"><?php echo $langs->trans('BackToLoginPage'); ?></a>
			</div>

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
	$hookmanager->executeHooks('getPasswordForgottenPageExtraContent', $parameters, $dummyobject, $action);
	print $hookmanager->resPrint;
endif;
?>
</body>
</html>
<!-- END PHP TEMPLATE -->
