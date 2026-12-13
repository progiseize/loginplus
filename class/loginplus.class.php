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
        	'langkey' => 'loginplus_AdminStructureModel1'
        ),
        'template_two' => array(
        	'position' => 3,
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
	// TEXTE MIS EN FORME (texte de l'encart)
	/*****************************************************************/

	/**
	 * Clean a formatted text: only bold, italic, underline, strike, links (http, https, mailto), paragraphs, lists and line breaks.
	 * Same result as lpaRte.clean() in js/lpa-rte.js, so the admin page does not see a change after saving.
	 *
	 * @param	string	$html		Formatted text (HTML)
	 * @param	bool	$newtab		Links open in a new tab (output on the login page)
	 * @return	string				Clean HTML
	 */
	public static function cleanRichText($html, $newtab = false){
		$html = trim((string) $html);
		if($html === ''): return ''; endif;
		if(!class_exists('DOMDocument')): return nl2br(htmlspecialchars(strip_tags($html), ENT_QUOTES, 'UTF-8'), false); endif;

		$doc = new DOMDocument();
		$previous = libxml_use_internal_errors(true);
		$doc->loadHTML('<?xml encoding="UTF-8"><div>'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET);
		libxml_clear_errors();
		libxml_use_internal_errors($previous);
		$root = $doc->getElementsByTagName('div')->item(0);
		if(!$root): return ''; endif;
		$out = trim(self::richTextNode($root, $newtab));
		// Nothing written (an empty paragraph left by the browser)
		return trim(strip_tags($out)) === '' ? '' : $out;
	}

	/**
	 * Clean HTML of the children of a node (see cleanRichText)
	 *
	 * @param	DOMNode	$node		Node
	 * @param	bool	$newtab		Links open in a new tab
	 * @return	string				Clean HTML
	 */
	private static function richTextNode($node, $newtab){
		$tags = array('b' => 'b', 'strong' => 'b', 'i' => 'i', 'em' => 'i', 'u' => 'u', 's' => 's', 'strike' => 's', 'del' => 's', 'p' => 'p', 'div' => 'p', 'ul' => 'ul', 'ol' => 'ol', 'li' => 'li', 'br' => 'br', 'a' => 'a');
		$dropped = array('script', 'style', 'iframe', 'object', 'embed', 'template', 'head', 'title', 'svg', 'math', 'noscript', 'textarea', 'select');
		$out = '';
		foreach($node->childNodes as $child){
			if($child->nodeType === XML_TEXT_NODE || $child->nodeType === XML_CDATA_SECTION_NODE){
				$out .= htmlspecialchars($child->nodeValue, ENT_QUOTES, 'UTF-8');
				continue;
			}
			if($child->nodeType !== XML_ELEMENT_NODE): continue; endif;
			$tag = strtolower($child->nodeName);
			if(in_array($tag, $dropped)): continue; endif;
			if(!isset($tags[$tag])): $out .= self::richTextNode($child, $newtab); continue; endif;
			$tag = $tags[$tag];
			if($tag == 'br'): $out .= '<br>'; continue; endif;
			$inner = self::richTextNode($child, $newtab);
			if($tag == 'a'){
				$href = trim($child->getAttribute('href'));
				if(!preg_match('#^(https?://|mailto:)[^\s"<>]+$#i', $href)): $out .= $inner; continue; endif;
				$out .= '<a href="'.htmlspecialchars($href, ENT_QUOTES, 'UTF-8').'"'.($newtab ? ' target="_blank" rel="noopener noreferrer"' : '').'>'.$inner.'</a>';
				continue;
			}
			$out .= '<'.$tag.'>'.$inner.'</'.$tag.'>';
		}
		return $out;
	}

	/**
	 * Formatted text from a saved value: a text saved before 3.2.0 (no HTML) keeps its line breaks
	 *
	 * @param	string	$value		Saved value
	 * @param	bool	$newtab		Links open in a new tab
	 * @return	string				Clean HTML
	 */
	public static function richTextValue($value, $newtab = false){
		$value = (string) $value;
		if($value !== strip_tags($value)): return self::cleanRichText($value, $newtab); endif;
		return str_replace(array("\r\n", "\r", "\n"), '<br>', htmlspecialchars(trim($value), ENT_QUOTES, 'UTF-8'));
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
		// Fields with all their borders (instead of a line under the field)
		if(getDolGlobalInt('LOGINPLUS_BOX_INPUTSTYLE')): $bodyclass .= ' lp-inputbox'; endif;
		// Fixed panel stuck to the edges of the screen (no margin): no rounded corner on the stuck side
		if(getDolGlobalString('LOGINPLUS_TEMPLATE') == 'template_two' && getDolGlobalInt('LOGINPLUS_BOX_MARGIN') == 0): $bodyclass .= ' lp-edge'; endif;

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
		$out .= '<div class="loginplus-content">'.self::richTextValue(getDolGlobalString('LOGINPLUS_TXT_CONTENT'), true).'</div>';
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
