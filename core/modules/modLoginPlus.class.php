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

/**
 *  \defgroup   loginplus     Module LoginPlus
 *  \file       loginplus/core/modules/modLoginPlus.class.php
 *  \ingroup    loginplus
 *  \brief      Description and activation file for module LoginPlus
 */
include_once DOL_DOCUMENT_ROOT.'/core/modules/DolibarrModules.class.php';


/**
 *  Description and activation class for module LoginPlus
 */
class modLoginPlus extends DolibarrModules
{
	/**
	 * Constructor. Define names, constants, directories, boxes, permissions
	 *
	 * @param DoliDB $db Database handler
	 */
	public function __construct($db)
	{
		$this->db = $db;

		$this->numero = 300316;
		$this->rights_class = 'loginplus';

		$this->family = "Progiseize";
		$this->module_position = '016';

		$this->name = preg_replace('/^mod/i', '', get_class($this));
		// Used if the translation keys Module300316Desc and Module300316DescLong are not found
		$this->description = "Customization of the login page, maintenance mode and welcome messages.";
		$this->descriptionlong = "Module300316DescLong";
		$this->editor_name = 'Progiseize';
		$this->editor_url = 'https://progiseize.fr';

		$this->version = '3.2.0';

		$this->const_name = 'MAIN_MODULE_'.strtoupper($this->name);
		$this->picto = 'fa-user-lock_fas_#6c6aa8';

		$this->module_parts = array(
			'triggers' => 0,
			'login' => 0,
			'substitutions' => 0,
			'menus' => 0,
			'theme' => 0,
			'tpl' => 1,				// Templates core/tpl/login.tpl.php and core/tpl/passwordforgotten.tpl.php
			'barcode' => 0,
			'models' => 0,
			'css' => array(),
			'js' => array(),
			'hooks' => array('login', 'index', 'main'),	// login, index: welcome messages - main: maintenance mode
			'dir' => array(),
			'workflow' => array(),
		);

		$this->dirs = array();

		$this->config_page_url = array("setup.php@loginplus");

		// Dependencies
		$this->hidden = false;
		$this->depends = array();
		$this->requiredby = array();
		$this->conflictwith = array();
		$this->phpmin = array(7, 1);
		$this->need_dolibarr_version = array(21, 0);	// Templates of modules for the page "Password forgotten" since Dolibarr 21
		$this->langfiles = array("loginplus@loginplus");

		// Constants: name, type, value, description, visible
		$this->const = array(
			0 => array('LOGINPLUS_ACTIVELOGINTPL', 'chaine', '0', '', 1),
			1 => array('LOGINPLUS_TEMPLATE', 'chaine', 'template_one', '', 1),
			2 => array('LOGINPLUS_BG_COLOR', 'chaine', '#ececec', '', 1),
			3 => array('LOGINPLUS_BG_IMAGEKEY', 'chaine', '', '', 1),
			4 => array('LOGINPLUS_BG_IMAGEOPACITY', 'chaine', '100', '', 1),
			5 => array('LOGINPLUS_SHAPE_PATH', 'chaine', 'wave-1', '', 1),
			6 => array('LOGINPLUS_SHAPE_COLOR', 'chaine', '#3c4664', '', 1),
			7 => array('LOGINPLUS_BOX_BACKGROUND', 'chaine', '#ffffff', '', 1),
			8 => array('LOGINPLUS_BOX_RADIUS', 'chaine', '16', '', 1),
			9 => array('LOGINPLUS_BOX_MARGIN', 'chaine', '16', '', 1),
			10 => array('LOGINPLUS_BOX_ALIGN', 'chaine', 'right', '', 1),
			11 => array('LOGINPLUS_SHOW_FORMLABELS', 'chaine', '0', '', 1),
			12 => array('LOGINPLUS_BOX_ICONCOLOR', 'chaine', '#3c4664', '', 1),
			13 => array('LOGINPLUS_BOX_LABELCOLOR', 'chaine', '#a8a8a8', '', 1),
			14 => array('LOGINPLUS_BOX_INPUTCOLOR', 'chaine', '#a8a8a8', '', 1),
			15 => array('LOGINPLUS_BOX_INPUTCOLORFOCUS', 'chaine', '#007b8c', '', 1),
			16 => array('LOGINPLUS_BOX_INPUTBORDERCOLOR', 'chaine', '#d0d0d0', '', 1),
			17 => array('LOGINPLUS_BOX_INPUTBORDERCOLORFOCUS', 'chaine', '#007b8c', '', 1),
			18 => array('LOGINPLUS_BOX_SUBMITBACKGROUND', 'chaine', '#3c4664', '', 1),
			19 => array('LOGINPLUS_BOX_SUBMITBACKGROUNDHOVER', 'chaine', '#007b8c', '', 1),
			20 => array('LOGINPLUS_BOX_SUBMITCOLOR', 'chaine', '#ffffff', '', 1),
			21 => array('LOGINPLUS_BOX_LINKSCOLOR', 'chaine', '#bababa', '', 1),
			22 => array('LOGINPLUS_IMAGE_KEY', 'chaine', '', '', 1),
			23 => array('LOGINPLUS_IMAGE_COLOR', 'chaine', '#3c4664', '', 1),
			24 => array('LOGINPLUS_IMAGE_OPACITY', 'chaine', '100', '', 1),
			25 => array('LOGINPLUS_TXT_TITLE', 'chaine', '', '', 1),
			26 => array('LOGINPLUS_TXT_TITLECOLOR', 'chaine', '#ffffff', '', 1),
			27 => array('LOGINPLUS_TXT_CONTENT', 'chaine', '', '', 1),
			28 => array('LOGINPLUS_TXT_CONTENTCOLOR', 'chaine', '#bababa', '', 1),
			29 => array('LOGINPLUS_BOX_EXTERNALBACKGROUND', 'chaine', '#3c4664', '', 1),
			30 => array('LOGINPLUS_BOX_EXTERNALBACKGROUNDHOVER', 'chaine', '#007b8c', '', 1),
			31 => array('LOGINPLUS_BOX_EXTERNALCOLOR', 'chaine', '#ffffff', '', 1),
			32 => array('LOGINPLUS_SHOW_SECONDARYBOX', 'chaine', '0', '', 1),
		);

		$this->tabs = array();
		$this->dictionaries = array();
		$this->boxes = array();
		$this->cronjobs = array();

		// Permissions (labels: translation keys Permission3003161, Permission3003162, Permission3003163)
		$this->rights = array();
		$r = 0;

		$r++;
		$this->rights[$r][0] = $this->numero.$r;
		$this->rights[$r][1] = 'Customize the login page';
		$this->rights[$r][3] = 0;
		$this->rights[$r][4] = 'configurer';

		$r++;
		$this->rights[$r][0] = $this->numero.$r;
		$this->rights[$r][1] = 'Manage the welcome messages';
		$this->rights[$r][3] = 0;
		$this->rights[$r][4] = 'gerer_messages';

		$r++;
		$this->rights[$r][0] = $this->numero.$r;
		$this->rights[$r][1] = 'Enable the maintenance mode';
		$this->rights[$r][3] = 0;
		$this->rights[$r][4] = 'maintenancemode';

		// Menus (left menu of Tools)
		$this->menu = array();
		$r = 0;
		$anyright = '$user->hasRight("loginplus", "configurer") || $user->hasRight("loginplus", "maintenancemode") || $user->hasRight("loginplus", "gerer_messages")';

		$this->menu[$r++] = array(
			'fk_menu' => 'fk_mainmenu=tools',
			'type' => 'left',
			'titre' => 'LoginPlus',
			'prefix' => img_picto('', $this->picto, 'class="pictofixedwidth"'),
			'mainmenu' => 'tools',
			'leftmenu' => 'loginplus',
			'url' => '',
			'langs' => 'loginplus@loginplus',
			'position' => 100 + intval($this->module_position) + $r,
			'enabled' => 'isModEnabled("loginplus")',
			'perms' => $anyright,
			'target' => '',
			'user' => 0,
		);
		$this->menu[$r++] = array(
			'fk_menu' => 'fk_mainmenu=tools,fk_leftmenu=loginplus',
			'type' => 'left',
			'titre' => 'loginplus_head_customlogin',
			'mainmenu' => 'tools',
			'leftmenu' => 'loginplus_setup',
			'url' => '/loginplus/admin/setup.php',
			'langs' => 'loginplus@loginplus',
			'position' => 100 + intval($this->module_position) + $r,
			'enabled' => 'isModEnabled("loginplus")',
			'perms' => '$user->hasRight("loginplus", "configurer")',
			'target' => '',
			'user' => 0,
		);
		$this->menu[$r++] = array(
			'fk_menu' => 'fk_mainmenu=tools,fk_leftmenu=loginplus',
			'type' => 'left',
			'titre' => 'loginplus_option_maintenance',
			'mainmenu' => 'tools',
			'leftmenu' => 'loginplus_maintenance',
			'url' => '/loginplus/admin/maintenance.php',
			'langs' => 'loginplus@loginplus',
			'position' => 100 + intval($this->module_position) + $r,
			'enabled' => 'isModEnabled("loginplus")',
			'perms' => '$user->hasRight("loginplus", "maintenancemode")',
			'target' => '',
			'user' => 0,
		);
		$this->menu[$r++] = array(
			'fk_menu' => 'fk_mainmenu=tools,fk_leftmenu=loginplus',
			'type' => 'left',
			'titre' => 'loginplus_head_loginmsg',
			'mainmenu' => 'tools',
			'leftmenu' => 'loginplus_messages',
			'url' => '/loginplus/admin/msgs.php',
			'langs' => 'loginplus@loginplus',
			'position' => 100 + intval($this->module_position) + $r,
			'enabled' => 'isModEnabled("loginplus")',
			'perms' => '$user->hasRight("loginplus", "gerer_messages")',
			'target' => '',
			'user' => 0,
		);
	}

	/**
	 *  Function called when module is enabled.
	 *  The init function add constants, boxes, permissions and menus (defined in constructor) into Dolibarr database.
	 *  It also creates data directories
	 *
	 *  @param      string  $options    Options when enabling module ('', 'noboxes')
	 *  @return     int                 1 if OK, 0 if KO
	 */
	public function init($options = '')
	{
		global $conf;

		// Directory of the images of the module, into the medias directory
		if (!empty($conf->medias->multidir_output[$conf->entity])) {
			dol_mkdir($conf->medias->multidir_output[$conf->entity].'/loginplus', DOL_DATA_ROOT);
		}

		// Remove the constants of old versions
		foreach (array('LOGINPLUS_SECONDCOLOR', 'LOGINPLUS_TWOSIDES', 'LOGINPLUS_MAIN_COLOR', 'LOGINPLUS_SECOND_COLOR', 'LOGINPLUS_COPYRIGHT_COLOR', 'LOGINPLUS_SHAPE_OPACITY') as $oldconst) {
			dolibarr_del_const($this->db, $oldconst, $conf->entity);
		}

		$result = $this->_load_tables('/loginplus/sql/');
		if ($result <= 0) {
			return -1;
		}

		$sql = array();
		return $this->_init($sql, $options);
	}

	/**
	 * Function called when module is disabled.
	 * Remove from database constants, boxes and permissions from Dolibarr database.
	 * Data directories are not deleted
	 *
	 * @param      string   $options    Options when enabling module ('', 'noboxes')
	 * @return     int                  1 if OK, 0 if KO
	 */
	public function remove($options = '')
	{
		$sql = array();
		return $this->_remove($sql, $options);
	}
}
