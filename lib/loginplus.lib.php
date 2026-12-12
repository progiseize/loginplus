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
 * SETUP ADMIN MENU
 */

function lp_showAdminMenu($adminmenukey, $user){

    global $db, $langs;
    dol_include_once('/loginplus/class/loginmsg.class.php');

    $adminmenu = array();
    $loginmsgstatic = new loginMsg($db);

    // SETUP
    $adminmenu['setup'] = array(
        'icon' => 'fas fa-palette',
        'title' => $langs->trans('loginplus_CustomLoginPage'),
        'description' => $langs->trans('loginplus_CustomLoginPageDesc'),
        'toggleconst' => 'LOGINPLUS_ACTIVELOGINTPL',
        'link' => dol_buildpath('loginplus/admin/setup.php',1),
        'more_content' => false,
        'user_right' => $user->hasRight('loginplus','configurer'),
    );

    // MAINTENANCE
    $adminmenu['maintenance'] = array(
        'icon' => 'fas fa-exclamation-triangle',
        'title' => $langs->trans('loginplus_option_maintenance'),
        'description' => $langs->trans('loginplus_option_maintenance_desc'),
        'toggleconst' => 'LOGINPLUS_ISMAINTENANCE',
        'link' => dol_buildpath('loginplus/admin/maintenance.php',1),
        'more_content' => false,
        'user_right' => $user->hasRight('loginplus','maintenancemode'),
    );

    // MESSAGES
    $adminmenu['messages'] = array(
        'icon' => 'fas fa-comment-alt',
        'title' => $langs->trans('loginplus_head_loginmsg'),
        'description' => $langs->trans('loginplus_AdminMsgAddDesc'),
        'toggleconst' => '',
        'link' => dol_buildpath('loginplus/admin/msgs.php',1),
        'more_content' => $loginmsgstatic->count_all(),
        'user_right' => $user->hasRight('loginplus','gerer_messages'),
    );

    $html = '';
    foreach ($adminmenu as $menukey => $menudet):
        if($menudet['user_right']):
            $html .= '<div class="doladmin-card '.(($adminmenukey == $menukey)?'card-active':'').'">';
                $html .= '<div class="card-flex">';
                    $html .= '<div class="doladmin-card-icon '.(($menukey == 'maintenance' && getDolGlobalInt('LOGINPLUS_ISMAINTENANCE'))?'icolor-danger':'').'"><i class="'.$menudet['icon'].'"></i></div>';
                    $html .= '<div class="doladmin-card-content">';
                        $html .= '<div class="doladmin-card-title">';
                        if($menudet['user_right']):
                            $html .= '<a href="'.$menudet['link'].'">'.$menudet['title'].'</a>';
                        else:
                            $html .= $menudet['title'];
                        endif;
                        $html .= '</div>';
                        $html .= '<div class="doladmin-card-desc">'.$menudet['description'].'</div>';
                    $html .= '</div>';
                    if(!empty($menudet['toggleconst']) && $menudet['user_right']):
                        $html .= '<div class="doladmin-card-right">'.ajax_constantonoff($menudet['toggleconst'],array(),null,0,0,1).'</div>';
                    elseif(!empty($menudet['more_content']) && $menudet['user_right']):
                        $html .= '<div class="doladmin-card-right"><span style="font-size: 1.15em;font-weight: 700;min-width:34px;letter-spacing: -1px;color: #ccc;text-align: center;display: inline-block;">'.$menudet['more_content'].'</span></div>';
                    endif;
                $html .= '</div>';
            $html .= '</div>';
        endif;
    endforeach;

    return $html;
}


function loginplusGetShapes($type = ''){

    $new_shape_array = array(

        // SQUARES
        'split' => array('type' => 'clip_path','category' => 'square','invert' => 'split_inv'),
        'split_plus' => array('type' => 'clip_path','category' => 'square','invert' => 'split_minus'),

        // DIAGONALS
        'corner_tl' => array('type' => 'clip_path','category' => 'diagonals','invert' => 'corner_tr'),
        'corner_bl' => array('type' => 'clip_path','category' => 'diagonals','invert' => 'corner_br'),

        // CORNERS
        'semicorner_tl' => array('type' => 'clip_path','category' => 'corners','invert' => 'semicorner_tr'),
        'semicorner_bl' => array('type' => 'clip_path','category' => 'corners','invert' => 'semicorner_br'),

        // ASC - DESC
        'diagonal_desc' => array('type' => 'clip_path','category' => 'diagside','invert' => 'diagonal_desc_inv'),
        'diagonal_asc' => array('type' => 'clip_path','category' => 'diagside','invert' => 'diagonal_asc_inv'),

        // WAVES - NEW
        'wave-1' => array('type' => 'svg','category' => 'waves','invert' => 'wave-1-inv'),
        'wave-2' => array('type' => 'svg','category' => 'waves','invert' => 'wave-2-inv'),
        'wave-3' => array('type' => 'svg','category' => 'waves','invert' => 'wave-3-inv'),
    );

    $tab_shapes = array(
        'rectangle' => array('split','split_plus','split_minus','split_inv'),
        'corner' => array('corner_tl','corner_tr','corner_br','corner_bl'),
        'semicorner' => array('semicorner_tl','semicorner_tr','semicorner_br','semicorner_bl'),
        'diagonal' => array('diagonal_desc','diagonal_asc'),
        'rounded' => array('rounded_bot'),
        'new' => array('wave-1','wave-2')
    ); 

    if(!$type): return $tab_shapes;
    else : return $tab_shapes[$type]; 
    endif;
}

function loginplusGetShareImages(){

    global $conf, $db;

    $sql = "SELECT rowid, ref, label, share, filepath, filename FROM ".MAIN_DB_PREFIX."ecm_files WHERE share IS NOT NULL AND filepath='ecm/loginplus' AND entity = ".$conf->entity;

    $tab_img = array();

    $results_sql = $db->query($sql);
    if($results_sql): $nb_images = $db->num_rows($results_sql); $i = 0;
        while ($i < $nb_images): $img = $db->fetch_object($results_sql);
            array_push($tab_img, $img);
            $i++;
        endwhile;
    endif;

    return $tab_img;
}