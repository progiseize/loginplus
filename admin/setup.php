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

// Setup of the login page: live preview of the page and every setting in one form, saved at once.

$res = 0;
if (!$res && file_exists("../main.inc.php")): $res = @include '../main.inc.php'; endif;
if (!$res && file_exists("../../main.inc.php")): $res = @include '../../main.inc.php'; endif;
if (!$res && file_exists("../../../main.inc.php")): $res = @include '../../../main.inc.php'; endif;

require_once DOL_DOCUMENT_ROOT.'/core/lib/admin.lib.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/files.lib.php';

dol_include_once('/loginplus/class/loginplus.class.php');
dol_include_once('/loginplus/lib/loginplus.lib.php');

// Protection if external user
if ($user->socid > 0): accessforbidden(); endif;
if (!$user->hasRight('loginplus', 'configurer')): accessforbidden(); endif;

$langs->loadLangs(array('admin', 'loginplus@loginplus'));

$action = GETPOST('action', 'aZ09');
$sections = array('mise', 'fond', 'formulaire', 'encart', 'logo', 'avance');
$opensec = GETPOST('sec', 'aZ09');
if (!in_array($opensec, $sections, true)): $opensec = 'mise'; endif;

$loginplus_static = new LoginPlus($db);
$imagedir = $conf->medias->multidir_output[$conf->entity].'/loginplus';

$template_forgetpwd_theme = DOL_DOCUMENT_ROOT.'/theme/'.$conf->theme.'/tpl/passwordforgotten.tpl.php';

/**
 * Save an image sent by the setup form into the medias directory of the module
 *
 * @param	string	$field		Name of the file field
 * @param	string	$prefix		Prefix of the file name
 * @param	string	$constname	Constant that keeps the file name
 * @param	string	$dir		Directory of the images
 * @return	int					0 if no file, 1 if saved, -1 if error
 */
function loginplusSaveImage($field, $prefix, $constname, $dir)
{
	global $db, $conf, $langs;

	if (empty($_FILES[$field]) || empty($_FILES[$field]['size'])) {
		return 0;
	}
	$file = $_FILES[$field];
	if (!preg_match('/\.(jpe?g|png|webp)$/i', (string) $file['name'])) {
		setEventMessages($langs->trans('lpaErrorImageFormat'), null, 'errors');
		return -1;
	}
	$filename = $prefix.dol_sanitizeFileName(str_replace(' ', '_', basename((string) $file['name'])));
	if (!is_dir($dir)) {
		dol_mkdir($dir);
	}
	$result = dol_move_uploaded_file($file['tmp_name'], $dir.'/'.$filename, 1, 0, $file['error']);
	if (!is_numeric($result) || $result <= 0) {
		setEventMessages($langs->trans('lpaErrorImageUpload').(is_string($result) ? ' ('.$langs->trans($result).')' : ''), null, 'errors');
		return -1;
	}
	return dolibarr_set_const($db, $constname, $filename, 'chaine', 0, '', $conf->entity) > 0 ? 1 : -1;
}

/**
 * Remove an image of the module (file and constant)
 *
 * @param	string	$constname	Constant that keeps the file name
 * @param	string	$dir		Directory of the images
 * @return	int					1 if OK, -1 if error
 */
function loginplusRemoveImage($constname, $dir)
{
	global $db, $conf;

	if (!getDolGlobalString($constname)) {
		return 1;
	}
	$file = $dir.'/'.basename(getDolGlobalString($constname));
	if (file_exists($file)) {
		dol_delete_file($file, 0, 1);
	}
	return dolibarr_set_const($db, $constname, '', 'chaine', 0, '', $conf->entity) > 0 ? 1 : -1;
}

/*******************************************************************
* ACTIONS
********************************************************************/

// Colors of the login page: constant => default value (defaults of the module)
$colorconsts = array(
	'LOGINPLUS_BG_COLOR' => '#ececec',
	'LOGINPLUS_SHAPE_COLOR' => '#3c4664',
	'LOGINPLUS_BOX_BACKGROUND' => '#ffffff',
	'LOGINPLUS_BOX_ICONCOLOR' => '#3c4664',
	'LOGINPLUS_BOX_LABELCOLOR' => '#a8a8a8',
	'LOGINPLUS_BOX_INPUTCOLOR' => '#a8a8a8',
	'LOGINPLUS_BOX_INPUTCOLORFOCUS' => '#007b8c',
	'LOGINPLUS_BOX_INPUTBORDERCOLOR' => '#d0d0d0',
	'LOGINPLUS_BOX_INPUTBORDERCOLORFOCUS' => '#007b8c',
	'LOGINPLUS_BOX_SUBMITBACKGROUND' => '#3c4664',
	'LOGINPLUS_BOX_SUBMITBACKGROUNDHOVER' => '#007b8c',
	'LOGINPLUS_BOX_SUBMITCOLOR' => '#ffffff',
	'LOGINPLUS_BOX_LINKSCOLOR' => '#bababa',
	'LOGINPLUS_BOX_EXTERNALBACKGROUND' => '#3c4664',
	'LOGINPLUS_BOX_EXTERNALBACKGROUNDHOVER' => '#007b8c',
	'LOGINPLUS_BOX_EXTERNALCOLOR' => '#ffffff',
	'LOGINPLUS_IMAGE_COLOR' => '#3c4664',
	'LOGINPLUS_TXT_TITLECOLOR' => '#ffffff',
	'LOGINPLUS_TXT_CONTENTCOLOR' => '#bababa',
);

// Integers of the login page: constant => array(default, min, max)
$intconsts = array(
	'LOGINPLUS_ACTIVELOGINTPL' => array(0, 0, 1),
	'LOGINPLUS_BOX_WIDTH' => array(0, 0, 1),
	'LOGINPLUS_BOX_RADIUS' => array(0, 0, 200),
	'LOGINPLUS_BOX_MARGIN' => array(0, 0, 200),
	'LOGINPLUS_BG_IMAGEOPACITY' => array(100, 0, 100),
	'LOGINPLUS_SHAPE_ALT' => array(0, 0, 1),
	'LOGINPLUS_SHOW_FORMLABELS' => array(0, 0, 1),
	'LOGINPLUS_BOX_INPUTSTYLE' => array(0, 0, 1),
	'LOGINPLUS_SHOW_SECONDARYBOX' => array(0, 0, 1),
	'LOGINPLUS_SECONDARYBOX_SHADOW' => array(0, 0, 1),
	'LOGINPLUS_IMAGE_OPACITY' => array(100, 0, 100),
	'LOGINPLUS_HIDE_ALLFORM' => array(0, 0, 1),
	'LOGINPLUS_SHOW_DOLILINK' => array(0, 0, 1),
	'LOGINPLUS_TWOFACTOR_DARKTHEME' => array(0, 0, 1),
);

if ($action == 'save') {
	$error = 0;
	$db->begin();

	$values = array();
	foreach ($colorconsts as $constname => $default) {
		if (GETPOSTISSET($constname)) {
			$values[$constname] = loginplusGetPostColor($constname, $default);
		}
	}
	foreach ($intconsts as $constname => $limits) {
		if (GETPOSTISSET($constname)) {
			$values[$constname] = loginplusGetPostInt($constname, $limits[0], $limits[1], $limits[2]);
		}
	}
	if (GETPOSTISSET('LOGINPLUS_TEMPLATE')) {
		$tmp = GETPOST('LOGINPLUS_TEMPLATE', 'aZ09');
		$values['LOGINPLUS_TEMPLATE'] = array_key_exists($tmp, $loginplus_static->templates) ? $tmp : 'template_one';
	}
	if (GETPOSTISSET('LOGINPLUS_BOX_ALIGN')) {
		$tmp = GETPOST('LOGINPLUS_BOX_ALIGN', 'aZ09');
		$values['LOGINPLUS_BOX_ALIGN'] = in_array($tmp, array('left', 'center', 'right'), true) ? $tmp : 'right';
	}
	if (GETPOSTISSET('LOGINPLUS_SHAPE_PATH')) {
		$tmp = GETPOST('LOGINPLUS_SHAPE_PATH', 'alphanohtml');
		$values['LOGINPLUS_SHAPE_PATH'] = ($tmp && $loginplus_static->getShapes($tmp)) ? $tmp : 'no';
	}
	if (GETPOSTISSET('LOGINPLUS_TXT_TITLE')) {
		$values['LOGINPLUS_TXT_TITLE'] = trim(GETPOST('LOGINPLUS_TXT_TITLE', 'alphanohtml'));
	}
	// Formatted text of the side box: raw value, cleaned by the module (only the formatting of the editor is kept)
	if (GETPOSTISSET('LOGINPLUS_TXT_CONTENT')) {
		$values['LOGINPLUS_TXT_CONTENT'] = LoginPlus::cleanRichText(GETPOST('LOGINPLUS_TXT_CONTENT', 'none'));
	}

	foreach ($values as $constname => $value) {
		if (dolibarr_set_const($db, $constname, $value, 'chaine', 0, '', $conf->entity) <= 0) {
			$error++;
		}
	}

	// Images: removal first, then the new file
	$images = array(
		'bgimage' => array('const' => 'LOGINPLUS_BG_IMAGEKEY', 'prefix' => 'bg_'),
		'sideimage' => array('const' => 'LOGINPLUS_SIDEBG_IMAGEKEY', 'prefix' => 'side_'),
		'logoimage' => array('const' => 'LOGINPLUS_LOGOALT', 'prefix' => 'logo_'),
	);
	foreach ($images as $field => $image) {
		$remove = GETPOSTINT('remove_'.$field);
		if ($field == 'logoimage' && GETPOST('logomode', 'aZ09') == 'company') {
			$remove = 1;
		}
		if ($remove && loginplusRemoveImage($image['const'], $imagedir) < 0) {
			$error++;
		}
		if (!($field == 'logoimage' && GETPOST('logomode', 'aZ09') == 'company') && loginplusSaveImage($field, $image['prefix'], $image['const'], $imagedir) < 0) {
			$error++;
		}
	}

	if (!$error) {
		$db->commit();
		setEventMessages($langs->trans('lpaSaved'), null, 'mesgs');
	} else {
		$db->rollback();
		setEventMessages($langs->trans('loginplus_optionp_error'), null, 'errors');
	}

	header('Location: '.$_SERVER['PHP_SELF'].'?sec='.urlencode($opensec));
	exit;
}

// Old copy of the template into the theme (before Dolibarr 21): only by an administrator, and only a copy made by LoginPlus
if ($action == 'removeforgetpwdtpl') {
	if (!$user->admin || !file_exists($template_forgetpwd_theme) || strpos((string) file_get_contents($template_forgetpwd_theme), 'LOGINPLUS') === false) {
		setEventMessages($langs->trans('loginplus_AdminOtherRemoveTemplateError'), null, 'errors');
	} elseif (dol_delete_file($template_forgetpwd_theme, 0, 1)) {
		setEventMessages($langs->trans('loginplus_AdminOtherRemoveTemplateOk'), null, 'mesgs');
	} else {
		setEventMessages($langs->trans('loginplus_AdminOtherRemoveTemplateError'), null, 'errors');
	}
	header('Location: '.$_SERVER['PHP_SELF'].'?sec=avance');
	exit;
}

/***************************************************
* VIEW
****************************************************/

// Images
$urlimage = function ($constname) {
	return getDolGlobalString($constname) ? DOL_URL_ROOT.'/viewimage.php?modulepart=medias&file='.urlencode('loginplus/'.getDolGlobalString($constname)) : '';
};
$urlbgimage = $urlimage('LOGINPLUS_BG_IMAGEKEY');
$urlsideimage = $urlimage('LOGINPLUS_SIDEBG_IMAGEKEY');
$urllogoalt = $urlimage('LOGINPLUS_LOGOALT');
$urllogocompany = '';
if (!empty($mysoc->logo) && is_readable($conf->mycompany->dir_output.'/logos/'.$mysoc->logo)) {
	$urllogocompany = DOL_URL_ROOT.'/viewimage.php?cache=1&modulepart=mycompany&file='.urlencode('logos/'.$mysoc->logo);
} elseif (!empty($mysoc->logo_squarred_small) && is_readable($conf->mycompany->dir_output.'/logos/thumbs/'.$mysoc->logo_squarred_small)) {
	$urllogocompany = DOL_URL_ROOT.'/viewimage.php?cache=1&modulepart=mycompany&file='.urlencode('logos/thumbs/'.$mysoc->logo_squarred_small);
} elseif (is_readable(DOL_DOCUMENT_ROOT.'/theme/dolibarr_logo.svg')) {
	$urllogocompany = DOL_URL_ROOT.'/theme/dolibarr_logo.svg';
}

// Shapes (SVG content for the live preview)
$shapes = array('no' => array('type' => 'none'));
foreach ($loginplus_static->shapes as $shapekey => $shapeinfos) {
	$shapes[$shapekey] = array('type' => $shapeinfos['type']);
	if ($shapeinfos['type'] == 'svg' && is_readable(dol_buildpath('/loginplus/svg/'.$shapekey.'.svg'))) {
		$shapes[$shapekey]['svg'] = preg_replace('/<\?xml[^>]*\?>/', '', (string) file_get_contents(dol_buildpath('/loginplus/svg/'.$shapekey.'.svg')));
	}
}
$currentshape = getDolGlobalString('LOGINPLUS_SHAPE_PATH');
if (!isset($shapes[$currentshape])): $currentshape = 'no'; endif;

$istwofactor = isModEnabled('twofactorauth');
$main_authentication = isset($conf->file->main_authentication) ? $conf->file->main_authentication : '';
$hasexternal = ((getDolGlobalInt('MAIN_AUTHENTICATION_OIDC_ON') > 0 && preg_match('/openid/', $main_authentication)) || preg_match('/google/', $main_authentication));

/**
 * Color field of the setup form
 *
 * @param	string	$constname	Constant
 * @param	string	$label		Label
 * @param	string	$cssvar		CSS variable of the login page (empty if none)
 * @param	bool	$alpha		Transparency allowed
 * @param	string	$layout		'row' (label on the left) or 'field' (label above)
 * @return	string				HTML
 */
function loginplusColorField($constname, $label, $cssvar, $alpha = false, $layout = 'row')
{
	$input = '<input type="text" class="lpa-color'.($alpha ? ' alpha' : '').'" name="'.$constname.'" id="'.$constname.'" value="'.dol_escape_htmltag(getDolGlobalString($constname)).'"'.($cssvar ? ' data-var="'.$cssvar.'"' : '').' data-coloris spellcheck="false" autocomplete="off">';
	if ($layout == 'field') {
		return '<div class="lpa-field"><label for="'.$constname.'"><span>'.$label.'</span></label>'.$input.'</div>';
	}
	return '<div class="crow"><label for="'.$constname.'">'.$label.'</label>'.$input.'</div>';
}

/**
 * Color of the detail of the form: label and color, marked when it no longer follows the base colors
 *
 * @param	string	$constname	Name of the constant
 * @param	string	$label		Label
 * @param	string	$cssvar		CSS variable of the login page
 * @param	bool	$alpha		Color with transparency
 * @return	string				HTML
 */
function loginplusColorChip($constname, $label, $cssvar, $alpha = false)
{
	return '<div class="crow lpa-drow">'.substr(loginplusColorField($constname, $label, $cssvar, $alpha), strlen('<div class="crow">'));
}

/**
 * Most used color among some constants (the first one wins when there is no majority)
 *
 * @param	string[]	$constnames		Names of the constants
 * @return	string						Color
 */
function loginplusMostUsed($constnames)
{
	$count = array();
	foreach ($constnames as $constname) {
		$value = strtolower(getDolGlobalString($constname));
		if (preg_match('/^#[0-9a-f]{6}$/', $value)) {
			$count[$value] = (isset($count[$value]) ? $count[$value] : 0) + 1;
		}
	}
	if (empty($count)) {
		return '';
	}
	// Keys keep their insertion order: the first color with the max count wins
	$max = max($count);
	foreach ($count as $value => $nb) {
		if ($nb == $max) {
			return $value;
		}
	}
	return '';
}

/**
 * Image field of the setup form (current image, choose a file, remove)
 *
 * @param	string	$field		Name of the file field
 * @param	string	$url		URL of the current image
 * @param	string	$constname	Constant that keeps the file name
 * @param	string	$thumbclass	More CSS class of the thumbnail
 * @return	string				HTML
 */
function loginplusImageField($field, $url, $constname, $thumbclass = '')
{
	global $langs;

	$out = '<div class="lpa-image" data-image="'.$field.'" data-saved="'.dol_escape_htmltag($url).'">';
	$out .= '<div class="thumb '.$thumbclass.'"'.($url ? ' style="background-image: url(\''.dol_escape_htmltag($url).'\');"' : '').'>'.($url ? '' : $langs->trans('lpaNoImage')).'</div>';
	$out .= '<div>';
	$out .= '<div class="acts">';
	$out .= '<label class="lpa-btn small" for="'.$field.'">'.$langs->trans('lpaChooseImage').'</label>';
	$out .= '<button type="button" class="lpa-btn small ghost" data-remove="'.$field.'"'.($url ? '' : ' hidden').'>'.$langs->trans('lpaRemoveImage').'</button>';
	$out .= '</div>';
	$out .= '<span class="name">'.dol_escape_htmltag(getDolGlobalString($constname)).'</span>';
	$out .= '<input type="file" name="'.$field.'" id="'.$field.'" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">';
	$out .= '<input type="hidden" name="remove_'.$field.'" value="0">';
	$out .= '</div>';
	$out .= '</div>';

	return $out;
}

/**
 * Section of the inspector (accordion)
 *
 * @param	string	$key		Key of the section
 * @param	string	$icon		Icon
 * @param	string	$title		Title
 * @param	bool	$open		Opened
 * @return	string				HTML (opening tags)
 */
function loginplusSectionStart($key, $icon, $title, $open)
{
	$out = '<div class="lpa-sec'.($open ? ' open' : '').'" data-sec="'.$key.'">';
	$out .= '<button type="button" aria-expanded="'.($open ? 'true' : 'false').'" aria-controls="lpa-sec-'.$key.'">';
	$out .= loginplusIcon($icon, 'ico').'<h3>'.$title.'</h3><span class="sum" data-sum="'.$key.'"></span>'.loginplusIcon('chev', 'chev');
	$out .= '</button>';
	$out .= '<div class="lpa-sec-body" id="lpa-sec-'.$key.'">';
	return $out;
}

$array_js = array_map('loginplusAsset', array('/loginplus/js/coloris.min.js', '/loginplus/js/lpa-select.js', '/loginplus/js/lpa-rte.js', '/loginplus/js/studio.js', '/loginplus/js/studio-direct.js'));
$array_css = array_map('loginplusAsset', array('/loginplus/css/coloris.min.css', '/loginplus/css/admin.css'));

llxHeader('', $langs->transnoentities('lpaTabDesign').' - '.$langs->transnoentities('Module300316Name'), '', '', 0, 0, $array_js, $array_css, '', 'mod-loginplus lpa-page page-admin-setup');

$studioconfig = array(
	'preview' => dol_buildpath('/loginplus/admin/preview.php', 1),
	'shapes' => $shapes,
	'logoCompany' => $urllogocompany,
	'hasExternal' => $hasexternal ? 1 : 0,
	'labels' => array(
		'saved' => $langs->transnoentities('lpaAllSaved'),
		'dirtyOne' => $langs->transnoentities('lpaDirtyOne'),
		'dirtyMany' => $langs->transnoentities('lpaDirtyMany'),
		'leave' => $langs->transnoentities('lpaLeaveUnsaved'),
		'clickToEdit' => $langs->transnoentities('lpaClickToEdit'),
		'editPart' => $langs->transnoentities('lpaEditPart'),
		'eyedropper' => $langs->transnoentities('lpaEyedropper'),
		'chipAuto' => $langs->transnoentities('lpaChipAuto'),
		'chipCustom' => $langs->transnoentities('lpaChipCustom'),
		'chipNone' => $langs->transnoentities('lpaChipNone'),
		'chipOne' => $langs->transnoentities('lpaChipOne'),
		'chipMany' => $langs->transnoentities('lpaChipMany'),
		'chipCountOne' => $langs->transnoentities('lpaChipCountOne'),
		'chipCountMany' => $langs->transnoentities('lpaChipCountMany'),
		'direct' => array(
			'move' => $langs->transnoentities('lpaDirectMove'),
			'moveTip' => $langs->transnoentities('lpaDirectMoveTip'),
			'gapTip' => $langs->transnoentities('lpaDirectGapTip'),
			'radiusTip' => $langs->transnoentities('lpaDirectRadiusTip'),
			'widthTip' => $langs->transnoentities('lpaDirectWidthTip'),
			'textTip' => $langs->transnoentities('lpaDirectTextTip'),
			'dropLogo' => $langs->transnoentities('lpaDirectDropLogo'),
			'dropSide' => $langs->transnoentities('lpaDirectDropSide'),
			'dropBg' => $langs->transnoentities('lpaDirectDropBg'),
			'dropBad' => $langs->transnoentities('lpaDirectDropBad'),
			'narrow' => $langs->transnoentities('lpaBoxWidthStandard'),
			'wide' => $langs->transnoentities('lpaBoxWidthLarge'),
		),
		'noImage' => $langs->transnoentities('lpaNoImage'),
		'sec' => array(
			'fond' => $langs->transnoentities('lpaSecBackground'),
			'formulaire' => $langs->transnoentities('lpaSecForm'),
			'encart' => $langs->transnoentities('lpaSecSideBox'),
			'logo' => $langs->transnoentities('lpaSecLogo'),
		),
		'templates' => array(
			'template_one' => $langs->transnoentities('lpaTemplateOne'),
			'template_two' => $langs->transnoentities('lpaTemplateTwo'),
		),
		'align' => array(
			'left' => $langs->transnoentities('lpaAlignLeft'),
			'center' => $langs->transnoentities('lpaAlignCenter'),
			'right' => $langs->transnoentities('lpaAlignRight'),
		),
		'shown' => $langs->transnoentities('lpaShown'),
		'hidden' => $langs->transnoentities('lpaHidden'),
		'noShape' => $langs->transnoentities('lpaNoShape'),
		'labelsIcons' => $langs->transnoentities('lpaLabelsIcons'),
		'labelsFull' => $langs->transnoentities('lpaLabelsFull'),
		'logoCompany' => $langs->transnoentities('lpaLogoCompany'),
		'logoAlt' => $langs->transnoentities('lpaLogoAlt'),
	),
);
?>
<div class="lpa" id="lpa-design">
	<?php echo loginplusAdminHeader('design'); ?>

	<div class="lpa-frame">
	<form id="lpa-studio" method="post" enctype="multipart/form-data" action="<?php echo $_SERVER['PHP_SELF']; ?>" data-config="<?php echo dol_escape_htmltag(json_encode($studioconfig)); ?>">
		<input type="hidden" name="token" value="<?php echo newToken(); ?>">
		<input type="hidden" name="action" value="save">
		<input type="hidden" name="sec" id="lpa-opensec" value="<?php echo dol_escape_htmltag($opensec); ?>">

		<div class="lpa-studio-bar">
			<input type="hidden" name="LOGINPLUS_ACTIVELOGINTPL" value="0">
			<label class="lpa-inline"><span class="lpa-switch"><input type="checkbox" name="LOGINPLUS_ACTIVELOGINTPL" id="lpa-active" value="1"<?php echo getDolGlobalInt('LOGINPLUS_ACTIVELOGINTPL') ? ' checked' : ''; ?>><span></span></span> <?php echo $langs->trans('lpaUseDesign'); ?></label>
			<span class="lpa-lbl"><?php echo $langs->trans('lpaScreen'); ?></span>
			<div class="lpa-seg" id="lpa-screen" role="group" aria-label="<?php echo dol_escape_htmltag($langs->trans('lpaScreen')); ?>">
				<button type="button" data-v="login" aria-pressed="true"><?php echo $langs->trans('lpaScreenLogin'); ?></button>
				<button type="button" data-v="forgot" aria-pressed="false"><?php echo $langs->trans('lpaScreenForgot'); ?></button>
				<button type="button" data-v="totp" aria-pressed="false"><?php echo $langs->trans('lpaScreenTotp'); ?></button>
				<button type="button" data-v="error" aria-pressed="false"><?php echo $langs->trans('lpaScreenError'); ?></button>
				<button type="button" data-v="maintenance" aria-pressed="false"><?php echo $langs->trans('lpaScreenMaintenance'); ?></button>
			</div>
			<span class="lpa-grow"></span>
			<div class="lpa-seg" id="lpa-devices" role="group" aria-label="<?php echo dol_escape_htmltag($langs->trans('lpaDevice')); ?>">
				<button type="button" data-v="desktop" aria-pressed="true" title="<?php echo dol_escape_htmltag($langs->trans('lpaDeviceDesktop')); ?>"><?php echo loginplusIcon('desktop', ''); ?><span class="lpa-sr"><?php echo $langs->trans('lpaDeviceDesktop'); ?></span></button>
				<button type="button" data-v="tablet" aria-pressed="false" title="<?php echo dol_escape_htmltag($langs->trans('lpaDeviceTablet')); ?>"><?php echo loginplusIcon('tablet', ''); ?><span class="lpa-sr"><?php echo $langs->trans('lpaDeviceTablet'); ?></span></button>
				<button type="button" data-v="mobile" aria-pressed="false" title="<?php echo dol_escape_htmltag($langs->trans('lpaDeviceMobile')); ?>"><?php echo loginplusIcon('mobile', ''); ?><span class="lpa-sr"><?php echo $langs->trans('lpaDeviceMobile'); ?></span></button>
			</div>
		</div>

		<div class="lpa-studio-main" id="lpa-main">
			<div class="lpa-bench">
				<div class="lpa-stage" id="lpa-stage">
					<div class="lpa-device desktop" id="lpa-device">
						<div class="lpa-chrome"><i></i><i></i><i></i><b><?php echo dol_escape_htmltag(parse_url(DOL_MAIN_URL_ROOT, PHP_URL_HOST) ?: $_SERVER['HTTP_HOST']); ?></b></div>
						<iframe id="lpa-preview" title="<?php echo dol_escape_htmltag($langs->trans('lpaPreviewTitle')); ?>" src="<?php echo dol_buildpath('/loginplus/admin/preview.php', 1).'?screen=login'; ?>" width="1280" height="800"></iframe>
					</div>
					<div class="lpa-veil<?php echo getDolGlobalInt('LOGINPLUS_ACTIVELOGINTPL') ? '' : ' on'; ?>" id="lpa-veil"><div><b><?php echo $langs->trans('lpaDesignNotUsed'); ?></b><br><span class="lpa-hint"><?php echo $langs->trans('lpaDesignNotUsedDesc'); ?></span></div></div>
				</div>
				<div class="lpa-bench-foot">
					<span id="lpa-hovertip"><?php echo $langs->trans('lpaClickToEdit'); ?></span>
					<span><?php echo $langs->trans('lpaPreviewSize'); ?> <b id="lpa-size">1280 × 800</b></span>
				</div>
			</div>

			<aside class="lpa-inspector" aria-label="<?php echo dol_escape_htmltag($langs->trans('lpaSettings')); ?>">
				<div class="lpa-insp-scroll" id="lpa-insp">

					<?php // LAYOUT
					echo loginplusSectionStart('mise', 'layout', $langs->trans('lpaSecLayout'), $opensec == 'mise'); ?>
						<?php
						$curtpl = getDolGlobalString('LOGINPLUS_TEMPLATE', 'template_one') == 'template_two' ? 'template_two' : 'template_one';
						$curalign = getDolGlobalString('LOGINPLUS_BOX_ALIGN', 'right');
						if (!in_array($curalign, array('left', 'center', 'right'), true)): $curalign = 'right'; endif;
						// Distance from the edge: 20 to 160px for the floating box (20px at least in newloginplus.css), 0 to 160px for the fixed panel (also in studio.js)
						$minmargin = $curtpl == 'template_two' ? 0 : 20;
						?>
						<div class="lpa-layout" id="lpa-layout" data-template="<?php echo $curtpl; ?>" data-align="<?php echo $curalign; ?>">
							<div class="lpa-field"><span><?php echo $langs->trans('lpaStructure'); ?></span>
								<div class="lpa-cards">
									<label class="lpa-card"><input type="radio" name="LOGINPLUS_TEMPLATE" value="template_one"<?php echo $curtpl == 'template_one' ? ' checked' : ''; ?>><div class="mini"><i class="lpa-mini-box"></i></div><?php echo $langs->trans('lpaTemplateOne'); ?></label>
									<label class="lpa-card"><input type="radio" name="LOGINPLUS_TEMPLATE" value="template_two"<?php echo $curtpl == 'template_two' ? ' checked' : ''; ?>><div class="mini"><i class="lpa-mini-panel"></i></div><?php echo $langs->trans('lpaTemplateTwo'); ?></label>
								</div>
							</div>
							<div class="lpa-field"><span id="lpa-pos-lbl"><?php echo $langs->trans('lpaAlign'); ?></span>
								<div class="lpa-seg lpa-seg-full" role="radiogroup" aria-labelledby="lpa-pos-lbl">
									<?php foreach (array('left' => 'lpaAlignLeft', 'center' => 'lpaAlignCenter', 'right' => 'lpaAlignRight') as $alignkey => $alignlabel): ?>
										<label><input type="radio" name="LOGINPLUS_BOX_ALIGN" value="<?php echo $alignkey; ?>"<?php echo $curalign == $alignkey ? ' checked' : ''; ?>><?php echo $langs->trans($alignlabel); ?></label>
									<?php endforeach; ?>
								</div>
							</div>
							<div class="lpa-field" data-only-template="template_two"><span id="lpa-width-lbl"><?php echo $langs->trans('lpaBoxWidth'); ?></span>
								<div class="lpa-seg lpa-seg-full" role="radiogroup" aria-labelledby="lpa-width-lbl">
									<label><input type="radio" name="LOGINPLUS_BOX_WIDTH" value="0"<?php echo getDolGlobalInt('LOGINPLUS_BOX_WIDTH') ? '' : ' checked'; ?>><?php echo $langs->trans('lpaBoxWidthStandard'); ?> <small>¼</small></label>
									<label><input type="radio" name="LOGINPLUS_BOX_WIDTH" value="1"<?php echo getDolGlobalInt('LOGINPLUS_BOX_WIDTH') ? ' checked' : ''; ?>><?php echo $langs->trans('lpaBoxWidthLarge'); ?> <small>½</small></label>
								</div>
							</div>
							<label class="lpa-field" data-only-margin><span><?php echo $langs->trans('lpaMargin'); ?></span><div class="lpa-range"><input type="range" class="noborderfocus" name="LOGINPLUS_BOX_MARGIN" min="<?php echo $minmargin; ?>" max="160" step="1" value="<?php echo min(160, max($minmargin, getDolGlobalInt('LOGINPLUS_BOX_MARGIN'))); ?>" data-var="--loginplus-box-margin" data-unit="px"><output></output></div></label>
							<p class="lpa-hint"><?php echo $langs->trans('lpaMobileLayoutHint'); ?></p>
						</div>
					</div></div>

					<?php // BACKGROUND
					echo loginplusSectionStart('fond', 'fill', $langs->trans('lpaSecBackground'), $opensec == 'fond'); ?>
						<?php echo loginplusColorField('LOGINPLUS_BG_COLOR', $langs->trans('lpaColor'), '--loginplus-bg-color', false, 'field'); ?>
						<div class="lpa-field"><span><?php echo $langs->trans('lpaImage'); ?></span><?php echo loginplusImageField('bgimage', $urlbgimage, 'LOGINPLUS_BG_IMAGEKEY'); ?></div>
						<label class="lpa-field" data-only-image="bgimage"><span><?php echo $langs->trans('lpaImageOpacity'); ?></span><div class="lpa-range"><input type="range" class="noborderfocus" name="LOGINPLUS_BG_IMAGEOPACITY" min="0" max="100" step="1" value="<?php echo getDolGlobalInt('LOGINPLUS_BG_IMAGEOPACITY', 100); ?>" data-var="--loginplus-bg-imageopacity" data-scale="0.01" data-unit="%"><output></output></div></label>
						<?php
						// Shapes grouped by family; for each shape, the two orientations (LOGINPLUS_SHAPE_ALT = 0 / 1)
						$orlabels = array('right' => 'lpaAlignRight', 'left' => 'lpaAlignLeft', 'top' => 'lpaShapeTop', 'bottom' => 'lpaShapeBottom', 'narrow' => 'lpaShapeNarrow', 'wide' => 'lpaShapeWide', 'small' => 'lpaShapeSmall', 'large' => 'lpaShapeLarge', 'normal' => 'lpaShapeNormal', 'turned' => 'lpaShapeTurned');
						$shapefamilies = array(
							'split' => array('split' => array('right', 'left'), 'split_minus' => array('narrow', 'wide')),
							'diagonal' => array('diagonal_asc' => array('right', 'left'), 'diagonal_desc' => array('right', 'left')),
							'triangle' => array('corner_tl' => array('left', 'right'), 'corner_bl' => array('left', 'right'), 'semicorner_tl' => array('left', 'right'), 'semicorner_bl' => array('left', 'right')),
							'wave' => array('wave-1' => array('bottom', 'top'), 'wave-2' => array('bottom', 'top'), 'wave-3' => array('bottom', 'top')),
							'bar' => array('bar-1' => array('bottom', 'top'), 'bar-2' => array('bottom', 'top')),
							'free' => array('circle' => array('small', 'large'), 'blob' => array('normal', 'turned')),
						);
						// A shape of the class not listed above goes with the free shapes
						foreach ($shapes as $shapekey => $shapeinfos) {
							$listed = ($shapekey == 'no');
							foreach ($shapefamilies as $familyshapes) {
								$listed = $listed || isset($familyshapes[$shapekey]);
							}
							if (!$listed) {
								$shapefamilies['free'][$shapekey] = array('normal', 'turned');
							}
						}
						$curor = array('normal', 'turned');
						foreach ($shapefamilies as $familyshapes) {
							if (isset($familyshapes[$currentshape])): $curor = $familyshapes[$currentshape]; endif;
						}
						$shapetile = function ($shapekey, $shapeinfos, $or) use ($langs, $currentshape, $orlabels) {
							$label = $shapekey == 'no' ? $langs->trans('lpaNoShape') : $langs->trans('loginplus_shape_'.$shapekey);
							$out = '<label class="lpa-shp '.($shapekey == 'no' ? 'none' : dol_escape_htmltag($shapekey)).'" title="'.dol_escape_htmltag($label).'">';
							$out .= '<input type="radio" name="LOGINPLUS_SHAPE_PATH" value="'.dol_escape_htmltag($shapekey).'"'.($currentshape == $shapekey ? ' checked' : '');
							$out .= ' data-o0="'.dol_escape_htmltag($langs->trans($orlabels[$or[0]])).'" data-o1="'.dol_escape_htmltag($langs->trans($orlabels[$or[1]])).'">';
							$out .= '<span class="lpa-sr">'.$label.'</span>';
							if ($shapeinfos['type'] == 'clip'): $out .= '<i></i>'; elseif (!empty($shapeinfos['svg'])): $out .= $shapeinfos['svg']; endif;
							return $out.'</label>';
						};
						?>
						<div class="lpa-field"><span id="lpa-shape-lbl"><?php echo $langs->trans('lpaShape'); ?></span>
							<div class="lpa-shapes" role="radiogroup" aria-labelledby="lpa-shape-lbl" data-alt="<?php echo getDolGlobalInt('LOGINPLUS_SHAPE_ALT') ? 1 : 0; ?>">
								<div class="lpa-shp-group"><span class="lpa-shp-fam"><?php echo $langs->trans('lpaShapeFamilyNone'); ?></span><div class="lpa-shp-row"><?php echo $shapetile('no', $shapes['no'], array('normal', 'turned')); ?></div></div>
								<?php foreach ($shapefamilies as $family => $familyshapes):
									$tiles = '';
									foreach ($familyshapes as $shapekey => $or) {
										if (isset($shapes[$shapekey])): $tiles .= $shapetile($shapekey, $shapes[$shapekey], $or); endif;
									}
									if ($tiles === ''): continue; endif; ?>
									<div class="lpa-shp-group"><span class="lpa-shp-fam"><?php echo $langs->trans('lpaShapeFamily'.ucfirst($family)); ?></span><div class="lpa-shp-row"><?php echo $tiles; ?></div></div>
								<?php endforeach; ?>
							</div>
						</div>
						<div class="lpa-two" data-only-shape="1">
							<?php echo loginplusColorField('LOGINPLUS_SHAPE_COLOR', $langs->trans('lpaShapeColor'), '--loginplus-shape-color', true, 'field'); ?>
							<div class="lpa-field"><span id="lpa-shapeor-lbl"><?php echo $langs->trans('lpaShapeDirection'); ?></span>
								<div class="lpa-seg lpa-seg-full" role="radiogroup" aria-labelledby="lpa-shapeor-lbl">
									<label><input type="radio" name="LOGINPLUS_SHAPE_ALT" value="0"<?php echo getDolGlobalInt('LOGINPLUS_SHAPE_ALT') ? '' : ' checked'; ?>><span data-shape-or="0"><?php echo $langs->trans($orlabels[$curor[0]]); ?></span></label>
									<label><input type="radio" name="LOGINPLUS_SHAPE_ALT" value="1"<?php echo getDolGlobalInt('LOGINPLUS_SHAPE_ALT') ? ' checked' : ''; ?>><span data-shape-or="1"><?php echo $langs->trans($orlabels[$curor[1]]); ?></span></label>
								</div>
							</div>
						</div>
					</div></div>

					<?php // LOGIN FORM
					echo loginplusSectionStart('formulaire', 'form', $langs->trans('lpaSecForm'), $opensec == 'formulaire'); ?>
						<?php
						// Base colors: the main color and the text color are not saved, they are deduced from the detail (most used value)
						$basemain = loginplusMostUsed(array('LOGINPLUS_BOX_SUBMITBACKGROUND', 'LOGINPLUS_BOX_ICONCOLOR', 'LOGINPLUS_BOX_INPUTCOLORFOCUS', 'LOGINPLUS_BOX_INPUTBORDERCOLORFOCUS')) ?: $colorconsts['LOGINPLUS_BOX_SUBMITBACKGROUND'];
						$basetext = loginplusMostUsed(array('LOGINPLUS_BOX_INPUTCOLOR', 'LOGINPLUS_BOX_LABELCOLOR', 'LOGINPLUS_BOX_LINKSCOLOR')) ?: $colorconsts['LOGINPLUS_BOX_INPUTCOLOR'];
						?>
						<div class="lpa-colors lpa-bases">
							<?php echo loginplusColorField('LOGINPLUS_BOX_BACKGROUND', $langs->trans('lpaBoxBackground'), '--loginplus-box-background', true); ?>
							<div class="crow"><label for="lpa-maincolor"><?php echo $langs->trans('lpaMainColor'); ?></label><input type="text" class="lpa-color" id="lpa-maincolor" value="<?php echo dol_escape_htmltag($basemain); ?>" data-coloris spellcheck="false" autocomplete="off"></div>
							<div class="crow"><span class="lpa-crow-lbl"><label for="lpa-textcolor"><?php echo $langs->trans('lpaTextColor'); ?></label><button type="button" class="lpa-autobtn" id="lpa-textauto" aria-pressed="false" title="<?php echo dol_escape_htmltag($langs->trans('lpaTextAutoTip')); ?>"><?php echo $langs->trans('lpaTextAuto'); ?></button></span><input type="text" class="lpa-color" id="lpa-textcolor" value="<?php echo dol_escape_htmltag($basetext); ?>" data-coloris spellcheck="false" autocomplete="off"></div>
						</div>
						<p class="lpa-hint"><?php echo $langs->trans('lpaMainColorDesc'); ?></p>
						<details class="lpa-detail" id="lpa-detail">
							<summary class="lpa-detail-head"><span><?php echo $langs->trans('lpaColorDetail'); ?></span><span class="lpa-badge-auto" id="lpa-detail-auto" title="<?php echo dol_escape_htmltag($langs->trans('lpaChipNone')); ?>" hidden><?php echo $langs->trans('lpaTextAuto'); ?></span><span class="lpa-detail-count" id="lpa-detail-count"></span></summary>
							<div class="lpa-colors">
								<?php
								echo loginplusColorChip('LOGINPLUS_BOX_ICONCOLOR', $langs->trans('lpaColorIcons'), '--loginplus-box-iconcolor');
								echo loginplusColorChip('LOGINPLUS_BOX_LABELCOLOR', $langs->trans('lpaColorLabels'), '--loginplus-box-labelcolor');
								echo loginplusColorChip('LOGINPLUS_BOX_INPUTCOLOR', $langs->trans('lpaColorInput'), '--loginplus-box-inputcolor');
								echo loginplusColorChip('LOGINPLUS_BOX_INPUTCOLORFOCUS', $langs->trans('lpaColorInputFocus'), '--loginplus-box-inputcolorfocus');
								echo loginplusColorChip('LOGINPLUS_BOX_INPUTBORDERCOLOR', $langs->trans('lpaColorBorder'), '--loginplus-box-inputbordercolor', true);
								echo loginplusColorChip('LOGINPLUS_BOX_INPUTBORDERCOLORFOCUS', $langs->trans('lpaColorBorderFocus'), '--loginplus-box-inputbordercolorfocus', true);
								echo loginplusColorChip('LOGINPLUS_BOX_SUBMITBACKGROUND', $langs->trans('lpaColorButton'), '--loginplus-box-submitbackground', true);
								echo loginplusColorChip('LOGINPLUS_BOX_SUBMITBACKGROUNDHOVER', $langs->trans('lpaColorButtonHover'), '--loginplus-box-submitbackgroundhover');
								echo loginplusColorChip('LOGINPLUS_BOX_SUBMITCOLOR', $langs->trans('lpaColorButtonText'), '--loginplus-box-submitcolor');
								echo loginplusColorChip('LOGINPLUS_BOX_EXTERNALBACKGROUND', $langs->trans('lpaColorExternal'), '--loginplus-box-externalbackground', true);
								echo loginplusColorChip('LOGINPLUS_BOX_EXTERNALBACKGROUNDHOVER', $langs->trans('lpaColorExternalHover'), '--loginplus-box-externalbackgroundhover');
								echo loginplusColorChip('LOGINPLUS_BOX_EXTERNALCOLOR', $langs->trans('lpaColorExternalText'), '--loginplus-box-externalcolor');
								echo loginplusColorChip('LOGINPLUS_BOX_LINKSCOLOR', $langs->trans('lpaColorLinks'), '--loginplus-box-linkscolor');
								?>
							</div>
							<div class="lpa-detail-foot">
								<p class="lpa-chip-name" id="lpa-chip-name" aria-live="polite"></p>
								<button type="button" class="lpa-minibtn" id="lpa-recalc" title="<?php echo dol_escape_htmltag($langs->trans('lpaRecalcTip')); ?>"><?php echo $langs->trans('lpaRecalc'); ?></button>
								<div class="lpa-recalc-ask" id="lpa-recalc-ask" role="group" aria-labelledby="lpa-recalc-asktxt" hidden>
									<p id="lpa-recalc-asktxt"><?php echo $langs->trans('lpaRecalcConfirm'); ?></p>
									<div><button type="button" class="lpa-minibtn" id="lpa-recalc-no"><?php echo $langs->trans('Cancel'); ?></button><button type="button" class="lpa-minibtn lpa-minibtn-danger" id="lpa-recalc-yes"><?php echo $langs->trans('lpaRecalcDo'); ?></button></div>
								</div>
							</div>
						</details>
						<label class="lpa-field"><span><?php echo $langs->trans('lpaRadius'); ?></span><div class="lpa-range"><input type="range" class="noborderfocus" name="LOGINPLUS_BOX_RADIUS" min="0" max="48" step="1" value="<?php echo getDolGlobalInt('LOGINPLUS_BOX_RADIUS'); ?>" data-var="--loginplus-box-radius" data-unit="px"><output></output></div></label>
						<div class="lpa-field"><span id="lpa-formlabels-lbl"><?php echo $langs->trans('lpaFieldsDisplay'); ?></span>
							<div class="lpa-seg lpa-seg-full" role="radiogroup" aria-labelledby="lpa-formlabels-lbl">
								<label><input type="radio" name="LOGINPLUS_SHOW_FORMLABELS" value="0"<?php echo getDolGlobalInt('LOGINPLUS_SHOW_FORMLABELS') ? '' : ' checked'; ?>><?php echo $langs->trans('lpaLabelsIcons'); ?></label>
								<label><input type="radio" name="LOGINPLUS_SHOW_FORMLABELS" value="1"<?php echo getDolGlobalInt('LOGINPLUS_SHOW_FORMLABELS') ? ' checked' : ''; ?>><?php echo $langs->trans('lpaLabelsFull'); ?></label>
							</div>
						</div>
						<div class="lpa-field"><span id="lpa-inputstyle-lbl"><?php echo $langs->trans('lpaInputStyle'); ?></span>
							<div class="lpa-seg lpa-seg-full" role="radiogroup" aria-labelledby="lpa-inputstyle-lbl">
								<label><input type="radio" name="LOGINPLUS_BOX_INPUTSTYLE" value="0"<?php echo getDolGlobalInt('LOGINPLUS_BOX_INPUTSTYLE') ? '' : ' checked'; ?>><?php echo $langs->trans('lpaInputLine'); ?></label>
								<label><input type="radio" name="LOGINPLUS_BOX_INPUTSTYLE" value="1"<?php echo getDolGlobalInt('LOGINPLUS_BOX_INPUTSTYLE') ? ' checked' : ''; ?>><?php echo $langs->trans('lpaInputBox'); ?></label>
							</div>
						</div>
					</div></div>

					<?php // SECONDARY BOX
					echo loginplusSectionStart('encart', 'text', $langs->trans('lpaSecSideBox'), $opensec == 'encart'); ?>
						<input type="hidden" name="LOGINPLUS_SHOW_SECONDARYBOX" value="0">
						<label class="lpa-inline"><span class="lpa-switch"><input type="checkbox" name="LOGINPLUS_SHOW_SECONDARYBOX" value="1"<?php echo getDolGlobalInt('LOGINPLUS_SHOW_SECONDARYBOX') ? ' checked' : ''; ?>><span></span></span> <?php echo $langs->trans('lpaShowSideBox'); ?></label>
						<div style="display:grid;gap:14px" data-only-side="1">
							<label class="lpa-field"><span><?php echo $langs->trans('lpaSideTitle'); ?></span><input type="text" class="lpa-input" name="LOGINPLUS_TXT_TITLE" maxlength="255" value="<?php echo dol_escape_htmltag(getDolGlobalString('LOGINPLUS_TXT_TITLE')); ?>" data-text="#lpp-title"></label>
							<div class="lpa-field"><span id="lpa-sidetext-lbl"><?php echo $langs->trans('lpaSideText'); ?></span>
								<div class="lpa-rte">
									<div class="lpa-rte-bar" role="toolbar" aria-label="<?php echo dol_escape_htmltag($langs->trans('lpaRteToolbar')); ?>">
										<button type="button" data-cmd="bold" data-state aria-pressed="false" title="<?php echo dol_escape_htmltag($langs->trans('lpaRteBold')); ?>" aria-label="<?php echo dol_escape_htmltag($langs->trans('lpaRteBold')); ?>"><b>B</b></button>
										<button type="button" data-cmd="italic" data-state aria-pressed="false" title="<?php echo dol_escape_htmltag($langs->trans('lpaRteItalic')); ?>" aria-label="<?php echo dol_escape_htmltag($langs->trans('lpaRteItalic')); ?>"><i>I</i></button>
										<button type="button" data-cmd="underline" data-state aria-pressed="false" title="<?php echo dol_escape_htmltag($langs->trans('lpaRteUnderline')); ?>" aria-label="<?php echo dol_escape_htmltag($langs->trans('lpaRteUnderline')); ?>"><u>U</u></button>
										<button type="button" data-cmd="strikeThrough" data-state aria-pressed="false" title="<?php echo dol_escape_htmltag($langs->trans('lpaRteStrike')); ?>" aria-label="<?php echo dol_escape_htmltag($langs->trans('lpaRteStrike')); ?>"><s>S</s></button>
										<span class="lpa-rte-sep" aria-hidden="true"></span>
										<button type="button" data-cmd="link" title="<?php echo dol_escape_htmltag($langs->trans('lpaRteLink')); ?>" aria-label="<?php echo dol_escape_htmltag($langs->trans('lpaRteLink')); ?>"><svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10 13a5 5 0 0 0 7.5.5l3-3a5 5 0 0 0-7-7l-1.7 1.7"/><path d="M14 11a5 5 0 0 0-7.5-.5l-3 3a5 5 0 0 0 7 7l1.7-1.7"/></svg></button>
										<button type="button" data-cmd="insertUnorderedList" data-state aria-pressed="false" title="<?php echo dol_escape_htmltag($langs->trans('lpaRteBullets')); ?>" aria-label="<?php echo dol_escape_htmltag($langs->trans('lpaRteBullets')); ?>"><svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 6h11M9 12h11M9 18h11"/><circle cx="4.5" cy="6" r="1" fill="currentColor"/><circle cx="4.5" cy="12" r="1" fill="currentColor"/><circle cx="4.5" cy="18" r="1" fill="currentColor"/></svg></button>
										<button type="button" data-cmd="insertOrderedList" data-state aria-pressed="false" title="<?php echo dol_escape_htmltag($langs->trans('lpaRteNumbers')); ?>" aria-label="<?php echo dol_escape_htmltag($langs->trans('lpaRteNumbers')); ?>"><svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10 6h10M10 12h10M10 18h10"/><path d="M4 4.5h1.5V9M4 9h3M4 14.5a1.5 1.5 0 0 1 3 .2c0 1.3-3 2.3-3 3.8h3"/></svg></button>
										<span class="lpa-rte-sep" aria-hidden="true"></span>
										<button type="button" data-cmd="removeFormat" title="<?php echo dol_escape_htmltag($langs->trans('lpaRteClear')); ?>" aria-label="<?php echo dol_escape_htmltag($langs->trans('lpaRteClear')); ?>"><svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7V5h12v2M10 5l-3 14M5 19h6"/><path d="m15 14 5 5M20 14l-5 5"/></svg></button>
									</div>
									<div class="lpa-rte-link" hidden>
										<input type="text" class="lpa-input" placeholder="<?php echo dol_escape_htmltag($langs->trans('lpaRteLinkPlaceholder')); ?>" aria-label="<?php echo dol_escape_htmltag($langs->trans('lpaRteLinkAddress')); ?>" spellcheck="false" autocomplete="off">
										<button type="button" class="lpa-minibtn" data-link="apply"><?php echo $langs->trans('lpaRteLinkApply'); ?></button>
										<button type="button" class="lpa-minibtn" data-link="remove"><?php echo $langs->trans('lpaRteLinkRemove'); ?></button>
									</div>
									<div class="lpa-rte-area" contenteditable="true" role="textbox" aria-multiline="true" aria-labelledby="lpa-sidetext-lbl" spellcheck="true"></div>
									<textarea name="LOGINPLUS_TXT_CONTENT" hidden data-text="#lpp-content" data-html="1"><?php echo htmlspecialchars(LoginPlus::richTextValue(getDolGlobalString('LOGINPLUS_TXT_CONTENT')), ENT_QUOTES, 'UTF-8'); ?></textarea>
								</div>
							</div>
							<div class="lpa-two">
								<?php
								echo loginplusColorField('LOGINPLUS_TXT_TITLECOLOR', $langs->trans('lpaSideTitleColor'), '--loginplus-txt-titlecolor', true, 'field');
								echo loginplusColorField('LOGINPLUS_TXT_CONTENTCOLOR', $langs->trans('lpaSideTextColor'), '--loginplus-txt-contentcolor', true, 'field');
								?>
							</div>
							<?php echo loginplusColorField('LOGINPLUS_IMAGE_COLOR', $langs->trans('lpaSideBackground'), '--loginplus-image-color', true, 'field'); ?>
							<div class="lpa-field"><span><?php echo $langs->trans('lpaImage'); ?></span><?php echo loginplusImageField('sideimage', $urlsideimage, 'LOGINPLUS_SIDEBG_IMAGEKEY'); ?></div>
							<label class="lpa-field" data-only-image="sideimage"><span><?php echo $langs->trans('lpaImageOpacity'); ?></span><div class="lpa-range"><input type="range" class="noborderfocus" name="LOGINPLUS_IMAGE_OPACITY" min="0" max="100" step="1" value="<?php echo getDolGlobalInt('LOGINPLUS_IMAGE_OPACITY', 100); ?>" data-var="--loginplus-image-opacity" data-scale="0.01" data-unit="%"><output></output></div></label>
							<input type="hidden" name="LOGINPLUS_SECONDARYBOX_SHADOW" value="0">
							<label class="lpa-inline"><span class="lpa-switch"><input type="checkbox" name="LOGINPLUS_SECONDARYBOX_SHADOW" value="1"<?php echo getDolGlobalInt('LOGINPLUS_SECONDARYBOX_SHADOW') ? ' checked' : ''; ?>><span></span></span> <?php echo $langs->trans('lpaShadow'); ?></label>
						</div>
					</div></div>

					<?php // LOGO
					echo loginplusSectionStart('logo', 'image', $langs->trans('lpaSecLogo'), $opensec == 'logo'); ?>
						<div class="lpa-seg" role="radiogroup" aria-label="<?php echo dol_escape_htmltag($langs->trans('lpaSecLogo')); ?>">
							<label><input type="radio" name="logomode" value="company"<?php echo $urllogoalt ? '' : ' checked'; ?>><?php echo $langs->trans('lpaLogoCompany'); ?></label>
							<label><input type="radio" name="logomode" value="alt"<?php echo $urllogoalt ? ' checked' : ''; ?>><?php echo $langs->trans('lpaLogoAlt'); ?></label>
						</div>
						<div class="lpa-image" data-only-logo="company">
							<div class="thumb logo"<?php echo $urllogocompany ? ' style="background-image: url(\''.dol_escape_htmltag($urllogocompany).'\');"' : ''; ?>><?php echo $urllogocompany ? '' : $langs->trans('lpaNoImage'); ?></div>
							<p class="lpa-hint"><?php echo $langs->trans('lpaLogoCompanyDesc'); ?><?php if ($user->admin): ?> <a href="<?php echo DOL_URL_ROOT; ?>/admin/company.php"><?php echo $langs->trans('lpaLogoCompanyLink'); ?></a><?php endif; ?></p>
						</div>
						<div data-only-logo="alt"><?php echo loginplusImageField('logoimage', $urllogoalt, 'LOGINPLUS_LOGOALT', 'logo'); ?></div>
					</div></div>

					<?php // ADVANCED
					echo loginplusSectionStart('avance', 'cog', $langs->trans('lpaSecAdvanced'), $opensec == 'avance'); ?>
						<div class="lpa-adv">
							<input type="hidden" name="LOGINPLUS_HIDE_ALLFORM" value="0">
							<label class="lpa-inline"><span class="lpa-switch"><input type="checkbox" name="LOGINPLUS_HIDE_ALLFORM" value="1"<?php echo getDolGlobalInt('LOGINPLUS_HIDE_ALLFORM') ? ' checked' : ''; ?>><span></span></span> <?php echo $langs->trans('lpaHideForm'); ?></label>
							<input type="hidden" name="LOGINPLUS_SHOW_DOLILINK" value="0">
							<label class="lpa-inline"><span class="lpa-switch"><input type="checkbox" name="LOGINPLUS_SHOW_DOLILINK" value="1"<?php echo getDolGlobalInt('LOGINPLUS_SHOW_DOLILINK') ? ' checked' : ''; ?>><span></span></span> <?php echo $langs->trans('lpaShowVersion'); ?></label>
							<?php if ($istwofactor): ?>
								<input type="hidden" name="LOGINPLUS_TWOFACTOR_DARKTHEME" value="0">
								<label class="lpa-inline"><span class="lpa-switch"><input type="checkbox" name="LOGINPLUS_TWOFACTOR_DARKTHEME" value="1"<?php echo getDolGlobalInt('LOGINPLUS_TWOFACTOR_DARKTHEME') ? ' checked' : ''; ?>><span></span></span> <?php echo $langs->trans('lpaTwoFactorDark'); ?></label>
							<?php endif; ?>
						</div>
						<div class="lpa-field"><span><?php echo $langs->trans('lpaExternalButtons'); ?></span>
							<label class="lpa-inline"><span class="lpa-switch"><input type="checkbox" id="lpa-showexternal"<?php echo $hasexternal ? ' checked' : ''; ?>><span></span></span> <?php echo $langs->trans('lpaShowExternalInPreview'); ?></label>
							<p class="lpa-hint"><?php echo $langs->trans('lpaExternalColorsHint'); ?></p>
						</div>
						<?php if (file_exists($template_forgetpwd_theme)): ?>
							<div class="lpa-field"><span><?php echo $langs->trans('loginplus_AdminOtherForcePasswordForgottenTplTitle'); ?></span>
								<p class="lpa-hint"><?php echo $langs->trans('loginplus_AdminOtherUnlinkPasswordForgottenTpl', $conf->theme); ?></p>
								<?php if ($user->admin): ?>
									<div><a class="lpa-btn small" href="<?php echo $_SERVER['PHP_SELF'].'?action=removeforgetpwdtpl&token='.newToken(); ?>"><?php echo $langs->trans('loginplus_AdminOtherUnlinkPasswordForgottenTplLink'); ?></a></div>
								<?php else: ?>
									<p class="lpa-hint"><?php echo $langs->trans('loginplus_AdminOnlyAdmin'); ?></p>
								<?php endif; ?>
							</div>
						<?php endif; ?>
					</div></div>

				</div>
				<div class="lpa-save-bar">
					<span class="state" id="lpa-state" aria-live="polite"><?php echo $langs->trans('lpaAllSaved'); ?></span>
					<button type="button" class="lpa-btn ghost" id="lpa-undo" disabled title="<?php echo dol_escape_htmltag($langs->trans('lpaUndoDesc')); ?>"><?php echo $langs->trans('Cancel'); ?></button>
					<button type="submit" class="lpa-btn primary" id="lpa-save" disabled><?php echo $langs->trans('Save'); ?></button>
				</div>
			</aside>
		</div>
	</form>
	</div>
</div>
<?php
llxFooter();
$db->close();
