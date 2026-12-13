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

/*************************/

/**
 * Read a color posted by the setup form: only a hexadecimal color is accepted
 *
 * @param	string	$paramname	Name of the parameter
 * @param	string	$default	Value if the posted value is empty or not a color
 * @return	string				Color like #rrggbb
 */
function loginplusGetPostColor($paramname, $default)
{
	$color = trim(GETPOST($paramname, 'alphanohtml'));
	if (preg_match('/^#?([0-9a-f]{3,4}|[0-9a-f]{6}|[0-9a-f]{8})$/i', $color)) {
		return '#'.ltrim($color, '#');
	}
	return $default;
}

/**
 * Read an integer posted by the setup form, limited between a min and a max
 *
 * @param	string	$paramname	Name of the parameter
 * @param	int		$default	Value if the parameter is empty
 * @param	int		$min		Minimum
 * @param	int		$max		Maximum
 * @return	int					Value
 */
function loginplusGetPostInt($paramname, $default, $min = 0, $max = 1000)
{
	$value = GETPOST($paramname, 'int');
	if ($value === '') {
		return (int) $default;
	}
	return max($min, min($max, (int) $value));
}

/**
 * Icons of the setup pages (SVG sprite, printed once by loginplusAdminHeader())
 *
 * @return	string	HTML
 */
function loginplusAdminIcons()
{
	$icons = array(
		'userlock' => '<path fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" d="M15 21a7 7 0 0 0-13 0M8.5 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM15 15h7v6h-7zM16.5 15v-1.5a2 2 0 0 1 4 0V15"/>',
		'desktop' => '<path fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" d="M3 4h18v12H3zM8 20h8M12 16v4"/>',
		'tablet' => '<rect x="5" y="2.5" width="14" height="19" rx="2" fill="none" stroke="currentColor" stroke-width="2"/><path stroke="currentColor" stroke-width="2" stroke-linecap="round" d="M11 18h2"/>',
		'mobile' => '<rect x="7" y="2.5" width="10" height="19" rx="2" fill="none" stroke="currentColor" stroke-width="2"/><path stroke="currentColor" stroke-width="2" stroke-linecap="round" d="M11 18h2"/>',
		'chev' => '<path fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" d="m9 6 6 6-6 6"/>',
		'layout' => '<path fill="none" stroke="currentColor" stroke-width="2" d="M3 4h18v16H3zM14 4v16"/>',
		'fill' => '<path fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" d="M3 17c3-1 5 1 9 0s6-3 9-2v5H3z"/><path fill="none" stroke="currentColor" stroke-width="2" d="M3 4h18v16H3z"/>',
		'form' => '<path fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" d="M6 3h12v18H6zM9 8h6M9 12h6M9 16h3"/>',
		'text' => '<path fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" d="M5 6V4h14v2M12 4v16M9 20h6"/>',
		'image' => '<path fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" d="M3 4h18v16H3zM3 16l5-5 4 4 3-3 6 6"/><circle cx="15.5" cy="8.5" r="1.5" fill="currentColor"/>',
		'cog' => '<circle cx="12" cy="12" r="3" fill="none" stroke="currentColor" stroke-width="2"/><path fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" d="M12 2v3M12 19v3M4.2 4.2l2.1 2.1M17.7 17.7l2.1 2.1M2 12h3M19 12h3M4.2 19.8l2.1-2.1M17.7 6.3l2.1-2.1"/>',
		'check' => '<path fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" d="m5 12 5 5 9-10"/>',
		'tool' => '<path fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" d="M14.7 6.3a4 4 0 0 0-5.4 5.4L3 18l3 3 6.3-6.3a4 4 0 0 0 5.4-5.4l-2.5 2.5-2.4-.6-.6-2.4z"/>',
		'shield' => '<path fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" d="M12 3 4 6v6c0 5 3.5 8 8 9 4.5-1 8-4 8-9V6z"/><path fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" d="m9 12 2 2 4-4"/>',
		'plus' => '<path fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" d="M12 5v14M5 12h14"/>',
	);

	$out = '<svg width="0" height="0" style="position:absolute" aria-hidden="true">';
	foreach ($icons as $key => $paths) {
		$out .= '<symbol id="lpa-i-'.$key.'" viewBox="0 0 24 24">'.$paths.'</symbol>';
	}
	$out .= '</svg>';

	return $out;
}

/**
 * Icon of the setup pages
 *
 * @param	string	$key		Key of the icon (see loginplusAdminIcons())
 * @param	string	$class		CSS class
 * @return	string				HTML
 */
function loginplusIcon($key, $class = 'lpa-i')
{
	return '<svg class="'.$class.'" aria-hidden="true"><use href="#lpa-i-'.$key.'"/></svg>';
}

/**
 * Number of welcome messages still displayed (no end date, or end date not reached)
 *
 * @param	array<int,object>	$messages	Messages (LoginMsg::list_messages())
 * @return	int							Number of messages
 */
function loginplusCountCurrentMsgs($messages)
{
	$nb = 0;
	foreach ($messages as $msg) {
		if (!loginplusMsgIsEnded($msg)) {
			$nb++;
		}
	}
	return $nb;
}

/**
 * Is a welcome message ended (shown at each login until a date that is passed)
 *
 * @param	object	$msg	Message (line of llx_loginplus_msg)
 * @return	bool			True if ended
 */
function loginplusMsgIsEnded($msg)
{
	return (!empty($msg->force_view) && !empty($msg->date_expiration) && dol_stringtotime($msg->date_expiration) < dol_now());
}

/**
 * Header of the setup pages: title of the module and tabs (one tab per right of the user)
 *
 * @param	string	$activetab	design, maintenance or messages
 * @return	string				HTML
 */
function loginplusAdminHeader($activetab)
{
	global $db, $langs, $user;

	dol_include_once('/loginplus/core/modules/modLoginPlus.class.php');
	dol_include_once('/loginplus/class/loginmsg.class.php');

	$module = new modLoginPlus($db);

	$tabs = array();
	if ($user->hasRight('loginplus', 'configurer')) {
		$active = getDolGlobalInt('LOGINPLUS_ACTIVELOGINTPL');
		$tabs['design'] = array(
			'url' => dol_buildpath('/loginplus/admin/setup.php', 1),
			'label' => $langs->trans('lpaTabDesign'),
			'pill' => $active ? $langs->trans('lpaPillActive') : $langs->trans('lpaPillInactive'),
			'pillclass' => $active ? 'ok' : '',
		);
	}
	if ($user->hasRight('loginplus', 'maintenancemode')) {
		$maintenance = getDolGlobalInt('LOGINPLUS_ISMAINTENANCE');
		$tabs['maintenance'] = array(
			'url' => dol_buildpath('/loginplus/admin/maintenance.php', 1),
			'label' => $langs->trans('lpaTabMaintenance'),
			'pill' => $maintenance ? $langs->trans('lpaPillMaintenanceOn') : $langs->trans('lpaPillInactive'),
			'pillclass' => $maintenance ? 'warn' : '',
		);
	}
	if ($user->hasRight('loginplus', 'gerer_messages')) {
		$loginmsg = new LoginMsg($db);
		$nbcurrent = loginplusCountCurrentMsgs($loginmsg->list_messages());
		$tabs['messages'] = array(
			'url' => dol_buildpath('/loginplus/admin/msgs.php', 1),
			'label' => $langs->trans('lpaTabMessages'),
			'pill' => $langs->trans('lpaPillCurrentMsgs', $nbcurrent),
			'pillclass' => $nbcurrent ? 'accent' : '',
		);
	}

	$out = loginplusAdminIcons();
	$out .= '<div class="lpa-head">';
	$out .= '<div class="lpa-title">';
	$out .= loginplusIcon('userlock', '');
	$out .= '<h1>'.$langs->trans('Module300316Name').'</h1>';
	$out .= '<span class="lpa-ver">'.$langs->trans('Version').' '.dol_escape_htmltag($module->version).'</span>';
	if ($user->admin) {
		$out .= '<a class="lpa-back" href="'.DOL_URL_ROOT.'/admin/modules.php?restore_lastsearch_values=1">'.$langs->trans('BackToModuleList').'</a>';
	}
	$out .= '</div>';
	$out .= '<nav class="lpa-tabs" aria-label="'.dol_escape_htmltag($langs->trans('Module300316Name')).'">';
	foreach ($tabs as $key => $tab) {
		$out .= '<a class="lpa-tab'.($key == $activetab ? ' on' : '').'" href="'.$tab['url'].'"'.($key == $activetab ? ' aria-current="page"' : '').'>';
		$out .= dol_escape_htmltag($tab['label']).' <span class="lpa-pill '.$tab['pillclass'].'">'.dol_escape_htmltag($tab['pill']).'</span>';
		$out .= '</a>';
	}
	$out .= '</nav>';
	$out .= '</div>';

	return $out;
}

/**
 * Path of a file of the module with its version (date of the file), so the browser loads it again after a change
 *
 * @param	string	$path	Path of the file, from the custom directory (ex: /loginplus/js/studio.js)
 * @return	string			Path with ?v=...
 */
function loginplusAsset($path)
{
	$file = dol_buildpath($path, 0);
	return $path.(file_exists($file) ? '?v='.filemtime($file) : '');
}
