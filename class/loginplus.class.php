<?php
/* 
 * Copyright (C) 2024 ProgiSeize <contact@progiseize.fr>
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

class LoginPlus {

	public $templates =  array(
        'template_one' => array(
        	'position' => 1,
        	'imgurl' => '../img/template/tpl_colsimple.png',
        	'previewclass' => 'template_one',
        	'langkey' => 'loginplus_AdminStructureModel1'
        ),
        'template_two' => array(
        	'position' => 3,
        	'imgurl' => '../img/template/tpl_sidebar.png',
        	'previewclass' => 'template_two',
        	'langkey' => 'loginplus_AdminStructureModel3'
        ),
    );

	public $shapes = array(

		// SQUARES
        'split' => array('type' => 'clip','category' => 'square'),
        'split_minus' => array('type' => 'clip','category' => 'square'),

        // DIAGONALS
        'corner_tl' => array('type' => 'clip','category' => 'diagonals'),
        'corner_bl' => array('type' => 'clip','category' => 'diagonals'),

        // CORNERS
        'semicorner_tl' => array('type' => 'clip','category' => 'corners'),
        'semicorner_bl' => array('type' => 'clip','category' => 'corners'),

        // ASC - DESC
        'diagonal_asc' => array('type' => 'clip','category' => 'diagside'),
        'diagonal_desc' => array('type' => 'clip','category' => 'diagside'),

        // WAVES - NEW
        'wave-1' => array('type' => 'svg','category' => 'waves'),
        'wave-2' => array('type' => 'svg','category' => 'waves'),
        'wave-3' => array('type' => 'svg','category' => 'waves'),

        // BARS - NEW
        'bar-1' => array('type' => 'svg','category' => 'bars'),
        'bar-2' => array('type' => 'svg','category' => 'bars'),

        // BLOBS
        'blob' => array('type' => 'svg','category' => 'blobs'),
        'circle' => array('type' => 'clip','category' => 'blobs'),
	);

	public $db;

	public function __construct($db){$this->db = $db;}

	/*****************************************************************/
	// COULEUR CSS D'UNE CONSTANTE : UNIQUEMENT UNE COULEUR HEXADECIMALE
	/*****************************************************************/
	public static function cssColor($constname){
		$color = str_replace('#', '', getDolGlobalString($constname));
		if(preg_match('/^([0-9a-f]{3,4}|[0-9a-f]{6}|[0-9a-f]{8})$/i', $color)): return '#'.$color; endif;
		return 'unset';
	}

	/*****************************************************************/
	// TEXTE HTML SAISI DANS LA CONFIGURATION OU MESSAGE DE CONNEXION : SANS JAVASCRIPT
	/*****************************************************************/
	public static function printHtml($text){
		$text = str_replace('<!-- warning -->', '', (string) $text);
		if(function_exists('dolPrintHTML')): return dolPrintHTML($text); endif;
		return dol_escape_htmltag($text, 1, 1);
	}

	/*****************************************************************/
	// TEMPLATE (PREVIEW)
	/*****************************************************************/
	public function preview($templatekey,$mysoc,$mask = 0){

		global $conf, $langs;

		$preview = '<div class="doladmin-preview">';

		// BACKGROUND IMAGE
		if(!empty(getDolGlobalString('LOGINPLUS_BG_IMAGEKEY'))):
			$preview .= '<div class="preview-background" style="background-image: url(\''.DOL_URL_ROOT.'/viewimage.php?modulepart=medias&file='.urlencode('loginplus/'.getDolGlobalString('LOGINPLUS_BG_IMAGEKEY')).'\');" ></div>';
		endif;

		// BACKGROUND SHAPE
		$path_name = getDolGlobalString('LOGINPLUS_SHAPE_PATH');
		$path_shape = $this->getShapes($path_name);
		$path_css = 'preview-shape';
		$path_content = '';

		if(!empty($path_shape)):
			$path_css .= ' shape-'.$path_shape['type'].' '.$path_name;
			if(getDolGlobalInt('LOGINPLUS_SHAPE_ALT')):
				$path_css .= ' alternate';
			endif;

			if($path_shape['type'] == 'svg'):
				$shape_folder = dol_buildpath('/loginplus/svg');
				if(file_exists($shape_folder.'/'.$path_name.'.svg')):
                	$path_content .= file_get_contents($shape_folder.'/'.$path_name.'.svg');
                endif;
            endif;
		endif;

		$preview .= '<div class="'.$path_css.'">';	
			$preview .= $path_content;
		$preview .= '</div>';

		/*******************************************/
		// BOXES
		$preview_wrapperclass = 'preview-global-wrapper '.$templatekey;
		$preview_wrapperclass .= ' box-'.getDolGlobalString('LOGINPLUS_BOX_ALIGN');
		if(getDolGlobalInt('LOGINPLUS_SHOW_SECONDARYBOX')):
			$preview_wrapperclass .= ' show-secondary';
		endif;
		$preview .= '<div class="'.$preview_wrapperclass.'">';
		$preview .= '<div class="preview-wrapper '.(getDolGlobalInt('LOGINPLUS_BOX_WIDTH')?'w2':'').'">';

		// LOGO
		$urllogo = self::getLogoUrl($mysoc);

		//BOXLOGIN
		$boxlogin = '';
		if(!$mask):

			// LOGO
			if(!empty($urllogo)): $boxlogin .= '<div class="preview-logo"><img src="'.dol_escape_htmltag($urllogo).'"></div>';endif;
			
			// ICON, INPUT + LABEL
			$boxlogin .= '<form class="preview-fields '.(getDolGlobalInt('LOGINPLUS_SHOW_FORMLABELS')?'loginplus-viewlabel':'').'" method="post" action="" autocomplete="off">';
				$boxlogin .= '<input autocomplete="false" name="hidden" type="text" style="display:none;">';
				$boxlogin .= '<div class="preview-fieldrow">';
					$boxlogin .= '<label for="previewfield-a">';
						$boxlogin .= '<i class="fa fa-user"></i> ';
						$boxlogin .= '<span class="label-txt">'.$langs->trans('Login').'</span>';
					$boxlogin .= '</label>';
					$boxlogin .= '<input id="previewfield-a" type="text" name="previewlogin" value="Userlogin" autocomplete="off">';
				$boxlogin .= '</div>';
				$boxlogin .= '<div class="preview-fieldrow">';
					$boxlogin .= '<label for="previewfield-b">';
						$boxlogin .= '<i class="fa fa-key"></i> ';
						$boxlogin .= '<span class="label-txt">'.$langs->trans('Password').'</span>';
					$boxlogin .= '</label>';
					$boxlogin .= '<input id="previewfield-b" type="password" name="previewpassword" value="userpass" autocomplete="new-password">';
				$boxlogin .= '</div>';
			$boxlogin .= '</form>';

			//
			$boxlogin .= '<div class="preview-submit">'.$langs->trans('Connection').'</div>';

			//
			$boxlogin .= '<div class="preview-links"><a href="#">'.$langs->trans('PasswordForgotten').'</a></div>';
		endif;

		$boxside = '';
		if(!$mask):
			// BACKGROUND IMAGE
			if(!empty(getDolGlobalString('LOGINPLUS_SIDEBG_IMAGEKEY'))):
				$boxside .=  '<div class="preview-boximage" style="background-image: url(\''.DOL_URL_ROOT.'/viewimage.php?modulepart=medias&file='.urlencode('loginplus/'.getDolGlobalString('LOGINPLUS_SIDEBG_IMAGEKEY')).'\');" ></div>';
			endif;
			$boxside .= '<div class="preview-boxtxt">';
			$boxside .= '<div class="preview-title">'.self::printHtml(getDolGlobalString('LOGINPLUS_TXT_TITLE')).'</div>';
			$boxside .= '<div class="preview-content">'.self::printHtml(getDolGlobalString('LOGINPLUS_TXT_CONTENT')).'</div>';
			$boxside .= '</div>';
		endif;

		$previewdivclass = '';
		if($mask): $previewdivclass = 'mask'; endif;

			$preview .= '<div class="prevdiv preview-boxside '.($mask?'mask':'').'">'.$boxside.'</div>';
			$preview .= '<div class="prevdiv preview-boxlogin '.(getDolGlobalInt('LOGINPLUS_SECONDARYBOX_SHADOW')?'with-shadow':'').' '.($mask?'mask':'').'">'.$boxlogin.'</div>';

		$preview .= '</div>';
		$preview .= '</div>';

		/*******************************************/

		$preview .= '</div>';

		return $preview;
	}

	/*****************************************************************/
	// RECUPERER LA LISTE DES FORMES DISPONIBLES
	/*****************************************************************/
	public function getShapes($key = ''){

		global $langs;

		$results = array();
		if(!$key): return $this->shapes;
		elseif($key && isset($this->shapes[$key])): return $this->shapes[$key];
		else: return array(); endif;
	}

	/*****************************************************************/
	// RECUPERER LA LISTE DES FORMES DISPONIBLES PAR CATEGORIE
	/*****************************************************************/
	public function getShapesBy($by = 'category'){

		global $langs;

		$results = array();

		if(!empty($this->shapes)):
			foreach($this->shapes as $keyshape => $shapeinfos):
                if(!isset($results[$shapeinfos[$by]])):
                    $results[$shapeinfos[$by]] = array();
                endif;
                $results[$shapeinfos[$by]][$keyshape] = $shapeinfos;
            endforeach;
        endif; 
        return $results;
	}

	/*****************************************************************/
	// URL DU LOGO DE LA PAGE DE CONNEXION
	/*****************************************************************/
	public static function getLogoUrl($mysoc){

		global $conf;

		if(getDolGlobalString('LOGINPLUS_LOGOALT')):
			return DOL_URL_ROOT.'/viewimage.php?modulepart=medias&file='.urlencode('loginplus/'.getDolGlobalString('LOGINPLUS_LOGOALT'));
		endif;
		if (!empty($mysoc->logo) && is_readable($conf->mycompany->dir_output.'/logos/'.$mysoc->logo)):
			return DOL_URL_ROOT.'/viewimage.php?cache=1&modulepart=mycompany&file='.urlencode('logos/'.$mysoc->logo);
		endif;
		if (!empty($mysoc->logo_squarred_small) && is_readable($conf->mycompany->dir_output.'/logos/thumbs/'.$mysoc->logo_squarred_small)):
			return DOL_URL_ROOT.'/viewimage.php?cache=1&modulepart=mycompany&file='.urlencode('logos/thumbs/'.$mysoc->logo_squarred_small);
		endif;
		if (is_readable(DOL_DOCUMENT_ROOT.'/theme/dolibarr_logo.svg')):
			return DOL_URL_ROOT.'/theme/dolibarr_logo.svg';
		endif;
		return '';
	}

	/*****************************************************************/
	// VARIABLES CSS DES PAGES DE CONNEXION
	/*****************************************************************/
	public static function getCssVariables(){

		$colors = array(
			'bg-color' => 'LOGINPLUS_BG_COLOR',
			'shape-color' => 'LOGINPLUS_SHAPE_COLOR',
			'box-background' => 'LOGINPLUS_BOX_BACKGROUND',
			'box-iconcolor' => 'LOGINPLUS_BOX_ICONCOLOR',
			'box-labelcolor' => 'LOGINPLUS_BOX_LABELCOLOR',
			'box-inputcolor' => 'LOGINPLUS_BOX_INPUTCOLOR',
			'box-inputcolorfocus' => 'LOGINPLUS_BOX_INPUTCOLORFOCUS',
			'box-submitbackground' => 'LOGINPLUS_BOX_SUBMITBACKGROUND',
			'box-submitcolor' => 'LOGINPLUS_BOX_SUBMITCOLOR',
			'box-submitbackgroundhover' => 'LOGINPLUS_BOX_SUBMITBACKGROUNDHOVER',
			'box-inputbackground' => 'LOGINPLUS_BOX_INPUTBACKGROUND',
			'box-inputbordercolor' => 'LOGINPLUS_BOX_INPUTBORDERCOLOR',
			'box-inputbordercolorfocus' => 'LOGINPLUS_BOX_INPUTBORDERCOLORFOCUS',
			'box-linkscolor' => 'LOGINPLUS_BOX_LINKSCOLOR',
			'image-color' => 'LOGINPLUS_IMAGE_COLOR',
			'txt-titlecolor' => 'LOGINPLUS_TXT_TITLECOLOR',
			'txt-contentcolor' => 'LOGINPLUS_TXT_CONTENTCOLOR',
			'box-externalbackground' => 'LOGINPLUS_BOX_EXTERNALBACKGROUND',
			'box-externalcolor' => 'LOGINPLUS_BOX_EXTERNALCOLOR',
			'box-externalbackgroundhover' => 'LOGINPLUS_BOX_EXTERNALBACKGROUNDHOVER',
		);

		$out = '<style>'."\n".':root {'."\n";
		foreach($colors as $var => $constname):
			$out .= "\t".'--loginplus-'.$var.': '.self::cssColor($constname).';'."\n";
		endforeach;
		$out .= "\t".'--loginplus-bg-imageopacity: '.(getDolGlobalInt('LOGINPLUS_BG_IMAGEOPACITY', 100) / 100).';'."\n";
		$out .= "\t".'--loginplus-image-opacity: '.(getDolGlobalInt('LOGINPLUS_IMAGE_OPACITY', 100) / 100).';'."\n";
		$out .= "\t".'--loginplus-box-radius: '.getDolGlobalInt('LOGINPLUS_BOX_RADIUS').'px;'."\n";
		$out .= "\t".'--loginplus-box-margin: '.getDolGlobalInt('LOGINPLUS_BOX_MARGIN').'px;'."\n";
		$out .= "\t".'--loginplus-box-inputborder: '.getDolGlobalInt('LOGINPLUS_BOX_INPUTBORDER').'px;'."\n";
		$out .= '}'."\n".'</style>'."\n";

		return $out;
	}

	/*****************************************************************/
	// CLASSES CSS DU BODY DES PAGES DE CONNEXION
	/*****************************************************************/
	public static function getBodyClass(){

		$bodyclass = getDolGlobalString('LOGINPLUS_TEMPLATE', 'template_one');
		$bodyclass .= ' loginbox-align-'.getDolGlobalString('LOGINPLUS_BOX_ALIGN', 'right');
		if(getDolGlobalInt('LOGINPLUS_SHOW_SECONDARYBOX')): $bodyclass .= ' show-secondary'; endif;

		return dol_escape_htmltag($bodyclass);
	}

	/*****************************************************************/
	// ARRIERE-PLAN DES PAGES DE CONNEXION (IMAGE + FORME)
	/*****************************************************************/
	public function getBackgroundHtml(){

		$out = '';

		// BACKGROUND IMAGE
		if(getDolGlobalString('LOGINPLUS_BG_IMAGEKEY')):
			$out .= '<div class="loginplus-background" style="background-image: url(\''.DOL_URL_ROOT.'/viewimage.php?modulepart=medias&file='.urlencode('loginplus/'.getDolGlobalString('LOGINPLUS_BG_IMAGEKEY')).'\');"></div>'."\n";
		endif;

		// BACKGROUND SHAPE
		$path_name = getDolGlobalString('LOGINPLUS_SHAPE_PATH');
		$path_shape = $this->getShapes($path_name);
		if(!empty($path_shape)):
			$out .= '<div class="loginplus-shape shape-'.$path_shape['type'].' '.$path_name.(getDolGlobalInt('LOGINPLUS_SHAPE_ALT') ? ' alternate' : '').'">';
			if($path_shape['type'] == 'svg'):
				$svgfile = dol_buildpath('/loginplus/svg/'.$path_name.'.svg');
				if(is_readable($svgfile)): $out .= file_get_contents($svgfile); endif;
			endif;
			$out .= '</div>'."\n";
		endif;

		return $out;
	}

	/*****************************************************************/
	// BOITE SECONDAIRE (IMAGE / TEXTE)
	/*****************************************************************/
	public static function getSecondaryBoxHtml(){

		if(!getDolGlobalInt('LOGINPLUS_SHOW_SECONDARYBOX')): return ''; endif;

		$out = '<div class="loginplus-box loginplus-boxside">';
		if(getDolGlobalString('LOGINPLUS_SIDEBG_IMAGEKEY')):
			$out .= '<div class="loginplus-boximage" style="background-image: url(\''.DOL_URL_ROOT.'/viewimage.php?modulepart=medias&file='.urlencode('loginplus/'.getDolGlobalString('LOGINPLUS_SIDEBG_IMAGEKEY')).'\');"></div>';
		endif;
		$out .= '<div class="loginplus-boxtxt">';
		$out .= '<div class="loginplus-title">'.self::printHtml(getDolGlobalString('LOGINPLUS_TXT_TITLE')).'</div>';
		$out .= '<div class="loginplus-content">'.self::printHtml(getDolGlobalString('LOGINPLUS_TXT_CONTENT')).'</div>';
		$out .= '</div>';
		$out .= '</div>'."\n";

		return $out;
	}

	/*****************************************************************/
	// MESSAGE (ERREUR OU AVERTISSEMENT) DES PAGES DE CONNEXION
	/*****************************************************************/
	public static function getMessageHtml($message){

		if(empty($message)): return ''; endif;

		$iswarning = (strpos($message, '<!-- warning -->') !== false || preg_match('/<div class="warning/', $message));
		$message = preg_replace('/<div class="[^"]*">/', '', $message);
		$message = str_replace('</div>', '', $message);

		return '<div class="'.($iswarning ? 'loginplus-warning-msg' : 'loginplus-error-msg').'" role="alert">'.self::printHtml($message).'</div>'."\n";
	}

	/*****************************************************************/
	// LIEN VERS UNE PAGE DE CONNEXION EN GARDANT LES OPTIONS D'AFFICHAGE
	/*****************************************************************/
	public static function getMoreParam(){

		global $conf;

		$moreparam = '';
		foreach(array('dol_hide_topmenu', 'dol_hide_leftmenu', 'dol_no_mouse_hover', 'dol_use_jmobile') as $param):
			if(!empty($conf->$param)): $moreparam .= ($moreparam ? '&' : '?').$param.'='.((int) $conf->$param); endif;
		endforeach;

		return $moreparam;
	}

	/*****************************************************************/
	// URL D'UN FICHIER JS DU COEUR (VERSION MASQUEE SI MAIN_HIDE_VERSION)
	/*****************************************************************/
	public static function getJsUrl($path){

		global $conf;

		if(empty($conf->dol_use_jmobile)): return $path; endif;
		$version = function_exists('getDolVersionForUrl') ? getDolVersionForUrl() : DOL_VERSION;
		return $path.'?version='.urlencode($version);
	}

	/*****************************************************************/
	// CAPTCHA DES PAGES DE CONNEXION
	// Captcha standard de Dolibarr : rendu au design du module. Autres captchas (modules) : code du fournisseur.
	/*****************************************************************/
	public static function getCaptchaHtml($captcha, $php_self){

		global $db, $conf, $langs, $user;

		if($captcha === true || is_numeric($captcha) || $captcha == 'standard'):
			$out = '<label for="securitycode"><i class="fa fa-unlock"></i>'.(getDolGlobalInt('LOGINPLUS_SHOW_FORMLABELS') ? ' '.$langs->trans("SecurityCode") : '').'</label>';
			$out .= '<div class="loginplus-captcha">';
			$out .= '<input id="securitycode" placeholder="'.dol_escape_htmltag($langs->trans("SecurityCode")).'" type="text" maxlength="5" name="code" tabindex="3" autocomplete="off" />';
			$out .= '<img class="inline-block valignmiddle" src="'.DOL_URL_ROOT.'/core/antispamimage.php" border="0" width="80" height="32" id="img_securitycode" alt="" />';
			$out .= '<a class="inline-block valignmiddle captcha-link" href="'.$php_self.'" tabindex="4" data-role="button">'.img_picto($langs->trans("Refresh"), 'refresh', 'id="captcha_refresh_img"').'</a>';
			$out .= '</div>';
			return $out;
		endif;

		// List of directories where we can find captcha handlers
		$dirModCaptcha = array_merge(array('main' => '/core/modules/security/captcha/'), (isset($conf->modules_parts['captcha']) && is_array($conf->modules_parts['captcha'])) ? $conf->modules_parts['captcha'] : array());
		$fullpathclassfile = '';
		foreach($dirModCaptcha as $dir):
			$fullpathclassfile = dol_buildpath($dir.'modCaptcha'.ucfirst($captcha).'.class.php', 0, 2);
			if($fullpathclassfile): break; endif;
		endforeach;

		if(!$fullpathclassfile): return 'Error, the captcha handler '.dol_escape_htmltag($captcha).' has no class file found modCaptcha'.dol_escape_htmltag(ucfirst($captcha)); endif;

		include_once $fullpathclassfile;
		$classname = 'modCaptcha'.ucfirst($captcha);
		if(!class_exists($classname)): return 'Error, the captcha handler class '.dol_escape_htmltag($classname).' was not found after the include'; endif;

		$captchaobj = new $classname($db, $conf, $langs, $user);
		if(!method_exists($captchaobj, 'getCaptchaCodeForForm')): return 'Error, the captcha handler '.dol_escape_htmltag($classname).' does not have any method getCaptchaCodeForForm()'; endif;

		return '<div class="loginplus-captcha-handler">'.$captchaobj->getCaptchaCodeForForm($php_self).'</div>';
	}

}
